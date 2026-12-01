<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Functions;

use PERCS31\Helpers\LayoutHelper;
use PERCS31\Helpers\PropertyHookHelper;
use PERCS31\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR2\Sniffs\Methods\FunctionCallSignatureSniff as Psr2Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the spacing and layout of a function call's argument list, including `clone()`'s, but not a `set` hook's
 * parameter list.
 *
 * PER Coding Style 3.1, section 4.7, sets the rules for a call: no space before or just inside the parentheses, and
 * when split, the first argument on the next line and one per line. This extends PSR2.Methods.FunctionCallSignature,
 * and changes seven things:
 * - It checks `clone()`, which section 4.7 calls a function, but the parent doesn't register. Parentheses that may
 *   only group the object, as in `clone ($a)->b`, are skipped. A space before the parentheses, as in `clone ($a)`, is
 *   reported as SpaceBeforeOpenBracket, as for any other call.
 * - It doesn't fix a space before a call's parentheses that has a comment in it, which the parent's fix deletes. It's
 *   reported with no fix, and the call gets no other check from the parent until the comment is moved.
 * - It skips a `set` hook's parameter list, as in `set (string $value)`, which PHP_CodeSniffer reads as a call to
 *   `set()`. It's part of the hook's declaration, not a call, so PERCS31.Classes.PropertyHooks checks it.
 * - It skips a first-class callable split over lines, as in `foo(` then `...` then `)`, which
 *   Universal.WhiteSpace.FirstClassCallableSpacing reports, as section 4.8 says the `...` MUST NOT have whitespace
 *   before or after it. The parent reads the `...` as an argument on a line of its own, and its fixes fight that
 *   sniff's when a comment comes before the `...`. On one line, the parent reports `foo( ... )` too, and the two
 *   fixes agree.
 * - It skips `require`, `include` and their `_once` forms, which the parent registers as function names. They're
 *   language constructs, and parentheses after one only group its expression, as in
 *   `include ($a ? 'x' : 'y') . '.php';`. PER has no rule for them.
 * - It reads a call as split when an argument starts on a later line than the one before it ends, as in a closure
 *   argument, then `$b` on the line after its closing brace. Section 4.7 says "A single argument being split across
 *   multiple lines ... does not constitute splitting the argument list itself", but the next argument on a new line
 *   does. The parent reads an argument's end with findEndOfStatement(), which stops at a closure's or a `match`'s
 *   closing brace, not at the comma after it, so it read such a call as one line.
 * - Its fix for an argument's indent leaves a heredoc's or nowdoc's closing marker alone. The parent's fix moves the
 *   marker with the `<<<` line, but not the body, and a body indented less than its marker is a parse error.
 *   PERCS31.Strings.HeredocLayout moves the body and the marker together.
 *
 * The parent also reports any blank line in a multi-line argument list (EmptyLine). Section 2.3 allows blank lines
 * "except where explicitly forbidden", and nothing forbids one between two arguments. So the PERCS31 ruleset excludes
 * EmptyLine, and this sniff reports only a blank line straight after the opening parenthesis (BlankLine), as the first
 * argument goes on the next line. One straight before the closing parenthesis has its own code,
 * BlankLineBeforeCloseBracket, which the PERCS31 ruleset excludes, as section 4.7 has no rule for it.
 *
 * It's named Layout, not Signature like its parent, as a function's signature is its declaration, not a call.
 */
