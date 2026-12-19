<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\ScopeHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Helpers\VariableHelper;
use SlevomatCodingStandard\Sniffs\Exceptions\RequireNonCapturingCatchSniff as SlevomatSniff;

/**
 * Requires a `catch` without a variable where the variable isn't used, skipping one whose variable may be read in a way
 * the parent can't see.
 *
 * The parent only looks for the variable's name, in the `catch`, a `finally`, and the code after the `try`. So it
 * dropped `$e` from a `catch` whose body includes a template that reads `$e`. This sniff skips a `catch` whose function
 * or file has, in the same scope:
 * - An `include` or `require`, as the included file can read any variable.
 * - A call to `compact()`, `get_defined_vars()`, or `extract()`, which read or write variables by name.
 * - A variable variable, as in `$$name` or `${'e'}`.
 *
 * And one inside a loop that reads the variable anywhere, as before the `try` it may be reading the value the `catch`
 * set on the pass before.
 */
class RequireNonCapturingCatchSniff extends SlevomatSniff
{
    /**
     * Functions that read or write variables by name.
     *
     * @var list<string>
     */
    private const array BY_NAME_FUNCTIONS = ['compact', 'get_defined_vars', 'extract'];

    /**
     * Tokens that include another file.
     *
     * @var list<int|string>
     */
    private const array INCLUDE_TOKENS = [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE];

    /**
     * Loop keywords.
     *
     * @var list<int|string>
     */
    private const array LOOP_TOKENS = [T_FOR, T_FOREACH, T_WHILE, T_DO];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $catchPointer The position of the `catch` keyword.
     */
    public function process(File $phpcsFile, int $catchPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$catchPointer]['parenthesis_opener'] ?? null;
        $closer = $tokens[$catchPointer]['parenthesis_closer'] ?? null;
        $variable = is_int($opener) && is_int($closer)
            ? SlevomatTokenHelper::findNext($phpcsFile, T_VARIABLE, $opener, $closer)
            : null;
        $isSkipped = $variable !== null
            && (self::hasIndirectAccess($phpcsFile, $catchPointer)
                || self::isReadInLoop($phpcsFile, $catchPointer, $tokens[$variable]['content']));
        if (!$isSkipped) {
            parent::process($phpcsFile, $catchPointer);
        }
    }

    /**
     * Check whether the function or file around a `catch` has, in the same scope, an `include`, a call that reads or
     * writes variables by name, or a variable variable.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $catchPointer The position of the `catch` keyword.
     * @return bool True if it has.
     */
    private static function hasIndirectAccess(File $phpcsFile, int $catchPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        [$start, $end] = self::findScope($phpcsFile, $catchPointer);
        for ($i = $start + 1; $i < $end; $i++) {
            $code = $tokens[$i]['code'];
            $isByNameCall = in_array($code, [T_STRING, T_NAME_FULLY_QUALIFIED], true)
                && in_array(strtolower(ltrim($tokens[$i]['content'], '\\')), self::BY_NAME_FUNCTIONS, true)
                && self::isFunctionCall($phpcsFile, $i);
            $isIndirect = in_array($code, self::INCLUDE_TOKENS, true) || $code === T_DOLLAR || $isByNameCall;
            if ($isIndirect && ScopeHelper::isInSameScope($phpcsFile, $catchPointer, $i)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a loop around a `catch`, in the same function, reads the `catch`'s variable anywhere.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $catchPointer The position of the `catch` keyword.
     * @param string $name The variable's name, with its `$`.
     * @return bool True if one does.
     */
    private static function isReadInLoop(File $phpcsFile, int $catchPointer, string $name): bool
    {
        $tokens = $phpcsFile->getTokens();
        [$scopeStart] = self::findScope($phpcsFile, $catchPointer);
        foreach ($tokens[$catchPointer]['conditions'] as $loop => $code) {
            if ($loop <= $scopeStart || !in_array($code, self::LOOP_TOKENS, true)) {
                continue;
            }

            // A do-while loop's condition comes after its body.
            $end = (int) $tokens[$loop]['scope_closer'];
            $end = $code === T_DO ? (int) SlevomatTokenHelper::findNext($phpcsFile, T_SEMICOLON, $end) : $end;
            for ($i = $loop; $i < $end; $i++) {
                $isRead = ($tokens[$i]['code'] === T_VARIABLE && $tokens[$i]['content'] === $name
                    && !self::isCatchVariable($phpcsFile, $i))
                    || (in_array($tokens[$i]['code'], [T_DOUBLE_QUOTED_STRING, T_HEREDOC], true)
                        && VariableHelper::isUsedInScopeInString($phpcsFile, $name, $i));
                if ($isRead && ScopeHelper::isInSameScope($phpcsFile, $catchPointer, $i)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Find the function or closure around a token, or the whole file if there's none.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return array{int, int} The positions of the scope's opener and closer, or -1 and the file's length.
     */
    private static function findScope(File $phpcsFile, int $stackPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        foreach (array_reverse($tokens[$stackPtr]['conditions'], true) as $condition => $code) {
            if (in_array($code, SlevomatTokenHelper::FUNCTION_TOKEN_CODES, true)) {
                return [(int) $tokens[$condition]['scope_opener'], (int) $tokens[$condition]['scope_closer']];
            }
        }

        return [-1, $phpcsFile->numTokens];
    }

    /**
     * Check whether a name is called as a function, not as a method, or declared.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the name.
     * @return bool True if it is.
     */
    private static function isFunctionCall(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = SlevomatTokenHelper::findNextEffective($phpcsFile, $stackPtr + 1);
        $before = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $stackPtr - 1);
        $notCalls = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW];

        return $next !== null && $tokens[$next]['code'] === T_OPEN_PARENTHESIS
            && ($before === null || !in_array($tokens[$before]['code'], $notCalls, true));
    }

    /**
     * Check whether a variable is the one a `catch` declares, which sets it rather than reading it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it is.
     */
    private static function isCatchVariable(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = array_key_last($tokens[$stackPtr]['nested_parenthesis'] ?? []);
        $owner = $opener === null ? null : ($tokens[$opener]['parenthesis_owner'] ?? null);

        return is_int($owner) && $tokens[$owner]['code'] === T_CATCH;
    }
}
