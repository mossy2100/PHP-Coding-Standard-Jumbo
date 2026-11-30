<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\SkipsPromotedPropertyHookTrait;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Classes\RequireSingleLineMethodSignatureSniff as SlevomatSniff;

/**
 * Requires a method signature that fits on one line to be written on one line, skipping one with a hook on a promoted
 * constructor parameter, or a token with a line break in it.
 *
 * SlevomatCodingStandard.Classes.RequireSingleLineMethodSignature takes the `;` in a hook on a promoted constructor
 * parameter, e.g. `public string $name { set => ucfirst($value); }`, as the end of the signature, so its fix joins only
 * part of it, and phpcbf can't finish. PER Coding Style 3.1, section 4.9, allows a single short hook there.
 *
 * Its fix also replaces every line break in the signature with a space, even one inside a token: a `//` comment then
 * hides the rest of the code, a heredoc or nowdoc no longer parses, and a string written over several lines changes its
 * value. This sniff skips a method with any of them, and leaves everything else to the parent.
 */
class RequireSingleLineMethodSignatureSniff extends SlevomatSniff
{
    use SkipsPromotedPropertyHookTrait {
        process as processUnlessPromotedPropertyHook;
    }

    /**
     * Processes this test, when one of its tokens is encountered, unless a token in the signature has a line break in
     * it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the function keyword.
     */
    public function process(File $phpcsFile, int $functionPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        [$start, $end] = $this->getSignatureStartAndEndPointers($phpcsFile, $functionPointer);
        for ($i = $start; $i <= $end; $i++) {
            if ($tokens[$i]['code'] !== T_WHITESPACE && str_contains($tokens[$i]['content'], "\n")) {
                return;
            }
        }

        $this->processUnlessPromotedPropertyHook($phpcsFile, $functionPointer);
    }
}
