<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\NamingConventions;

use Jumbo\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires class, interface, trait, and enum names to be in PascalCase.
 *
 * PSR-1 says class names MUST be in StudlyCaps, which PER Coding Style 3.1, section 2.1, reads as PascalCase, with the
 * first letter of every word capitalized. Section 4 says the term "class" refers to all classes, interfaces, traits,
 * and enums. PascalCase mixes upper and lower case, so a name must have a lower-case letter, and `FOO`, `HTTP`, `A`,
 * and `B2B` are reported. A name with one passes, such as `HttpClient`, `HTTPClient`, or `ClassA`.
 *
 * It replaces Squiz.Classes.ValidClassName, from PSR-1, which allows a name with no lower-case letter.
 *
 * An import's alias, as in `use Foo\Bar as Baz;`, must be in PascalCase or all capitals, as ImportAliasNotPascalCase.
 * All capitals is allowed as an alias may be for a namespace, as in Doctrine's `use Doctrine\ORM\Mapping as ORM;`, and
 * AcronymCasing warns about it. PER has no rule for an alias, so this is an extra rule.
 */
class ValidClassNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_PASCAL_CASE = 'NotPascalCase';
    public const string CODE_IMPORT_ALIAS_NOT_PASCAL_CASE = 'ImportAliasNotPascalCase';

    /**
     * Whether to check an import's alias too, as in `use Foo\Bar as Baz;`. PER doesn't require it, so it's off by
     * default. The Jumbo standard turns it on.
     */
    public bool $checkImportAlias = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_AS];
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
            $aliasPtr = $this->checkImportAlias ? NamingHelper::findImportAlias($phpcsFile, $stackPtr, 'name') : false;
            if ($aliasPtr === false) {
                return;
            }

            // PascalCase, or all capitals, with any digits.
            $alias = $tokens[$aliasPtr]['content'];
            if (!NamingHelper::isPascalCase($alias) && preg_match('/^[A-Z][A-Z0-9]*$/', $alias) !== 1) {
                $error = 'Import alias "%s" must be in PascalCase, or all capitals';
                $data = [$alias];
                $phpcsFile->addError($error, $aliasPtr, self::CODE_IMPORT_ALIAS_NOT_PASCAL_CASE, $data);
            }

            return;
        }

        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($namePtr === false || $tokens[$namePtr]['code'] !== T_STRING) {
            return;
        }

        $name = $tokens[$namePtr]['content'];
        assert(is_string($name));
        if (NamingHelper::isPascalCase($name)) {
            return;
        }

        $error = preg_match('/[a-z]/', $name) === 1
            ? '%s name "%s" must be in PascalCase'
            : '%s name "%s" must be in PascalCase, which needs a lower-case letter';
        $data = [ucfirst((string) $tokens[$stackPtr]['content']), $name];
        $phpcsFile->addError($error, $namePtr, self::CODE_NOT_PASCAL_CASE, $data);
    }
}
