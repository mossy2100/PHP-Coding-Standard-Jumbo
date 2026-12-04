<?php

declare(strict_types=1);

namespace PERCS31\Sniffs\NamingConventions;

use PERCS31\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires class, interface, trait and enum names to be in PascalCase.
 *
 * PSR-1 says class names MUST be in StudlyCaps, which PER Coding Style 3.1, section 2.1, reads as PascalCase, with the
 * first letter of every word capitalized. Section 4 says the term "class" refers to all classes, interfaces, traits and
 * enums. PascalCase mixes upper and lower case, so a name must have a lower-case letter, and `FOO`, `HTTP`, `A` and
 * `B2B` are reported. A name with one passes, such as `HttpClient`, `HTTPClient` or `ClassA`.
 *
 * It replaces Squiz.Classes.ValidClassName, from PSR-1, which allows a name with no lower-case letter.
 */
class ValidClassNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_PASCAL_CASE = 'NotPascalCase';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];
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
        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, ($stackPtr + 1), null, true);
        if ($namePtr === false || $tokens[$namePtr]['code'] !== T_STRING) {
            return;
        }

        $name = $tokens[$namePtr]['content'];
        assert(is_string($name));
        if (NamingHelper::isPascalCase($name)) {
            return;
        }

        $phpcsFile->addError(
            '%s name "%s" must be in PascalCase',
            $namePtr,
            self::CODE_NOT_PASCAL_CASE,
            [ucfirst((string) $tokens[$stackPtr]['content']), $name],
        );
    }
}
