<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Arrays;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\AbstractSniffs\AbstractArrayDeclarationSniff;
use PHPCSUtils\Exceptions\LogicException;
use PHPCSUtils\Utils\Arrays;

/**
 * Reports a key that's repeated in an array, whose value is then overwritten, and removes the earlier element where
 * that's safe.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule. It replaces Universal.Arrays.DuplicateArrayKey,
 * which reports the same keys, with the same message and code, Found, but has no fix. Only a key PHP_CodeSniffer can
 * work out is checked, as there: a literal, not a variable, constant or call. Jumbo needs PHP 8.4, so keys are worked
 * out as PHP 8 does, and the PHP 7 codes are gone.
 *
 * The earlier element is removed only when it does nothing: its value is a literal, a constant or a plain variable,
 * which has no side effect, and every element in the array has a key, as removing one can change the keys PHP gives
 * the elements without one after it. With a comment in the earlier element, it's reported but not fixed.
 */
class DuplicateArrayKeySniff extends AbstractArrayDeclarationSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_FOUND = 'Found';

    /**
     * The tokens a value with no side effect can be made of, other than empty tokens.
     */
    private const array SAFE_VALUE_TOKENS = Tokens::NAME_TOKENS + [
        T_CONSTANT_ENCAPSED_STRING => T_CONSTANT_ENCAPSED_STRING,
        T_LNUMBER => T_LNUMBER,
        T_DNUMBER => T_DNUMBER,
        T_TRUE => T_TRUE,
        T_FALSE => T_FALSE,
        T_NULL => T_NULL,
        T_VARIABLE => T_VARIABLE,
        T_MINUS => T_MINUS,
        T_PLUS => T_PLUS,
        T_DOUBLE_COLON => T_DOUBLE_COLON,
        T_SELF => T_SELF,
        T_STATIC => T_STATIC,
        T_PARENT => T_PARENT,
    ];

    /**
     * Processes an array: works out each element's key, as PHP 8 does, and reports each repeat.
     *
     * @param File $phpcsFile The file being scanned.
     */
    public function processArray(File $phpcsFile): void
    {
        $seen = [];
        $maxIntKey = null;
        $isAllKeyed = true;
        $repeats = [];
        foreach (array_keys($this->arrayItems) as $itemNr) {
            [$start, $end] = $this->bounds($itemNr);
            try {
                $arrow = Arrays::getDoubleArrowPtr($phpcsFile, $start, $end);
            } catch (LogicException) {
                // An empty element is a parse error.
                return;
            }

            if ($arrow === false) {
                // PHP gives an element without a key the next integer key.
                $isAllKeyed = false;
                $key = ($maxIntKey === null) ? 0 : ($maxIntKey + 1);
            } else {
                $key = $this->getActualArrayKey($phpcsFile, $start, ($arrow - 1));
                if (!is_int($key) && !is_string($key)) {
                    continue;
                }
            }

            if (isset($seen[$key])) {
                $repeats[] = [$itemNr, $key, $seen[$key]];
                continue;
            }

            $seen[$key] = $itemNr;
            if (is_int($key) && ($maxIntKey === null || $key > $maxIntKey)) {
                $maxIntKey = $key;
            }
        }

        foreach ($repeats as [$itemNr, $key, $firstNr]) {
            $this->report($phpcsFile, $itemNr, $key, $firstNr, $isAllKeyed);
        }
    }

    /**
     * Report a repeated key, and fix it by removing the earlier element if that's safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $itemNr The number of the element with the repeat.
     * @param int|string $key The key.
     * @param int $firstNr The number of the element where the key was first seen.
     * @param bool $isAllKeyed Whether every element in the array has a key.
     */
    private function report(File $phpcsFile, int $itemNr, int|string $key, int $firstNr, bool $isAllKeyed): void
    {
        $tokens = $phpcsFile->getTokens();
        [$start, $end] = $this->bounds($firstNr);
        $pointer = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $this->bounds($itemNr)[0], null, true);
        $firstPointer = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start, null, true);
        $error = 'Duplicate array key found. The value will be overwritten. The %s array key "%s" was first seen on '
            . 'line %d';
        $data = [is_int($key) ? 'integer' : 'string', $key, $tokens[$firstPointer]['line']];
        if (!$isAllKeyed || !$this->isRemovable($phpcsFile, $firstNr)) {
            $phpcsFile->addError($error, $pointer, self::CODE_FOUND, $data);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $pointer, self::CODE_FOUND, $data)) {
            return;
        }

        // The element, its comma, and for the first element, the space after the comma.
        $comma = $end + 1;
        $last = $comma;
        $next = $tokens[$comma + 1] ?? null;
        if ($tokens[$start]['code'] !== T_WHITESPACE && $next !== null && $next['content'] === ' ') {
            $last++;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $start; $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether an element can be removed without changing what the code does: its key is a literal, its value
     * has no side effect, and it holds no comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $itemNr The number of the element.
     * @return bool True if it can.
     */
    private function isRemovable(File $phpcsFile, int $itemNr): bool
    {
        $tokens = $phpcsFile->getTokens();
        [$start, $end] = $this->bounds($itemNr);
        if (($tokens[$end + 1]['code'] ?? null) !== T_COMMA) {
            return false;
        }

        $arrow = (int) Arrays::getDoubleArrowPtr($phpcsFile, $start, $end);
        for ($i = $start; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            if (isset(Tokens::COMMENT_TOKENS[$code])) {
                return false;
            }

            if ($i !== $arrow && !isset(Tokens::EMPTY_TOKENS[$code]) && !isset(self::SAFE_VALUE_TOKENS[$code])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the first and last tokens of an element.
     *
     * @param int $itemNr The number of the element.
     * @return array{int, int} The positions of its first and last tokens.
     */
    private function bounds(int $itemNr): array
    {
        $start = $this->arrayItems[$itemNr]['start'] ?? null;
        $end = $this->arrayItems[$itemNr]['end'] ?? null;

        return [is_int($start) ? $start : 0, is_int($end) ? $end : -1];
    }
}
