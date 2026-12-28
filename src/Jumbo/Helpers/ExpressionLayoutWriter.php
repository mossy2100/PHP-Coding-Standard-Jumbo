<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use Closure;
use PHP_CodeSniffer\Files\File;

/**
 * Writes the layout Jumbo.Formatting.ExpressionFormat works out for an expression, by setting the whitespace between
 * its tokens.
 */
class ExpressionLayoutWriter
{
    /**
     * Constructor.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $indent The number of spaces in one indent.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @param array<int, array{?int, ?int}> $callLayouts How each call or array that's split is laid out, by the
     * position of its opening bracket: the indent of its arguments' lines, or null if one is hugged, and that one's
     * index.
     * @param array<int, int> $listLayouts The indent of each `match` arm's conditions that are split one per line, by
     * the position of the comma after the first.
     * @param Closure(ExpressionNode): bool $isStringOwned Whether a node's line breaks are the string layout's, so
     * they're left alone.
     */
    public function __construct(
        private readonly File $phpcsFile,
        private readonly int $indent,
        private readonly array $breaks,
        private readonly array $callLayouts,
        private readonly array $listLayouts,
        private readonly Closure $isStringOwned,
    ) {}

    /**
     * Set the whitespace around each operator and inside each group's parentheses to match the layout.
     *
     * @param ExpressionNode $node The node.
     */
    public function apply(ExpressionNode $node): void
    {
        if (($this->isStringOwned)($node)) {
            return;
        }

        foreach ($node->calleeGaps as $ptr => $content) {
            $this->phpcsFile->fixer->replaceToken($ptr, $content);
        }

        foreach ($node->links as $link) {
            $before = isset($this->breaks[$link])
                ? $this->phpcsFile->eolChar . str_repeat(' ', $this->breaks[$link])
                : '';
            $this->setGap((int) $this->phpcsFile->findPrevious(T_WHITESPACE, $link - 1, null, true), $link, $before);
            $this->setGap($link, (int) $this->phpcsFile->findNext(T_WHITESPACE, $link + 1, null, true), '');
        }

        if ($node->kind === ExpressionNode::LIST && ExpressionHelper::isEchoList($this->phpcsFile, $node)) {
            $this->applyList($node);
        }

        // A `match` arm's conditions first, so a comma added after the last comes before the line break after it.
        foreach ($node->children as $child) {
            if ($child->kind === ExpressionNode::LIST) {
                $this->applyList($child);
            }
        }

        // A short ternary's `?` and `:` are written together, as `?:`, after the condition.
        if ($node->kind === ExpressionNode::TERNARY && count($node->children) === 2) {
            [$question, $colon] = $node->operators;
            $before = isset($this->breaks[$question])
                ? $this->phpcsFile->eolChar . str_repeat(' ', $this->breaks[$question])
                : ' ';
            $this->setGap($node->children[0]->end, $question, $before);
            $this->setGap($question, $colon, '');
            $this->setGap($colon, $node->children[1]->start, ' ');
        } else {
            // A chain's arrows have no space around them, unless one starts a line.
            $space = $node->kind === ExpressionNode::CHAIN ? '' : ' ';
            foreach ($node->operators as $index => $operator) {
                $before = isset($this->breaks[$operator])
                    ? $this->phpcsFile->eolChar . str_repeat(' ', $this->breaks[$operator])
                    : $space;
                $this->setGap($node->children[$index]->end, $operator, $before);
                $this->setGap($operator, $node->children[$index + 1]->start, $space);
            }
        }

        if ($node->kind === ExpressionNode::GROUP && is_int($node->opener) && is_int($node->closer)) {
            $this->setGap($node->opener, $node->children[0]->start, '');
            $this->setGap($node->children[0]->end, $node->closer, '');
        }

        $argumentIndent = $this->callLayouts[$node->opener ?? -1][0] ?? null;
        if ($node->kind === ExpressionNode::CALL && is_int($argumentIndent) && is_int($node->closer)) {
            // Chopped down: each argument on its own line, with a comma after the last, and the closer on its own line.
            $newLine = $this->phpcsFile->eolChar . str_repeat(' ', $argumentIndent);
            $this->setGap((int) $node->opener, $node->children[0]->start, $newLine);
            foreach ($node->separators as $index => $comma) {
                $this->setGap($comma, $node->children[$index + 1]->start, $newLine);
            }

            $last = $node->children[count($node->children) - 1]->end;
            if ($node->trailingComma === null) {
                $this->phpcsFile->fixer->addContent($last, ',');
            }

            $closerLine = $this->phpcsFile->eolChar . str_repeat(' ', $argumentIndent - $this->indent);
            $this->setGap($node->trailingComma ?? $last, $node->closer, $closerLine);
        } elseif (
            $node->kind === ExpressionNode::CALL && $node->children === []
            && $node->findLayout($this->phpcsFile) !== ExpressionNode::FLAT
        ) {
            $this->setGap((int) $node->opener, (int) $node->closer, '');
        } elseif (
            $node->kind === ExpressionNode::CALL && $node->findLayout($this->phpcsFile) !== ExpressionNode::FLAT
        ) {
            // Hugging an argument, or on one line: the list itself isn't split, so it has no trailing comma.
            $this->setGap((int) $node->opener, $node->children[0]->start, '');
            foreach ($node->separators as $index => $comma) {
                $this->setGap($comma, $node->children[$index + 1]->start, ' ');
            }

            $this->setGap($node->children[count($node->children) - 1]->end, (int) $node->closer, '');
        }

        foreach ($node->children as $child) {
            $this->apply($child);
        }
    }

    /**
     * Set the whitespace between a `match` arm's conditions: one per line, level with the first, with a comma after the
     * last, or all on one line, without one.
     *
     * @param ExpressionNode $node The list of conditions.
     */
    private function applyList(ExpressionNode $node): void
    {
        $indent = $this->listLayouts[$node->separators[0]] ?? null;
        $last = $node->children[count($node->children) - 1]->end;
        $gap = $indent === null ? ' ' : $this->phpcsFile->eolChar . str_repeat(' ', $indent);
        foreach ($node->separators as $index => $comma) {
            $this->setGap($comma, $node->children[$index + 1]->start, $gap);
        }

        if (ExpressionHelper::isEchoList($this->phpcsFile, $node)) {
            return;
        }

        if ($indent !== null && $node->trailingComma === null) {
            $this->phpcsFile->fixer->addContent($last, ',');
        } elseif ($indent === null && $node->trailingComma !== null) {
            $this->setGap($last, $node->trailingComma, '');
            $this->phpcsFile->fixer->replaceToken($node->trailingComma, '');
        }
    }

    /**
     * Replace the whitespace between two tokens, if it isn't what's wanted already.
     *
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     * @param string $content The whitespace wanted.
     */
    private function setGap(int $from, int $to, string $content): void
    {
        if ($this->phpcsFile->getTokensAsString($from + 1, $to - $from - 1) !== $content) {
            FixerHelper::setBetween($this->phpcsFile, $from, $to, $content);
        }
    }
}
