<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\DocBlockHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\FunctionHelper;
use SlevomatCodingStandard\Helpers\PropertyHelper;
use SlevomatCodingStandard\Helpers\TokenHelper;
use SlevomatCodingStandard\Sniffs\Classes\RequireConstructorPropertyPromotionSniff as SlevomatSniff;

/**
 * Requires a promoted constructor parameter in place of a property that the constructor only assigns a parameter to.
 *
 * The parent finds the properties, and this sniff has a fix of its own, as the parent's can break the code, or lose
 * something:
 * - With a comment at the end of the property's line, it promotes the parameter but leaves the property, so the
 *   property is declared twice, a fatal error.
 * - It removes every line the assignment starts on, with any comment or other statement on it, and leaves the rest of
 *   an assignment split over lines.
 * - It gives the parameter the property's default value. The constructor always sets the property, so the default is
 *   never used, and an optional parameter before a required one is deprecated.
 *
 * So a property is reported without a fix where a comment is in its statement, beside it, or straight above it, or the
 * same for the assignment. So is one whose `@var` type says more than its native type, unless the constructor's
 * `@param` has the same type, and one that a `return` may leave unassigned.
 *
 * The parent also takes a property of an anonymous class in the class for the class's own. One is skipped.
 */
class RequireConstructorPropertyPromotionSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the `function` keyword.
     */
    public function process(File $phpcsFile, int $functionPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $name = strtolower((string) $phpcsFile->getDeclarationName($functionPointer));
        $class = FunctionHelper::findClassPointer($phpcsFile, $functionPointer);
        if ($name !== '__construct' || $class === null || !isset($tokens[$functionPointer]['scope_opener'])) {
            return;
        }

        $lines = [];
        for ($i = $tokens[$class]['scope_opener'] + 1; $i < $tokens[$class]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] === T_VARIABLE && array_key_last($tokens[$i]['conditions']) === $class) {
                $lines[] = $tokens[$i]['line'];
            }
        }

        $process = fn(File $file): null => parent::process($file, $functionPointer);
        $code = self::CODE_REQUIRED_CONSTRUCTOR_PROPERTY_PROMOTION;
        foreach (UnfixableMessageHelper::findErrors($phpcsFile, $process, $lines, $code) as $error) {
            $property = UnfixableMessageHelper::findPointer($phpcsFile, $error);
            $assignment = self::findAssignment($phpcsFile, $functionPointer, $tokens[$property]['content']);
            if (array_key_last($tokens[$property]['conditions']) !== $class || $assignment === null) {
                continue;
            }

            $isFixable = self::isRemovable($phpcsFile, ...self::findPropertyRange($phpcsFile, $property))
                && self::isRemovable($phpcsFile, ...$assignment)
                && $phpcsFile->findNext(T_RETURN, $tokens[$functionPointer]['scope_opener'], $assignment[0]) === false
                && !self::losesDocType($phpcsFile, $property, $functionPointer);
            $data = [$tokens[$property]['content']];
            $message = 'Property %s must be promoted in the constructor, as it\'s only set from the parameter';
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $message, $property, $code, $data)) {
                self::promote($phpcsFile, $functionPointer, $property, $assignment);
            }
        }
    }

    /**
     * Find the statement in a constructor's own body that assigns a parameter to the property of the same name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the constructor's `function` keyword.
     * @param string $name The parameter's name, with its `$`.
     * @return array{int, int}|null The position of the statement's first token and its semicolon, or null if there's
     *     none, or it's in a closure, a class, or a block.
     */
    private static function findAssignment(File $phpcsFile, int $function, string $name): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$function]['scope_opener'] ?? null;
        $closer = $tokens[$function]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return null;
        }

        $expected = ['$this', '->', substr($name, 1), '=', $name, ';'];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['content'] !== '$this' || array_key_last($tokens[$i]['conditions']) !== $function) {
                continue;
            }

            $ptr = $i;
            foreach ($expected as $j => $content) {
                $ptr = $j === 0 ? $i : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $ptr + 1, null, true);
                if ($ptr === false || $tokens[$ptr]['content'] !== $content) {
                    continue 2;
                }
            }

            return [$i, $ptr];
        }

        return null;
    }

    /**
     * Find the first and last tokens of a property's declaration: its docblock or its first modifier, and its
     * semicolon.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $property The position of the property's variable.
     * @return array{int, int} The positions of the two tokens.
     */
    private static function findPropertyRange(File $phpcsFile, int $property): array
    {
        $start = DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $property)
            ?? PropertyHelper::getStartPointer($phpcsFile, $property);

        return [$start, PropertyHelper::getEndPointer($phpcsFile, $property)];
    }

    /**
     * Check whether a statement can be removed with its lines: nothing else is on them, no comment is in it or straight
     * above it, and it declares one property.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token, or of its docblock.
     * @param int $end The position of its semicolon.
     * @return bool True if it can.
     */
    private static function isRemovable(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $after = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
        if (
            $before === false || $after === false || $tokens[$after]['line'] === $tokens[$end]['line']
            || !LayoutHelper::startsLine($phpcsFile, $start)
        ) {
            return false;
        }

        $hasCommentAbove = isset(Tokens::COMMENT_TOKENS[$tokens[$before]['code']])
            && $tokens[$before]['line'] === ($tokens[$start]['line'] - 1);
        $code = $tokens[$start]['code'] === T_DOC_COMMENT_OPEN_TAG ? $tokens[$start]['comment_closer'] + 1 : $start;

        return !$hasCommentAbove && $phpcsFile->findNext([...Tokens::COMMENT_TOKENS, T_COMMA], $code, $end) === false;
    }

    /**
     * Check whether removing a property's docblock loses a type: its `@var` says more than the native type, as in
     * `list<int>` for an `array`, and the constructor's `@param` for it doesn't have the same type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $property The position of the property's variable.
     * @param int $function The position of the constructor's `function` keyword.
     * @return bool True if it does.
     */
    private static function losesDocType(File $phpcsFile, int $property, int $function): bool
    {
        $docComment = DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $property);
        if ($docComment === null) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        $nativeType = PropertyHelper::findTypeHint($phpcsFile, $property)?->getTypeHint() ?? '';
        $constructorDoc = DocCommentHelper::getDocComment($phpcsFile, $function) ?? '';
        foreach (DocBlockHelper::findTags($phpcsFile, $docComment) as $tag) {
            [$type] = DocBlockHelper::splitVarType(trim($tokens[$tag + 2]['content'] ?? ''));
            $param = '/@param\s+' . preg_quote($type, '/') . '\s+' . preg_quote($tokens[$property]['content'], '/')
                . '\b/';
            if (self::sortType($type) !== self::sortType($nativeType) && preg_match($param, $constructorDoc) !== 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Write a type in one form, so two ways to write the same type are equal, such as `?int` and `null|int`.
     *
     * @param string $type The type.
     * @return string The type in lower case, with `null` in place of a `?`, in order.
     */
    private static function sortType(string $type): string
    {
        $type = strtolower($type);
        $parts = explode('|', str_starts_with($type, '?') ? 'null|' . substr($type, 1) : $type);
        sort($parts);

        return implode('|', $parts);
    }

    /**
     * Promote a parameter: give it the property's modifiers, and remove the property and the assignment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the constructor's `function` keyword.
     * @param int $property The position of the property's variable.
     * @param array{int, int} $assignment The position of the assignment's first token and its semicolon.
     */
    private static function promote(File $phpcsFile, int $function, int $property, array $assignment): void
    {
        $tokens = $phpcsFile->getTokens();
        $modifierPtrs = TokenHelper::findNextAll(
            $phpcsFile,
            TokenHelper::PROPERTY_MODIFIERS_TOKEN_CODES,
            PropertyHelper::getStartPointer($phpcsFile, $property),
            $property,
        );
        $modifiers = implode(' ', array_map(static fn(int $ptr): string => $tokens[$ptr]['content'], $modifierPtrs));
        $parameter = $phpcsFile->findNext(
            T_VARIABLE,
            $tokens[$function]['parenthesis_opener'],
            $tokens[$function]['parenthesis_closer'],
            false,
            $tokens[$property]['content'],
        );
        $before = $phpcsFile->findPrevious([T_COMMA, T_OPEN_PARENTHESIS, T_ATTRIBUTE_END], (int) $parameter - 1);
        $start = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, (int) $before + 1, null, true);

        $phpcsFile->fixer->beginChangeset();
        self::removeLines($phpcsFile, ...self::findPropertyRange($phpcsFile, $property));
        $phpcsFile->fixer->addContentBefore($start, "{$modifiers} ");
        self::removeLines($phpcsFile, ...$assignment);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Remove a statement with its lines, and the blank lines after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the statement's first token.
     * @param int $end The position of its semicolon.
     */
    private static function removeLines(File $phpcsFile, int $start, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        while ($tokens[$start]['column'] !== 1) {
            $start--;
        }

        $next = (int) $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
        while ($tokens[$next]['column'] !== 1) {
            $next--;
        }

        FixerHelper::blankBetween($phpcsFile, $start - 1, $next);
    }
}
