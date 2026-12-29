<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use Jumbo\Sniffs\Formatting\ExpressionFormatSniff;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for Jumbo.Formatting.ExpressionFormat's checks of the variables in double-quoted strings and heredocs.
 *
 * - Braces: around every variable, as in `"Hi {$name}"`, or only where they're needed, as in `"{$size}px"`. A variable
 *   written without braces, `$name`, takes one property read or array access after it, so `"$user->name"` becomes
 *   `"{$user->name}"`. An unquoted array key is a string there, so `"$row[id]"` becomes `"{$row['id']}"`.
 * - No `${...}`, which PHP 8.2 deprecated. `"${name}"` becomes `"{$name}"`, and `"${name['key']}"` becomes
 *   `"{$name['key']}"`. Any other expression inside is a variable variable, and becomes `{${expression}}`, which means
 *   the same.
 * - No quotes around a string that's just one variable, as in `"{$name}"` or `"$name"`, where it's converted to a
 *   string anyway: the value after `.=`, or what `echo`, `print` or `<?=` writes. So `$a .= "{$b}"` becomes `$a .= $b`.
 *   An operand of `.` is joined to the strings beside it instead.
 */
readonly class InterpolationHelper
{
    /**
     * Constructor.
     *
     * @param bool $checkBraces Whether to check the braces of the variables already in a string.
     * @param bool $requireBraces Whether every variable gets braces, or only one that needs them.
     * @param bool $removeUnnecessaryQuotes Whether to remove the quotes around a string that's just one variable, where
     * it's converted to a string anyway.
     */
    public function __construct(
        private bool $checkBraces = true,
        private bool $requireBraces = true,
        private bool $removeUnnecessaryQuotes = true,
    ) {}

    /**
     * Check the variables in a double-quoted string or heredoc.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     */
    public function check(File $phpcsFile, int $stackPtr): void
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
                    ExpressionFormatSniff::CODE_UNNECESSARY_QUOTES,
                    [$variable],
                );
                if ($fix) {
                    FixerHelper::replaceRange($phpcsFile, $first, $last, $variable);
                }

                return;
            }
        }

        if (self::checkDollarBraces($phpcsFile, $stackPtr, $first, $last, $body)) {
            return;
        }

        if ($this->checkBraces) {
            $this->checkVariables($phpcsFile, $stackPtr, $first, $last, $body);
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
            $code = self::appendBraced($code, $isName ? "\${$innerCode}" : "\${{$innerCode}}");
        }

        if ($found === []) {
            return false;
        }

        $fix = false;
        foreach ($found as $written) {
            $fix = $phpcsFile->addFixableError(
                'The syntax %s in a string is deprecated, so it must be written with the $ inside the braces.',
                $first,
                ExpressionFormatSniff::CODE_DOLLAR_BRACES,
                [$written],
            ) || $fix;
        }

        if (!$fix) {
            return false;
        }

        $fixed = substr($code, strlen($prefix), strlen($code) - strlen($prefix) - strlen($suffix));
        FixerHelper::replaceRange($phpcsFile, $first, $last, $fixed);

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
        $end = self::findClosingBrace($parts, $index);
        $inner = array_slice($parts, $index + 1, $end - $index - 1);
        $code = implode(
            '',
            array_map(static fn(array|string $part): string => is_array($part) ? $part[1] : $part, $inner),
        );
        $isName = is_array($inner[0] ?? null) && $inner[0][0] === T_STRING_VARNAME
            && (count($inner) === 1 || ($inner[1] === '[' && end($inner) === ']'));

        return [$code, $isName, $end];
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
     * Check the braces of each variable in a string or heredoc.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the string's first token, or the heredoc's opener.
     * @param int $first The position of the first token of the string or heredoc's body.
     * @param int $last The position of the last token of the string or heredoc's body.
     * @param string $body The string or heredoc's body.
     */
    private function checkVariables(File $phpcsFile, int $stackPtr, int $first, int $last, string $body): void
    {
        [$parts, $prefix, $suffix] = self::tokenize($phpcsFile, $stackPtr, $last, $body);
        [$fixed, $variables] = $this->correct($parts);
        if ($variables === []) {
            return;
        }

        $error = $this->requireBraces
            ? 'The variable %s in a string must be in braces.'
            : 'The variable %s in a string doesn\'t need braces.';
        $code = $this->requireBraces
            ? ExpressionFormatSniff::CODE_MISSING_BRACES
            : ExpressionFormatSniff::CODE_UNNECESSARY_BRACES;
        $fix = false;
        foreach ($variables as $variable) {
            $fix = $phpcsFile->addFixableError($error, $first, $code, [$variable]) || $fix;
        }

        if ($fix) {
            $fixed = substr($fixed, strlen($prefix), strlen($fixed) - strlen($prefix) - strlen($suffix));
            FixerHelper::replaceRange($phpcsFile, $first, $last, $fixed);
        }
    }

    /**
     * Write a double-quoted string with the braces its variables should have, if they're checked.
     *
     * @param string $literal The string, with its quotes.
     * @return string The string.
     */
    public function correctLiteral(string $literal): string
    {
        if (!$this->checkBraces) {
            return $literal;
        }

        return substr($this->correct(token_get_all("<?php {$literal}"))[0], strlen('<?php '));
    }

    /**
     * Write a variable as it goes in a string: without braces if they aren't required and it can be, or otherwise in
     * braces.
     *
     * @param string $code The variable's code outside a string, as in `$row['id']`.
     * @return array{string, bool} The variable, and whether it's written without braces, which it may still need where
     * it is.
     */
    public function write(string $code): array
    {
        $simple = $this->requireBraces ? null : self::simplify($code);

        return $simple === null ? ["{{$code}}", false] : [$simple, true];
    }

    /**
     * Check whether a variable already in a string keeps its braces, or lack of them.
     *
     * @return bool True if it does.
     */
    public function keepsBraces(): bool
    {
        return !$this->checkBraces;
    }

    /**
     * Check whether a variable written without braces needs them where it is, as in `"{$size}px"`.
     *
     * @param string $variable The variable, without braces.
     * @param string $before The string's code before it.
     * @param string $after The string's code after it.
     * @return bool True if it does.
     */
    public static function needsBraces(string $variable, string $before, string $after): bool
    {
        // A `{` straight before a variable would be read as its brace.
        if (str_ends_with($before, '{')) {
            return true;
        }

        // Only one property read or array access is taken, so nothing after an array access can be part of it.
        return match (true) {
            str_ends_with($variable, ']') => false,
            str_contains($variable, '->') => preg_match('/^[A-Za-z0-9_\x80-\xff]/', $after) === 1,
            default => preg_match('/^([A-Za-z0-9_\x80-\xff\[]|\??->[A-Za-z_\x80-\xff])/', $after) === 1,
        };
    }

    /**
     * Add a variable in braces to a string's code. A `$` straight before it is escaped, as `${` starts a variable
     * variable.
     *
     * @param string $code The string's code so far.
     * @param string $variable The variable's code outside a string.
     * @return string The code.
     */
    public static function appendBraced(string $code, string $variable): string
    {
        if (preg_match('/(?<!\\\\)(?:\\\\\\\\)*\$$/D', $code) === 1) {
            $code = substr($code, 0, -1) . '\\$';
        }

        return "{$code}{{$variable}}";
    }

    /**
     * Write a variable without braces, if it can be: a variable, with no more than one property read or array access.
     *
     * @param string $code The variable's code outside a string, as in `$row['id']`.
     * @return ?string How it's written, as in `$row[id]`, or null if it needs braces wherever it is.
     */
    private static function simplify(string $code): ?string
    {
        $name = '[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*';
        if (preg_match("/^\\\${$name}(\\??->{$name})?$/D", $code) === 1) {
            return $code;
        }

        if (preg_match("/^(\\\${$name})\\[(['\"]?)(.+)\\2\\]$/D", $code, $match) !== 1) {
            return null;
        }

        // Without braces, a key is written without quotes: a name, an integer as PHP writes it, or a variable.
        [, $variable, $quote, $key] = $match;
        $isKey = $quote === ''
            ? (string) (int) $key === $key || preg_match("/^\\\${$name}$/D", $key) === 1
            : preg_match("/^{$name}$/D", $key) === 1;

        return $isKey ? "{$variable}[{$key}]" : null;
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

        if (self::findClosingBrace($parts, 2) !== $last) {
            return null;
        }

        $inner = array_slice($parts, 3, $last - 3);

        return implode(
            '',
            array_map(static fn(array|string $part): string => is_array($part) ? $part[1] : $part, $inner),
        );
    }

    /**
     * Check whether a string is converted to a string anyway: it's the value after `.=`, or what `echo`, `print` or
     * `<?=` writes.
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
            $opener = TokenHelper::findOpener($tokens[$i]);
            if ($opener !== null) {
                $i = $opener;
                continue;
            }

            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $stackPtr) {
                return false;
            }
        }

        return false;
    }

    /**
     * Rewrite code with the braces each interpolated variable should have.
     *
     * @param list<array{int, string, int}|string> $parts The code's PHP tokens.
     * @return array{string, list<string>} The code, and the variables that changed, as they're written.
     */
    private function correct(array $parts): array
    {
        $texts = array_map(static fn(array|string $part): string => is_array($part) ? $part[1] : $part, $parts);
        $variables = [];
        $code = '';
        $count = count($parts);
        for ($i = 0; $i < $count; $i++) {
            $id = is_array($parts[$i]) ? $parts[$i][0] : null;
            if ($id === T_VARIABLE && $this->requireBraces) {
                [$written, $variable, $i] = self::readVariable($parts, $i);
                $variables[] = $written;
                $code = self::appendBraced($code, $variable);
                continue;
            }

            if (!in_array($id, [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $code .= $texts[$i];
                continue;
            }

            $end = self::findClosingBrace($parts, $i);
            $written = implode('', array_slice($texts, $i, $end - $i + 1));
            $simple = $id === T_CURLY_OPEN && !$this->requireBraces ? self::simplify(substr($written, 1, -1)) : null;
            $after = implode('', array_slice($texts, $end + 1, 2));
            if ($simple !== null && !self::needsBraces($simple, $code, $after)) {
                $variables[] = $written;
                $written = $simple;
            }

            $code .= $written;
            $i = $end;
        }

        return [$code, $variables];
    }

    /**
     * Find the `}` that closes a `{$` or `${` in a string.
     *
     * @param list<array{int, string, int}|string> $parts The code's PHP tokens.
     * @param int $index The index of the opening brace.
     * @return int The index of the closing one.
     */
    private static function findClosingBrace(array $parts, int $index): int
    {
        $depth = 0;
        $last = count($parts) - 1;
        for ($i = $index; $i < $last; $i++) {
            $part = $parts[$i];
            $isOpener = $part === '{'
                || (is_array($part) && in_array($part[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true));
            $depth += $isOpener ? 1 : ($part === '}' ? -1 : 0);
            if ($depth === 0) {
                break;
            }
        }

        return $i;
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
