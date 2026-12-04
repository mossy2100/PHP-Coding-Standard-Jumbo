<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\NamingConventions;

use PERCS31\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\Scopes;
use PHPCSUtils\Utils\TextStrings;

/**
 * Checks constant names: class constants in UPPER_SNAKE_CASE, except in an enum, where PascalCase is also allowed, and
 * recommended.
 *
 * PSR-1, which PER Coding Style 3.1 requires in section 2.1, says "Class constants MUST be declared in all upper case
 * with underscore separators". An underscore that separates nothing breaks that, so each name is checked for one at
 * the start, as LeadingUnderscore, two or more in a row between words, as DoubleUnderscore, and one at the end, as
 * TrailingUnderscore. Two or more at the start or the end only get the code for that end. That also covers section
 * 4.3's "constant names MUST NOT be prefixed with a single underscore". The checks apply to a name of any case, so
 * `max__size` gets the case error and DoubleUnderscore. The case error is only for a name with a character other than
 * a capital, digit or underscore, so `__HIDDEN`, `_2A` and `_` only get LeadingUnderscore. Only ASCII letters count,
 * so `IS_CAFé` gets the case error.
 *
 * It replaces Generic.NamingConventions.UpperCaseConstantName, from PSR-1, which requires every constant name in upper
 * case, though PSR-1 only requires it of class constants, checks only the first name in `const A = 1, b = 2;`, and
 * takes `IS_CAFé` as upper case. So:
 * - A global constant, from `const` or `define()`, isn't checked by default. Set checkGlobalConstants to check it, and
 *   any alias of a constant, for its case, as GlobalConstantNotUpperCase, and its underscores.
 * - PER Coding Style 3.1, section 9, says constants in an enum MAY use either PascalCase or UPPER_CASE, and PascalCase
 *   is RECOMMENDED. So for an enum constant, this sniff allows PascalCase, reports UPPER_CASE with a warning, and
 *   anything else, such as camelCase or `Default_Colour`, with an error. A name with no lower-case letter, such as
 *   `OK` or `A`, is UPPER_CASE. An acronym in capitals in a PascalCase name, as in `HTTPStatus`, isn't reported here.
 *   AcronymCasing warns about it.
 */
class ValidConstantNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_LEADING_UNDERSCORE = 'LeadingUnderscore';
    public const string CODE_DOUBLE_UNDERSCORE = 'DoubleUnderscore';
    public const string CODE_TRAILING_UNDERSCORE = 'TrailingUnderscore';
    public const string CODE_CLASS_CONSTANT_NOT_UPPER_CASE = 'ClassConstantNotUpperCase';
    public const string CODE_GLOBAL_CONSTANT_NOT_UPPER_CASE = 'GlobalConstantNotUpperCase';
    public const string CODE_ENUM_CONSTANT_NOT_PASCAL_CASE = 'EnumConstantNotPascalCase';
    public const string CODE_ENUM_CONSTANT_INVALID_CASE = 'EnumConstantInvalidCase';

    /**
     * Whether to check global constants too: from `const` or `define()`, and aliases of constants, for being in
     * UPPER_CASE, and for their underscores. PER doesn't require either.
     */
    public bool $checkGlobalConstants = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CONST, T_STRING, T_NAME_FULLY_QUALIFIED, T_AS];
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
        if ($tokens[$stackPtr]['code'] === T_AS) {
            $aliasPtr = $this->checkGlobalConstants ? NamingHelper::findConstantAlias($phpcsFile, $stackPtr) : false;
            if ($aliasPtr !== false) {
                $error = 'Global constant name "%s" must be in UPPER_CASE';
                $name = $tokens[$aliasPtr]['content'];
                self::checkUpperCase($phpcsFile, $aliasPtr, $name, $error, self::CODE_GLOBAL_CONSTANT_NOT_UPPER_CASE);
            }

            return;
        }

        if ($tokens[$stackPtr]['code'] !== T_CONST) {
            // Anything else is a name that could be `define`.
            $namePtr
                = $this->checkGlobalConstants ? NamingHelper::findDefinedConstantName($phpcsFile, $stackPtr) : false;
            if ($namePtr !== false) {
                $error = 'Global constant name "%s" must be in UPPER_CASE';
                // A name with a namespace defines the constant in it, so only the part after the last `\` is its name.
                $parts = explode('\\', TextStrings::stripQuotes($tokens[$namePtr]['content']));
                $name = end($parts);
                self::checkUpperCase($phpcsFile, $namePtr, $name, $error, self::CODE_GLOBAL_CONSTANT_NOT_UPPER_CASE);
            }

            return;
        }

        $isClassConstant = Scopes::isOOConstant($phpcsFile, $stackPtr);
        if (!$isClassConstant && !$this->checkGlobalConstants) {
            return;
        }

        $isEnum = $isClassConstant && Scopes::validDirectScope($phpcsFile, $stackPtr, T_ENUM) !== false;
        foreach (NamingHelper::findConstantNames($phpcsFile, $stackPtr) as $namePtr) {
            $name = $tokens[$namePtr]['content'];
            if ($isEnum) {
                self::checkEnumConstant($phpcsFile, $namePtr, $name);
            } elseif ($isClassConstant) {
                $error = 'Class constant name "%s" must be in UPPER_CASE';
                self::checkUpperCase($phpcsFile, $namePtr, $name, $error, self::CODE_CLASS_CONSTANT_NOT_UPPER_CASE);
            } else {
                $error = 'Global constant name "%s" must be in UPPER_CASE';
                self::checkUpperCase($phpcsFile, $namePtr, $name, $error, self::CODE_GLOBAL_CONSTANT_NOT_UPPER_CASE);
            }
        }
    }

    /**
     * Report the underscores in a constant's name that separate nothing: one or more at the start, two or more in a row
     * between words, and one or more at the end. Each is reported once.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the name.
     * @param string $name The name, without quotes.
     */
    private static function checkUnderscores(File $phpcsFile, int $namePtr, string $name): void
    {
        $words = trim($name, '_');
        if (str_starts_with($name, '_')) {
            $error = 'Constant name "%s" must not start with an underscore';
            $phpcsFile->addError($error, $namePtr, self::CODE_LEADING_UNDERSCORE, [$name]);
        }

        if (str_contains($words, '__')) {
            $error = 'Constant name "%s" must not have two or more underscores in a row';
            $phpcsFile->addError($error, $namePtr, self::CODE_DOUBLE_UNDERSCORE, [$name]);
        }

        if ($words !== '' && str_ends_with($name, '_')) {
            $error = 'Constant name "%s" must not end with an underscore';
            $phpcsFile->addError($error, $namePtr, self::CODE_TRAILING_UNDERSCORE, [$name]);
        }
    }

    /**
     * Check that a constant's name is in UPPER_SNAKE_CASE: in upper case, and with no stray underscores.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the name.
     * @param string $name The name, without quotes.
     * @param string $error The message if it isn't in upper case.
     * @param string $code The code if it isn't in upper case.
     */
    private static function checkUpperCase(
        File $phpcsFile,
        int $namePtr,
        string $name,
        string $error,
        string $code,
    ): void {
        if (NamingHelper::isUpperSnakeCase($name)) {
            return;
        }

        if (self::hasCaseError($name)) {
            $phpcsFile->addError($error, $namePtr, $code, [$name]);
        }

        self::checkUnderscores($phpcsFile, $namePtr, $name);
    }

    /**
     * Check an enum constant's name: PascalCase passes, upper case gets a warning, and anything else an error. Its
     * underscores are checked as any constant's are.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the constant's name.
     * @param string $name The name.
     */
    private static function checkEnumConstant(File $phpcsFile, int $namePtr, string $name): void
    {
        if (NamingHelper::isPascalCase($name)) {
            return;
        }

        if (self::hasCaseError($name)) {
            $phpcsFile->addError(
                'Enum constant name "%s" must be in PascalCase or UPPER_CASE',
                $namePtr,
                self::CODE_ENUM_CONSTANT_INVALID_CASE,
                [$name],
            );
        } else {
            $phpcsFile->addWarning(
                'Enum constant name "%s" should be in PascalCase',
                $namePtr,
                self::CODE_ENUM_CONSTANT_NOT_PASCAL_CASE,
                [$name],
            );
        }

        if (!NamingHelper::isUpperSnakeCase($name)) {
            self::checkUnderscores($phpcsFile, $namePtr, $name);
        }
    }

    /**
     * Check whether a name that isn't in UPPER_SNAKE_CASE has a case problem, not only a stray underscore: it isn't in
     * upper case, and has a character other than a digit or an underscore. So `__HIDDEN`, `_2A` and `_` don't.
     *
     * @param string $name The name.
     * @return bool True if it has.
     */
    private static function hasCaseError(string $name): bool
    {
        return !NamingHelper::isUpperCase($name) && preg_match('/[^0-9_]/', $name) === 1;
    }
}
