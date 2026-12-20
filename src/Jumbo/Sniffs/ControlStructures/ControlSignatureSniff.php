<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\FixerHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the spacing around a control structure's keyword and braces, as PER Coding Style 3.1, section 5, requires:
 * - SpaceAfterKeyword: one space after the keyword, and nothing but that before the `{` of one with no parentheses.
 *
 * - SpaceAfterCloseParenthesis: one space, and nothing else, between the `)` and the `{`.
 * - NewlineAfterOpenBrace: the body on the line after the `{`. A comment may follow the `{` on its line.
 * - SpaceAfterCloseBrace: one space between a `}` and the `else`, `elseif`, `catch`, `finally`, or `while` after it.
 * - SpaceBeforeSemicolon: no space before the `;` of a `do`-`while`.
 *
 * Section 5 says nothing about an empty body, which has nothing to put on the next line, so `catch (Exception $e) {}`
 * is allowed, as `{}` is for an empty class, function, or closure (4, 4.4, 7). With its strict property on, as in the
 * Jumbo standard, Jumbo.Formatting.EmptyBody reports one that isn't `{}`.
 *
 * This replaces Squiz.ControlStructures.ControlSignature, and has its codes. That sniff reports `{}`, doesn't see a `{`
 * on the line after `else // Why.`, as it only reads the one token after the keyword, and stops the file being checked
 * with an error on a `while` with no braces straight after a block on its own.
 */
class ControlSignatureSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SPACE_AFTER_KEYWORD = 'SpaceAfterKeyword';
    public const string CODE_SPACE_AFTER_CLOSE_PARENTHESIS = 'SpaceAfterCloseParenthesis';
    public const string CODE_NEWLINE_AFTER_OPEN_BRACE = 'NewlineAfterOpenBrace';
    public const string CODE_SPACE_AFTER_CLOSE_BRACE = 'SpaceAfterCloseBrace';
    public const string CODE_SPACE_BEFORE_SEMICOLON = 'SpaceBeforeSemicolon';

    /**
     * The number of spaces before the colon of the alternative syntax, as in `if ($a):`, where a ruleset allows it.
     */
    public int $requiredSpacesBeforeColon = 0;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return EmptyBodyHelper::CONTROL_STRUCTURE_TOKENS;
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        $opener = is_int($opener) ? $opener : null;
        $closer = is_int($closer) ? $closer : null;

        $this->checkAfterKeyword($phpcsFile, $stackPtr, $closer === null ? $opener : null);
        if ($opener !== null) {
            if ($closer !== null) {
                $error = 'Expected %s after closing parenthesis; found %s';
                $this->checkBeforeBody($phpcsFile, $closer, $opener, $error, self::CODE_SPACE_AFTER_CLOSE_PARENTHESIS);
            }

            self::checkBodyLine($phpcsFile, $stackPtr, $opener);
        } elseif ($closer !== null && $tokens[$stackPtr]['code'] === T_WHILE) {
            self::checkSemicolon($phpcsFile, $closer);
        }

        self::checkAfterCloseBrace($phpcsFile, $stackPtr);
    }

    /**
     * Check for one space after the keyword, and nothing else before the body of a structure with no parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @param ?int $opener The position of the body's `{` or `:`, or null if the structure has parentheses or no
     *     braces.
     */
    private function checkAfterKeyword(File $phpcsFile, int $stackPtr, ?int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $keyword = strtoupper($tokens[$stackPtr]['content']);
        $error = "Expected %s after {$keyword} keyword; %s found";
        if ($opener !== null) {
            $this->checkBeforeBody($phpcsFile, $stackPtr, $opener, $error, self::CODE_SPACE_AFTER_KEYWORD);

            return;
        }

        $next = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        if ($next === false) {
            return;
        }

        $content = $phpcsFile->getTokensAsString($stackPtr + 1, $next - $stackPtr - 1);
        if ($content === ' ') {
            return;
        }

        $data = ['1 space', self::describe($phpcsFile, $content)];
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_SPACE_AFTER_KEYWORD, $data)) {
            FixerHelper::replaceBetween($phpcsFile, $stackPtr, $next, ' ');
        }
    }

    /**
     * Check for one space, and nothing else, between the keyword or the `)` and the body's `{`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $before The position of the keyword or the `)`.
     * @param int $opener The position of the body's `{` or `:`.
     * @param string $error The message.
     * @param string $code The error's code.
     */
    private function checkBeforeBody(File $phpcsFile, int $before, int $opener, string $error, string $code): void
    {
        $tokens = $phpcsFile->getTokens();
        // A ruleset sets the property as a string.
        $spaces = $tokens[$opener]['code'] === T_COLON ? (int) $this->requiredSpacesBeforeColon : 1;
        $expected = str_repeat(' ', $spaces);
        $content = $phpcsFile->getTokensAsString($before + 1, $opener - $before - 1);
        if ($content === $expected) {
            return;
        }

        $data = [$spaces === 1 ? '1 space' : "{$spaces} spaces", self::describe($phpcsFile, $content)];
        if (!$phpcsFile->addFixableError($error, $before, $code, $data)) {
            return;
        }

        if (trim($content) === '') {
            FixerHelper::replaceBetween($phpcsFile, $before, $opener, $expected);

            return;
        }

        // Move the brace before the comment, without the space or line break that was on one side of it.
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContent($before, "{$expected}{$tokens[$opener]['content']}");
        $phpcsFile->fixer->replaceToken($opener, '');
        $last = (int) $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);
        $next = $phpcsFile->findNext(T_WHITESPACE, $opener + 1, null, true);
        $isBodyOnNextLine = $next !== false && $tokens[$next]['line'] !== $tokens[$opener]['line'];
        if ($isBodyOnNextLine && $tokens[$opener]['line'] === $tokens[$last]['line']) {
            FixerHelper::blankBetween($phpcsFile, $last, $opener);
        } elseif ($isBodyOnNextLine) {
            for ($i = $last + 1; $i < $next; $i++) {
                if ($tokens[$i]['line'] === $tokens[$opener]['line']) {
                    $phpcsFile->fixer->replaceToken($i, '');
                }
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check that the body starts on the line after its opening brace. An empty one isn't checked.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     * @param int $opener The position of the body's `{` or `:`.
     */
    private static function checkBodyLine(File $phpcsFile, int $stackPtr, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET && EmptyBodyHelper::isEmpty($phpcsFile, $stackPtr)) {
            return;
        }

        // The first code after the brace, or a comment on a later line. A comment on the brace's line is skipped.
        for ($next = $opener + 1; $next < $phpcsFile->numTokens; $next++) {
            $code = $tokens[$next]['code'];
            if ($code === T_WHITESPACE || ($code === T_INLINE_HTML && trim($tokens[$next]['content']) === '')) {
                continue;
            }

            $isOnBraceLine = $tokens[$next]['line'] === $tokens[$opener]['line'];
            if ($isOnBraceLine && (isset(Tokens::EMPTY_TOKENS[$code]) || $code === T_CLOSE_TAG)) {
                continue;
            }

            break;
        }

        if ($next === $phpcsFile->numTokens || $tokens[$next]['line'] !== $tokens[$opener]['line']) {
            return;
        }

        $error = 'Newline required after opening brace';
        if (!$phpcsFile->addFixableError($error, $opener, self::CODE_NEWLINE_AFTER_OPEN_BRACE)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $opener + 1; $i < $next; $i++) {
            if (trim($tokens[$i]['content']) !== '') {
                break;
            }

            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->addContent($opener, $phpcsFile->eolChar);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check that there's no space before the `;` of a `do`-`while`, or a `while` with no body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the condition's `)`.
     */
    private static function checkSemicolon(File $phpcsFile, int $closer): void
    {
        $next = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, null, true);
        if ($next === false || $next === $closer + 1 || $phpcsFile->getTokens()[$next]['code'] !== T_SEMICOLON) {
            return;
        }

        $error = 'Expected 0 spaces before semicolon; %s found';
        $data = [self::describe($phpcsFile, $phpcsFile->getTokensAsString($closer + 1, $next - $closer - 1))];
        if ($phpcsFile->addFixableError($error, $closer, self::CODE_SPACE_BEFORE_SEMICOLON, $data)) {
            FixerHelper::replaceBetween($phpcsFile, $closer, $next, '');
        }
    }

    /**
     * Check for one space between a `}` and the keyword that carries on its structure.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     */
    private static function checkAfterCloseBrace(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($closer === false || $tokens[$closer]['code'] !== T_CLOSE_CURLY_BRACKET) {
            return;
        }

        // A block on its own has no keyword. The `while` after one, or after another structure's body, starts a loop.
        $condition = $tokens[$closer]['scope_condition'] ?? null;
        $isCarriedOn = $tokens[$stackPtr]['code'] === T_WHILE
            ? is_int($condition) && $tokens[$condition]['code'] === T_DO
            : in_array($tokens[$stackPtr]['code'], [T_ELSE, T_ELSEIF, T_CATCH, T_FINALLY], true);
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        if (!$isCarriedOn || (is_int($opener) && $tokens[$opener]['code'] === T_COLON)) {
            return;
        }

        $content = $phpcsFile->getTokensAsString($closer + 1, $stackPtr - $closer - 1);
        $hasComment = trim($content) !== '';
        $isOnOneLine = $tokens[$closer]['line'] === $tokens[$stackPtr]['line'];
        if ($content === ' ' || ($hasComment && $isOnOneLine && preg_match('/^ \S/', $content) === 1)) {
            return;
        }

        $error = 'Expected 1 space after closing brace; %s found';
        $space = $hasComment && $isOnOneLine ? (string) preg_replace('/\S.*$/s', '', $content) : $content;
        $data = [$hasComment && !$isOnOneLine ? 'newline' : self::describe($phpcsFile, $space)];
        $code = self::CODE_SPACE_AFTER_CLOSE_BRACE;
        if (FixerHelper::addFixableErrorIf($phpcsFile, !$hasComment, $error, $closer, $code, $data)) {
            FixerHelper::replaceBetween($phpcsFile, $closer, $stackPtr, ' ');
        }
    }

    /**
     * Describe what was found in place of a space, for a message.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $content The code that was found.
     * @return string The number of spaces, `newline`, or the code itself in quotes if it has a comment.
     */
    private static function describe(File $phpcsFile, string $content): string
    {
        if (trim($content) !== '') {
            return '"' . str_replace($phpcsFile->eolChar, '\n', $content) . '"';
        }

        return str_contains($content, $phpcsFile->eolChar) ? 'newline' : (string) strlen($content);
    }
}
