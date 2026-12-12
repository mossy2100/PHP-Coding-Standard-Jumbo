<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Strings;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks how variables are interpolated in double-quoted strings and heredocs. Each check can be turned off.
 *
 * - `requireBraces`: braces around every variable, as in `"Hi {$name}"`. A variable written without braces, `$name`,
 *   takes any property read or array access after it, so `"$user->name"` becomes `"{$user->name}"`. An unquoted array
 *   key is a string there, so `"$row[id]"` becomes `"{$row['id']}"`.
 * - `disallowDollarBraces`: no `${...}`, which PHP 8.2 deprecated. `"${name}"` becomes `"{$name}"`, and
 *   `"${name['key']}"` becomes `"{$name['key']}"`. Any other expression inside is a variable variable, and becomes
 *   `{${expression}}`, which means the same. It replaces SlevomatCodingStandard.Strings.DisallowVariableParsing's
 *   DisallowedDollarCurlySyntax, which has no fix.
 * - `removeUnnecessaryQuotes`: no quotes around a string that's just one variable, as in `"{$name}"` or `"$name"`,
 *   where it's converted to a string anyway: an operand of `.`, the value after `.=`, or what `echo`, `print` or `<?=`
 *   writes. So `$a . "{$b}"` becomes `$a . $b`.
 */
class InterpolatedVariablesSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING_BRACES = 'MissingBraces';
    public const string CODE_UNNECESSARY_QUOTES = 'UnnecessaryQuotes';
    public const string CODE_DOLLAR_BRACES = 'DollarBraces';

    /**
     * Tokens before a string that bind more tightly than a `.` after it, so take the string instead.
     */
    private const array TIGHTER_BEFORE = [
        T_POW,
        T_MULTIPLY,
        T_DIVIDE,
        T_MODULUS,
        T_PLUS,
        T_MINUS,
        T_INSTANCEOF,
        T_BOOLEAN_NOT,
        T_BITWISE_NOT,
        T_ASPERAND,
        T_INC,
        T_DEC,
        ...Tokens::CAST_TOKENS,
    ];

    /**
     * Tokens after a string that bind more tightly than a `.` before it, so take the string instead.
     */
    private const array TIGHTER_AFTER = [
        T_POW,
        T_MULTIPLY,
        T_DIVIDE,
        T_MODULUS,
        T_PLUS,
        T_MINUS,
        T_INSTANCEOF,
        T_INC,
        T_DEC,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_PARENTHESIS,
        T_DOUBLE_COLON,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
    ];

    /**
     * Whether to require braces around every variable in a string.
     */
    public bool $requireBraces = true;

    /**
     * Whether to remove the quotes around a string that's just one variable, where it's converted to a string anyway.
     */
    public bool $removeUnnecessaryQuotes = true;

    /**
     * Whether to disallow `${...}` in a string, which PHP 8.2 deprecated.
     */
    public bool $disallowDollarBraces = true;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_DOUBLE_QUOTED_STRING, T_START_HEREDOC];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $isHeredoc = $tokens[$stackPtr]['code'] === T_START_HEREDOC;
        $bodyCode = $isHeredoc ? T_HEREDOC : T_DOUBLE_QUOTED_STRING;

        // A string over several lines is several tokens, which are checked together, from the first.
        if (!$isHeredoc && ($tokens[$stackPtr - 1]['code'] ?? null) === T_DOUBLE_QUOTED_STRING) {
            return;
        }

        $first = $isHeredoc ? $stackPtr + 1 : $stackPtr;
        $last = $first - 1;
        $body = '';
        // Each token's original content, as PHP_CodeSniffer replaces a tab with spaces.
        while (($tokens[$last + 1]['code'] ?? null) === $bodyCode) {
            $last++;
            $body .= $tokens[$last]['orig_content'] ?? $tokens[$last]['content'];
        }

        if ($last < $first) {
            return;
        }

        if (!$isHeredoc && $this->removeUnnecessaryQuotes) {
            $variable = self::readLoneVariable(token_get_all("<?php {$body}"));
            if ($variable !== null && self::isConvertedToString($phpcsFile, $first, $last)) {
                $fix = $phpcsFile->addFixableError(
                    'The variable %s doesn\'t need quotes, as it\'s converted to a string anyway.',
                    $first,
                    self::CODE_UNNECESSARY_QUOTES,
                    [$variable],
                );
                if ($fix) {
                    self::replace($phpcsFile, $first, $last, $variable);
                }

                return;
            }
        }

        if ($this->disallowDollarBraces && self::checkDollarBraces($phpcsFile, $stackPtr, $first, $last, $body)) {
            return;
        }

        if ($this->requireBraces) {
            self::checkBraces($phpcsFile, $stackPtr, $first, $last, $body);
        }
    }

    /**
     * Report each `${...}` in a string or heredoc, and fix them all in one change.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     * @param int $first The position of the first token of the string or heredoc's body.
     * @param int $last The position of the last token of the string or heredoc's body.
     * @param string $body The string or heredoc's body.
     * @return bool True if they're being fixed, so nothing else should change the string in this pass.
     */
    private static function checkDollarBraces(File $phpcsFile, int $stackPtr, int $first, int $last, string $body): bool
    {
        [$parts, $prefix, $suffix] = self::tokenize($phpcsFile, $stackPtr, $last, $body);
        $code = '';
        $found = [];
        $count = count($parts);
        for ($i = 0; $i < $count; $i++) {
            $part = $parts[$i];
            if (!is_array($part) || $part[0] !== T_DOLLAR_OPEN_CURLY_BRACES) {
                $code .= is_array($part) ? $part[1] : $part;
                continue;
            }

            [$innerCode, $isName, $i] = self::readDollarBraces($parts, $i);
            $found[] = "\${{$innerCode}}";
            $code .= $isName ? "{\${$innerCode}}" : "{\${{$innerCode}}}";
        }

        if ($found === []) {
            return false;
        }

        $fix = false;
        foreach ($found as $written) {
            $fix = $phpcsFile->addFixableError(
                'The syntax %s in a string is deprecated, so it must be written with the $ inside the braces.',
                $first,
                self::CODE_DOLLAR_BRACES,
                [$written],
            ) || $fix;
        }

        if (!$fix) {
            return false;
        }

        $fixed = substr($code, strlen($prefix), strlen($code) - strlen($prefix) - strlen($suffix));
        self::replace($phpcsFile, $first, $last, $fixed);

        return true;
    }

    /**
     * Read the code inside a `${...}`, up to its closing brace.
     *
     * @param list<array{int, string, int}|string> $parts The code's PHP tokens.
     * @param int $index The index of the `${`.
     * @return array{string, bool, int} The code inside, whether it's a name with an optional key, as in `name` or
     *     `name['key']`, and the index of the closing brace.
     */
    private static function readDollarBraces(array $parts, int $index): array
    {
        $inner = [];
        $depth = 1;
        $count = count($parts);
        for ($i = $index + 1; $i < $count; $i++) {
            $part = $parts[$i];
            $text = is_array($part) ? $part[1] : $part;
            $isOpener = $text === '{'
                || (is_array($part) && in_array($part[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true));
            $depth += $isOpener ? 1 : ($text === '}' ? -1 : 0);
            if ($depth === 0) {
                break;
            }

            $inner[] = $part;
        }

        $code = implode(
            '',
            array_map(static fn(array|string $part): string => is_array($part) ? $part[1] : $part, $inner),
        );
        $isName = is_array($inner[0] ?? null) && $inner[0][0] === T_STRING_VARNAME
            && (count($inner) === 1 || ($inner[1] === '[' && end($inner) === ']'));

        return [$code, $isName, $i];
    }

    /**
     * Tokenize a string or heredoc's body as PHP, wrapped so it reads as a string.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     * @param int $last The position of the last token of the string or heredoc's body.
     * @param string $body The string or heredoc's body.
     * @return array{list<array{int, string, int}|string>, string, string} The PHP tokens, and the text added before and
     *     after the body.
     */
    private static function tokenize(File $phpcsFile, int $stackPtr, int $last, string $body): array
    {
        $tokens = $phpcsFile->getTokens();
        $isHeredoc = $tokens[$stackPtr]['code'] === T_START_HEREDOC;
        $closer = $isHeredoc ? $tokens[$last + 1]['orig_content'] ?? $tokens[$last + 1]['content'] ?? '' : '';
        $prefix = '<?php ' . ($isHeredoc ? $tokens[$stackPtr]['content'] : '');
        $suffix = $isHeredoc ? "{$closer};" : '';

        return [token_get_all("{$prefix}{$body}{$suffix}"), $prefix, $suffix];
    }

    /**
     * Check that every variable in a string or heredoc is in braces.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     * @param int $first The position of the first token of the string or heredoc's body.
     * @param int $last The position of the last token of the string or heredoc's body.
     * @param string $body The string or heredoc's body.
     */
    private static function checkBraces(File $phpcsFile, int $stackPtr, int $first, int $last, string $body): void
    {
        [$parts, $prefix, $suffix] = self::tokenize($phpcsFile, $stackPtr, $last, $body);
        [$fixed, $variables] = self::brace($parts);
        if ($variables === []) {
            return;
        }

        $fixed = substr($fixed, strlen($prefix), strlen($fixed) - strlen($prefix) - strlen($suffix));
        $fix = false;
        foreach ($variables as $variable) {
            $fix = $phpcsFile->addFixableError(
                'The variable %s in a string must be in braces.',
                $first,
                self::CODE_MISSING_BRACES,
                [$variable],
            ) || $fix;
        }

        if ($fix) {
            self::replace($phpcsFile, $first, $last, $fixed);
        }
    }

    /**
     * Replace the tokens of a string or heredoc's body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the first token.
     * @param int $last The position of the last token.
     * @param string $content The new content.
     */
    private static function replace(File $phpcsFile, int $first, int $last, string $content): void
    {
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($first, $content);
        for ($i = $first + 1; $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Read a double-quoted string that's just one variable, as in `"{$name}"` or `"$name"`.
     *
     * @param list<array{int, string, int}|string> $parts The string's PHP tokens, after an open tag.
     * @return ?string The variable's code, or null if the string is anything else.
     */
    private static function readLoneVariable(array $parts): ?string
    {
        $last = count($parts) - 2;
        if ($last < 2 || $parts[1] !== '"') {
            return null;
        }

        if (is_array($parts[2]) && $parts[2][0] === T_VARIABLE) {
            [, $braced, $end] = self::readVariable($parts, 2);

            return $end === $last ? $braced : null;
        }

        if (!is_array($parts[2]) || $parts[2][0] !== T_CURLY_OPEN) {
            return null;
        }

        $code = '';
        $depth = 0;
        for ($i = 2; $i <= $last; $i++) {
            $part = $parts[$i];
            if (is_array($part)) {
                $depth += $part[0] === T_CURLY_OPEN ? 1 : 0;
            } else {
                $depth += ['{' => 1, '}' => -1][$part] ?? 0;
            }

            if ($depth === 0) {
                return $i === $last ? substr($code, 1) : null;
            }

            $code .= is_array($part) ? $part[1] : $part;
        }

        return null;
    }

    /**
     * Check whether a string is converted to a string anyway: it's an operand of `.`, the value after `.=`, or what
     * `echo`, `print` or `<?=` writes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of the string's first token.
     * @param int $last The position of the string's last token.
     * @return bool True if it is.
     */
    private static function isConvertedToString(File $phpcsFile, int $first, int $last): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $first - 1, null, true);
        $next = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $last + 1, null, true);
        $previousCode = $tokens[$previous]['code'];
        $nextCode = $tokens[$next]['code'];

        // An operand of `.`, unless the operator on its other side binds more tightly, and takes it instead.
        if ($previousCode === T_STRING_CONCAT || $nextCode === T_STRING_CONCAT) {
            return !in_array($previousCode, self::TIGHTER_BEFORE, true)
                && !in_array($nextCode, self::TIGHTER_AFTER, true);
        }

        // The whole of the value after `.=`, or of what `echo`, `print` or `<?=` writes.
        $isEcho = self::isEchoArgument($phpcsFile, $first);
        $startsValue = in_array($previousCode, [T_CONCAT_EQUAL, T_PRINT], true)
            || ($isEcho && in_array($previousCode, [T_ECHO, T_OPEN_TAG_WITH_ECHO, T_COMMA], true));
        $endsValue = in_array($nextCode, [T_SEMICOLON, T_CLOSE_TAG], true) || ($isEcho && $nextCode === T_COMMA);

        return $startsValue && $endsValue;
    }

    /**
     * Check whether a token is in one of the values an `echo` or `<?=` writes, outside any brackets.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    private static function isEchoArgument(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $stackPtr - 1; $i >= 0; $i--) {
            $code = $tokens[$i]['code'];
            if (in_array($code, [T_ECHO, T_OPEN_TAG_WITH_ECHO], true)) {
                return true;
            }

            if (in_array($code, [T_SEMICOLON, T_OPEN_TAG, T_CLOSE_TAG], true)) {
                return false;
            }

            // Brackets before it are skipped. Brackets around it mean it's not one of the values.
            $opener = $tokens[$i]['parenthesis_opener'] ?? $tokens[$i]['bracket_opener'] ?? null;
            if ($opener !== null && $opener < $i) {
                $i = $opener;
                continue;
            }

            $closer = $tokens[$i]['parenthesis_closer'] ?? $tokens[$i]['bracket_closer'] ?? null;
            if ($closer !== null && $closer > $stackPtr) {
                return false;
            }
        }

        return false;
    }

    /**
     * Rewrite code with braces around each variable interpolated without them.
     *
     * @param list<array{int, string, int}|string> $parts The code's PHP tokens.
     * @return array{string, list<string>} The code, and the variables written without braces, as they're written.
     */
    private static function brace(array $parts): array
    {
        $variables = [];
        $code = '';
        $depth = 0;
        $count = count($parts);
        for ($i = 0; $i < $count; $i++) {
            $part = $parts[$i];
            $text = is_array($part) ? $part[1] : $part;
            if (is_array($part) && in_array($part[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $depth++;
            } elseif ($depth > 0 && $text === '{') {
                $depth++;
            } elseif ($depth > 0 && $text === '}') {
                $depth--;
            }

            if ($depth > 0 || !is_array($part) || $part[0] !== T_VARIABLE) {
                $code .= $text;
                continue;
            }

            [$written, $braced, $i] = self::readVariable($parts, $i);
            $variables[] = $written;
            $code .= "{{$braced}}";
        }

        return [$code, $variables];
    }

    /**
     * Read a variable written without braces, with any property read or array access after it.
     *
     * An array key that isn't a variable or an integer as PHP writes it, as in `$row[id]` or `$row[01]`, is a string
     * there, so it's quoted.
     *
     * @param list<array{int, string, int}|string> $parts The code's PHP tokens.
     * @param int $index The index of the variable.
     * @return array{string, string, int} The variable as it's written, as it's written as code, and the index of its
     * last token.
     */
    private static function readVariable(array $parts, int $index): array
    {
        $written = $parts[$index][1];
        $next = $parts[$index + 1] ?? null;
        if (is_array($next) && in_array($next[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)) {
            $name = is_array($parts[$index + 2] ?? null) ? $parts[$index + 2][1] : '';
            $written .= "{$next[1]}{$name}";

            return [$written, $written, $index + 2];
        }

        if ($next !== '[') {
            return [$written, $written, $index];
        }

        $key = '';
        for ($i = $index + 2; isset($parts[$i]) && $parts[$i] !== ']'; $i++) {
            $key .= is_array($parts[$i]) ? $parts[$i][1] : $parts[$i];
        }

        $code = str_starts_with($key, '$') || (string) (int) $key === $key ? $key : "'{$key}'";

        return ["{$written}[{$key}]", "{$written}[{$code}]", $i];
    }
}
