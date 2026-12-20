<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Attributes;

use Jumbo\Helpers\FixerHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\AttributeHelper;
use SlevomatCodingStandard\Sniffs\Attributes\AttributesOrderSniff as SlevomatSniff;
use UnexpectedValueException;

/**
 * Requires attribute blocks in alphabetical order of their first attribute's name, or in a set order.
 *
 * The parent stops at a comment after a block, so it misses the blocks after it, and its fix leaves a comment at the
 * end of the last block's line behind when the block moves. Here a comment that ends a block's line goes with the
 * block. Any other comment or a docblock between two blocks, or a comment before code on its line, means there's no
 * fix.
 */
class AttributesOrderSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributeOpenerPointer The position of the attribute block's opener.
     * @throws UnexpectedValueException If both the order and orderAlphabetically properties are set, or neither is.
     */
    public function process(File $phpcsFile, int $attributeOpenerPointer): void
    {
        if (($this->order === []) !== $this->orderAlphabetically) {
            throw new UnexpectedValueException('Set either order or orderAlphabetically.');
        }

        // The whole run of blocks is checked from its first.
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $attributeOpenerPointer - 1, null, true);
        if (
            ($previous !== false && $tokens[$previous]['code'] === T_ATTRIBUTE_END)
            || !AttributeHelper::isValidAttribute($phpcsFile, $attributeOpenerPointer)
        ) {
            return;
        }

        // Each block's opener, and its last token, or that of a comment that ends its line.
        $blocks = [];
        $hasComment = false;
        $isFixable = true;
        $next = $attributeOpenerPointer;
        while ($next !== false && $tokens[$next]['code'] === T_ATTRIBUTE) {
            $opener = $next;
            $closer = $tokens[$opener]['attribute_closer'] ?? null;
            if (!is_int($closer)) {
                return;
            }

            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            $end = self::findCommentEnd($phpcsFile, $closer, $next === false ? $phpcsFile->numTokens : $next);
            $blocks[$opener] = $end ?? $closer;
            $hasComment = $hasComment || $end !== null;

            $hasOtherComment = $next !== false && $tokens[$next]['code'] === T_ATTRIBUTE
                && $phpcsFile->findNext(T_WHITESPACE, $blocks[$opener] + 1, $next, true) !== false;
            $isFixable = $isFixable && !$hasOtherComment;
        }

        $openers = array_keys($blocks);
        $sorted = $this->sortBlocks($phpcsFile, $openers);
        if ($sorted === $openers) {
            return;
        }

        // A comment can only move to the end of another line.
        foreach ($hasComment ? $blocks : [] as $end) {
            $after = $phpcsFile->findNext(T_WHITESPACE, $end + 1, null, true);
            $isFixable = $isFixable && ($after === false || $tokens[$after]['line'] !== $tokens[$end]['line']);
        }

        $error = 'Incorrect order of attributes.';
        $code = self::CODE_INCORRECT_ORDER;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $attributeOpenerPointer, $code)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($openers as $position => $opener) {
            // A `//` comment's token holds its line break, which stays where it is.
            $end = $blocks[$opener];
            $moved = $sorted[$position];
            $content = rtrim($phpcsFile->getTokensAsString($moved, $blocks[$moved] - $moved + 1));
            $break = str_ends_with($tokens[$end]['content'], $phpcsFile->eolChar) ? $phpcsFile->eolChar : '';
            $phpcsFile->fixer->replaceToken($opener, "{$content}{$break}");
            for ($i = $opener + 1; $i <= $end; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the last token of the comments that end an attribute block's line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the block's `]`.
     * @param int $next The position of the code after the block.
     * @return ?int The position, or null if there's no comment on the line, or code follows it there.
     */
    private static function findCommentEnd(File $phpcsFile, int $closer, int $next): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$closer]['line'];
        if (isset($tokens[$next]) && $tokens[$next]['line'] === $line) {
            return null;
        }

        $end = null;
        for ($i = $closer + 1; $i < $next && $tokens[$i]['line'] === $line; $i++) {
            $end = $tokens[$i]['code'] === T_WHITESPACE ? $end : $i;
        }

        return $end;
    }

    /**
     * Sort attribute blocks by name, or into the set order. Blocks that are equal keep their order.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<int> $openers The position of each block's opener.
     * @return list<int> The positions, sorted.
     */
    private function sortBlocks(File $phpcsFile, array $openers): array
    {
        $names = [];
        $places = [];
        foreach ($openers as $opener) {
            $attribute = AttributeHelper::getAttributes($phpcsFile, $opener)[0];
            $names[$opener] = $attribute->getName();
            $places[$opener] = $this->findPlace($attribute->getFullyQualifiedName());
        }

        usort(
            $openers,
            fn(int $a, int $b): int
                => $this->orderAlphabetically ? strnatcmp($names[$a], $names[$b]) : $places[$a] <=> $places[$b],
        );

        return $openers;
    }

    /**
     * Find a name's place in the set order. An entry that ends in `\` or `*` matches any name that starts with it.
     *
     * @param string $name The attribute's fully qualified name.
     * @return int The place, which is after the last entry if none matches.
     */
    private function findPlace(string $name): int
    {
        $name = ltrim($name, '\\');
        foreach ($this->order as $place => $entry) {
            $entry = ltrim(trim($entry), '\\');
            $isPrefix = str_ends_with($entry, '\\') || str_ends_with($entry, '*');
            if ($name === $entry || ($isPrefix && str_starts_with($name, rtrim($entry, '*')))) {
                return $place;
            }
        }

        return count($this->order);
    }
}
