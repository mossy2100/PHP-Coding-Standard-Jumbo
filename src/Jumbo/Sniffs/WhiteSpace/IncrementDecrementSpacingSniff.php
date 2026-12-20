<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\WhiteSpace\IncrementDecrementSpacingSniff as GenericSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Disallows a space between `++` or `--` and its operand, whatever the operand starts or ends with.
 *
 * PER Coding Style 3.1, section 6.1: "The increment/decrement operators MUST NOT have any space between the operator
 * and operand."
 *
 * The parent only knows an operand that starts with a variable or a name, or ends with one of those or a `]`. So it
 * missed a property named by an expression, as in `$order->{$name} ++`, and a prefix operator before `self`, `static`,
 * `parent`, or an expression in parentheses. This sniff checks those, and leaves everything else to the parent.
 */
class IncrementDecrementSpacingSniff extends GenericSniff
{
    /**
     * The tokens an operand can start with that the parent doesn't know.
     *
     * @var list<int|string>
     */
    private const array OPERAND_STARTS = [T_SELF, T_STATIC, T_PARENT, T_DOLLAR, T_OPEN_PARENTHESIS];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next !== false && in_array($tokens[$next]['code'], self::OPERAND_STARTS, true)) {
            $error = 'Expected no spaces between the %s operator and its operand';
            self::checkGap($phpcsFile, $stackPtr, $stackPtr, $next, $error);

            return;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $isNameBrace = $previous !== false && $tokens[$previous]['code'] === T_CLOSE_CURLY_BRACKET
            && TokenHelper::isNameBrace($phpcsFile, $previous);
        if ($isNameBrace) {
            $error = 'Expected no spaces between the operand and the %s operator';
            self::checkGap($phpcsFile, $stackPtr, $previous, $stackPtr, $error);

            return;
        }

        parent::process($phpcsFile, $stackPtr);
    }

    /**
     * Report anything between an operator and its operand, and fix it by removing it, unless it has a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $operator The position of the operator.
     * @param int $start The position of the operator or operand that comes first.
     * @param int $end The position of the other one.
     * @param string $error The message.
     */
    private static function checkGap(File $phpcsFile, int $operator, int $start, int $end, string $error): void
    {
        if ($end === $start + 1) {
            return;
        }

        $name = $phpcsFile->getTokens()[$operator]['code'] === T_INC ? 'increment' : 'decrement';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start + 1, $end) === false;
        $code = 'SpaceAfter' . ucfirst($name);
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $operator, $code, [$name])) {
            FixerHelper::replaceBetween($phpcsFile, $start, $end, '');
        }
    }
}
