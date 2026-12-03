<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use PERCS31\Helpers\ExpressionHelper;
use PERCS31\Helpers\ExpressionNode;
use PERCS31\Helpers\ExpressionParser;
use PERCS31\Helpers\FixerHelper;
use PERCS31\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use ReflectionClass;
use SlevomatCodingStandard\Helpers\CatchHelper;

/**
 * Requires code that does nothing to be removed.
 *
 * PER Coding Style 3.1 has no rules for these, so this is an extra rule. Each is fixed, but MaskedCatch:
 * - NullsafeThis: `$this?->` as `$this->`, as `$this` is never null. From php-cs-fixer's
 *   `no_useless_nullsafe_operator`.
 * - BinaryString: a string without the `b` prefix, which does nothing. From Laravel Pint's `no_binary_string`.
 * - UnneededBraces: a block on its own, not a control structure's, without its braces, as they don't make a scope.
 *   From Laravel Pint's `no_unneeded_braces`. Braces that wrap a whole `case` body are
 *   PERCS31.ControlStructures.SwitchDeclaration's, as CaseBodyInBraces.
 * - UselessReturn: no `return;` as a function's last statement. From Laravel Pint's `no_useless_return`.
 * - MaskedCatch: a type in a `catch` that an earlier `catch` in the same `try` already catches, so it never reaches
 *   this one: `Throwable`, the same class, or a parent class of it. Only PHP's own classes have a parent class that
 *   can be known, as a sniff can't load the code that declares the rest. When every type in the `catch` is masked, the
 *   `catch` can never run. It isn't fixed, as the code was usually meant to run, and the catches put in the wrong
 *   order: a person decides whether to reorder or remove them. It replaces SlevomatCodingStandard.Exceptions.DeadCatch,
 *   which only finds a `catch` after one for `Throwable`.
 * - UnneededStringConversion: a `(string)` cast or `->__toString()` call around a whole argument of `echo`, `print`
 *   or `<?=`, which convert their arguments to strings anyway. One in a concatenation is left to
 *   PERCS31.Formatting.ExpressionFormat, as part of rewriting the string expression.
 *
 * A fix never deletes a comment: where one is in the code a fix would remove, it's reported, not fixed.
 */
class RemoveUselessCodeSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NULLSAFE_THIS = 'NullsafeThis';
    public const string CODE_BINARY_STRING = 'BinaryString';
    public const string CODE_UNNEEDED_BRACES = 'UnneededBraces';
    public const string CODE_USELESS_RETURN = 'UselessReturn';
    public const string CODE_MASKED_CATCH = 'MaskedCatch';
    public const string CODE_UNNEEDED_STRING_CONVERSION = 'UnneededStringConversion';

    /**
     * The tokens a statement can start after.
     *
     * @var list<int|string>
     */
    private const array STATEMENT_STARTS
        = [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_OPEN_TAG, T_COLON];

    /**
     * The declarations that a block's braces make conditional, so they aren't removed.
     *
     * @var list<int|string>
     */
    private const array DECLARATIONS = [T_FUNCTION, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [
            T_NULLSAFE_OBJECT_OPERATOR,
            T_CONSTANT_ENCAPSED_STRING,
            T_BINARY_CAST,
            T_NONE,
            T_START_HEREDOC,
            T_START_NOWDOC,
            T_OPEN_CURLY_BRACKET,
            T_RETURN,
            T_TRY,
            T_ECHO,
            T_PRINT,
            T_OPEN_TAG_WITH_ECHO,
        ];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        match ($phpcsFile->getTokens()[$stackPtr]['code']) {
            T_NULLSAFE_OBJECT_OPERATOR => self::checkNullsafe($phpcsFile, $stackPtr),
            T_OPEN_CURLY_BRACKET => self::checkBraces($phpcsFile, $stackPtr),
            T_RETURN => self::checkReturn($phpcsFile, $stackPtr),
            T_TRY => self::checkCatches($phpcsFile, $stackPtr),
            T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO => self::checkStringConversions($phpcsFile, $stackPtr),
            default => self::checkBinaryString($phpcsFile, $stackPtr),
        };
    }

    /**
     * Report `$this?->`, and fix it to `$this->`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `?->`.
     */
    private static function checkNullsafe(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $variable = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        $before
            = $variable === false ? false : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($variable - 1), null, true);
        if (
            $variable === false || $tokens[$variable]['content'] !== '$this'
            || ($before !== false && in_array(
                $tokens[$before]['code'],
                [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON],
                true,
            ))
        ) {
            return;
        }

        $error = '$this is never null, so it needs -> not ?->';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_NULLSAFE_THIS)) {
            $phpcsFile->fixer->replaceToken($stackPtr, '->');
        }
    }

    /**
     * Report a string, heredoc or nowdoc with the `b` prefix, and fix it.
     *
     * PHP_CodeSniffer reads the prefix of `b"abc"` as a `(binary)` cast before the string, and of `b"$a"` as an
     * unknown token, after which the file isn't read right. Fixing that token lets it be read again.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     */
    private static function checkBinaryString(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $content = $tokens[$stackPtr]['content'];
        $isPrefix = match ($tokens[$stackPtr]['code']) {
            T_BINARY_CAST => strtolower($content) === 'b'
                && ($tokens[$stackPtr + 1]['code'] ?? null) === T_CONSTANT_ENCAPSED_STRING,
            T_NONE => strtolower($content) === 'b"',
            default => in_array($content[0], ['b', 'B'], true),
        };
        if (!$isPrefix) {
            return;
        }

        $error = 'The b prefix on a string does nothing, so it must be removed';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_BINARY_STRING)) {
            $phpcsFile->fixer->replaceToken($stackPtr, substr($content, 1));
        }
    }

    /**
     * Report a block on its own, not a control structure's, function's or class's, and fix it by removing its braces.
     *
     * A block with a function or class declaration in it is left alone, as the braces make the declaration
     * conditional.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the opening brace.
     */
    private static function checkBraces(File $phpcsFile, int $stackPtr): void
    {
        // PHP_CodeSniffer makes the braces after `case 1:` the case's scope. Braces that wrap the whole case body are
        // PERCS31.ControlStructures.SwitchDeclaration's, as CaseBodyInBraces. Others, followed by more of the body,
        // are a block on its own.
        $tokens = $phpcsFile->getTokens();
        $condition = $tokens[$stackPtr]['scope_condition'] ?? null;
        $isCaseBlock = is_int($condition) && in_array($tokens[$condition]['code'], [T_CASE, T_DEFAULT], true)
            && !TokenHelper::wrapsCaseBody($phpcsFile, $stackPtr);
        $closer = $tokens[$stackPtr]['bracket_closer'] ?? ($isCaseBlock ? $tokens[$stackPtr]['scope_closer'] : null);
        $closer = is_int($closer) && $tokens[$closer]['code'] === T_CLOSE_CURLY_BRACKET ? $closer : null;
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if (
            ($condition !== null && !$isCaseBlock) || !is_int($closer)
            || ($previous !== false && !in_array($tokens[$previous]['code'], self::STATEMENT_STARTS, true))
            || $phpcsFile->findNext(self::DECLARATIONS, ($stackPtr + 1), $closer) !== false
        ) {
            return;
        }

        $error = 'A block on its own needs no braces, as they don\'t make a scope';
        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_UNNEEDED_BRACES)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        FixerHelper::removeWithLine($phpcsFile, $stackPtr);
        FixerHelper::removeWithLine($phpcsFile, $closer);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a `return;` that's the last statement of a function or closure, and fix it by removing it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `return` keyword.
     */
    private static function checkReturn(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $semicolon = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($stackPtr + 1), null, true);
        $closer
            = $semicolon === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($semicolon + 1), null, true);
        $function = $closer === false ? null : ($tokens[$closer]['scope_condition'] ?? null);
        $conditions = array_keys($tokens[$stackPtr]['conditions']);
        if (
            $semicolon === false || $tokens[$semicolon]['code'] !== T_SEMICOLON || !is_int($function)
            || !in_array($tokens[$function]['code'], [T_FUNCTION, T_CLOSURE], true)
            || $tokens[$function]['scope_closer'] !== $closer || end($conditions) !== $function
        ) {
            return;
        }

        $error = 'A return with no value as the last statement of a function does nothing, so it must be removed';
        if ($phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), $semicolon, true) !== false) {
            $phpcsFile->addError($error, $stackPtr, self::CODE_USELESS_RETURN);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_USELESS_RETURN)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $next = $phpcsFile->findNext(T_WHITESPACE, ($semicolon + 1), null, true);
        if ($next !== false && $tokens[$next]['line'] === $tokens[$semicolon]['line']) {
            // A comment after it on its line takes its place.
            for ($i = $stackPtr; $i < $next; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        } else {
            // The statement goes with its line, and any blank lines before it.
            $previous = (int) $phpcsFile->findPrevious(T_WHITESPACE, ($stackPtr - 1), null, true);
            for ($i = ($previous + 1); $i <= $semicolon; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report each type in a `try` statement's catches that an earlier catch already catches.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `try` keyword.
     */
    private static function checkCatches(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        $caught = [];
        while (is_int($closer)) {
            $catch = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($closer + 1), null, true);
            if (
                $catch === false || $tokens[$catch]['code'] !== T_CATCH || !isset($tokens[$catch]['parenthesis_opener'])
            ) {
                return;
            }

            $types = CatchHelper::findCaughtTypesInCatch($phpcsFile, $tokens[$catch]);
            foreach ($types as $type) {
                $line = self::findCatchingLine($type, $caught);
                if ($line !== null) {
                    $error = '%s is already caught by the catch on line %d, so it never reaches this one';
                    $phpcsFile->addError($error, $catch, self::CODE_MASKED_CATCH, [ltrim($type, '\\'), $line]);
                }
            }

            foreach ($types as $type) {
                $caught[] = [$type, $tokens[$catch]['line']];
            }

            $closer = $tokens[$catch]['scope_closer'] ?? null;
        }
    }

    /**
     * Find the earlier catch that catches a type: `Throwable`, the same class, or one of PHP's own classes that's a
     * parent class or interface of it.
     *
     * @param string $type The type's fully qualified name.
     * @param list<array{string, int}> $caught Each earlier catch's types, and the line of its catch.
     * @return ?int The line of the catch that catches it, or null if none does.
     */
    private static function findCatchingLine(string $type, array $caught): ?int
    {
        $name = strtolower(ltrim($type, '\\'));
        foreach ($caught as [$earlier, $line]) {
            $earlierName = strtolower(ltrim($earlier, '\\'));
            if (
                $earlierName === $name || $earlierName === 'throwable'
                || (self::isBuiltIn($name) && self::isBuiltIn($earlierName) && is_subclass_of($name, $earlierName))
            ) {
                return $line;
            }
        }

        return null;
    }

    /**
     * Check whether a class or interface is one of PHP's own, whose parents are known without loading any code.
     *
     * @param string $name The name, without a leading backslash.
     * @return bool True if it is.
     */
    private static function isBuiltIn(string $name): bool
    {
        if (!class_exists($name, false) && !interface_exists($name, false)) {
            return false;
        }

        return new ReflectionClass($name)->isInternal();
    }

    /**
     * Check each argument of `echo`, `print` or `<?=` for a `(string)` cast or `->__toString()` call, which isn't
     * needed, as they convert their arguments to strings.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword or tag.
     */
    private static function checkStringConversions(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $ptr = $stackPtr;
        do {
            $argument = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($ptr + 1), null, true);
            $region = $argument === false ? null : ExpressionHelper::findExpression($phpcsFile, $argument);
            if ($region === null) {
                return;
            }

            [$start, $end, , $after] = $region;
            $node = ExpressionParser::parse($phpcsFile, $start, $end);
            if ($node !== null && $node->kind !== ExpressionNode::LEVEL) {
                self::checkStringConversion($phpcsFile, $stackPtr, $start, $end);
            }

            $ptr = $after;
        } while ($tokens[$stackPtr]['code'] !== T_PRINT && ($tokens[$ptr]['code'] ?? null) === T_COMMA);
    }

    /**
     * Report a `(string)` cast or `->__toString()` call around a whole argument of `echo`, `print` or `<?=`, and fix it
     * by removing the conversion. The cast's whitespace goes with it, up to the next token, so a comment after it
     * stays.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $keyword The position of the keyword or tag.
     * @param int $start The position of the argument's first token.
     * @param int $end The position of its last token.
     */
    private static function checkStringConversion(File $phpcsFile, int $keyword, int $start, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        $from = null;
        $to = null;
        if ($tokens[$start]['code'] === T_STRING_CAST && $start < $end) {
            $from = $start;
            $to = (int) $phpcsFile->findNext(T_WHITESPACE, ($start + 1), null, true) - 1;
        } elseif (
            ($end - 4) >= $start && $tokens[$end]['code'] === T_CLOSE_PARENTHESIS
            && $tokens[($end - 1)]['code'] === T_OPEN_PARENTHESIS && $tokens[($end - 2)]['code'] === T_STRING
            && strtolower($tokens[($end - 2)]['content']) === '__tostring'
            && $tokens[($end - 3)]['code'] === T_OBJECT_OPERATOR
        ) {
            $from = $end - 3;
            $to = $end;
        }

        if ($from === null) {
            return;
        }

        $keywordName
            = $tokens[$keyword]['code'] === T_OPEN_TAG_WITH_ECHO ? '<?=' : strtolower($tokens[$keyword]['content']);
        $error = 'The string conversion isn\'t needed, as %s converts its arguments to strings';
        if (!$phpcsFile->addFixableError($error, $from, self::CODE_UNNEEDED_STRING_CONVERSION, [$keywordName])) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $from; $i <= $to; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
