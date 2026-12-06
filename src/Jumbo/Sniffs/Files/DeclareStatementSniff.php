<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the format of declare statements.
 *
 * PER Coding Style 3.1, section 3, says "Declare statements MUST NOT contain any spaces inside the parentheses", and
 * shows a block declare's braces and spacing. This sniff checks the spacing after `declare`, around each directive, its
 * equals sign and its value, and before the semicolon, that a directive is in lowercase, and a block declare's braces.
 *
 * It started as PSR12.Files.DeclareStatement, from PHP_CodeSniffer 4.0.4, which assumes a single directive with an
 * integer value. So that sniff rejects a declare statement with several directives, such as
 * `declare(ticks=1,strict_types=1);`, or with a string value, such as `declare(encoding='UTF-8');`, however it's
 * spaced, and its later checks then look in the wrong place. The differences from it:
 * - Each directive is checked in turn, with any value.
 * - A block declare in the alternative syntax, `declare(ticks=1):`, is skipped after its directives, where the PSR-12
 *   sniff reports its colon as a space before the semicolon.
 * - The fix for the space before a block declare's `{` removes whatever is between them, then adds one. The PSR-12
 *   sniff's never ends on `){`.
 * - It doesn't check that a block declare's closing brace is on a new line, as Jumbo.WhiteSpace.ScopeClosingBrace does.
 * - The closing brace's alignment is only checked when the brace is first on its line.
 */
class DeclareStatementSniff implements Sniff
{
    /**
     * The error code for a space, or anything else, between `declare` and its opening parenthesis.
     */
    public const string CODE_SPACE_FOUND_AFTER_DECLARE = 'SpaceFoundAfterDeclare';

    /**
     * The error code for a space before a directive, after the opening parenthesis or a comma.
     */
    public const string CODE_SPACE_FOUND_BEFORE_DIRECTIVE = 'SpaceFoundBeforeDirective';

    /**
     * The error code for a directive that isn't in lowercase.
     */
    public const string CODE_DIRECTIVE_NOT_LOWERCASE = 'DirectiveNotLowercase';

    /**
     * The error code for a space between a directive and its equals sign.
     */
    public const string CODE_SPACE_FOUND_AFTER_DIRECTIVE = 'SpaceFoundAfterDirective';

    /**
     * The error code for a space between an equals sign and the directive's value.
     */
    public const string CODE_SPACE_FOUND_BEFORE_DIRECTIVE_VALUE = 'SpaceFoundBeforeDirectiveValue';

    /**
     * The error code for a space after a directive's value, before a comma or the closing parenthesis.
     */
    public const string CODE_SPACE_FOUND_AFTER_DIRECTIVE_VALUE = 'SpaceFoundAfterDirectiveValue';

    /**
     * The error code for a space, or anything else, between the closing parenthesis and the semicolon.
     */
    public const string CODE_SPACE_FOUND_BEFORE_SEMICOLON = 'SpaceFoundBeforeSemicolon';

    /**
     * The error code for a closing tag on a later line than the declare statement it ends.
     */
    public const string CODE_CLOSE_TAG_ON_NEW_LINE = 'CloseTagOnNewLine';

    /**
     * The error code for a block declare's opening brace that doesn't follow the closing parenthesis and one space.
     */
    public const string CODE_EXTRA_SPACE_FOUND_AFTER_BRACKET = 'ExtraSpaceFoundAfterBracket';

    /**
     * The error code for a block declare's closing brace that isn't aligned with `declare`.
     */
    public const string CODE_CLOSE_BRACKET_NOT_ALIGNED = 'CloseBracketNotAligned';

    /**
     * The error code for code on the line of a block declare's opening brace, after it.
     */
    public const string CODE_CODE_FOUND_AFTER_CURLY_BRACKET = 'CodeFoundAfterCurlyBracket';

    /**
     * Returns the tokens this sniff wants to listen for.
     *
     * @return array<int|string> The tokens.
     */
    public function register(): array
    {
        return [T_DECLARE];
    }

