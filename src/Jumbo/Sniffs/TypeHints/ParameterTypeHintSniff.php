<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Sniffs\TypeHints\ParameterTypeHintSniff as SlevomatSniff;

/**
 * Requires a type hint on each parameter, skipping a function with a hook on a promoted constructor parameter, or a
 * type in its doc comment that isn't canonical yet.
 *
 * SlevomatCodingStandard.TypeHints.ParameterTypeHint treats every variable between a function's parentheses as a
 * parameter, so a variable in the body of a hook on a promoted constructor parameter, such as `$value` or `$this`, is
 * reported as a parameter with no type hint. PER Coding Style 3.1, section 4.9, allows a single short hook there. This
 * sniff skips a function with such a hook. The other parameters of that function aren't checked either.
 *
 * The parent also copies a doc type into the declaration as it's written, so `@param double $a` gave `double $a`, a
 * class name. So this sniff waits while the doc comment has a type that Jumbo.PHP.CanonicalTypes fixes, and checks the
 * function on phpcbf's next pass. Everything else is left to the parent.
 */
class ParameterTypeHintSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the function keyword.
     */
    public function process(File $phpcsFile, int $functionPointer): void
    {
        $docComment = DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $functionPointer);
        $isWaiting = $docComment !== null && CanonicalTypesSniff::hasNonCanonicalDocType($phpcsFile, $docComment);
        if (!$isWaiting && !PropertyHookHelper::hasPromotedPropertyHook($phpcsFile, $functionPointer)) {
            parent::process($phpcsFile, $functionPointer);
        }
    }
}
