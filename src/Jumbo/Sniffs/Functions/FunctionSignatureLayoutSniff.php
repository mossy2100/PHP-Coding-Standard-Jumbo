<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\FunctionSignatureHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\SingleLineHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires the signature of a function, method, closure or arrow function to be on one line if it fits, and split if it
 * doesn't.
 *
 * The signature runs from its line's start to the end of its return type, or of its `use` list or `)` if there's none,
 * and its line must also hold ` {` for a closure, and `;` for a method with no body. A function's or method's `{` goes
 * on the next line when its signature is on one line, so it isn't counted, and nor is an arrow function's `=>` and
 * body, which Jumbo.Formatting.ExpressionFormat lays out.
 *
 * A signature split across lines that fits on one line is joined, unless it has a comment, a heredoc, a multi-line
 * string, or a `{`, as of a promoted property's hook. A function's or method's `{` stays where it is, and
 * Jumbo.Functions.MultiLineFunctionDeclaration moves it to the next line, as PER requires.
 *
 * A signature on one line that's too long is split: each item of its parameter list on its own line, indented once,
 * with a trailing comma, then `)` with the rest of the signature, and a function's or method's `{` moved up after it,
 * as PER Coding Style 3.1, section 4.5, says "the closing parenthesis and opening brace MUST be placed together on
 * their own line". A closure with both a parameter list and a `use` list splits only the wider one, the one with more
 * characters between its parentheses, the parameters on a tie, if every line then fits. Otherwise it splits only the
 * other one, if every line then fits, and otherwise both. One with a comment or a `{` in it is reported, not fixed,
 * and one with no items to split is left to Jumbo.Files.LineLength.
 *
 * A split signature too long for one line is left as it is, as its layout is
 * Jumbo.Functions.MultiLineFunctionDeclaration's. A property hook's parameter list is Jumbo.Classes.PropertyHooks'.
 */
class FunctionSignatureLayoutSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';
    public const string CODE_SHOULD_BE_MULTI_LINE = 'ShouldBeMultiLine';

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Maximum line length.
     */
    public int $maxLineLength = 120;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_CLOSURE, T_FN];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $end = FunctionSignatureHelper::findEnd($phpcsFile, $stackPtr);
        if (!is_int($opener) || $end === null) {
            return;
        }

        if ($tokens[$opener]['line'] === $tokens[$end]['line']) {
            $this->processSingleLine($phpcsFile, $stackPtr, $opener, $end);

            return;
        }

        $suffixLength = FunctionSignatureHelper::suffixLength($phpcsFile, $stackPtr);
        $collapsed = SingleLineHelper::collapse($phpcsFile, $opener, $end, $this->maxLineLength, $suffixLength);
        if ($collapsed === null) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'A function signature split across lines fits within %s characters, so it must be written on one line.',
            $stackPtr,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
        if (!$fix) {
            return;
        }

        SingleLineHelper::replace($phpcsFile, $opener, $end, $collapsed);
    }

    /**
     * Check a signature on one line, and split it if it's too long. It's reported as a warning, as the line length is a
     * soft limit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     */
    private function processSingleLine(File $phpcsFile, int $stackPtr, int $opener, int $end): void
    {
        if (!FunctionSignatureHelper::isTooLongOnOneLine($phpcsFile, $stackPtr, $this->maxLineLength)) {
            return;
        }

        $warning = "A function signature that doesn't fit within %s characters must be split over lines, one item per "
            . 'line.';
        $data = [$this->maxLineLength];

        // Splitting would move a comment, or the body of a hook or closure in it, to another line.
        $tokens = $phpcsFile->getTokens();
        for ($i = $opener; $i <= $end; $i++) {
            if (isset(Tokens::COMMENT_TOKENS[$tokens[$i]['code']]) || $tokens[$i]['code'] === T_OPEN_CURLY_BRACKET) {
                $phpcsFile->addWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data);

                return;
            }
        }

        if (!$phpcsFile->addFixableWarning($warning, $stackPtr, self::CODE_SHOULD_BE_MULTI_LINE, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        self::replaceSignature($phpcsFile, $opener, $end, $this->findSplit($phpcsFile, $stackPtr, $opener, $end));
        self::moveBraceUp($phpcsFile, $stackPtr, $end);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Work out a signature's split: the one list with items, or for a closure with two, the wider one, else the other,
     * else both, the first whose lines all fit.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function, closure or arrow function keyword.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @return string The signature's text, from its `(` to its last token.
     */
    private function findSplit(File $phpcsFile, int $stackPtr, int $opener, int $end): string
    {
        $uses = FunctionSignatureHelper::findUseOpener($phpcsFile, $stackPtr);
        if ($uses === null || !FunctionSignatureHelper::hasItems($phpcsFile, $uses)) {
            return $this->buildSplit($phpcsFile, $opener, $end, [$opener]);
        }

        if (!FunctionSignatureHelper::hasItems($phpcsFile, $opener)) {
            return $this->buildSplit($phpcsFile, $opener, $end, [$uses]);
        }

        // The wider list first, the parameters on a tie.
        $lists = [$opener, $uses];
        [$wider, $other] = $lists;
        if (self::innerLength($phpcsFile, $uses) > self::innerLength($phpcsFile, $opener)) {
            [$wider, $other] = [$uses, $opener];
        }

        $suffixLength = FunctionSignatureHelper::suffixLength($phpcsFile, $stackPtr);
        $column = $phpcsFile->getTokens()[$opener]['column'] - 1;
        foreach ([[$wider], [$other]] as $split) {
            $text = $this->buildSplit($phpcsFile, $opener, $end, $split);
            if ($this->fits($phpcsFile, $text, $column, $suffixLength)) {
                return $text;
            }
        }

        return $this->buildSplit($phpcsFile, $opener, $end, $lists);
    }

    /**
     * Get the length of a list's text between its parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's `(`.
     * @return int The length.
     */
    private static function innerLength(File $phpcsFile, int $opener): int
    {
        $closer = (int) $phpcsFile->getTokens()[$opener]['parenthesis_closer'];

        return mb_strlen(trim($phpcsFile->getTokensAsString(($opener + 1), ($closer - $opener - 1))));
    }

    /**
     * Build a signature's text with some of its lists split, one item per line, each indented once past the signature's
     * line, with a trailing comma, and the `)` at that line's indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @param list<int> $split The positions of the `(` of the lists to split.
     * @return string The signature's text, from its `(` to its last token.
     */
    private function buildSplit(File $phpcsFile, int $opener, int $end, array $split): string
    {
        $tokens = $phpcsFile->getTokens();
        $eol = $phpcsFile->eolChar;
        $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $opener));
        $text = '';
        for ($i = $opener; $i <= $end; $i++) {
            if (!in_array($i, $split, true)) {
                $text .= $tokens[$i]['content'];
                continue;
            }

            $closer = (int) $tokens[$i]['parenthesis_closer'];
            $text .= "({$eol}";
            foreach (self::findItems($phpcsFile, $i, $closer) as $item) {
                $text .= $indent . str_repeat(' ', $this->indent) . "{$item},{$eol}";
            }

            $text .= "{$indent})";
            $i = $closer;
        }

        return $text;
    }

    /**
     * Find the items in a list on one line, as written.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the list's `(`.
     * @param int $closer The position of its `)`.
     * @return list<string> The items' text.
     */
    private static function findItems(File $phpcsFile, int $opener, int $closer): array
    {
        $tokens = $phpcsFile->getTokens();
        $items = [];
        $start = $opener + 1;
        for ($i = $start; $i <= $closer; $i++) {
            if ($i === $closer || $tokens[$i]['code'] === T_COMMA) {
                $item = trim($phpcsFile->getTokensAsString($start, ($i - $start)));
                if ($item !== '') {
                    $items[] = $item;
                }

                $start = $i + 1;
                continue;
            }

            $nested = TokenHelper::findCloser($tokens[$i]);
            if ($nested !== null && $nested > $i) {
                $i = $nested;
            }
        }

        return $items;
    }

    /**
     * Check whether every line of a split signature fits.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $text The signature's text, from its `(` to its last token.
     * @param int $column The number of characters before its `(` on its line.
     * @param int $suffixLength The length of what must follow it on its last line.
     * @return bool True if every line fits.
     */
    private function fits(File $phpcsFile, string $text, int $column, int $suffixLength): bool
    {
        $lines = preg_split('/\R/', $text) ?: [$text];
        $last = count($lines) - 1;
        foreach ($lines as $index => $line) {
            $length = mb_strlen($line) + ($index === 0 ? $column : 0) + ($index === $last ? $suffixLength : 0);
            if ($length > $this->maxLineLength) {
                return false;
            }
        }

        return true;
    }

    /**
     * Replace a signature's tokens with new text.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $opener The position of the parameter list's `(`.
     * @param int $end The position of the signature's last token.
     * @param string $text The new text.
     */
    private static function replaceSignature(File $phpcsFile, int $opener, int $end, string $text): void
    {
        $phpcsFile->fixer->replaceToken($opener, $text);
        for ($i = ($opener + 1); $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
    }

    /**
     * Move a function's or method's `{` up after a signature that's being split, from the next line, if only
     * whitespace comes between them.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $stackPtr The position of the function keyword.
     * @param int $end The position of the signature's last token.
     */
    private static function moveBraceUp(File $phpcsFile, int $stackPtr, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        $brace = $tokens[$stackPtr]['scope_opener'] ?? null;
        if (
            $tokens[$stackPtr]['code'] !== T_FUNCTION || !is_int($brace)
            || $tokens[$brace]['line'] === $tokens[$end]['line']
            || $phpcsFile->findNext(T_WHITESPACE, ($end + 1), $brace, true) !== false
        ) {
            return;
        }

        $phpcsFile->fixer->replaceToken(($end + 1), ' ');
        for ($i = ($end + 2); $i < $brace; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }
    }
}
