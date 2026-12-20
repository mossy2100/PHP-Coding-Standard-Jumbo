<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\Classes\ModernClassNameReferenceSniff as SlevomatSniff;

/**
 * Requires `self::class`, `static::class`, or `parent::class`, not `__CLASS__`, `get_class()`, `get_called_class()`, or
 * `get_parent_class()`.
 *
 * The parent doesn't check where the old form is, so its fix can write code that PHP rejects. This sniff leaves alone:
 * - `get_parent_class()` where `parent` may mean nothing: in a trait, or a class with no `extends`. It returns false
 *   there, where `parent::class` is a fatal error.
 * - `__CLASS__` outside a class, where it's an empty string, and `self::class` is a fatal error.
 */
class ModernClassNameReferenceSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of `__CLASS__`, or of a name.
     */
    public function process(File $phpcsFile, int $pointer): void
    {
        $token = $phpcsFile->getTokens()[$pointer];
        if ($token['code'] === T_CLASS_C && self::findClass($phpcsFile, $pointer) === null) {
            return;
        }

        $isParentCall = strtolower(ltrim($token['content'], '\\')) === 'get_parent_class';
        if ($isParentCall && !self::hasParentClass($phpcsFile, $pointer)) {
            return;
        }

        parent::process($phpcsFile, $pointer);
    }

    /**
     * Check whether a token is in a class that extends another.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    private static function hasParentClass(File $phpcsFile, int $stackPtr): bool
    {
        $class = self::findClass($phpcsFile, $stackPtr);

        return $class !== null && in_array($phpcsFile->getTokens()[$class]['code'], [T_CLASS, T_ANON_CLASS], true)
            && $phpcsFile->findExtendedClassName($class) !== false;
    }

    /**
     * Find the innermost class, trait, interface or enum that a token is in the body of.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The position of its keyword, or null if there isn't one.
     */
    private static function findClass(File $phpcsFile, int $stackPtr): ?int
    {
        $conditions = $phpcsFile->getTokens()[$stackPtr]['conditions'];
        foreach (array_reverse($conditions, true) as $condition => $code) {
            if (isset(Tokens::OO_SCOPE_TOKENS[$code])) {
                return $condition;
            }
        }

        return null;
    }
}
