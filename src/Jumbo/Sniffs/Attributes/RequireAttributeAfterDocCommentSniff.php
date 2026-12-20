<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Attributes;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\Attributes\RequireAttributeAfterDocCommentSniff as SlevomatSniff;

/**
 * Requires a docblock to come before the attributes, not after them.
 *
 * The parent misses a docblock if a comment comes between it and the attribute, as at the end of the attribute's line,
 * and its fix moves the docblock's lines whole, with any code on them. This sniff finds it past a comment, and reports
 * it without a fix if it shares a line with code, or if the attributes do.
 */
class RequireAttributeAfterDocCommentSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributeOpenerPointer The position of the attribute block's opener.
     */
    public function process(File $phpcsFile, int $attributeOpenerPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$attributeOpenerPointer]['attribute_closer'] ?? null;
        if (!is_int($closer)) {
            return;
        }

        // White space and comments, but not a docblock.
        $skipped = Tokens::PHPCS_ANNOTATION_TOKENS + [T_WHITESPACE => T_WHITESPACE, T_COMMENT => T_COMMENT];
        $docBlock = $phpcsFile->findNext($skipped, $closer + 1, null, true);
        if ($docBlock === false || $tokens[$docBlock]['code'] !== T_DOC_COMMENT_OPEN_TAG) {
            return;
        }

        // The docblock goes before the first attribute block that has no other docblock after it.
        $first = $attributeOpenerPointer;
        $previous = $phpcsFile->findPrevious($skipped, $first - 1, null, true);
        while ($previous !== false && $tokens[$previous]['code'] === T_ATTRIBUTE_END) {
            $first = $tokens[$previous]['attribute_opener'];
            $previous = $phpcsFile->findPrevious($skipped, $first - 1, null, true);
        }

        $docBlockEnd = $tokens[$docBlock]['comment_closer'];
        $after = $phpcsFile->findNext(T_WHITESPACE, $docBlockEnd + 1, null, true);
        $isFixable = LayoutHelper::startsLine($phpcsFile, $first) && LayoutHelper::startsLine($phpcsFile, $docBlock)
            && ($after === false || $tokens[$after]['line'] !== $tokens[$docBlockEnd]['line']);
        $error = 'Attribute should be placed after documentation comment.';
        $code = self::CODE_ATTRIBUTE_BEFORE_DOC_COMMENT;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $attributeOpenerPointer, $code)) {
            return;
        }

        $content = $phpcsFile->getTokensAsString($docBlock, $docBlockEnd - $docBlock + 1);
        $indent = str_repeat(' ', $tokens[$first]['column'] - 1);
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($first, "{$content}{$phpcsFile->eolChar}{$indent}");
        for ($i = $docBlock; $i <= $docBlockEnd; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        // The rest of its lines: the indent before it, and the line break after it.
        if ($tokens[$docBlock - 1]['code'] === T_WHITESPACE && $tokens[$docBlock - 1]['column'] === 1) {
            $phpcsFile->fixer->replaceToken($docBlock - 1, '');
        }

        if ($tokens[$docBlockEnd + 1]['code'] === T_WHITESPACE) {
            $phpcsFile->fixer->replaceToken($docBlockEnd + 1, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
