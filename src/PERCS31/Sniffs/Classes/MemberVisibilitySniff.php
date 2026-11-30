<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPCSUtils\Utils\Scopes;

/**
 * Checks a member's visibility keyword: one on every method, and `private`, not `protected`, in an enum.
 *
 * Each check has its own code:
 * - MethodMissing: section 4.4 says "Visibility MUST be declared on all methods". This replaces
 *   Squiz.Scope.MethodScope, from PSR-12, which reports the same, with the same message, but has no fix. The fix adds
 *   `public`, which is PHP's default, after `abstract` or `final`, and before `static`, as section 4.6 orders them.
 *   This covers a method in a class, an interface, a trait, an enum or an anonymous class.
 * - EnumProtected: section 9 says non-public methods and constants in an enum MUST use `private` instead of
 *   `protected`, as enums don't support inheritance. The fix swaps the keyword, which doesn't change behaviour, since
 *   nothing can extend an enum. It also removes `final` if present, as PHP warns that a private method can't be final,
 *   and rejects a final private constant.
 *
 * A constant's and a property's missing visibility are reported by
 * SlevomatCodingStandard.Classes.ClassConstantVisibility and PERCS31.Classes.PropertyDeclaration.
 */
class MemberVisibilitySniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_METHOD_MISSING = 'MethodMissing';
    public const string CODE_ENUM_PROTECTED = 'EnumProtected';

    /**
     * The modifiers that go before the visibility, as section 4.6 orders them.
     */
    private const array INHERITANCE_MODIFIERS = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL];

    /**
     * The modifiers, other than a visibility, that a method can have.
     */
    private const array OTHER_MODIFIERS = [T_ABSTRACT => T_ABSTRACT, T_FINAL => T_FINAL, T_STATIC => T_STATIC];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_CONST];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_FUNCTION) {
            self::checkMethodMissing($phpcsFile, $stackPtr);
        }

        self::checkEnumProtected($phpcsFile, $stackPtr);
    }

    /**
     * Report a method with no visibility, and fix it by adding `public`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `function`.
     */
    private static function checkMethodMissing(File $phpcsFile, int $stackPtr): void
    {
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, Tokens::OO_SCOPE_TOKENS) === false) {
            return;
        }

        $name = $phpcsFile->getDeclarationName($stackPtr);
        if ($name === '' || $phpcsFile->getMethodProperties($stackPtr)['scope_specified']) {
            return;
        }

        $error = 'Visibility must be declared on method "%s"';
        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_METHOD_MISSING, [$name])) {
            return;
        }

        // The modifiers are the tokens before `function`, back to the end of the previous statement, last first.
        $tokens = $phpcsFile->getTokens();
        $first = $stackPtr;
        for ($i = ($stackPtr - 1); $i > 0; $i--) {
            $code = $tokens[$i]['code'];
            if (isset(self::INHERITANCE_MODIFIERS[$code])) {
                $phpcsFile->fixer->addContent($i, ' public');
                return;
            }

            if (isset(self::OTHER_MODIFIERS[$code])) {
                $first = $i;
            } elseif (!isset(Tokens::EMPTY_TOKENS[$code])) {
                break;
            }
        }

        $phpcsFile->fixer->addContentBefore($first, 'public ');
    }

    /**
     * Report a `protected` method or constant in an enum, and fix it to `private`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of `function` or `const`.
     */
    private static function checkEnumProtected(File $phpcsFile, int $stackPtr): void
    {
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, T_ENUM) === false) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        [$protectedPtr, $finalPtr] = $tokens[$stackPtr]['code'] === T_CONST
            ? self::findConstantModifiers($phpcsFile, $stackPtr)
            : self::findMethodModifiers($phpcsFile, $stackPtr);
        if ($protectedPtr === null) {
            return;
        }

        $member = $tokens[$stackPtr]['code'] === T_CONST ? 'constant' : 'method';
        $fix = $phpcsFile->addFixableError(
            'A non-public %s in an enum must be private, not protected',
            $protectedPtr,
            self::CODE_ENUM_PROTECTED,
            [$member],
        );
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($protectedPtr, 'private');
        if ($finalPtr !== null) {
            $phpcsFile->fixer->replaceToken($finalPtr, '');
            if ($tokens[($finalPtr + 1)]['code'] === T_WHITESPACE) {
                $phpcsFile->fixer->replaceToken(($finalPtr + 1), '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find a constant's `protected` and `final` keywords, with PHPCSUtils.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constPtr The position of `const`.
     * @return array{?int, ?int} The positions of `protected` and `final`, each null if it isn't there.
     */
    private static function findConstantModifiers(File $phpcsFile, int $constPtr): array
    {
        $constant = Constants::getProperties($phpcsFile, $constPtr);
        $scopePtr = $constant['scope_token'];
        $finalPtr = $constant['final_token'];

        return [
            $constant['scope'] === 'protected' && is_int($scopePtr) ? $scopePtr : null,
            is_int($finalPtr) ? $finalPtr : null,
        ];
    }

    /**
     * Find a method's `protected` and `final` keywords. They're among its modifiers, after the previous member or the
     * enum's opening brace. PHPCSUtils gives a method's visibility, but not where its keyword is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of `function`.
     * @return array{?int, ?int} The positions of `protected` and `final`, each null if it isn't there.
     */
    private static function findMethodModifiers(File $phpcsFile, int $functionPtr): array
    {
        $found = $phpcsFile->findPrevious(
            [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_CLOSE_CURLY_BRACKET, T_ATTRIBUTE_END],
            ($functionPtr - 1),
        );
        $start = $found === false ? null : $found;
        $protectedPtr = $phpcsFile->findPrevious(T_PROTECTED, ($functionPtr - 1), $start);
        $finalPtr = $phpcsFile->findPrevious(T_FINAL, ($functionPtr - 1), $start);

        return [$protectedPtr === false ? null : $protectedPtr, $finalPtr === false ? null : $finalPtr];
    }
}