    /**
     * Processes this sniff, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `declare` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = self::checkSpaceAfterDeclare($phpcsFile, $stackPtr);
        $closer = $opener === null ? null : ($tokens[$opener]['parenthesis_closer'] ?? null);
        if ($opener === null || !is_int($closer)) {
            // Live coding, or a parse error.
            return;
        }

        // Each directive in turn, separated by commas, with any value.
        $before = $opener;
        while ($before < $closer) {
            $after = $phpcsFile->findNext(T_COMMA, ($before + 1), $closer);
            if ($after === false) {
                $after = $closer;
            }

            self::checkDirective($phpcsFile, $before, $after);
            $before = $after;
        }

        $brace = self::checkEnd($phpcsFile, $closer);
        if ($brace !== null) {
            self::checkBraces($phpcsFile, $stackPtr, $brace);
        }
    }

    /**
     * Report a space, or anything else, between `declare` and its opening parenthesis, and fix a space.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `declare` keyword.
     * @return ?int The position of the opening parenthesis, or null if there isn't one.
     */
    private static function checkSpaceAfterDeclare(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), null, true);
        if ($next === false) {
            return null;
        }

        if ($next === $stackPtr + 1 && $tokens[$next]['code'] === T_OPEN_PARENTHESIS) {
            return $next;
        }

        $error = 'Expected no space between declare keyword and opening parenthesis in a declare statement';
        if ($tokens[$next]['code'] !== T_OPEN_PARENTHESIS) {
            // A comment between them, which is left to a person.
            $phpcsFile->addError($error, $next, self::CODE_SPACE_FOUND_AFTER_DECLARE);
            $opener = $phpcsFile->findNext(T_OPEN_PARENTHESIS, ($next + 1));

            return $opener === false ? null : $opener;
        }

        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_SPACE_FOUND_AFTER_DECLARE)) {
            $phpcsFile->fixer->replaceToken(($stackPtr + 1), '');
        }

        return $next;
    }

    /**
     * Check one directive: the spacing around it, its equals sign and its value, and that it's in lowercase.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $before The position of the opening parenthesis or comma before the directive.
     * @param int $after The position of the comma or closing parenthesis after it.
     */
    private static function checkDirective(File $phpcsFile, int $before, int $after): void
    {
        $tokens = $phpcsFile->getTokens();
        $directive = $phpcsFile->findNext(T_WHITESPACE, ($before + 1), $after, true);
        $equals = $directive === false ? false : $phpcsFile->findNext(T_WHITESPACE, ($directive + 1), $after, true);
        $value = $equals === false ? false : $phpcsFile->findNext(T_WHITESPACE, ($equals + 1), $after, true);
        if (
            $directive === false || $equals === false || $value === false || $tokens[$directive]['code'] !== T_STRING
            || $tokens[$equals]['code'] !== T_EQUAL
        ) {
            // Live coding, or a parse error.
            return;
        }

        $opener = $tokens[$before]['code'] === T_COMMA ? 'comma' : 'opening parenthesis';
        self::checkNoSpace(
            $phpcsFile,
            $before,
            $directive,
            "Expected no space between {$opener} and directive in a declare statement",
            self::CODE_SPACE_FOUND_BEFORE_DIRECTIVE,
        );

        $name = $tokens[$directive]['content'];
        if ($name !== strtolower($name)) {
            $error = 'The directive of a declare statement must be in lowercase';
            if ($phpcsFile->addFixableError($error, $directive, self::CODE_DIRECTIVE_NOT_LOWERCASE)) {
                $phpcsFile->fixer->replaceToken($directive, strtolower($name));
            }
        }

        self::checkNoSpace(
            $phpcsFile,
            $directive,
            $equals,
            'Expected no space between directive and the equals sign in a declare statement',
            self::CODE_SPACE_FOUND_AFTER_DIRECTIVE,
        );
        self::checkNoSpace(
            $phpcsFile,
            $equals,
            $value,
            'Expected no space between equal sign and the directive value in a declare statement',
            self::CODE_SPACE_FOUND_BEFORE_DIRECTIVE_VALUE,
        );

        $closer = $tokens[$after]['code'] === T_COMMA ? 'comma' : 'closing parenthesis';
        self::checkNoSpace(
            $phpcsFile,
            $value,
            $after,
            "Expected no space between the directive value and {$closer} in a declare statement",
            self::CODE_SPACE_FOUND_AFTER_DIRECTIVE_VALUE,
        );
    }

    /**
     * Report anything between two tokens, and fix it by removing it, if it's only white space.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $from The position of the token before the gap.
     * @param int $to The position of the token after the gap.
     * @param string $error The error message.
     * @param string $code The error code.
     */
    private static function checkNoSpace(File $phpcsFile, int $from, int $to, string $error, string $code): void
    {
        if ($from + 1 === $to) {
            return;
        }

        if ($phpcsFile->findNext(T_WHITESPACE, ($from + 1), $to, true) !== false) {
            // A comment in the gap, which is left to a person.
            $phpcsFile->addError($error, $to, $code);

            return;
        }

        if ($phpcsFile->addFixableError($error, $to, $code)) {
            $phpcsFile->fixer->beginChangeset();
            for ($i = $from + 1; $i < $to; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check what follows the closing parenthesis: a semicolon with no space before it, a closing tag on the same line,
     * or a block declare's opening brace.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the closing parenthesis.
     * @return ?int The position of a block declare's opening brace, or null if the statement isn't one.
     */
    private static function checkEnd(File $phpcsFile, int $closer): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(T_WHITESPACE, ($closer + 1), null, true);
        if ($next === false || $tokens[$next]['code'] === T_COLON) {
            // A block declare in the alternative syntax has no semicolon or brace to check.
            return null;
        }

        if ($tokens[$next]['code'] === T_OPEN_CURLY_BRACKET) {
            return $next;
        }

        $error = 'Expected no space between the closing parenthesis and the semicolon in a declare statement';
        if ($tokens[$next]['code'] === T_SEMICOLON) {
            $hasSpace = $next !== $closer + 1;
            if ($hasSpace && $phpcsFile->addFixableError($error, $closer, self::CODE_SPACE_FOUND_BEFORE_SEMICOLON)) {
                $phpcsFile->fixer->replaceToken(($closer + 1), '');
            }

            return null;
        }

        if ($tokens[$next]['code'] === T_CLOSE_TAG) {
            if ($tokens[$closer]['line'] !== $tokens[$next]['line']) {
                $tagError = 'The close tag must be on the same line as the declare statement';
                if ($phpcsFile->addFixableError($tagError, $closer, self::CODE_CLOSE_TAG_ON_NEW_LINE)) {
                    $phpcsFile->fixer->replaceToken(($closer + 1), ' ');
                }
            }

            return null;
        }

        // A comment before the semicolon or the brace, which is left to a person.
        $phpcsFile->addError($error, $closer, self::CODE_SPACE_FOUND_BEFORE_SEMICOLON);
        $after = $phpcsFile->findNext([T_WHITESPACE, T_COMMENT], ($next + 1), null, true);

        return $after !== false && $tokens[$after]['code'] === T_OPEN_CURLY_BRACKET ? $after : null;
    }

    /**
     * Check a block declare's braces: one space before the opening brace, nothing after it on its line, and the closing
     * brace aligned with `declare`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `declare` keyword.
     * @param int $brace The position of the opening brace.
     */
    private static function checkBraces(File $phpcsFile, int $stackPtr, int $brace): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($brace - 1), null, true);
        $error = 'Expected one space between closing parenthesis and opening curly bracket in a declare statement';
        if ($previous === false || $tokens[$previous]['code'] !== T_CLOSE_PARENTHESIS) {
            $phpcsFile->addError($error, $brace, self::CODE_EXTRA_SPACE_FOUND_AFTER_BRACKET);
        } elseif ($phpcsFile->getTokensAsString(($previous + 1), ($brace - $previous - 1)) !== ' ') {
            if ($phpcsFile->addFixableError($error, $brace, self::CODE_EXTRA_SPACE_FOUND_AFTER_BRACKET)) {
                // Whatever is between them goes, then one space is added, so `){` is fixed too.
                $phpcsFile->fixer->beginChangeset();
                for ($i = $previous + 1; $i < $brace; $i++) {
                    $phpcsFile->fixer->replaceToken($i, '');
                }

                $phpcsFile->fixer->addContentBefore($brace, ' ');
                $phpcsFile->fixer->endChangeset();
            }
        }

        // Only a closing brace that's first on its line is checked, as the fix replaces the token before the brace,
        // taking it for the line's indent. In `declare(ticks=1) {echo 1;}`, that token is code.
        // Jumbo.WhiteSpace.ScopeClosingBrace moves such a brace to its own line first.
        $closeBrace = $tokens[$brace]['bracket_closer'] ?? null;
        if (!is_int($closeBrace)) {
            return;
        }

        $beforeBrace = $phpcsFile->findPrevious(T_WHITESPACE, ($closeBrace - 1), null, true);
        $isFirstOnLine = $beforeBrace !== false && $tokens[$beforeBrace]['line'] !== $tokens[$closeBrace]['line'];
        if ($isFirstOnLine && $tokens[$stackPtr]['column'] !== $tokens[$closeBrace]['column']) {
            $alignError = 'The closing curly bracket of a declare statements must be aligned with the declare keyword';
            if ($phpcsFile->addFixableError($alignError, $closeBrace, self::CODE_CLOSE_BRACKET_NOT_ALIGNED)) {
                $indent = str_repeat(' ', ($tokens[$stackPtr]['column'] - 1));
                if ($tokens[$closeBrace]['column'] === 1) {
                    $phpcsFile->fixer->addContentBefore($closeBrace, $indent);
                } else {
                    $phpcsFile->fixer->replaceToken(($closeBrace - 1), $indent);
                }
            }
        }

        // The opening brace is the last code on its line.
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($brace + 1), null, true);
        if ($next === false || $tokens[$brace]['line'] !== $tokens[$next]['line']) {
            return;
        }

        $codeError = 'The open curly bracket of a declare statement must be the last code on the line';
        if ($phpcsFile->addFixableError($codeError, $next, self::CODE_CODE_FOUND_AFTER_CURLY_BRACKET)) {
            $phpcsFile->fixer->beginChangeset();
            for ($i = $next - 1; $i > $brace && $tokens[$i]['code'] === T_WHITESPACE; $i--) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            $phpcsFile->fixer->addNewlineBefore($next);
            $phpcsFile->fixer->endChangeset();
        }
    }
}
