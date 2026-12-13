<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use IntlChar;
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
 * The fix depends on where the character is:
 * - In a string's value, it's rewritten as an escape (`\t`, `\v`, `\f`, `\e`, `\0`, `\x1F` or `\u{00A0}`), which keeps
 *   the value and makes the character visible. A single-quoted string becomes double-quoted, and a nowdoc a heredoc,
 *   with its `\`, `$` and `"` escaped to keep their meaning.
 * - In code or a comment, it becomes a space, or is removed if it has no width (a format character). A tab becomes
 *   spaces to the next tab stop, as Generic.WhiteSpace.DisallowTabIndent's fix does. In a string, that's a heredoc's
 *   indent, which PHP strips from each line of its value, and the whitespace in an interpolated expression.
 * - In a name, such as a variable's, or in inline HTML, it's reported only, as a fix would change the name or the
 *   output. So is one interpolated in a string, as in `"$name<U+00A0>"`, where PHP reads it as part of the name.
 * - In a string with another string inside an interpolated expression, as in `"{$a["$b"]}"`, it's reported only, as
 *   the string can't be read.
 *
 * The string helper, StringLiteralHelper, is shared with Jumbo.Files.LineEndings, which escapes a carriage return in a
 * string's value the same way.
 *
 * Set allowTabs to allow a tab outside a string's value, for a project that indents with tabs. A tab in a string's
 * value is always reported, as it's invisible content in the value.
 */
class DisallowInvisibleCharactersSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INVISIBLE_CHARACTER = 'InvisibleCharacter';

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
     * Whether a tab is allowed outside a string's value.
     */
    public bool $allowTabs = false;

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
            T_STRING,
            T_VARIABLE,
            T_NAME_QUALIFIED,
            T_NAME_FULLY_QUALIFIED,
            T_NAME_RELATIVE,
            T_BAD_CHARACTER,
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
        $characters = StringLiteralHelper::findInvisible($content);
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
        $fix = false;
        foreach ($characters as $character) {
            if (!$isCode || !$this->allowTabs || $character !== "\t") {
                $fix = self::report($phpcsFile, $stackPtr, $character, $isCode) || $fix;
            }
        }

        if ($fix) {
            $column = $phpcsFile->getTokens()[$stackPtr]['column'];
            $phpcsFile->fixer->replaceToken($stackPtr, $this->fixCode($content, $column, self::tabWidth($phpcsFile)));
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
            foreach (StringLiteralHelper::findInvisible($content) as $offset => $character) {
                $found[] = [$i, strlen($code) + $offset, $character];
            }

            $code .= $content;
        }

        if ($found === []) {
            return;
        }

        $rewritten = StringLiteralHelper::rewriteLiteral(
            $code,
            StringLiteralHelper::findInvisible(...),
            fn(string $text, int $column): string => $this->fixCode($text, $column, self::tabWidth($phpcsFile)),
            $phpcsFile->getTokens()[$start]['column'],
        );
        $kinds = $rewritten[1] ?? [];
        $fix = false;
        foreach ($found as [$ptr, $offset, $character]) {
            $kind = $kinds[$offset] ?? null;
            if ($this->allowTabs && $character === "\t" && $kind === StringLiteralHelper::CODE) {
                continue;
            }

            $canFix = $kind === StringLiteralHelper::VALUE || $kind === StringLiteralHelper::CODE;
            $fix = self::report($phpcsFile, $ptr, $character, $canFix) || $fix;
        }

        if (!$fix || $rewritten === null) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $rewritten[0]);
        for ($i = $start + 1; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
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
            } elseif ($char !== "\t" && StringLiteralHelper::findInvisible($char) !== []) {
                $replacement = preg_match('/\p{Cf}/u', $char) === 1 ? '' : ' ';
            }

            $fixed .= $replacement;
            $column = $char === "\n" ? 1 : $column + mb_strlen($replacement);
        }

        return $fixed;
    }

    /**
     * Get the tab width: PHP_CodeSniffer's, if one is set, or 4.
     *
     * @param File $phpcsFile The file being scanned.
     * @return int The tab width.
     */
    private static function tabWidth(File $phpcsFile): int
    {
        return $phpcsFile->config->tabWidth > 0 ? $phpcsFile->config->tabWidth : 4;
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
}
