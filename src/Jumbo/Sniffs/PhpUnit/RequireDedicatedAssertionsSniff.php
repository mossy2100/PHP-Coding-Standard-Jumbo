<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PhpUnit;

use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\PhpUnitHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires PHPUnit's dedicated assertions: `assertNull($a)`, not `assertSame(null, $a)`, and `assertIsInt($a)`, not
 * `assertTrue(is_int($a))`, for clearer failure messages.
 *
 * PER Coding Style 3.1 has no rules for tests, so this is an extra rule. It has two checks, after
 * PhpCollective.Testing.AssertPrimitives and php-cs-fixer's `php_unit_dedicate_assert`:
 * - InvalidAssert: `assertSame()` with `null`, `true` or `false` as its first argument, which must be the whole
 *   argument. With a comment before the second argument, it's reported but not fixed.
 * - DedicatedAssertion: `assertTrue()` or `assertFalse()` of a check that has its own assertion, such as `is_int()` for
 *   `assertIsInt()` or `assertIsNotInt()`, or `array_key_exists()` for `assertArrayHasKey()`. "Failed asserting that
 *   'abc' is of type int" says more than "Failed asserting that false is true". Only exact equivalents are fixed:
 *   `is_nan()` and `is_finite()` have no negative, `is_resource()` differs on a closed resource, and `empty()` and
 *   `in_array()` aren't checked.
 *
 * A test class is one that extends `PHPUnit\Framework\TestCase`. Both checks cover a call to the class's own method,
 * however it's written: `$this->`, `self::` or `static::`.
 */
class RequireDedicatedAssertionsSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_INVALID_ASSERT = 'InvalidAssert';
    public const string CODE_DEDICATED_ASSERTION = 'DedicatedAssertion';

    /**
     * The assertion for each value that has one, by its token.
     *
     * @var array<int|string, string>
     */
    private const array PRIMITIVES = [T_NULL => 'assertNull', T_TRUE => 'assertTrue', T_FALSE => 'assertFalse'];

    /**
     * The checks with their own assertions, by lower-case name: the assertion for `assertTrue()`, and for
     * `assertFalse()`, or null if there's no exact one.
     *
     * @var array<string, array{string, ?string}>
     */
    private const array ASSERTIONS = [
        'is_array' => ['assertIsArray', 'assertIsNotArray'],
        'is_bool' => ['assertIsBool', 'assertIsNotBool'],
        'is_callable' => ['assertIsCallable', 'assertIsNotCallable'],
        'is_float' => ['assertIsFloat', 'assertIsNotFloat'],
        'is_int' => ['assertIsInt', 'assertIsNotInt'],
        'is_iterable' => ['assertIsIterable', 'assertIsNotIterable'],
        'is_null' => ['assertNull', 'assertNotNull'],
        'is_numeric' => ['assertIsNumeric', 'assertIsNotNumeric'],
        'is_object' => ['assertIsObject', 'assertIsNotObject'],
        'is_scalar' => ['assertIsScalar', 'assertIsNotScalar'],
        'is_string' => ['assertIsString', 'assertIsNotString'],
        'is_nan' => ['assertNan', null],
        'is_finite' => ['assertFinite', null],
        'is_infinite' => ['assertInfinite', null],
        'file_exists' => ['assertFileExists', 'assertFileDoesNotExist'],
        'is_dir' => ['assertDirectoryExists', 'assertDirectoryDoesNotExist'],
        'is_readable' => ['assertIsReadable', 'assertIsNotReadable'],
        'is_writable' => ['assertIsWritable', 'assertIsNotWritable'],
        'array_key_exists' => ['assertArrayHasKey', 'assertArrayNotHasKey'],
    ];

    /**
     * Returns the token types that this sniff is interested in.
     *
     * @return list<int|string> The token types.
     */
    public function register(): array
    {
        return [T_FUNCTION];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (self::isTest($phpcsFile, $stackPtr)) {
            self::checkAssertions($phpcsFile, $stackPtr);
        }
    }

    /**
     * Check whether a method is in a PHPUnit test class.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` keyword.
     * @return bool True if it is.
     */
    private static function isTest(File $phpcsFile, int $stackPtr): bool
    {
        foreach ($phpcsFile->getTokens()[$stackPtr]['conditions'] as $ptr => $code) {
            if ($code === T_CLASS && PhpUnitHelper::isTestCase($phpcsFile, $ptr)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Report each assertion in a method that has a dedicated one, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` keyword.
     */
    private static function checkAssertions(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return;
        }

        for ($i = $opener + 1; $i < $closer; $i++) {
            $name = strtolower($tokens[$i]['content']);
            if ($tokens[$i]['code'] !== T_STRING) {
                continue;
            }

            if ($name === 'assertsame') {
                self::checkPrimitive($phpcsFile, $i);
            } elseif ($name === 'asserttrue' || $name === 'assertfalse') {
                self::checkAssertion($phpcsFile, $i, $name === 'asserttrue');
            }
        }
    }

    /**
     * Report one `assertSame()` with `null`, `true` or `false` as its first argument, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $methodPtr The position of the assertion's name.
     */
    private static function checkPrimitive(File $phpcsFile, int $methodPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = self::findOwnCallOpener($phpcsFile, $methodPtr);
        $value = $opener === null ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, null, true);
        $comma = $value === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $value + 1, null, true);
        $second = $comma === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $comma + 1, null, true);

        // The value must be the whole first argument.
        if (
            $opener === null || $value === false || $comma === false || $second === false
            || !isset(self::PRIMITIVES[$tokens[$value]['code']]) || $tokens[$comma]['code'] !== T_COMMA
        ) {
            return;
        }

        $error = '%s() used, expected %s()';
        $data = [$tokens[$methodPtr]['content'], self::PRIMITIVES[$tokens[$value]['code']]];

        // Removing the argument would leave a comment beside it describing nothing.
        if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $opener + 1, $second) !== false) {
            $phpcsFile->addError($error, $methodPtr, self::CODE_INVALID_ASSERT, $data);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $methodPtr, self::CODE_INVALID_ASSERT, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($methodPtr, $data[1]);
        for ($i = $value; $i < $second; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report one `assertTrue()` or `assertFalse()` of a check with its own assertion, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $methodPtr The position of the assertion's name.
     * @param bool $isTrue Whether it's `assertTrue()`.
     */
    private static function checkAssertion(File $phpcsFile, int $methodPtr, bool $isTrue): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = self::findOwnCallOpener($phpcsFile, $methodPtr);
        if ($opener === null) {
            return;
        }

        $check = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, null, true);
        $function = $check === false ? null : FunctionCallHelper::globalFunctionName($phpcsFile, $check);
        $assertion = $function === null ? null : (self::ASSERTIONS[$function][$isTrue ? 0 : 1] ?? null);
        if ($check === false || $assertion === null) {
            return;
        }

        // The check must be the whole first argument.
        $checkOpener = FunctionCallHelper::opener($phpcsFile, $check);
        $checkCloser = $tokens[$checkOpener]['parenthesis_closer'];
        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $checkCloser + 1, null, true);
        $arguments = FunctionCallHelper::arguments($phpcsFile, $check);
        $expected = $function === 'array_key_exists' ? 2 : 1;
        if (
            $after === false || !in_array($tokens[$after]['code'], [T_COMMA, T_CLOSE_PARENTHESIS], true)
            || $arguments === null || count($arguments) !== $expected
        ) {
            return;
        }

        $error = 'Use %s(), not %s(%s())';
        $data = [$assertion, $tokens[$methodPtr]['content'], $tokens[$check]['content']];

        // The fix removes everything from the check's name to its opening parenthesis.
        if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $check + 1, $checkOpener) !== false) {
            $phpcsFile->addError($error, $methodPtr, self::CODE_DEDICATED_ASSERTION, $data);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $methodPtr, self::CODE_DEDICATED_ASSERTION, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($methodPtr, $assertion);
        for ($i = $check; $i <= $checkOpener; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->replaceToken($checkCloser, '');
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the opening parenthesis of a call to the test class's own method: `$this->`, `self::` or `static::`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $methodPtr The position of the method's name.
     * @return ?int The position of the `(`, or null if it isn't such a call.
     */
    private static function findOwnCallOpener(File $phpcsFile, int $methodPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $operator = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $methodPtr - 1, null, true);
        $object = $operator === false
            ? false
            : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $operator - 1, null, true);
        $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $methodPtr + 1, null, true);
        if (
            $operator === false || $object === false || $opener === false
            || $tokens[$opener]['code'] !== T_OPEN_PARENTHESIS
        ) {
            return null;
        }

        $isOwn = $tokens[$operator]['code'] === T_OBJECT_OPERATOR
            ? $tokens[$object]['code'] === T_VARIABLE && $tokens[$object]['content'] === '$this'
            : $tokens[$operator]['code'] === T_DOUBLE_COLON
                && in_array($tokens[$object]['code'], [T_SELF, T_STATIC], true);

        return $isOwn ? $opener : null;
    }
}
