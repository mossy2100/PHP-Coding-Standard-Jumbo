<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\FixerHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires the names in an `implements` list, or an interface's `extends` list, in alphabetical order.
 *
 * Universal.OOStructures.AlphabeticExtendsImplements makes the same check, but its fix writes the sorted list on one
 * line, so a list split because it's too long for one line ends up over the limit. This sniff's fix puts each name
 * where another was, so the list keeps its layout. A list with a comment in it is reported without a fix, as the
 * comment would end up beside another name.
 *
 * PER Coding Style 3.1 has no rule for the order, so this is an extra rule.
 */
class InterfaceOrderSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_WRONG_ORDER = 'WrongOrder';

    /**
     * What the names are sorted by: `name` for the short name, or `full` for the name as written, with its namespace.
     */
    public string $orderby = 'name';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CLASS, T_ANON_CLASS, T_INTERFACE, T_ENUM];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $keywordCode = $tokens[$stackPtr]['code'] === T_INTERFACE ? T_EXTENDS : T_IMPLEMENTS;
        $start = $tokens[$stackPtr]['parenthesis_closer'] ?? $stackPtr;
        $keyword = is_int($opener) && is_int($start) ? $phpcsFile->findNext($keywordCode, $start + 1, $opener) : false;
        if (!is_int($opener) || $keyword === false) {
            return;
        }

        $names = [];
        for ($i = $keyword + 1; $i < $opener; $i++) {
            if (isset(Tokens::NAME_TOKENS[$tokens[$i]['code']])) {
                $names[$i] = $tokens[$i]['content'];
            }
        }

        $sorted = $this->sort($names);
        if ($sorted === array_values($names)) {
            return;
        }

        $error = 'The interfaces after %s must be in alphabetical order. Expected: %s; found: %s';
        $data = [strtolower($tokens[$keyword]['content']), implode(', ', $sorted), implode(', ', $names)];
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $keyword + 1, $opener) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $keyword, self::CODE_WRONG_ORDER, $data)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        foreach (array_keys($names) as $index => $ptr) {
            $phpcsFile->fixer->replaceToken($ptr, $sorted[$index]);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Sort a list of names.
     *
     * @param array<int, string> $names The names, as written.
     * @return list<string> The names in order.
     */
    private function sort(array $names): array
    {
        $keys = [];
        foreach ($names as $ptr => $name) {
            $name = ltrim($name, '\\');
            $lastSeparator = strrpos($name, '\\');
            $keys[$ptr] = $this->orderby === 'full' || $lastSeparator === false
                ? $name
                : substr($name, $lastSeparator + 1);
        }

        natcasesort($keys);

        return array_map(static fn(int $ptr): string => $names[$ptr], array_keys($keys));
    }
}
