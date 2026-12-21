<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use IntlChar;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\StringLiteralHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows any invisible or non-printable character except a space and a line feed.
 *
 * Such a character can hide what code does: a bidirectional control can make code read differently from how it runs
 * ("Trojan Source"), and a zero-width or no-break space looks like nothing, or like a space. What counts, by Unicode
 * category: control characters (`Cc`) except a line feed or a carriage return, such as a tab or NUL; format characters
 * (`Cf`), such as a zero-width space or joiner, a soft hyphen, a byte order mark and the bidirectional controls; and
 * separators (`Zs`, `Zl`, `Zp`) except a space, such as a no-break or em space. A byte order mark at the very start of
 * the file is left to Generic.Files.ByteOrderMark. A carriage return is left to Jumbo.Files.LineEndings, which checks
 * every one, as PHP reads it as a line break.
 *
 * The joiners (U+200C and U+200D) and the tag characters (U+E0020 to U+E007F) are part of many emoji, of flags, and of
 * words in languages such as Persian and Hindi, so they're allowed in a comment, a string, and inline HTML. One in a
 * name is reported, as it can make two names look the same.
 *
 * The fix depends on where the character is:
 * - In a string's value, it's rewritten as an escape (`\t`, `\v`, `\f`, `\e`, `\0`, `\x1F` or `\u{00A0}`), which keeps
 *   the value and makes the character visible. A single-quoted string becomes double-quoted, and a nowdoc a heredoc,
 *   with its `\`, `$` and `"` escaped to keep their meaning.
 * - In code or a comment, it becomes a space, or is removed if it has no width (a format character). A tab becomes
 *   spaces to the next tab stop, as Generic.WhiteSpace.DisallowTabIndent's fix does. In a string, that's a heredoc's
 *   indent, which PHP strips from each line of its value, and the whitespace in an interpolated expression.
 * - In a name, such as a variable's, or in inline HTML, it's reported only, as a fix would change the name or the
 *   output. So is one interpolated in a string, as in `"$name<U+00A0>"`, where PHP reads it as part of the name, and
 *   one in a shell command in backticks.
 * - In a string with another string inside an interpolated expression, as in `"{$a["$b"]}"`, it's reported only, as
 *   the string can't be read. So is one straight after a heredoc's marker at the start of a line of its text, where
 *   an escape would leave the marker to end the heredoc.
 *
 * The string helper, StringLiteralHelper, is shared with Jumbo.Files.LineEndings, which escapes a carriage return in a
 * string's value the same way.
 *
 * A tab stop comes every indent columns (4 by default), or every tab-width columns if PHP_CodeSniffer's tab width is
 * set.
 *
 * Set allowTabs to allow a tab outside a string's value, markup included, for a project that indents with tabs. A tab
 * in a string's value is always reported, as it's invisible content in the value.
 */
class DisallowInvisibleCharactersSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INVISIBLE_CHARACTER = 'InvisibleCharacter';

    /**
     * The invisible characters: control, format and separator characters, except a line feed, a carriage return and a
     * space.
     */
    private const string INVISIBLE_PATTERN = '/(?![\r\n ])[\p{Cc}\p{Cf}\p{Z}]/u';

    /**
     * The invisible control characters, for text that isn't valid UTF-8.
     */
    private const string INVISIBLE_BYTE_PATTERN = '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/';

    /**
     * The names of the control characters most often found, which have no Unicode name, only an alias.
     *
     * @var array<int, string>
     */
    private const array CONTROL_NAMES = [
        0x00 => 'NULL',
        0x09 => 'CHARACTER TABULATION',
        0x0B => 'LINE TABULATION',
        0x0C => 'FORM FEED',
        0x1B => 'ESCAPE',
        0x7F => 'DELETE',
    ];

    /**
     * The tokens a comment is made of.
     *
     * @var list<int|string>
     */
    private const array COMMENT_TOKENS = [
        T_DOC_COMMENT_OPEN_TAG,
        T_DOC_COMMENT_CLOSE_TAG,
        T_DOC_COMMENT_STAR,
        T_DOC_COMMENT_STRING,
        T_DOC_COMMENT_TAG,
        T_DOC_COMMENT_WHITESPACE,
    ];

    /**
     * The tokens a name is, or a character PHP can't read.
     *
     * @var list<int|string>
     */
    private const array NAME_TOKENS = [
        T_STRING,
        T_VARIABLE,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_PARAM_NAME,
        T_GOTO_LABEL,
        T_BAD_CHARACTER,
    ];

    /**
     * A joiner or a tag character, which emoji and the words of some languages need.
     */
    private const string JOINER_PATTERN = '/^[\x{200C}\x{200D}\x{E0020}-\x{E007F}]$/u';

    /**
     * Whether a tab is allowed outside a string's value.
     */
    public bool $allowTabs = false;

    /**
     * The number of spaces in one indent, which is the distance between tab stops unless a tab width is set.
     */
    public int $indent = 4;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [
            ...self::COMMENT_TOKENS,
            ...array_keys(Tokens::PHPCS_ANNOTATION_TOKENS),
            ...self::NAME_TOKENS,
            T_OPEN_TAG,
            T_OPEN_TAG_WITH_ECHO,
            T_CLOSE_TAG,
            T_INLINE_HTML,
            T_WHITESPACE,
            T_COMMENT,
            T_CONSTANT_ENCAPSED_STRING,
            T_DOUBLE_QUOTED_STRING,
            T_START_HEREDOC,
            T_START_NOWDOC,
            T_ENCAPSED_AND_WHITESPACE,
        ];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return ?int The position to skip to, which is after a string literal, as it's checked as a whole.
     */
    public function process(File $phpcsFile, int $stackPtr): ?int
    {
        $literal = StringLiteralHelper::findLiteral($phpcsFile, $stackPtr);
        if ($literal !== null) {
            $this->processLiteral($phpcsFile, $literal[0], $literal[1]);

            return $literal[1] + 1;
        }

        $content = self::content($phpcsFile, $stackPtr);
        $characters = in_array($phpcsFile->getTokens()[$stackPtr]['code'], self::NAME_TOKENS, true)
            ? self::findInvisible($content)
            : self::findDisallowed($content);
        if ($stackPtr === 0 && str_starts_with($content, "\u{FEFF}")) {
            unset($characters[0]);
        }

        if ($characters !== []) {
            $this->processToken($phpcsFile, $stackPtr, $content, $characters);
        }

        return null;
    }

    /**
     * Report the characters in a token outside a string literal, and fix them in code or a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param string $content The token's content.
     * @param array<int, string> $characters Each character found, by its byte offset.
     */
    private function processToken(File $phpcsFile, int $stackPtr, string $content, array $characters): void
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];
        $isCode = $code === T_WHITESPACE || $code === T_COMMENT || in_array($code, self::COMMENT_TOKENS, true)
            || isset(Tokens::PHPCS_ANNOTATION_TOKENS[$code]);
        // The text of a shell command is a value.
        $allowsTabs = $this->allowTabs && $code !== T_ENCAPSED_AND_WHITESPACE;
        $fix = false;
        foreach ($characters as $character) {
            if (!$allowsTabs || $character !== "\t") {
                $fix = self::report($phpcsFile, $stackPtr, $character, $isCode) || $fix;
            }
        }

        if ($fix) {
            $column = $phpcsFile->getTokens()[$stackPtr]['column'];
            $phpcsFile->fixer->replaceToken($stackPtr, $this->fixCode($content, $column, $this->tabWidth($phpcsFile)));
        }
    }

    /**
     * Report the characters in a string literal, and fix them all, if it can be rewritten.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the literal's first token.
     * @param int $end The position of its last token.
     */
    private function processLiteral(File $phpcsFile, int $start, int $end): void
    {
        // Each character found, as the token it's in, and its byte offset in the literal's code.
        $found = [];
        $code = '';
        for ($i = $start; $i <= $end; $i++) {
            $content = self::content($phpcsFile, $i);
            foreach (self::findInvisible($content) as $offset => $character) {
                $found[] = [$i, strlen($code) + $offset, $character];
            }

            $code .= $content;
        }

        if ($found === []) {
            return;
        }

        // The first reading finds the kind of part each character is in. The second leaves the joiners as they are.
        $fixCode = fn(string $text, int $column): string => $this->fixCode($text, $column, $this->tabWidth($phpcsFile));
        $column = $phpcsFile->getTokens()[$start]['column'];
        $kinds = StringLiteralHelper::rewriteLiteral(
            $code,
            self::findInvisible(...),
            $fixCode,
            $column,
        )[1] ?? [];
        $rewritten = StringLiteralHelper::rewriteLiteral($code, self::findDisallowed(...), $fixCode, $column);
        if ($rewritten !== null && self::endsHeredocEarly($rewritten[0])) {
            $rewritten = null;
        }

        $fix = false;
        foreach ($found as [$ptr, $offset, $character]) {
            $kind = $kinds[$offset] ?? null;
            if ($this->allowTabs && $character === "\t" && $kind === StringLiteralHelper::CODE) {
                continue;
            }

            if ($kind !== StringLiteralHelper::NAME && preg_match(self::JOINER_PATTERN, $character) === 1) {
                continue;
            }

            $canFix
                = $rewritten !== null && ($kind === StringLiteralHelper::VALUE || $kind === StringLiteralHelper::CODE);
            $fix = self::report($phpcsFile, $ptr, $character, $canFix) || $fix;
        }

        if ($fix && $rewritten !== null) {
            FixerHelper::replaceRange($phpcsFile, $start, $end, $rewritten[0]);
        }
    }

    /**
     * Find the invisible characters in text, other than a joiner or a tag character.
     *
     * @param string $text The text.
     * @return array<int, string> Each character, by its byte offset.
     */
    private static function findDisallowed(string $text): array
    {
        return array_filter(
            self::findInvisible($text),
            static fn(string $character): bool => preg_match(self::JOINER_PATTERN, $character) !== 1,
        );
    }

    /**
     * Check whether a rewritten heredoc has its marker on its own at the start of a line of its text, which ends it
     * there. An invisible character after the marker, such as a no-break space, makes it a longer name.
     *
     * @param string $code The literal's code.
     * @return bool True if it has.
     */
    private static function endsHeredocEarly(string $code): bool
    {
        if (preg_match('/^[bB]?<<<[ \t]*["\']?(\w+)/', $code, $match) !== 1) {
            return false;
        }

        return preg_match_all("/^[ \t]*{$match[1]}(?![\\w\\x80-\\xFF])/m", $code) > 1;
    }

    /**
     * Report a character.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token it's in.
     * @param string $character The character.
     * @param bool $canFix Whether it can be fixed.
     * @return bool True if it's to be fixed now.
     */
    private static function report(File $phpcsFile, int $stackPtr, string $character, bool $canFix): bool
    {
        $error = 'Invisible character %s found';
        $data = [self::describe($character)];
        if ($canFix) {
            return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_INVISIBLE_CHARACTER, $data);
        }

        $phpcsFile->addError($error, $stackPtr, self::CODE_INVISIBLE_CHARACTER, $data);

        return false;
    }

    /**
     * Fix code or a comment: each character becomes a space, or is removed if it has no width. A tab becomes spaces to
     * the next tab stop, unless tabs are allowed.
     *
     * @param string $text The code.
     * @param int $column The column it starts at.
     * @param int $tabWidth The tab width.
     * @return string The fixed code.
     */
    private function fixCode(string $text, int $column, int $tabWidth): string
    {
        $fixed = '';
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $chars = is_array($chars) ? $chars : str_split($text);
        foreach ($chars as $char) {
            $replacement = $char;
            if ($char === "\t" && !$this->allowTabs) {
                $replacement = str_repeat(' ', $tabWidth - (($column - 1) % $tabWidth));
            } elseif ($char !== "\t" && self::findDisallowed($char) !== []) {
                $replacement = preg_match('/\p{Cf}/u', $char) === 1 ? '' : ' ';
            }

            $fixed .= $replacement;
            $column = $char === "\n" ? 1 : $column + mb_strlen($replacement);
        }

        return $fixed;
    }

    /**
     * Get the tab width: PHP_CodeSniffer's, if one is set, or the indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @return int The tab width.
     */
    private function tabWidth(File $phpcsFile): int
    {
        return $phpcsFile->config->tabWidth > 0 ? $phpcsFile->config->tabWidth : max(1, $this->indent);
    }

    /**
     * Get a token's original content, as PHP_CodeSniffer replaces a tab with spaces when a tab width is set.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return string The content.
     */
    private static function content(File $phpcsFile, int $stackPtr): string
    {
        $token = $phpcsFile->getTokens()[$stackPtr];

        return $token['orig_content'] ?? $token['content'];
    }

    /**
     * Describe a character, as its code point and name.
     *
     * @param string $character The character.
     * @return string The description, such as `U+00A0 (NO-BREAK SPACE)`.
     */
    private static function describe(string $character): string
    {
        $codePoint = mb_ord($character);
        if ($codePoint === false) {
            return sprintf('0x%02X', ord($character));
        }

        $name = self::CONTROL_NAMES[$codePoint] ?? '';
        if ($name === '' && class_exists(IntlChar::class)) {
            $name = IntlChar::charName($codePoint);
        }

        $name = $name === null || $name === '' ? '' : " ({$name})";

        return sprintf('U+%04X%s', $codePoint, $name);
    }

    /**
     * Find the invisible characters in text: control characters (`Cc`) except a line feed or a carriage return, such as
     * a tab or NUL; format characters (`Cf`), such as a zero-width space or a bidirectional control; and separators
     * (`Zs`, `Zl`, `Zp`) except a space, such as a no-break space. In text that isn't valid UTF-8, only the control
     * characters are found.
     *
     * @param string $text The text.
     * @return array<int, string> Each character, by its byte offset.
     */
    private static function findInvisible(string $text): array
    {
        return StringLiteralHelper::findMatches($text, self::INVISIBLE_PATTERN)
            ?? StringLiteralHelper::findMatches($text, self::INVISIBLE_BYTE_PATTERN) ?? [];
    }
}
