<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\CodeAnalysis;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\CodeAnalysis\UselessOverridingMethodSniff as GenericSniff;
use PHPCSUtils\Utils\FunctionDeclarations;

/**
 * Warns about a method that only calls its parent, leaving a constructor that promotes a parameter alone.
 *
 * A promoted parameter declares a property, so removing the constructor would remove the property too. The parent only
 * compares the parameters' names with the call's arguments.
 */
class UselessOverridingMethodSniff extends GenericSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        foreach (FunctionDeclarations::getParameters($phpcsFile, $stackPtr) as $parameter) {
            if (isset($parameter['property_visibility'])) {
                return;
            }
        }

        parent::process($phpcsFile, $stackPtr);
    }
}
