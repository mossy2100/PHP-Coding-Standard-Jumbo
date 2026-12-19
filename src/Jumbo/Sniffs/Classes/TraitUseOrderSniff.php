<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\TraitUseHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\NamespaceHelper;

/**
 * Requires a class's trait `use` statements in alphabetical order, and the names in each one.
 *
 * SlevomatCodingStandard.Classes.TraitUseOrder makes this check too, but it takes a closure's `use` in a property hook
 * for a trait's, so its fix swaps code in the hook with a trait, and phpcbf stops. Its fix also leaves a comment at the
 * end of a statement's line behind, so the comment ends up on another trait.
 *
 * The fix moves each statement with its own comments: those on the lines straight above it, and one at the end of its
 * last line. A comment with a blank line after it, or a `#region` marker, is about the group, so it stays where it is.
 */
class TraitUseOrderSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_INCORRECT_ORDER = 'IncorrectOrder';

    /**
     * Whether upper-case letters come before lower-case ones.
     */
    public bool $caseSensitive = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_ANON_CLASS, T_TRAIT, T_ENUM];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        // Each statement's first name, with the statement's `use`.
        $statements = [];
        foreach (TraitUseHelper::findTraitUses($phpcsFile, $stackPtr) as $use) {
            $names = TraitUseHelper::findNames($phpcsFile, $use);
            if ($names === []) {
                return;
            }

            $this->checkNames($phpcsFile, $names);
            $statements[] = [$use, $phpcsFile->getTokens()[$names[0]]['content']];
        }

        $sorted = $statements;
        usort($sorted, fn(array $a, array $b): int => $this->compare($a[1], $b[1]));
        foreach ($statements as $i => [$use, $name]) {
            if ($name !== $sorted[$i][1]) {
                $error = 'Trait use statements must be in alphabetical order; expected %s here, but found %s';
                $data = [$sorted[$i][1], $name];
                if ($phpcsFile->addFixableError($error, $use, self::CODE_INCORRECT_ORDER, $data)) {
                    self::reorder($phpcsFile, array_column($statements, 0), array_column($sorted, 0));
                }

                return;
            }
        }
    }

    /**
     * Check the order of the names in one statement, as in `use A, B;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param non-empty-list<int> $names The position of each name.
     */
    private function checkNames(File $phpcsFile, array $names): void
    {
        $tokens = $phpcsFile->getTokens();
        $found = array_map(static fn(int $name): string => $tokens[$name]['content'], $names);
        $sorted = $found;
        usort($sorted, $this->compare(...));
        if ($found === $sorted) {
            return;
        }

        // A comment would be left beside another name.
        $last = $names[count($names) - 1];
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $names[0], $last) === false
            && LayoutHelper::findTrailingComment($phpcsFile, $last) === null;
        $error = 'The traits in a use statement must be in alphabetical order';
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $names[0], self::CODE_INCORRECT_ORDER)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($names as $i => $name) {
            $phpcsFile->fixer->replaceToken($name, $sorted[$i]);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Compare two traits' names.
     *
     * @param string $a The first name.
     * @param string $b The second name.
     * @return int Less than 0 if the first comes first, more than 0 if the second does, or 0 if they're equal.
     */
    private function compare(string $a, string $b): int
    {
        return NamespaceHelper::compareStatements($a, $b, $this->caseSensitive);
    }

    /**
     * Put each statement, with its comments, in the place of another.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<int> $uses The position of each `use`, in the order they're in.
     * @param list<int> $sorted The position of each `use`, in alphabetical order.
     */
    private static function reorder(File $phpcsFile, array $uses, array $sorted): void
    {
        $tokens = $phpcsFile->getTokens();
        $ranges = [];
        foreach ($uses as $use) {
            $end = TraitUseHelper::findEnd($phpcsFile, $use);
            if ($end === null) {
                return;
            }

            $ranges[$use] = [self::findStart($phpcsFile, $use), self::findLineEnd($phpcsFile, $end)];
        }

        $phpcsFile->fixer->beginChangeset();
        foreach ($uses as $i => $use) {
            [$start, $end] = $ranges[$use];
            [$newStart, $newEnd] = $ranges[$sorted[$i]];
            $text = '';
            for ($j = $newStart; $j <= $newEnd; $j++) {
                $text .= $tokens[$j]['orig_content'] ?? $tokens[$j]['content'];
            }

            // A line comment's token has the line break after it, which stays where it is.
            $break = str_ends_with($tokens[$end]['content'], $phpcsFile->eolChar) ? $phpcsFile->eolChar : '';
            $phpcsFile->fixer->replaceToken($start, rtrim($text, "\r\n") . $break);
            FixerHelper::blankBetween($phpcsFile, $start, $end + 1);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the start of a statement: its `use`, or the first comment on the lines straight above it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $use The position of the `use` keyword.
     * @return int The position of the first token.
     */
    private static function findStart(File $phpcsFile, int $use): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $use;
        while (true) {
            $comment = $phpcsFile->findPrevious(T_WHITESPACE, $start - 1, null, true);
            if ($comment === false || $tokens[$comment]['line'] !== ($tokens[$start]['line'] - 1)) {
                return $start;
            }

            $first = self::findCommentStart($phpcsFile, $comment);
            $isMarker = preg_match('/^(#|\/\/)\s*(end)?region\b/i', $tokens[$comment]['content']) === 1;
            if ($first === null || $isMarker || !LayoutHelper::startsLine($phpcsFile, $first)) {
                return $start;
            }

            $start = $first;
        }
    }

    /**
     * Find the last token of a statement: its end, or that of a comment at the end of its last line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the statement's semicolon or closing brace.
     * @return int The position of the last token.
     */
    private static function findLineEnd(File $phpcsFile, int $end): int
    {
        $tokens = $phpcsFile->getTokens();
        $last = LayoutHelper::findTrailingComment($phpcsFile, $end) ?? $end;

        // A block comment may go on over the next lines.
        $isOpen = $tokens[$last]['code'] === T_COMMENT && preg_match('/^(#|\/\/)/', $tokens[$last]['content']) !== 1;
        while ($isOpen && !str_ends_with($tokens[$last]['content'], '*/') && $tokens[$last + 1]['code'] === T_COMMENT) {
            $last++;
        }

        return $last;
    }

    /**
     * Find the first token of the comment that a token ends. Each line of a block comment is a token.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the comment's last token.
     * @return ?int The position of its first token, or null if the token isn't a comment.
     */
    private static function findCommentStart(File $phpcsFile, int $ptr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$ptr]['code'] === T_DOC_COMMENT_CLOSE_TAG) {
            return $tokens[$ptr]['comment_opener'];
        }

        if ($tokens[$ptr]['code'] !== T_COMMENT) {
            return null;
        }

        while (
            preg_match('/^(#|\/\/|\/\*)/', $tokens[$ptr]['content']) !== 1 && $tokens[$ptr - 1]['code'] === T_COMMENT
        ) {
            $ptr--;
        }

        return $ptr;
    }
}
