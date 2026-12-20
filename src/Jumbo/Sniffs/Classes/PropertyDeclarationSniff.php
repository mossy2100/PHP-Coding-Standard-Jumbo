<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TokenHelper;
use SlevomatCodingStandard\Sniffs\Classes\PropertyDeclarationSniff as SlevomatSniff;

/**
 * Checks the order of a property's modifiers, and the space between its type and its name.
 *
 * The parent's fix for the order replaces everything from the first modifier to the last, so it deletes a comment
 * between two of them. This sniff reports the order without a fix there.
 */
class PropertyDeclarationSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $modifierPointer The position of the modifier.
     */
    public function process(File $phpcsFile, int $modifierPointer): void
    {
        $process = function (File $file) use ($modifierPointer): void {
            parent::process($file, $modifierPointer);
        };

        $tokens = $phpcsFile->getTokens();
        $first = $modifierPointer;
        $previous = $modifierPointer;
        while (in_array($tokens[(int) $previous]['code'], TokenHelper::PROPERTY_MODIFIERS_TOKEN_CODES, true)) {
            $first = (int) $previous;
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $first - 1, null, true);
        }

        if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $first, $modifierPointer) === false) {
            $process($phpcsFile);
            return;
        }

        $lines = [$tokens[$first]['line']];
        $code = self::CODE_INCORRECT_ORDER_OF_MODIFIERS;
        $errors = UnfixableMessageHelper::findErrors($phpcsFile, $process, $lines, $code);
        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        UnfixableMessageHelper::report($phpcsFile, $errors);
    }
}
