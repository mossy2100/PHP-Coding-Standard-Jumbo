<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\MultipleDeclarationHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPCSUtils\Utils\Scopes;

/**
 * Requires one constant per constant statement, a single space after its `const` keyword and between its type and its
 * name, and a single space after an enum case's `case` keyword.
 *
 * Section 4.3 says "There MUST NOT be more than one property or constant declared per statement".
 * SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition checks that for constants, but its fix leaves the
 * statement's attributes on the first constant only, and deletes a comment after a comma. It also takes the first `;`
 * for the statement's end, even one in a closure, and has no setting to skip a global constant. A `define()` call can
 * only declare one constant.
 *
 * PER Coding Style 3.1, section 4.6, says all keywords MUST be on a single line, separated by a single space, and
 * section 4.3 says there MUST be a space between a property's type and its name. Neither names a constant's type or
 * name, but a constant is declared like a property, so `public const  int  A = 1;` is read as breaking both.
 * Squiz.WhiteSpace.ScopeKeywordSpacing checks the space after a visibility or `final`, but nothing checks the space
 * after `const` or after the type. SlevomatCodingStandard.Classes.PropertyDeclaration makes these checks for a property
 * only, and SlevomatCodingStandard.Whitespaces.DuplicateSpaces reports every run of spaces, which PER allows around
 * operators. No sniff in PHP_CodeSniffer, PHPCSExtra, Slevomat, or PhpCollective checks a constant alone.
 *
 * An enum case is declared like a constant, and section 9 says enums follow the guidelines for class constants. Its
 * example writes `case Hearts = 'H';`, so one space after `case` is read as the pattern, reported as SpaceAfterCase.
 *
 * A line break counts as more than a single space. Section 4 is about classes, but a global constant is checked too,
 * for one constant per statement and one space after `const`. Set checkGlobalConstants to false to skip it.
 */
class ConstantDeclarationSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SPACE_AFTER_CONST = 'SpaceAfterConst';
    public const string CODE_SPACE_AFTER_TYPE = 'SpaceAfterType';
    public const string CODE_SPACE_AFTER_CASE = 'SpaceAfterCase';
    public const string CODE_MULTI_CONSTANT = 'DisallowedMultiConstantDefinition';

    /**
     * Whether to check a global `const` statement too: one constant per statement, and one space after `const`.
     */
    public bool $checkGlobalConstants = true;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CONST, T_ENUM_CASE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $first = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        if ($phpcsFile->getTokens()[$stackPtr]['code'] === T_ENUM_CASE) {
            if ($first !== false) {
                FixerHelper::requireSingleSpace(
                    $phpcsFile,
                    $stackPtr,
                    $first,
                    'Expected 1 space after the case keyword',
                    self::CODE_SPACE_AFTER_CASE,
                );
            }

            return;
        }

        $isClassConstant = Scopes::isOOConstant($phpcsFile, $stackPtr);
        if (!$isClassConstant && (!$this->checkGlobalConstants || self::isInUseStatement($phpcsFile, $stackPtr))) {
            return;
        }

        // The first constant's name is before the first `=`.
        $equals = $phpcsFile->findNext(T_EQUAL, $stackPtr + 1);
        $name = $equals === false ? false : $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $equals - 1, null, true);
        if ($name !== false) {
            $error = 'Each constant must be declared in its own statement';
            MultipleDeclarationHelper::check($phpcsFile, $name, $stackPtr, $error, self::CODE_MULTI_CONSTANT);
        }

        if ($first !== false) {
            FixerHelper::requireSingleSpace(
                $phpcsFile,
                $stackPtr,
                $first,
                'Expected 1 space after the const keyword',
                self::CODE_SPACE_AFTER_CONST,
            );
        }

        // A global constant can't have a type.
        if (!$isClassConstant) {
            return;
        }

        $typeEnd = Constants::getProperties($phpcsFile, $stackPtr)['type_end_token'];
        $afterType = is_int($typeEnd) ? $phpcsFile->findNext(T_WHITESPACE, $typeEnd + 1, null, true) : false;
        if (is_int($typeEnd) && $afterType !== false) {
            FixerHelper::requireSingleSpace(
                $phpcsFile,
                $typeEnd,
                $afterType,
                'Expected 1 space between a constant\'s type and its name',
                self::CODE_SPACE_AFTER_TYPE,
            );
        }
    }

    /**
     * Check whether a `const` keyword is part of an import, as in `use const Vendor\LIMIT;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `const` keyword.
     * @return bool True if the statement it's in starts with `use`.
     */
    private static function isInUseStatement(File $phpcsFile, int $stackPtr): bool
    {
        $start = $phpcsFile->findStartOfStatement($stackPtr);

        return $phpcsFile->getTokens()[$start]['code'] === T_USE;
    }
}
