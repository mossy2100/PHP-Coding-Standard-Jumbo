<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\DeclarationCommentHelper;
use Jumbo\Helpers\DocBlockHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires a docblock on every class, interface, trait, enum, property, constant, method and function.
 *
 * PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule, in a sniff of its own, as many projects
 * don't want a docblock on everything. Constants include global ones.
 *
 * A method that overrides a parent's or implements an interface's, and a property that redeclares a parent's, gets a
 * docblock holding `@inheritDoc`, which phpDocumentor fills in from the parent's. It counts as an override when the
 * parent, interface or trait is in the same file and it isn't private, or it has an `#[Override]` attribute. Anything
 * else needs a summary written, so it's reported, not fixed. The docblock goes before the member's attributes, and any
 * comments and phpcs annotations above it.
 *
 * Not required: an enum case, whose name usually says it all, a promoted constructor property, which the constructor's
 * `@param` documents, a constant after the first in a run with no blank line between them, which may share its
 * docblock, a closure, an arrow function, an anonymous class and its members, and a property hook. A comment straight
 * before a declaration is reported by Jumbo.Commenting.DocBlock instead, whose fix makes it the docblock.
 */
class RequireDocBlockSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING = 'Missing';

    /**
     * The tokens that may come before a declaration's name or keyword, back to its first modifier.
     */
    private const array LEAD_TOKENS = [
        T_WHITESPACE,
        T_STATIC,
        T_FINAL,
        T_ABSTRACT,
        T_READONLY,
        T_VAR,
        T_PUBLIC,
        T_PROTECTED,
        T_PRIVATE,
        T_PUBLIC_SET,
        T_PROTECTED_SET,
        T_PRIVATE_SET,
        T_STRING,
        T_NULLABLE,
        T_TYPE_UNION,
        T_TYPE_INTERSECTION,
        T_TYPE_OPEN_PARENTHESIS,
        T_TYPE_CLOSE_PARENTHESIS,
        T_NS_SEPARATOR,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_ARRAY,
        T_CALLABLE,
        T_SELF,
        T_PARENT,
        T_NULL,
        T_FALSE,
        T_TRUE,
    ];

    /**
     * The tokens that may come between a declaration and its docblock: whitespace, `//` comments and phpcs annotations.
     */
    private const array SKIPPED = [
        T_WHITESPACE,
        T_COMMENT,
        T_PHPCS_IGNORE,
        T_PHPCS_DISABLE,
        T_PHPCS_ENABLE,
        T_PHPCS_SET,
        T_PHPCS_IGNORE_FILE,
    ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION, T_CONST, T_VARIABLE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];
        if (self::isInAnonymousClass($phpcsFile, $stackPtr)) {
            return;
        }

        $kind = match ($code) {
            T_CLASS => 'class',
            T_INTERFACE => 'interface',
            T_TRAIT => 'trait',
            T_ENUM => 'enum',
            T_FUNCTION => self::findClass($phpcsFile, $stackPtr) === null ? 'function' : 'method',
            T_CONST => 'constant',
            default => self::isProperty($phpcsFile, $stackPtr) ? 'property' : null,
        };
        if ($kind === null) {
            return;
        }

        $start = self::findStart($phpcsFile, $stackPtr);
        $before = self::findBefore($phpcsFile, $start);
        if (
            $before !== false && $tokens[$before]['code'] === T_DOC_COMMENT_CLOSE_TAG
            && !DocBlockHelper::isHeading($phpcsFile, $tokens[$before]['comment_opener'])
        ) {
            return;
        }

        // Jumbo.Commenting.DocBlock makes a comment straight before the declaration its docblock.
        if (DeclarationCommentHelper::isBefore($phpcsFile, $before === false ? 0 : $before + 1, $start)) {
            return;
        }

        if ($kind === 'constant' && self::isInConstantRun($phpcsFile, $start)) {
            return;
        }

        $isOverride = in_array($kind, ['method', 'property'], true) && self::isOverride($phpcsFile, $stackPtr, $start);
        if (!$isOverride) {
            $error = 'A docblock is required for every %s, with a summary that says something its name and type don\'t';
            $phpcsFile->addError($error, $stackPtr, self::CODE_MISSING, [$kind]);

            return;
        }

        $error = 'A %s that overrides a parent\'s must have a docblock, which can hold only @inheritDoc';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_MISSING, [$kind])) {
            $first = self::findDocBlockPlace($phpcsFile, $start);
            $indent = str_repeat(' ', $tokens[$first]['column'] - 1);
            $phpcsFile->fixer->addContentBefore($first, "/**\n{$indent} * @inheritDoc\n{$indent} */\n{$indent}");
        }
    }

    /**
     * Check whether a token is in an anonymous class, directly or in one of its members.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    private static function isInAnonymousClass(File $phpcsFile, int $stackPtr): bool
    {
        foreach (array_reverse($phpcsFile->getTokens()[$stackPtr]['conditions'], true) as $code) {
            if ($code === T_ANON_CLASS) {
                return true;
            }

            if (isset(Tokens::OO_SCOPE_TOKENS[$code])) {
                return false;
            }
        }

        return false;
    }

    /**
     * Find the class, interface, trait or enum a token is directly in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The position of its declaration, or null if it isn't in one.
     */
    private static function findClass(File $phpcsFile, int $stackPtr): ?int
    {
        $conditions = $phpcsFile->getTokens()[$stackPtr]['conditions'];
        $last = array_key_last($conditions);

        return $last !== null && isset(Tokens::OO_SCOPE_TOKENS[$conditions[$last]]) ? $last : null;
    }

    /**
     * Check whether a variable is a property's name: in a class, trait or similar, not a promoted constructor property,
     * and the first in its statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it is.
     */
    private static function isProperty(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (
            ($tokens[$stackPtr]['nested_parenthesis'] ?? []) !== []
            || !ClassMembersHelper::isPropertyVariable($phpcsFile, $stackPtr)
        ) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);

        return $previous === false || $tokens[$previous]['code'] !== T_COMMA;
    }

    /**
     * Find a declaration's first token: its first modifier, or its keyword.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of its keyword, or a property's variable.
     * @return int The position of its first token.
     */
    private static function findStart(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $stackPtr;
        for ($i = $stackPtr - 1; $i >= 0 && in_array($tokens[$i]['code'], self::LEAD_TOKENS, true); $i--) {
            if ($tokens[$i]['code'] !== T_WHITESPACE) {
                $start = $i;
            }
        }

        return $start;
    }

    /**
     * Find the token before a declaration and its attributes, past any `//` comments.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the declaration's first token.
     * @return false|int The position of the token, or false if there's none.
     */
    private static function findBefore(File $phpcsFile, int $start): false|int
    {
        $tokens = $phpcsFile->getTokens();
        $before = $phpcsFile->findPrevious(self::SKIPPED, $start - 1, null, true);
        while (
            $before !== false && $tokens[$before]['code'] === T_ATTRIBUTE_END
            && isset($tokens[$before]['attribute_opener'])
        ) {
            $before = $phpcsFile->findPrevious(self::SKIPPED, $tokens[$before]['attribute_opener'] - 1, null, true);
        }

        return $before;
    }

    /**
     * Check whether a constant follows another, in a run with no blank line between them, which may share the first
     * one's docblock.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the constant's first token.
     * @return bool True if it does.
     */
    private static function isInConstantRun(File $phpcsFile, int $start): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
        if ($previous === false || $tokens[$previous]['code'] !== T_SEMICOLON) {
            return false;
        }

        $statementStart = $phpcsFile->findStartOfStatement($previous);
        $isConstant = $phpcsFile->findNext(T_CONST, $statementStart, $previous) !== false;

        return $isConstant && $tokens[$previous]['line'] === $tokens[$start]['line'] - 1;
    }

    /**
     * Check whether a method overrides a parent's or implements an interface's, or a property redeclares a parent's:
     * one in the same file has its name, or it has an `#[Override]` attribute.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` keyword or the property's variable.
     * @param int $start The position of the declaration's first token.
     * @return bool True if it does.
     */
    private static function isOverride(File $phpcsFile, int $stackPtr, int $start): bool
    {
        $tokens = $phpcsFile->getTokens();
        $before = $phpcsFile->findPrevious(self::SKIPPED, $start - 1, null, true);
        while (
            $before !== false && $tokens[$before]['code'] === T_ATTRIBUTE_END
            && isset($tokens[$before]['attribute_opener'])
        ) {
            $attribute = $phpcsFile->getTokensAsString(
                $tokens[$before]['attribute_opener'],
                $before - $tokens[$before]['attribute_opener'] + 1,
            );
            if (preg_match('/[\[,]\s*\\\\?Override\s*[\],(]/', $attribute) === 1) {
                return true;
            }

            $before = $phpcsFile->findPrevious(self::SKIPPED, $tokens[$before]['attribute_opener'] - 1, null, true);
        }

        // A private member is its class's own.
        $class = self::findClass($phpcsFile, $stackPtr);
        if ($class === null || $phpcsFile->findNext(T_PRIVATE, $start, $stackPtr) !== false) {
            return false;
        }

        $inherited = ClassMembersHelper::findInheritedMembers($phpcsFile, $class);
        if ($tokens[$stackPtr]['code'] === T_VARIABLE) {
            return in_array(substr($tokens[$stackPtr]['content'], 1), $inherited['properties'], true);
        }

        return in_array(strtolower((string) $phpcsFile->getDeclarationName($stackPtr)), $inherited['methods'], true);
    }

    /**
     * Find the token a declaration's docblock goes before: its first attribute, or a comment or phpcs annotation above
     * it, as an annotation such as `phpcs:ignore` applies to the line after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the declaration's first token.
     * @return int The position of the token, after any indent.
     */
    private static function findDocBlockPlace(File $phpcsFile, int $start): int
    {
        $tokens = $phpcsFile->getTokens();
        $first = $start;
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
        while ($before !== false && $tokens[$before]['line'] >= $tokens[$first]['line'] - 1) {
            if ($tokens[$before]['code'] === T_ATTRIBUTE_END && isset($tokens[$before]['attribute_opener'])) {
                $first = $tokens[$before]['attribute_opener'];
                $before = $phpcsFile->findPrevious(T_WHITESPACE, $first - 1, null, true);
                continue;
            }

            $isRegion = preg_match('~^(?:#|//)[ \t]*(?:end)?region\b~i', $tokens[$before]['content']) === 1;
            if (!in_array($tokens[$before]['code'], self::SKIPPED, true) || $isRegion) {
                break;
            }

            // A comment after code is the code's, unless it's after an attribute.
            $previous = $phpcsFile->findPrevious(T_WHITESPACE, $before - 1, null, true);
            $isAfterCode = $previous !== false && $tokens[$previous]['line'] === $tokens[$before]['line'];
            if ($isAfterCode && $tokens[$previous]['code'] !== T_ATTRIBUTE_END) {
                break;
            }

            $first = $isAfterCode ? $first : $before;
            $before = $previous;
        }

        return $first;
    }
}
