<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\Classes\ClassKeywordOrderSniff as SlevomatSniff;

/**
 * Requires `abstract` or `final` before `readonly` on a class, with no fix where a comment is among the keywords.
 *
 * The parent's fix writes every keyword before the first, so a comment about one would end up after another.
 */
class ClassKeywordOrderSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `class` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $keywords = [...Tokens::EMPTY_TOKENS, T_ABSTRACT, T_FINAL, T_READONLY];
        $before = $phpcsFile->findPrevious($keywords, $stackPtr - 1, null, true);
        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $before === false ? 0 : $before + 1, null, true);
        if ($first === false || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $first, $stackPtr) === false) {
            parent::process($phpcsFile, $stackPtr);

            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            fn(File $file) => parent::process($file, $stackPtr),
            [$phpcsFile->getTokens()[$stackPtr]['line']],
            self::CODE_WRONG_CLASS_KEYWORD_ORDER,
        );
    }
}