class FunctionCallLayoutSniff extends Psr2Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_BLANK_LINE = 'BlankLine';
    public const string CODE_BLANK_LINE_BEFORE_CLOSE_BRACKET = 'BlankLineBeforeCloseBracket';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_CLONE];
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

        // `require` and `include` are language constructs, so parentheses after one only group its expression.
        if (isset(Tokens::INCLUDE_TOKENS[$tokens[$stackPtr]['code']])) {
            return;
        }

        if ($tokens[$stackPtr]['code'] === T_CLONE) {
            $parentheses = TokenHelper::findCloneArguments($phpcsFile, $stackPtr);
            if ($parentheses === null) {
                return;
            }
        } else {
            $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($stackPtr + 1), null, true);
            if ($opener !== false && PropertyHookHelper::isHookParameterList($phpcsFile, $opener)) {
                return;
            }

            if ($opener !== false && self::isSplitCallable($phpcsFile, $opener)) {
                return;
            }
        }

        $opener = $tokens[$stackPtr]['code'] === T_CLONE ? $parentheses[0] : $opener;
        if ($opener !== false && self::reportCommentBeforeParenthesis($phpcsFile, $stackPtr, $opener)) {
            return;
        }

        parent::process($phpcsFile, $stackPtr);

        if ($opener !== false) {
            self::checkBlankLines($phpcsFile, $stackPtr, $opener);
        }
    }

    /**
     * Check whether a function call's argument list is split over lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param int $openBracket The position of the opening parenthesis.
     * @param array<int, array<string, mixed>> $tokens The file's tokens.
     * @return bool True if it is.
     */
    public function isMultiLineCall(File $phpcsFile, int $stackPtr, int $openBracket, array $tokens): bool
    {
        if (parent::isMultiLineCall($phpcsFile, $stackPtr, $openBracket, $tokens)) {
            return true;
        }

        // The parent stops at a closure's or a match's closing brace, so it misses an argument on a new line after one.
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$openBracket]['parenthesis_closer'] ?? null;
        $previous = null;
        $afterComma = false;
        for ($i = ($openBracket + 1); is_int($closer) && $i < $closer; $i++) {
            if (isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']])) {
                continue;
            }

            if ($afterComma && $previous !== null && $tokens[$i]['line'] !== $tokens[$previous]['line']) {
                return true;
            }

            $afterComma = $tokens[$i]['code'] === T_COMMA;
            if (!$afterComma) {
                // Skip what's nested, such as a closure's parameters and body, or an array.
                $nestedCloser = $tokens[$i]['parenthesis_closer'] ?? $tokens[$i]['bracket_closer']
                    ?? $tokens[$i]['attribute_closer'] ?? $i;
                $i = max($i, $nestedCloser);
                $previous = $i;
            }
        }

        return false;
    }

    /**
     * Processes a function call whose argument list is split over lines.
     *
     * The parent's fix for a line's indent treats the token after it as the start of a code block, if it opens a
     * scope, and moves the block's lines too. A heredoc's or nowdoc's `<<<` opens a scope, but only its closing marker
     * is moved, as each body line is a single token. So the parent is given a copy of the tokens in which a `<<<`
     * opens no scope.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param int $openBracket The position of the opening parenthesis.
     * @param array<int, array<string, mixed>> $tokens The file's tokens.
     */
    public function processMultiLineCall(File $phpcsFile, int $stackPtr, int $openBracket, array $tokens): void
    {
        $closer = $tokens[$openBracket]['parenthesis_closer'] ?? null;
        if (is_int($closer)) {
            for ($i = ($openBracket + 1); $i < $closer; $i++) {
                if ($tokens[$i]['code'] === T_START_HEREDOC || $tokens[$i]['code'] === T_START_NOWDOC) {
                    unset($tokens[$i]['scope_opener']);
                }
            }
        }

        parent::processMultiLineCall($phpcsFile, $stackPtr, $openBracket, $tokens);
    }

    /**
     * Report each blank line straight after an argument list's opening parenthesis, as BlankLine, and each one
     * straight before its closing parenthesis, as BlankLineBeforeCloseBracket. A blank line between two arguments is
     * allowed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param int $opener The position of the token after the function's name, which may be the opening parenthesis.
     */
    private static function checkBlankLines(File $phpcsFile, int $stackPtr, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
        if ($tokens[$opener]['code'] !== T_OPEN_PARENTHESIS || !is_int($closer)) {
            return;
        }

        // A function's name in its declaration isn't a call, as the parent has it.
        $previous = $phpcsFile->findPrevious([...Tokens::EMPTY_TOKENS, T_BITWISE_AND], ($stackPtr - 1), null, true);
        if ($previous !== false && $tokens[$previous]['code'] === T_FUNCTION) {
            return;
        }

        // Section 4.7 only puts the first argument on the line after the opening parenthesis, so a blank line before
        // the closing one has its own code, which the PERCS31 ruleset excludes.
        $last = $phpcsFile->findPrevious(T_WHITESPACE, ($closer - 1), $opener, true);
        foreach (LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer) as $blankLine) {
            $isAtEnd = $last !== false && $last !== $opener && $blankLine > $last;
            $error = $isAtEnd
                ? 'Blank line not allowed straight before the closing parenthesis of a function call'
                : 'Blank line not allowed straight after the opening parenthesis of a function call';
            $code = $isAtEnd ? self::CODE_BLANK_LINE_BEFORE_CLOSE_BRACKET : self::CODE_BLANK_LINE;
            if ($phpcsFile->addFixableError($error, $blankLine, $code)) {
                $phpcsFile->fixer->replaceToken($blankLine, '');
            }
        }
    }

    /**
     * Report a comment between a function's name and its opening parenthesis, as in `foo` then a block comment then
     * `($a)`, with no fix. The parent's fix for the space there removes everything before the parenthesis, comment and
     * all.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param int $opener The position of the token after the name, which may be the opening parenthesis.
     * @return bool True if it was reported, so the parent, which would report it again with its fix, isn't run.
     */
    private static function reportCommentBeforeParenthesis(File $phpcsFile, int $stackPtr, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (
            $tokens[$stackPtr]['code'] === T_ANON_CLASS || $tokens[$opener]['code'] !== T_OPEN_PARENTHESIS
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($stackPtr + 1), $opener) === false
        ) {
            return false;
        }

        // The name of a function's declaration isn't a call.
        $previous = $phpcsFile->findPrevious([...Tokens::EMPTY_TOKENS, T_BITWISE_AND], ($stackPtr - 1), null, true);
        if ($previous !== false && $tokens[$previous]['code'] === T_FUNCTION) {
            return false;
        }

        $error = 'Space before opening parenthesis of function call prohibited';
        $phpcsFile->addError($error, $stackPtr, 'SpaceBeforeOpenBracket');

        return true;
    }

    /**
     * Check whether parentheses hold a first-class callable that isn't on one line, as in `foo(` then `...` then `)`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the token after the function's name.
     * @return bool True if it is, so the parent's checks for a split argument list are skipped.
     */
    private static function isSplitCallable(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;

        return is_int($closer) && $tokens[$opener]['line'] !== $tokens[$closer]['line']
            && TokenHelper::findCallableEllipsis($phpcsFile, $opener) !== null;
    }
}
