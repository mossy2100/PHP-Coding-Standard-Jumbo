<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\Functions\NamedArgumentSpacingSniff as SlevomatSniff;

/**
 * Requires no space before a named argument's `:`, and one after it, as PER Coding Style 3.1, section 4.7, does.
 *
 * The parent's fix deletes a comment between the name and the `:`, so this sniff reports that one without a fix.
 * Everything else is left to the parent.
 */
class NamedArgumentSpacingSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the argument's name.
     */
    public function process(File $phpcsFile, int $pointer): void
    {
        $colon = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $pointer + 1, null, true);
        $comment = $colon === false ? false : $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $pointer + 1, $colon);
        if ($colon === false || $comment === false) {
            parent::process($phpcsFile, $pointer);

            return;
        }

        $process = fn(File $file) => parent::process($file, $pointer);
        $line = $phpcsFile->getTokens()[$colon]['line'];
        $code = self::CODE_WHITESPACE_BEFORE_COLON;
        $errors = UnfixableMessageHelper::findErrors($phpcsFile, $process, [$line], $code);
        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        UnfixableMessageHelper::report($phpcsFile, $errors);
    }
}
