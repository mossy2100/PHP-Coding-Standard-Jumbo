<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Scopes;

/**
 * Requires a visibility on every method, and fixes it by adding `public`, which is PHP's default.
 *
 * Section 4.4 says "Visibility MUST be declared on all methods". This replaces Squiz.Scope.MethodScope, from PSR-12,
 * which reports the same, with the same message and code, but has no fix.
 *
 * The `public` goes after `abstract` or `final`, and before `static`, as section 4.6 orders them. This covers a method
 * in a class, an interface, a trait, an enum or an anonymous class.
 */
class MethodVisibilitySniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING = 'Missing';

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
        return [T_FUNCTION];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (Scopes::validDirectScope($phpcsFile, $stackPtr, Tokens::OO_SCOPE_TOKENS) === false) {
            return;
        }

        $name = $phpcsFile->getDeclarationName($stackPtr);
        if ($name === '' || $phpcsFile->getMethodProperties($stackPtr)['scope_specified']) {
            return;
        }

        $error = 'Visibility must be declared on method "%s"';
        if (!$phpcsFile->addFixableError($error, $stackPtr, self::CODE_MISSING, [$name])) {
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
}
