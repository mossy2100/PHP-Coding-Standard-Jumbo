<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\NamingConventions;

use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Exceptions\RuntimeException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\AbstractVariableSniff;
use PHP_CodeSniffer\Util\Common;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires variables and properties in lowerCamelCaps, with no leading underscore on a variable, and renames a local
 * variable where that's safe.
 *
 * PER Coding Style 3.1 has no rule for variable names, so this is an extra rule. It replaces
 * Squiz.NamingConventions.ValidVariableName, which reports the same, with the same messages and codes, but has no fix:
 * - NotCamelCaps: a variable or parameter not in camel caps. Outside a class, a leading underscore counts against it.
 * - MemberNotCamelCaps: a property not in camel caps, ignoring a leading underscore, where it's declared or used.
 * - StringNotCamelCaps: a variable not in camel caps, in a double-quoted string or heredoc.
 *
 * Squiz's PublicHasUnderscore and PrivateNoUnderscore codes are gone, as Jumbo left them out. Squiz strips a leading
 * underscore inside a class before checking camel caps, as its own convention prefixes private members with one. So a
 * variable or parameter there with one, whose rest is camel caps, is a warning, as Underscore. A property's leading
 * underscore is PERCS31.NamingConventions.ValidPropertyName's.
 *
 * A local variable is renamed throughout its function, as all its uses are there: `$user_name` becomes `$userName`,
 * `$HTTP_CODE` becomes `$httpCode`, and `$_local` becomes `$local`. All of these must hold:
 * - It isn't a parameter, as a caller may pass it by name, nor a closure's `use` variable, a property, a global or a
 *   `static` variable, and isn't at file scope, where other files can see it.
 * - The function doesn't use `compact()`, `extract()`, `get_defined_vars()`, `eval()`, a variable variable, `include`
 *   or `require`, any of which can reach a variable by its name.
 * - No closure, arrow function, function or class inside the function uses the name, as which variable it means
 *   depends on how it's captured.
 * - The new name isn't already used in the function.
 *
 * The rename covers the variable in strings and heredocs, and in `@var` tags in the function. Other names, such as a
 * parameter's or a property's, are reported but not fixed, as renaming them breaks code elsewhere.
 */
