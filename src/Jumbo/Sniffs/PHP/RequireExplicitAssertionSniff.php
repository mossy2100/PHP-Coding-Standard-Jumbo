<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\PhpDoc\VarTagValueNode;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Sniffs\PHP\RequireExplicitAssertionSniff as SlevomatSniff;

/**
 * Requires an `assert()` after an assignment, in place of an inline `@var` before it.
 *
 * The parent's fix deletes the description of a `@var`, so this sniff reports one that has a description without a fix.
 * Any other text in the docblock stays. Everything else is left to the parent.
 */
class RequireExplicitAssertionSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $docCommentOpenPointer The position of the docblock's opening tag.
     */
    public function process(File $phpcsFile, int $docCommentOpenPointer): void
    {
        $lines = [];
        foreach (AnnotationHelper::getAnnotations($phpcsFile, $docCommentOpenPointer, '@var') as $annotation) {
            $value = $annotation->getValue();
            if ($value instanceof VarTagValueNode && $value->description !== '') {
                $lines[] = $phpcsFile->getTokens()[$annotation->getStartPointer()]['line'];
            }
        }

        $process = fn(File $file) => parent::process($file, $docCommentOpenPointer);
        if ($lines === []) {
            $process($phpcsFile);

            return;
        }

        $code = self::CODE_REQUIRED_EXPLICIT_ASSERTION;
        $errors = UnfixableMessageHelper::findErrors($phpcsFile, $process, $lines, $code);
        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        UnfixableMessageHelper::report($phpcsFile, $errors);
    }
}
