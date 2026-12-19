<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\PHP\DisallowDirectMagicInvokeCallSniff as SlevomatSniff;

/**
 * Disallows a direct call to `__invoke()`, without the parent's fixes that call something else.
 *
 * The parent removes `->__invoke`, which is right after a variable, a call, or an array element: `$fn()`,
 * `$this->make()()`, `$handlers['a']()`. But after a property, `$this->handler(1)` calls a method, so this sniff puts
 * the object in parentheses: `($this->handler)(1)`. The same goes for a constant, a static property, and a property
 * named by an expression, as in `$a->{$b}`.
 *
 * It reports without a fix one that needs parentheses after a `?->`, as they'd end the short-circuit, and one with a
 * comment between the `->` and the `(`, which the fix would delete.
 */
class DisallowDirectMagicInvokeCallSniff extends SlevomatSniff
{
    /**
     * Tokens that make up an object chain, besides the brackets in it.
     *
     * @var list<int|string>
     */
    private const array CHAIN_TOKENS = [
        T_VARIABLE,
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_SELF,
        T_STATIC,
        T_PARENT,
        T_DOLLAR,
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stringPointer The position of the name.
     */
    public function process(File $phpcsFile, int $stringPointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = SlevomatTokenHelper::findNextEffective($phpcsFile, $stringPointer + 1);
        $operator = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $stringPointer - 1);
        $isInvoke = strtolower($tokens[$stringPointer]['content']) === '__invoke' && $opener !== null
            && $tokens[$opener]['code'] === T_OPEN_PARENTHESIS && $operator !== null
            && $tokens[$operator]['code'] === T_OBJECT_OPERATOR;
        if (!$isInvoke) {
            return;
        }

        $objectEnd = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $operator - 1);
        $comment = SlevomatTokenHelper::findNext($phpcsFile, Tokens::COMMENT_TOKENS, $operator, $opener);
        $isWrapped = self::needsParentheses($phpcsFile, $objectEnd);
        $objectStart = self::findObjectStart($phpcsFile, $objectEnd);
        $isNullsafe
            = SlevomatTokenHelper::findNext($phpcsFile, T_NULLSAFE_OBJECT_OPERATOR, $objectStart, $objectEnd) !== null;
        if ($comment === null && !$isWrapped) {
            parent::process($phpcsFile, $stringPointer);

            return;
        }

        $error = 'Direct call of __invoke() is disallowed.';
        if ($comment !== null || $isNullsafe) {
            $phpcsFile->addError($error, $stringPointer, self::CODE_DISALLOWED_DIRECT_MAGIC_INVOKE_CALL);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $stringPointer, self::CODE_DISALLOWED_DIRECT_MAGIC_INVOKE_CALL)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore($objectStart, '(');
        $phpcsFile->fixer->replaceToken($operator, ')');
        for ($i = $operator + 1; $i < $opener; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether the object before `->__invoke` would be read as something else without it: a variable, a call, or
     * an array element can be called as it is, but a property, a constant, or a property named by an expression can't.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $objectEnd The position of the object's last token.
     * @return bool True if it needs parentheses.
     */
    private static function needsParentheses(File $phpcsFile, int $objectEnd): bool
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$objectEnd]['code'];
        if ($code === T_CLOSE_PARENTHESIS || $code === T_CLOSE_SQUARE_BRACKET) {
            return false;
        }

        if ($code !== T_VARIABLE) {
            return true;
        }

        // A variable after `::` is a static property, as in `A::$handler`.
        $before = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $objectEnd - 1);

        return $before !== null && $tokens[$before]['code'] === T_DOUBLE_COLON;
    }

    /**
     * Find the first token of the object chain that ends at a position, with any `new` before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $objectEnd The position of the object's last token.
     * @return int The position of its first token.
     */
    private static function findObjectStart(File $phpcsFile, int $objectEnd): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $objectEnd;
        $i = $objectEnd;
        while ($i >= 0) {
            $opener = TokenHelper::findOpener($tokens[$i]);
            if ($opener !== null) {
                $start = $opener;
            } elseif (in_array($tokens[$i]['code'], self::CHAIN_TOKENS, true)) {
                $start = $i;
            } else {
                break;
            }

            $i = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $start - 1);
        }

        return $i >= 0 && $tokens[$i]['code'] === T_NEW ? $i : $start;
    }
}