class ValidVariableNameSniff extends AbstractVariableSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_CAMEL_CAPS = 'NotCamelCaps';
    public const string CODE_MEMBER_NOT_CAMEL_CAPS = 'MemberNotCamelCaps';
    public const string CODE_STRING_NOT_CAMEL_CAPS = 'StringNotCamelCaps';
    public const string CODE_UNDERSCORE = 'Underscore';

    /**
     * The functions that can reach a variable by its name.
     */
    private const array NAME_FUNCTIONS = ['compact', 'extract', 'get_defined_vars'];

    /**
     * The tokens that can reach a variable by its name, other than those functions.
     */
    private const array NAME_TOKENS = Tokens::INCLUDE_TOKENS
        + [T_EVAL => T_EVAL, T_DOLLAR => T_DOLLAR, T_DOLLAR_OPEN_CURLY_BRACES => T_DOLLAR_OPEN_CURLY_BRACES];

    /**
     * The constructs with their own variables, inside a function.
     */
    private const array NESTED_SCOPES = [
        T_CLOSURE => T_CLOSURE,
        T_FN => T_FN,
        T_FUNCTION => T_FUNCTION,
        T_CLASS => T_CLASS,
        T_ANON_CLASS => T_ANON_CLASS,
        T_INTERFACE => T_INTERFACE,
        T_TRAIT => T_TRAIT,
        T_ENUM => T_ENUM,
    ];

    /**
     * Processes normal variables: a local variable, a parameter, a property read, or a static property.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processVariable(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $content = (string) $tokens[$stackPtr]['content'];
        $varName = ltrim($content, '$');
        if (isset(static::PHP_RESERVED_VARS[$varName])) {
            return;
        }

        self::checkPropertyRead($phpcsFile, $stackPtr);

        // A static property, as in MyClass::$_variable, whose visibility isn't known, so an underscore is ignored.
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($stackPtr - 1), null, true);
        if ($previous !== false && $tokens[$previous]['code'] === T_DOUBLE_COLON) {
            if (!Common::isCamelCaps(self::stripUnderscore($varName), false, true, false)) {
                $error = 'Member variable "%s" is not in valid camel caps format';
                $phpcsFile->addError($error, $stackPtr, self::CODE_MEMBER_NOT_CAMEL_CAPS, [$content]);
            }

            return;
        }

        $isInClass = $phpcsFile->hasCondition($stackPtr, Tokens::OO_SCOPE_TOKENS);
        $checked = ($isInClass && str_starts_with($varName, '_')) ? substr($varName, 1) : $varName;
        if (!Common::isCamelCaps($checked, false, true, false)) {
            $error = 'Variable "%s" is not in valid camel caps format';
            self::report($phpcsFile, $stackPtr, $error, self::CODE_NOT_CAMEL_CAPS, $varName, false);
            return;
        }

        // Inside a class, a leading underscore whose rest is camel caps, which Squiz's convention allowed, on a
        // variable or a parameter that isn't promoted.
        $isPromoted = isset($tokens[$stackPtr]['nested_parenthesis'])
            && PropertyHookHelper::isPropertyVariable($phpcsFile, $stackPtr);
        if ($isInClass && str_starts_with($varName, '_') && !$isPromoted) {
            $error = 'Variable "%s" should not be prefixed with an underscore';
            self::report($phpcsFile, $stackPtr, $error, self::CODE_UNDERSCORE, $varName, true);
        }
    }

    /**
     * Processes class member variables: a property not in camel caps, ignoring a leading underscore.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processMemberVar(File $phpcsFile, int $stackPtr): void
    {
        try {
            $phpcsFile->getMemberProperties($stackPtr);
        } catch (RuntimeException) {
            // A property in an enum is a parse error.
            return;
        }

        $varName = ltrim((string) $phpcsFile->getTokens()[$stackPtr]['content'], '$');
        if (!Common::isCamelCaps(ltrim($varName, '_'), false, true, false)) {
            $error = 'Member variable "%s" is not in valid camel caps format';
            $phpcsFile->addError($error, $stackPtr, self::CODE_MEMBER_NOT_CAMEL_CAPS, [$varName]);
        }
    }

    /**
     * Processes variables in double-quoted strings and heredocs.
     *
     * @param File $phpcsFile The file where this token was found.
     * @param int $stackPtr The position where the token was found.
     */
    protected function processVariableInString(File $phpcsFile, int $stackPtr): void
    {
        $content = (string) $phpcsFile->getTokens()[$stackPtr]['content'];
        $pattern = '|[^\\\]\${?([a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)|';
        if (preg_match_all($pattern, $content, $matches) === 0) {
            return;
        }

        foreach ($matches[1] as $varName) {
            if (!isset(static::PHP_RESERVED_VARS[$varName]) && !Common::isCamelCaps($varName, false, true, false)) {
                $error = 'Variable "%s" is not in valid camel caps format';
                self::report($phpcsFile, $stackPtr, $error, self::CODE_STRING_NOT_CAMEL_CAPS, $varName, false);
            }
        }
    }

    /**
     * Report a property read through `->` or `?->` that isn't in camel caps, ignoring a leading underscore.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable before the operator.
     */
    private static function checkPropertyRead(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $operator = $phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), null, true);
        if (
            $operator === false
            || !in_array($tokens[$operator]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)
        ) {
            return;
        }

        $name = $phpcsFile->findNext(T_WHITESPACE, ($operator + 1), null, true);
        $after = ($name === false) ? false : $phpcsFile->findNext(T_WHITESPACE, ($name + 1), null, true);
        if (
            $name === false || $tokens[$name]['code'] !== T_STRING
            || ($after !== false && $tokens[$after]['code'] === T_OPEN_PARENTHESIS)
        ) {
            return;
        }

        $property = (string) $tokens[$name]['content'];
        if (!Common::isCamelCaps(self::stripUnderscore($property), false, true, false)) {
            $error = 'Member variable "%s" is not in valid camel caps format';
            $phpcsFile->addError($error, $name, self::CODE_MEMBER_NOT_CAMEL_CAPS, [$property]);
        }
    }

    /**
     * Report a variable's name, and rename it throughout its function if that's safe. The rename is made from the
     * variable's first use, so its other uses don't make it again.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable or string.
     * @param string $error The message.
     * @param string $code The code.
     * @param string $varName The name, without the `$`.
     * @param bool $isWarning Whether it's a warning, not an error.
     */
    private static function report(
        File $phpcsFile,
        int $stackPtr,
        string $error,
        string $code,
        string $varName,
        bool $isWarning,
    ): void {
        $newName = self::toCamelCaps($varName);
        $plan = ($newName === null) ? null : self::planRename($phpcsFile, $stackPtr, $varName, $newName);
        if ($plan === null) {
            $isWarning
                ? $phpcsFile->addWarning($error, $stackPtr, $code, [$varName])
                : $phpcsFile->addError($error, $stackPtr, $code, [$varName]);

            return;
        }

        $fix = $isWarning
            ? $phpcsFile->addFixableWarning($error, $stackPtr, $code, [$varName])
            : $phpcsFile->addFixableError($error, $stackPtr, $code, [$varName]);
        // The first reported use: a variable or string, not an @var tag.
        $tokens = $phpcsFile->getTokens();
        $uses = array_filter(
            array_keys($plan),
            static fn(int $pointer): bool => $tokens[$pointer]['code'] !== T_DOC_COMMENT_STRING,
        );
        if (!$fix || reset($uses) !== $stackPtr) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($plan as $pointer => $content) {
            $phpcsFile->fixer->replaceToken($pointer, $content);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Work out a name in camel caps: no leading underscore, the parts between underscores joined, a part all in
     * capitals in lower case, and the first letter in lower case.
     *
     * @param string $varName The name, without the `$`.
     * @return ?string The new name, or null if there's none that's valid.
     */
    private static function toCamelCaps(string $varName): ?string
    {
        $parts = array_values(array_filter(explode('_', $varName), static fn(string $part): bool => $part !== ''));
        $newName = '';
        foreach ($parts as $index => $part) {
            $part = (strtoupper($part) === $part) ? strtolower($part) : $part;
            $newName .= ($index === 0) ? lcfirst($part) : ucfirst($part);
        }

        $isValid = $newName !== '' && $newName !== $varName && $newName !== 'this'
            && !isset(static::PHP_RESERVED_VARS[$newName]) && Common::isCamelCaps($newName, false, true, false);

        return $isValid ? $newName : null;
    }

    /**
     * Work out a rename of a local variable throughout its function, if it's safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of a use of the variable.
     * @param string $varName The name, without the `$`.
     * @param string $newName The new name, without the `$`.
     * @return ?array<int, string> Each token to change, in order, and its new content; or null if it isn't safe.
     */
    private static function planRename(File $phpcsFile, int $stackPtr, string $varName, string $newName): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $function = self::findFunction($tokens[$stackPtr]);
        if ($function === null || !isset($tokens[$function]['scope_opener'], $tokens[$function]['scope_closer'])) {
            return null;
        }

        $opener = $tokens[$function]['scope_opener'];
        $closer = $tokens[$function]['scope_closer'];
        if ($stackPtr <= $opener || $stackPtr >= $closer) {
            return null;
        }

        // A parameter, or a closure's use variable, or a name the new one would clash with.
        $start = $tokens[$function]['parenthesis_opener'] ?? $opener;
        for ($i = $start; $i < $opener; $i++) {
            if (
                $tokens[$i]['code'] === T_VARIABLE
                && in_array($tokens[$i]['content'], ["\${$varName}", "\${$newName}"], true)
            ) {
                return null;
            }
        }

        $nested = [];
        $plan = [];
        for ($i = ($opener + 1); $i < $closer; $i++) {
            $token = $tokens[$i];
            $code = $token['code'];
            if (isset(self::NESTED_SCOPES[$code])) {
                $end = $token['scope_closer'] ?? null;
                if (!is_int($end)) {
                    return null;
                }

                $nested[] = [$i, $end];
            }

            $isNameCall
                = $code === T_STRING && in_array(strtolower((string) $token['content']), self::NAME_FUNCTIONS, true);
            if (isset(self::NAME_TOKENS[$code]) || $isNameCall) {
                return null;
            }

            $change = self::renameIn($phpcsFile, $i, $varName, $newName);
            if ($change === false) {
                return null;
            }

            if ($change === null) {
                continue;
            }

            foreach ($nested as [$from, $to]) {
                if ($i > $from && $i <= $to) {
                    return null;
                }
            }

            $plan[$i] = $change;
        }

        return ($plan === [] || (!isset($plan[$stackPtr]) && !self::isStringUse($tokens[$stackPtr]))) ? null : $plan;
    }

    /**
     * Work out a token's new content for a rename.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @param string $varName The name, without the `$`.
     * @param string $newName The new name, without the `$`.
     * @return false|string|null The new content, null if the token doesn't change, or false if the rename isn't safe.
     */
    private static function renameIn(
        File $phpcsFile,
        int $stackPtr,
        string $varName,
        string $newName,
    ): false|string|null {
        $tokens = $phpcsFile->getTokens();
        $token = $tokens[$stackPtr];
        $content = (string) $token['content'];
        if ($token['code'] === T_VARIABLE) {
            if ($content === "\${$newName}") {
                return false;
            }

            if ($content !== "\${$varName}") {
                return null;
            }

            // A static property of the same name isn't the variable. A global or static declaration makes it unsafe.
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
            $previousCode = ($previous === false) ? null : $tokens[$previous]['code'];
            if ($previousCode === T_DOUBLE_COLON) {
                return null;
            }

            $statement = $tokens[$phpcsFile->findStartOfStatement($stackPtr, T_COMMA)]['code'];

            return ($previousCode === T_STATIC || $statement === T_GLOBAL) ? false : "\${$newName}";
        }

        $isString = in_array($token['code'], [T_DOUBLE_QUOTED_STRING, T_HEREDOC], true);
        if (!$isString && $token['code'] !== T_DOC_COMMENT_STRING) {
            return null;
        }

        $name = preg_quote($varName, '/');
        $next = '(?![a-zA-Z0-9_\x7f-\xff])';
        if ($isString && preg_match('/\$\{?' . preg_quote($newName, '/') . "{$next}/", $content) === 1) {
            return false;
        }

        if ($isString && preg_match("/\\\\\\\$\\{?{$name}{$next}/", $content) === 1) {
            return false;
        }

        $renamed = (string) preg_replace("/(\\\$\\{?){$name}{$next}/", "\${1}{$newName}", $content);

        return ($renamed === $content) ? null : $renamed;
    }

    /**
     * Check whether a token is a string or heredoc, where a variable can be used.
     *
     * @param array<string, mixed> $token The token.
     * @return bool True if it is.
     */
    private static function isStringUse(array $token): bool
    {
        return in_array($token['code'], [T_DOUBLE_QUOTED_STRING, T_HEREDOC], true);
    }

    /**
     * Remove one leading underscore from a name.
     *
     * @param string $name The name.
     * @return string The name without it.
     */
    private static function stripUnderscore(string $name): string
    {
        return str_starts_with($name, '_') ? substr($name, 1) : $name;
    }

    /**
     * Find the function or closure a token's variables belong to.
     *
     * @param array<string, mixed> $token The token.
     * @return ?int The position of the function's or closure's keyword, or null at file scope.
     */
    private static function findFunction(array $token): ?int
    {
        $function = null;
        foreach (is_array($token['conditions'] ?? null) ? $token['conditions'] : [] as $pointer => $code) {
            if (in_array($code, [T_FUNCTION, T_CLOSURE], true)) {
                $function = $pointer;
            }
        }

        return is_int($function) ? $function : null;
    }
}
