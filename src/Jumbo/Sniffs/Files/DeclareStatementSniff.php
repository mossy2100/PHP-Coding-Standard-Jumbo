<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use Jumbo\Helpers\FileHeaderHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks the format of declare statements, and that a file declares strict types once at most.
 *
 * PER Coding Style 3.1, section 3, says "Declare statements MUST NOT contain any spaces inside the parentheses", and
 * shows a block declare's braces and spacing. This sniff checks the spacing after `declare`, around each directive, its
 * equals sign and its value, and before the semicolon, that a directive is in lowercase, and a block declare's braces.
 *
 * It's a fork of PSR12.Files.DeclareStatement, from PHP_CodeSniffer 4.0.4, not a subclass, as that sniff's checks are
 * in one method that assumes a single directive with an integer value. So it rejects a declare statement with several
 * directives, such as `declare(ticks=1,strict_types=1);`, or with a string value, such as `declare(encoding='UTF-8');`,
 * however it's spaced, and its later checks then look in the wrong place. The differences from it:
 * - Each directive is checked in turn, with any value.
 * - A block declare in the alternative syntax, `declare(ticks=1):`, is skipped after its directives, where the PSR-12
 *   sniff reports its colon as a space before the semicolon.
 * - The fix for the space before a block declare's `{` removes whatever is between them, then adds one. The PSR-12
 *   sniff's never ends on `){`.
 * - It doesn't check that a block declare's closing brace is on a new line, as Jumbo.WhiteSpace.ScopeClosingBrace does.
 * - The closing brace's alignment is only checked when the brace is first on its line.
 *
 * It also checks the `strict_types` directive, in the declare statements that start a file, in any case:
 * - A file has one declaration at most. PHP accepts more, and turns strict types on if any of them sets 1. One with
 *   the first's value is reported as DuplicateStrictTypes, and removed. One with a different value is reported as
 *   ConflictingStrictTypes, and removed, with the first set to 1, which keeps the file strict. Only the directive is
 *   removed from a statement with others, so `declare(ticks=1,strict_types=1);` becomes `declare(ticks=1);`.
 * - With `requireStrictTypes`, a file must declare `strict_types=1`. PER Coding Style doesn't require it, so this is an
 *   extra rule. A missing declaration, or one that sets 0, is fixed only with `fixable`: strict types stop PHP coercing
 *   scalars in calls and returns, so code that worked can throw a TypeError. The fix sets a 0 to 1. A missing
 *   declaration is added as a separate statement, before any other declare statements, instead of as a directive to
 *   one: in a block declare, that's a fatal error. With none, it goes after the file docblock, or the opening tag. In a
 *   file with markup, or one that starts with a short echo tag, it's the first-line form,
 *   `<?php declare(strict_types=1) ?>`, after a shebang line if there's one, as PHP skips it. In a file of only PHP,
 *   Jumbo.Files.ClosingTag then joins the blocks. A file that starts with a byte order mark isn't fixed, as PHP outputs
 *   the mark, so a declaration after it is a fatal error. This replaces
 *   SlevomatCodingStandard.TypeHints.DeclareStrictTypes.
 *
 * Jumbo.Files.FileHeader checks where the declaration is: the blank lines around the declare statements, and in a file
 * with markup, that it's on the first line.
 *
 * @copyright 2006-2023 Squiz Pty Ltd (ABN 77 084 670 600)
 * @copyright 2023 PHPCSStandards and contributors
 * @license https://github.com/PHPCSStandards/PHP_CodeSniffer/blob/HEAD/licence.txt BSD Licence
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
    public const string CODE_BODY_NOT_IN_BRACES = 'BodyNotInBraces';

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
     * The error code for a strict_types declaration after the file's first, with the same value.
     */
    public const string CODE_DUPLICATE_STRICT_TYPES = 'DuplicateStrictTypes';

    /**
     * The error code for a strict_types declaration after the file's first, with a different value.
     */
    public const string CODE_CONFLICTING_STRICT_TYPES = 'ConflictingStrictTypes';

    /**
     * The error code for a file with no strict_types declaration, when one is required.
     */
    public const string CODE_MISSING_STRICT_TYPES = 'MissingStrictTypes';

    /**
     * The error code for a file that sets strict_types to 0, when strict types are required.
     */
    public const string CODE_DISABLED_STRICT_TYPES = 'DisabledStrictTypes';

    /**
     * Whether a file must declare `strict_types=1`, which PER Coding Style doesn't require.
     */
    public bool $requireStrictTypes = true;

    /**
     * Whether phpcbf adds a missing `strict_types=1`, and sets one that's 0 to 1. Off by default, as strict types can
     * make working code throw a TypeError.
     */
    public bool $fixable = false;

    /**
     * Returns the tokens this sniff wants to listen for.
     *
     * @return array<int|string> The tokens.
     */
    public function register(): array
    {
        return [T_DECLARE, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    /**
     * Processes this sniff, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `declare` keyword, or of an opening tag.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] !== T_DECLARE) {
            // The strict_types declarations are checked once, from the file's first opening tag.
            if ($phpcsFile->findPrevious([T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], $stackPtr - 1) === false) {
                $this->checkStrictTypes($phpcsFile, $stackPtr);
            }

            return;
        }

        $opener = self::checkSpaceAfterDeclare($phpcsFile, $stackPtr);
        $closer = $opener === null ? null : ($tokens[$opener]['parenthesis_closer'] ?? null);
        if ($opener === null || !is_int($closer)) {
            // Live coding, or a parse error.
            return;
        }

        // Each directive in turn, separated by commas, with any value.
        $before = $opener;
        while ($before < $closer) {
            $after = $phpcsFile->findNext(T_COMMA, $before + 1, $closer);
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
        $next = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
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
            $opener = $phpcsFile->findNext(T_OPEN_PARENTHESIS, $next + 1);

            return $opener === false ? null : $opener;
        }

        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_SPACE_FOUND_AFTER_DECLARE)) {
            $phpcsFile->fixer->replaceToken($stackPtr + 1, '');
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
        $directive = $phpcsFile->findNext(T_WHITESPACE, $before + 1, $after, true);
        $equals = $directive === false ? false : $phpcsFile->findNext(T_WHITESPACE, $directive + 1, $after, true);
        $value = $equals === false ? false : $phpcsFile->findNext(T_WHITESPACE, $equals + 1, $after, true);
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

        if ($phpcsFile->findNext(T_WHITESPACE, $from + 1, $to, true) !== false) {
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
        $next = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, null, true);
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
                $phpcsFile->fixer->replaceToken($closer + 1, '');
            }

            return null;
        }

        if ($tokens[$next]['code'] === T_CLOSE_TAG) {
            if ($tokens[$closer]['line'] !== $tokens[$next]['line']) {
                $tagError = 'The close tag must be on the same line as the declare statement';
                if ($phpcsFile->addFixableError($tagError, $closer, self::CODE_CLOSE_TAG_ON_NEW_LINE)) {
                    $phpcsFile->fixer->replaceToken($closer + 1, ' ');
                }
            }

            return null;
        }

        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $next, null, true);
        $afterCode = $after === false ? null : $tokens[$after]['code'];
        if (!in_array($afterCode, [null, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_COLON, T_CLOSE_TAG], true)) {
            $bodyError = 'The body of a block declare statement must be in braces';
            $phpcsFile->addError($bodyError, $closer, self::CODE_BODY_NOT_IN_BRACES);

            return null;
        }

        // A comment before the semicolon or the brace, which is left to a person.
        $phpcsFile->addError($error, $closer, self::CODE_SPACE_FOUND_BEFORE_SEMICOLON);

        return $after !== false && $afterCode === T_OPEN_CURLY_BRACKET ? $after : null;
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
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $brace - 1, null, true);
        $error = 'Expected one space between closing parenthesis and opening curly bracket in a declare statement';
        if ($previous === false || $tokens[$previous]['code'] !== T_CLOSE_PARENTHESIS) {
            $phpcsFile->addError($error, $brace, self::CODE_EXTRA_SPACE_FOUND_AFTER_BRACKET);
        } elseif ($phpcsFile->getTokensAsString($previous + 1, $brace - $previous - 1) !== ' ') {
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

        $beforeBrace = $phpcsFile->findPrevious(T_WHITESPACE, $closeBrace - 1, null, true);
        $isFirstOnLine = $beforeBrace !== false && $tokens[$beforeBrace]['line'] !== $tokens[$closeBrace]['line'];
        if ($isFirstOnLine && $tokens[$stackPtr]['column'] !== $tokens[$closeBrace]['column']) {
            $alignError = 'The closing curly bracket of a declare statements must be aligned with the declare keyword';
            if ($phpcsFile->addFixableError($alignError, $closeBrace, self::CODE_CLOSE_BRACKET_NOT_ALIGNED)) {
                $indent = str_repeat(' ', $tokens[$stackPtr]['column'] - 1);
                if ($tokens[$closeBrace]['column'] === 1) {
                    $phpcsFile->fixer->addContentBefore($closeBrace, $indent);
                } else {
                    $phpcsFile->fixer->replaceToken($closeBrace - 1, $indent);
                }
            }
        }

        // The opening brace is the last code on its line.
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $brace + 1, null, true);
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

    /**
     * Check the file's strict_types declarations: one at most, and with `requireStrictTypes`, one that sets 1.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tagPtr The position of the file's first opening tag.
     */
    private function checkStrictTypes(File $phpcsFile, int $tagPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $directives = FileHeaderHelper::findStrictTypesDirectives($phpcsFile);
        $first = array_shift($directives);
        $value = $first === null ? null : FileHeaderHelper::findDirectiveValue($phpcsFile, $first);
        if ($first === null || $value === null) {
            if ($this->requireStrictTypes) {
                $this->reportMissing($phpcsFile, $tagPtr);
            }

            return;
        }

        // PHP turns strict types on if any declaration sets 1.
        $isStrict = self::isOn($tokens[$value]['content']);
        foreach ($directives as $directive) {
            $isStrict = self::checkRepeat($phpcsFile, $value, $directive) || $isStrict;
        }

        if (!$this->requireStrictTypes || $isStrict) {
            return;
        }

        // Fixed only with fixable, as strict types can make working code throw a TypeError.
        $error = 'Expected strict_types=1, found strict_types=%s';
        $data = [$tokens[$value]['content']];
        if (!$this->fixable) {
            $phpcsFile->addError($error, $value, self::CODE_DISABLED_STRICT_TYPES, $data);
        } elseif ($phpcsFile->addFixableError($error, $value, self::CODE_DISABLED_STRICT_TYPES, $data)) {
            $phpcsFile->fixer->replaceToken($value, '1');
        }
    }

    /**
     * Check whether a strict_types value turns strict types on. PHP only accepts 0 or 1, in any notation.
     *
     * @param string $value The value, as written.
     * @return bool True if it's 1.
     */
    private static function isOn(string $value): bool
    {
        return intval($value, 0) === 1;
    }

    /**
     * Report a strict_types declaration after the file's first, and fix it by removing it. If its value differs from
     * the first's, the first is set to 1, as strict types are on when any declaration sets 1.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $firstValue The position of the first declaration's value.
     * @param int $directive The position of the later directive's name.
     * @return bool True if the later declaration sets 1.
     */
    private static function checkRepeat(File $phpcsFile, int $firstValue, int $directive): bool
    {
        $tokens = $phpcsFile->getTokens();
        $value = (int) FileHeaderHelper::findDirectiveValue($phpcsFile, $directive);
        $isOn = self::isOn($tokens[$value]['content']);
        $isFirstOn = self::isOn($tokens[$firstValue]['content']);
        $data = [$tokens[$firstValue]['line']];
        if ($isOn === $isFirstOn) {
            $error = 'Duplicate strict_types declaration; the first is on line %s';
            $code = self::CODE_DUPLICATE_STRICT_TYPES;
        } else {
            $error = 'Conflicting strict_types declaration; the first, on line %s, sets %s, and with both, strict types'
                . ' are on';
            $code = self::CODE_CONFLICTING_STRICT_TYPES;
            $data[] = $tokens[$firstValue]['content'];
        }

        $changes = FileHeaderHelper::getDirectiveRemoval($phpcsFile, $directive);
        if ($changes === null) {
            // Removing it would delete a comment, which is left to a person.
            $phpcsFile->addError($error, $directive, $code, $data);

            return $isOn;
        }

        if ($phpcsFile->addFixableError($error, $directive, $code, $data)) {
            if ($isOn && !$isFirstOn) {
                $changes[$firstValue] = '1';
            }

            $phpcsFile->fixer->beginChangeset();
            foreach ($changes as $position => $content) {
                $phpcsFile->fixer->replaceToken($position, $content);
            }

            $phpcsFile->fixer->endChangeset();
        }

        return $isOn;
    }

    /**
     * Report a missing strict_types declaration, and with `fixable`, add one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tagPtr The position of the file's first opening tag.
     */
    private function reportMissing(File $phpcsFile, int $tagPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $eol = $phpcsFile->eolChar;
        $hasMarkup = FileHeaderHelper::hasMarkup($phpcsFile);

        // PHP skips a shebang line, so the line after one is the first line it reads.
        $hasShebang = str_starts_with($tokens[0]['content'], '#!');
        $error = $hasMarkup
            ? 'Missing declare(strict_types=1), which in a file with markup goes on the first line%s, as in <?php '
                . 'declare(strict_types=1) ?>'
            : 'Missing declare(strict_types=1)';
        $data = [$hasShebang ? ' after the shebang line' : ''];

        // PHP outputs a byte order mark before the opening tag, so a declaration after it is a fatal error.
        $hasByteOrderMark = $tokens[0]['code'] === T_INLINE_HTML && $tokens[0]['content'] === "\u{FEFF}";
        if (!$this->fixable || $hasByteOrderMark) {
            $phpcsFile->addError($error, $tagPtr, self::CODE_MISSING_STRICT_TYPES, $data);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $tagPtr, self::CODE_MISSING_STRICT_TYPES, $data)) {
            return;
        }

        // A short echo tag can't hold a statement before what it echoes, so it gets the first-line form too. In a file
        // of only PHP, Jumbo.Files.ClosingTag then joins the two blocks, and the header sniffs lay them out.
        if ($hasMarkup || $tokens[$tagPtr]['code'] === T_OPEN_TAG_WITH_ECHO) {
            $line = "<?php declare(strict_types=1) ?>{$eol}";
            if ($hasShebang) {
                $phpcsFile->fixer->addContent(0, $line);
            } else {
                $phpcsFile->fixer->addContentBefore(0, $line);
            }

            return;
        }

        // Before any other declare statements, as a separate statement: a directive added to a block declare is a fatal
        // error. Otherwise, after the file docblock, as the header's order is the opening tag, the file docblock, then
        // the declare statements.
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tagPtr + 1, null, true);
        if ($first !== false && $tokens[$first]['code'] === T_DECLARE) {
            $phpcsFile->fixer->addContentBefore($first, "declare(strict_types=1);{$eol}");

            return;
        }

        foreach (new FileHeaderSniff()->getHeaderLines($phpcsFile, $tagPtr) as $line) {
            if ($line['type'] === 'docblock' && is_int($line['end'])) {
                $phpcsFile->fixer->addContent($line['end'], "{$eol}{$eol}declare(strict_types=1);");

                return;
            }
        }

        // The opening tag's newline is in the white space after it. Code on the tag's line goes after a blank line.
        $next = $tagPtr + 1;
        $isWhitespace = $next < $phpcsFile->numTokens && $tokens[$next]['code'] === T_WHITESPACE;
        if ($isWhitespace && str_contains($tokens[$next]['content'], $eol)) {
            $phpcsFile->fixer->addContent($tagPtr, "{$eol}{$eol}declare(strict_types=1);");

            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContent($tagPtr, "{$eol}{$eol}declare(strict_types=1);{$eol}{$eol}");
        if ($isWhitespace) {
            $phpcsFile->fixer->replaceToken($next, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
