<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\PHP\LowerCaseKeywordSniff as GenericSniff;

/**
 * Requires PHP's keywords in lower case, including a property hook's name, `__halt_compiler`, and the `namespace` that
 * starts a name.
 *
 * PER Coding Style 3.1, section 2.5, says all PHP reserved keywords MUST be in lower case. This extends
 * Generic.PHP.LowerCaseKeyword, and checks three things it doesn't:
 * - A hook's name, as in `GET => 1;`. `get` and `set` aren't on PHP's list of reserved keywords, as they're only
 *   keywords in a hook list, and PHP_CodeSniffer reads them as plain names, so the parent doesn't see them. Section
 *   4.10 calls one "the hook keyword", and every example writes it in lower case, so it's read as a keyword here.
 * - `__HALT_COMPILER()`, which is on PHP's list, but not the parent's.
 * - `NAMESPACE\foo()`, as PHP_CodeSniffer reads the keyword and the name as one token.
 */
class LowerCaseKeywordSniff extends GenericSniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_STRING, T_HALT_COMPILER, T_NAME_RELATIVE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        if ($token['code'] === T_NAME_RELATIVE) {
            self::processRelativeName($phpcsFile, $stackPtr);
        } elseif ($token['code'] !== T_STRING || PropertyHookHelper::isHookName($phpcsFile, $stackPtr)) {
            parent::process($phpcsFile, $stackPtr);
        }
    }

    /**
     * Check the `namespace` that starts a name, as in `namespace\foo()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the name.
     */
    private static function processRelativeName(File $phpcsFile, int $stackPtr): void
    {
        $name = $phpcsFile->getTokens()[$stackPtr]['content'];
        $keyword = substr($name, 0, strlen('namespace'));
        $lower = strtolower($keyword);
        if ($keyword === $lower) {
            return;
        }

        $error = 'PHP keywords must be lowercase; expected "%s" but found "%s"';
        if ($phpcsFile->addFixableError($error, $stackPtr, 'Found', [$lower, $keyword])) {
            $phpcsFile->fixer->replaceToken($stackPtr, $lower . substr($name, strlen($keyword)));
        }
    }
}
