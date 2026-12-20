<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\PHP\BacktickOperatorSniff as GenericSniff;

/**
 * Disallows the backtick operator, as in `` `ls -la` ``, which PHP 8.5 deprecates.
 *
 * PER Coding Style 3.1 doesn't cover it, so this is an extra rule. This extends Generic.PHP.BacktickOperator, which
 * reports both backticks of a command, as PHP_CodeSniffer gives each the same token, and whose message doesn't say what
 * to use. This reports only the opening one, with a message that names shell_exec().
 */
class BacktickOperatorSniff extends GenericSniff
{
    /**
     * Processes this sniff, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // The backticks pair up, so an opening one has an even number before it.
        $count = 0;
        for (
            $i = $phpcsFile->findPrevious(T_BACKTICK, $stackPtr - 1);
            $i !== false;
            $i = $phpcsFile->findPrevious(T_BACKTICK, $i - 1)
        ) {
            $count++;
        }

        if ($count % 2 === 0) {
            $error = 'Use shell_exec(), not the backtick operator, which PHP 8.5 deprecates';
            $phpcsFile->addError($error, $stackPtr, 'Found');
        }
    }
}
