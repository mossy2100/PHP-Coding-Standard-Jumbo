<?php

declare(strict_types=1);

namespace PERCS31\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Context;
use PHPCSUtils\Utils\PassedParameters;
use PHPCSUtils\Utils\UseStatements;
use PHPCSUtils\Utils\Variables;

/**
 * Helper class for checking the case of names.
 */
class NamingHelper
{
    /**
     * The tokens findDeclaredNames() finds a name from.
     *
     * @var list<int|string>
     */
    public const array DECLARATION_TOKENS = [
        T_CLASS,
        T_INTERFACE,
        T_TRAIT,
        T_ENUM,
        T_ENUM_CASE,
        T_NAMESPACE,
        T_FUNCTION,
        T_VARIABLE,
        T_AS,
        T_CONST,
        T_STRING,
        T_NAME_FULLY_QUALIFIED,
    ];

    /**
     * Check whether a name is in PascalCase.
     *
     * Section 2.1 of PER Coding Style 3.1 says the first letter of every word is capitalized. PascalCase mixes upper
     * and lower case, so a name with no lower-case letter, such as `FOO`, `HTTP`, `A` or `B2B`, isn't in it. That's
     * UPPER_CASE.
     *
     * @param string $name The name.
     * @return bool True if it starts with a capital, has only letters and digits, and has a lower-case letter.
     */
    public static function isPascalCase(string $name): bool
    {
        return preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) === 1 && preg_match('/[a-z]/', $name) === 1;
    }

    /**
     * Check whether a name is in camelCase.
     *
     * PSR-1 says "Method names MUST be declared in `camelCase`", without defining it. A camelCase name starts with a
     * lower-case letter, and has only letters and digits, so it has no underscores. A name of one word, such as
     * `count`, has no capitals, and passes. An acronym, as in `getHTTP`, passes too, and is left to AcronymCasing.
     *
     * @param string $name The name.
     * @return bool True if it starts with a lower-case letter, and has only letters and digits.
     */
    public static function isCamelCase(string $name): bool
    {
        return preg_match('/^[a-z][A-Za-z0-9]*$/', $name) === 1;
    }

    /**
     * Check whether a name is in upper case: only capitals, digits and underscores, with at least one capital.
     *
     * The underscores can go anywhere, so `__HIDDEN` and `TWO__WORDS` pass. isUpperSnakeCase() is the strict version.
     * Only ASCII letters count, so `CONST_É` isn't in upper case, though strtoupper() leaves it unchanged. A name with
     * no letter, such as `_`, isn't either.
     *
     * @param string $name The name.
     * @return bool True if it is.
     */
    public static function isUpperCase(string $name): bool
    {
        return preg_match('/^[A-Z0-9_]+$/', $name) === 1 && preg_match('/[A-Z]/', $name) === 1;
    }

    /**
     * Check whether a name is in UPPER_SNAKE_CASE: words of capitals and digits, joined by single underscores.
     *
     * PSR-1 says "Class constants MUST be declared in all upper case with underscore separators". A separator only goes
     * between two words, so `_HIDDEN`, `TWO__WORDS` and `TRAILING_` fail. A name of one word, such as `MAX` or `A`,
     * passes.
     *
     * @param string $name The name.
     * @return bool True if it starts with a capital, and has only capitals, digits and single underscores between them.
     */
    public static function isUpperSnakeCase(string $name): bool
    {
        return preg_match('/^[A-Z][A-Z0-9]*(?:_[A-Z0-9]+)*$/', $name) === 1;
    }

    /**
     * Work out a name in camelCase, from the words splitWords() finds: each in lower case, and each after the first
     * starting with a capital. So `user_name` becomes `userName`, `HTTP_CODE` and `HTTPCode` `httpCode`, `equinox_TT`
     * `equinoxTt`, `B2B` `b2b`, and `_local` `local`.
     *
     * @param string $name The name, which can include underscores or a variable's `$`.
     * @return ?string The name in camelCase, or null if there's none, as for `_` or `prix_café`.
     */
    public static function toCamelCase(string $name): ?string
    {
        $newName = '';
        foreach (self::splitWords($name) as $index => $word) {
            $word = strtolower($word);
            $newName .= ($index === 0) ? $word : ucfirst($word);
        }

        return self::isCamelCase($newName) ? $newName : null;
    }

    /**
     * Check whether a name has an acronym in capitals.
     *
     * An acronym is a word, as splitWords() finds them, with no lower-case letter and at least two capitals, so
     * `AICodingStandard`, `IHeartAI`, `HTTP2Client` and `B2BOrder` each have one. A single capital, with or without
     * digits, is an initial, not an acronym, as in `ClassA`, `EDayOfWeek`, `sizeA1` or `V8Engine`.
     *
     * @param string $name The name, which can include underscores or a variable's `$`.
     * @return bool True if it has one.
     */
    public static function hasAcronym(string $name): bool
    {
        foreach (self::splitWords($name) as $word) {
            if (preg_match('/[a-z]/', $word) === 0 && preg_match_all('/[A-Z]/', $word) >= 2) {
                return true;
            }
        }

        return false;
    }

    /**
     * Split a name into words. A variable's `$` is ignored, and underscores separate parts, each split on its own,
     * working back from its last character:
     * - Digits at the end of a word belong to it.
     *
     * - Before them, a capital: the word is the run of capitals it ends, with any digits among them.
     * - Before them, a lower-case letter: the word goes back to the capital that starts it, which is included, or to a
     *   digit, which isn't, as it belongs to the word before.
     * - Digits at the start of a part have no word before them, so they belong to the word after.
     *
     * So `HTTPClient` is `HTTP` and `Client`, `HTTP2Supported` is `HTTP2` and `Supported`, `getIDs` is `get`, `I` and
     * `Ds`, `B2B` is `B2B`, `utf8Encode` is `utf8` and `Encode`, and `user_2fa` is `user` and `2fa`.
     *
     * @param string $name The name.
     * @return list<string> The words, in order.
     */
    public static function splitWords(string $name): array
    {
        $words = [];
        foreach (explode('_', ltrim($name, '$')) as $part) {
            if ($part !== '') {
                array_push($words, ...self::splitPart($part));
            }
        }

        return $words;
    }

    /**
     * Split a part of a name, with no underscores, into words, as splitWords() describes.
     *
     * @param string $part The part.
     * @return list<string> The words, in order.
     */
    private static function splitPart(string $part): array
    {
        $words = [];
        $end = strlen($part);
        while ($end > 0) {
            $start = $end;
            while ($start > 0 && self::isDigit($part[($start - 1)])) {
                $start--;
            }

            if ($start > 0 && self::isCapital($part[($start - 1)])) {
                while ($start > 0 && (self::isCapital($part[($start - 1)]) || self::isDigit($part[($start - 1)]))) {
                    $start--;
                }
            } elseif ($start > 0) {
                while ($start > 0 && !self::isCapital($part[($start - 1)]) && !self::isDigit($part[($start - 1)])) {
                    $start--;
                }

                // The capital that starts the word belongs to it.
                if ($start > 0 && self::isCapital($part[($start - 1)])) {
                    $start--;
                }
            } elseif ($words !== []) {
                // Digits at the start of the part belong to the word after them.
                $words[0] = substr($part, 0, $end) . $words[0];
                break;
            }

            array_unshift($words, substr($part, $start, ($end - $start)));
            $end = $start;
        }

        return $words;
    }

    /**
     * Check whether a character is an ASCII capital. ctype_upper() can depend on the locale, and take a byte of a
     * character outside ASCII as one.
     *
     * @param string $char The character.
     * @return bool True if it is.
     */
    private static function isCapital(string $char): bool
    {
        return $char >= 'A' && $char <= 'Z';
    }

    /**
     * Check whether a character is an ASCII digit.
     *
     * @param string $char The character.
     * @return bool True if it is.
     */
    private static function isDigit(string $char): bool
    {
        return $char >= '0' && $char <= '9';
    }

    /**
     * Find the names a token declares: a class-like's, enum case's, namespace's, function's or method's name after its
     * keyword, each constant's in a `const` statement, the name given to `define()`, an import or trait alias, or a
     * variable, which can be a property or a parameter. A variable read statically, as in `self::$count`, or one of
     * PHP's reserved variables, such as `$_GET`, isn't one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of one of DECLARATION_TOKENS.
     * @return list<int> The names' positions.
     */
    public static function findDeclaredNames(File $phpcsFile, int $stackPtr): array
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_CONST) {
            return self::findConstantNames($phpcsFile, $stackPtr);
        }

        $namePtr = self::findDeclaredName($phpcsFile, $stackPtr);

        return $namePtr === false ? [] : [$namePtr];
    }

    /**
     * Find the names in a `const` statement: each token before an `=` at the statement's own level, not one inside a
     * value. A statement can declare several, as in `const A = 1, B = 2;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constPtr The position of `const`.
     * @return list<int> The positions of the names, or none if the statement is incomplete.
     */
    public static function findConstantNames(File $phpcsFile, int $constPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        for ($i = ($constPtr + 1); $i < $phpcsFile->numTokens; $i++) {
            if ($tokens[$i]['code'] === T_SEMICOLON) {
                return $names;
            }

            // Skip anything in brackets, such as an array, a call's arguments or the body of a closure (PHP 8.5), so
            // only the statement's own `=` and `;` count.
            $closer = TokenHelper::findCloser($tokens[$i]);
            if ($closer !== null && $closer > $i) {
                $i = $closer;
                continue;
            }

            if ($tokens[$i]['code'] !== T_EQUAL) {
                continue;
            }

            $namePtr = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($i - 1), $constPtr, true);
            if ($namePtr !== false) {
                $names[] = $namePtr;
            }
        }

        return [];
    }

    /**
     * Find the alias of a constant after an `as`, as in `use const Foo\BAR as BAZ;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $asPtr The position of `as`.
     * @return false|int The alias's position, or false if this `as` doesn't give a constant an alias.
     */
    public static function findConstantAlias(File $phpcsFile, int $asPtr): false|int
    {
        return self::findImportAlias($phpcsFile, $asPtr, 'const');
    }

    /**
     * Find the alias after an `as` in an import of a given type: `name` for a class or namespace, as in
     * `use Foo\Bar as Baz;`, `function`, or `const`. A group use counts.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $asPtr The position of `as`.
     * @param string $type The type of import: `name`, `function` or `const`.
     * @return false|int The alias's position, or false if this `as` doesn't give an import of that type an alias.
     */
    public static function findImportAlias(File $phpcsFile, int $asPtr, string $type): false|int
    {
        $tokens = $phpcsFile->getTokens();
        if (Context::inForeachCondition($phpcsFile, $asPtr) === 'as') {
            return false;
        }

        $usePtr = $phpcsFile->findPrevious(T_USE, ($asPtr - 1));
        if ($usePtr === false || !UseStatements::isImportUse($phpcsFile, $usePtr)) {
            return false;
        }

        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($asPtr + 1), null, true);
        if ($namePtr === false || $tokens[$namePtr]['code'] !== T_STRING) {
            return false;
        }

        $imports = UseStatements::splitImportUseStatement($phpcsFile, $usePtr);

        return isset($imports[$type][$tokens[$namePtr]['content']]) ? $namePtr : false;
    }

    /**
     * Find the alias a trait's `use` gives a method after an `as`, as in `go as goNow;` or `go as protected goNow;`.
     *
     * One that only changes the visibility, as in `go as protected;`, gives none.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $asPtr The position of `as`.
     * @return false|int The alias's position, or false if this `as` doesn't give a trait method an alias.
     */
    public static function findTraitAlias(File $phpcsFile, int $asPtr): false|int
    {
        $tokens = $phpcsFile->getTokens();
        if (Context::inForeachCondition($phpcsFile, $asPtr) === 'as') {
            return false;
        }

        $usePtr = $phpcsFile->findPrevious(T_USE, ($asPtr - 1));
        if ($usePtr === false || !UseStatements::isTraitUse($phpcsFile, $usePtr)) {
            return false;
        }

        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS + Tokens::METHOD_MODIFIERS, ($asPtr + 1), null, true);

        return $namePtr !== false && $tokens[$namePtr]['code'] === T_STRING ? $namePtr : false;
    }

    /**
     * Find the name given to a call to `define()`, as Generic.NamingConventions.UpperCaseConstantName does.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of a name that could be `define`.
     * @return false|int The name's position, which holds a quoted string, or false if there's nothing to check.
     */
    public static function findDefinedConstantName(File $phpcsFile, int $stackPtr): false|int
    {
        $tokens = $phpcsFile->getTokens();
        if (strtolower(ltrim($tokens[$stackPtr]['content'], '\\')) !== 'define') {
            return false;
        }

        $notCalls = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW, T_FUNCTION];
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
        if ($previous !== false && in_array($tokens[$previous]['code'], $notCalls, true)) {
            return false;
        }

        $name = PassedParameters::getParameter($phpcsFile, $stackPtr, 1, 'constant_name');
        if ($name === false || !is_int($name['start']) || !is_int($name['end'])) {
            return false;
        }

        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $name['start'], ($name['end'] + 1), true);

        return $namePtr !== false && $tokens[$namePtr]['code'] === T_CONSTANT_ENCAPSED_STRING ? $namePtr : false;
    }

    /**
     * Find the token holding the name a token declares.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword or variable.
     * @return false|int The name's position, or false if there's none to check.
     */
    private static function findDeclaredName(File $phpcsFile, int $stackPtr): false|int
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];
        if ($code === T_VARIABLE) {
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($stackPtr - 1), null, true);
            $isStaticAccess = $previous !== false && $tokens[$previous]['code'] === T_DOUBLE_COLON;

            return $isStaticAccess || Variables::isPHPReservedVarName($tokens[$stackPtr]['content'])
                ? false
                : $stackPtr;
        }

        if ($code === T_AS) {
            return self::findAlias($phpcsFile, $stackPtr);
        }

        if ($code === T_STRING || $code === T_NAME_FULLY_QUALIFIED) {
            return self::findDefinedConstantName($phpcsFile, $stackPtr);
        }

        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($stackPtr + 1), null, true);

        // A function that returns by reference has a `&` before its name.
        if ($namePtr !== false && $tokens[$namePtr]['code'] === T_BITWISE_AND) {
            $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($namePtr + 1), null, true);
        }

        if ($namePtr === false) {
            return false;
        }

        $nameCode = $tokens[$namePtr]['code'];
        $isName = $nameCode === T_STRING || ($code === T_NAMESPACE && $nameCode === T_NAME_QUALIFIED);

        return $isName ? $namePtr : false;
    }

    /**
     * Find the alias after an `as` in an import or a trait's `use`. A trait's `as` might only change a method's
     * visibility, and give no alias.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `as`.
     * @return false|int The alias's position, or false if there's nothing to check.
     */
    private static function findAlias(File $phpcsFile, int $stackPtr): false|int
    {
        $tokens = $phpcsFile->getTokens();

        if (Context::inForeachCondition($phpcsFile, $stackPtr) === 'as') {
            return false;
        }

        $skip = Tokens::EMPTY_TOKENS + Tokens::METHOD_MODIFIERS;
        $namePtr = $phpcsFile->findNext($skip, ($stackPtr + 1), null, true);
        if ($namePtr === false || $tokens[$namePtr]['code'] !== T_STRING) {
            return false;
        }

        return $namePtr;
    }
}
