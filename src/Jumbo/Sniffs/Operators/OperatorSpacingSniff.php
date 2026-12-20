<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Operators;

use Jumbo\Helpers\CompoundTypeHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Squiz\Sniffs\WhiteSpace\OperatorSpacingSniff as SquizSniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\Operators;
use PHPCSUtils\Utils\Parentheses;

/**
 * Checks the spacing around binary operators, including the pipe operator `|>`.
 *
 * PER Coding Style 3.1, section 6.2, says all binary operators MUST be preceded and followed by at least one space, and
 * section 6 allows more for readability. This sniff extends Squiz.WhiteSpace.OperatorSpacing, which requires exactly
 * one space, to the operators PSR12.Operators.OperatorSpacing also covers (`&&`, `||`, `and`, `or`, `xor`, and `.`),
 * and to `|>` (PHP 8.5). PHP_CodeSniffer 4.0 doesn't define `T_PIPE` itself, but passes PHP's own token through on PHP
 * 8.5, so this sniff registers it when it's defined. On PHP 8.4, which reads `|>` as `|` and `>`, it leaves the two
 * alone, so a fix doesn't split the operator.
 *
 * The parent's `SpacingBefore` and `SpacingAfter` codes, and their `Amp` versions, report more than one space, where
 * PER only requires at least one. Exactly one space is an extra rule, which the Jumbo ruleset keeps by using those
 * codes. Without them, only a missing space is reported.
 *
 * The `|` in a multi-catch, e.g. `catch (A|B $e)`, is a union type, not an operator, so it's skipped. Section 2.5 says
 * the union symbol MUST NOT have a space either side, which Jumbo.TypeHints.CompoundType checks.
 *
 * The `&` of a by-reference hook, e.g. `&get => $this->items;`, isn't an operator either, so it's skipped. So are the
 * `|`, `&`, and `?` of a `set` hook's parameter type, e.g. `set(int|string $value)`, which PHP_CodeSniffer reads as
 * operators. Jumbo.TypeHints.CompoundType checks them.
 *
 * A partial function application's placeholder, as in `foo(1, ?)` (PHP 8.6), isn't an operator, though PHP_CodeSniffer
 * reads it as a ternary's `?`, so it's skipped too.
 *
 * The parent skips any `=` directly followed by `&`, so `$x=&$a` passes. PHP has no `=&` operator: it reads an `=`
 * and a reference `&`. So this sniff checks that `=` like any other, and it needs a space each side. `$x=&$a` is fixed
 * to `$x = &$a`. A space after the `&` is reported by Jumbo.Operators.UnaryOperatorSpacing, so with both,
 * `$x =& $a` is fixed to `$x = &$a` too.
 *
 * The parent reads a `+` or `-` that starts a statement, as in `foo();` then `-$a->b();`, as binary, and reports the
 * missing space before it. This sniff skips one that OperatorHelper::isUnary() finds is unary.
 *
 * The parent skips a parameter's default value, as Squiz.Functions.FunctionDeclarationArgumentSpacing requires exactly
 * one space there. Its `=` is a binary operator, so section 6.2 applies, and this sniff can check it, with
 * checkDefaultValues on. It's off by default, as that sniff already wants exactly one space there, an extra rule.
 *
 * The parent's ignoreNewlines is on, so a line break counts as the space around an operator, as section 6.4 allows a
 * statement to wrap at one, and ignoreSpacingBeforeAssignments is off, so an `=` isn't lined up with spaces.
 *
 * A short ternary must be written `?:`, with nothing between the `?` and `:`. Section 6.3 says it follows the rules for
 * other binary operators, and its examples write it as one. A space, line break, or comment between them, as in
 * `$a ? : $b`, is reported as SplitShortTernary. The fix joins them where the `:` is, so a `?` at the end of a line
 * moves to the start of the next, as section 6.4 requires.
 *
 * `=>` isn't registered, although PHP_CodeSniffer counts it as an assignment token. Section 6.2 doesn't list it, so
 * section 6 leaves its spacing undefined. Each use has its own sniff:
 * - An array: Jumbo.WhiteSpace.ArrowSpacing.
 * - `foreach`: Jumbo.ControlStructures.ForEachSpacing.
 * - A `match` arm: Jumbo.WhiteSpace.ArrowSpacing.
 * - An arrow function: SlevomatCodingStandard.Functions.ArrowFunctionDeclaration and
 *   Jumbo.Functions.ArrowFunctionSpacing.
 * - A property hook: Jumbo.Classes.PropertyHooks.
 * - `yield`: Jumbo.WhiteSpace.ArrowSpacing.
 */
class OperatorSpacingSniff extends SquizSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SPLIT_SHORT_TERNARY = 'SplitShortTernary';

    /**
     * Whether to allow a line break as the space around an operator.
     *
     * @var bool
     */
    // phpcs:ignore Jumbo.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent's has no type.
    public $ignoreNewlines = true;

    /**
     * Whether to allow more than one space before an assignment operator, for alignment.
     *
     * @var bool
     */
    // phpcs:ignore Jumbo.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- The parent's has no type.
    public $ignoreSpacingBeforeAssignments = false;

    /**
     * Whether to check the `=` of a parameter's default value.
     */
    public bool $checkDefaultValues = false;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        $targets = [
            ...parent::register(),
            ...array_values(Tokens::BOOLEAN_OPERATORS),
            T_STRING_CONCAT,
            ...OperatorHelper::pipeOperator(),
        ];

        // The parent registers PHP_CodeSniffer's assignment tokens, which include `=>`. Section 6.2 doesn't list it,
        // so section 6 leaves it undefined, and its uses are checked by their own sniffs.
        $targets = array_filter($targets, static fn(int|string $target): bool => $target !== T_DOUBLE_ARROW);

        return array_values(array_unique($targets));
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return ?int The position to skip to, as the parent returns, or null.
     */
    public function process(File $phpcsFile, int $stackPtr): ?int
    {
        // The `&` of a by-reference hook, `&get`, the symbols of a `set` hook's parameter type, and a partial function
        // application's placeholder, as in `foo(1, ?)`, aren't operators. Nor are the `|` and `>` PHP 8.4 reads a pipe
        // operator as.
        if (
            PropertyHookHelper::isHookReference($phpcsFile, $stackPtr)
            || PropertyHookHelper::isHookParameterType($phpcsFile, $stackPtr)
            || OperatorHelper::isPlaceholder($phpcsFile, $stackPtr)
            || OperatorHelper::isSplitPipe($phpcsFile, $stackPtr)
        ) {
            return null;
        }

        if (CompoundTypeHelper::isCatchSeparator($phpcsFile, $stackPtr)) {
            return null;
        }

        self::checkShortTernary($phpcsFile, $stackPtr);

        $result = parent::process($phpcsFile, $stackPtr);

        return is_int($result) ? $result : null;
    }

    /**
     * Report a short ternary whose `?` and `:` aren't together, as in `$a ? : $b`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token, which may be a short ternary's `?`.
     */
    private static function checkShortTernary(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] !== T_INLINE_THEN || !Operators::isShortTernary($phpcsFile, $stackPtr)) {
            return;
        }

        $elsePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($elsePtr !== false && $elsePtr !== ($stackPtr + 1)) {
            self::reportSplitShortTernary($phpcsFile, $stackPtr, $elsePtr);
        }
    }

    /**
     * Report a short ternary with a space, line break or comment between its `?` and `:`. The fix joins them where the
     * `:` is, so a `?` at the end of a line moves to the start of the next, as section 6.4 requires.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $thenPtr The position of the `?`.
     * @param int $elsePtr The position of the `:`.
     */
    private static function reportSplitShortTernary(File $phpcsFile, int $thenPtr, int $elsePtr): void
    {
        $error = 'The short ternary operator must be written "?:", with nothing between "?" and ":"';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $thenPtr + 1, $elsePtr) === false;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $thenPtr, self::CODE_SPLIT_SHORT_TERNARY)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $before = $phpcsFile->findPrevious(T_WHITESPACE, $thenPtr - 1, null, true);
        $endsLine = $before !== false && $tokens[$before]['line'] === $tokens[$thenPtr]['line']
            && $tokens[$elsePtr]['line'] !== $tokens[$thenPtr]['line'];

        $phpcsFile->fixer->beginChangeset();
        if ($endsLine) {
            // `$a ?` then `: $b` on the next line: the `?` moves down to join the `:`.
            for ($i = $before + 1; $i <= $thenPtr; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            $phpcsFile->fixer->replaceToken($elsePtr, '?:');
        } else {
            FixerHelper::blankBetween($phpcsFile, $thenPtr, $elsePtr);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether a token is an operator to check, including an `=` directly followed by a reference `&`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if the token's spacing should be checked.
     */
    protected function isOperator(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_EQUAL && ($tokens[$stackPtr + 1]['code'] ?? null) === T_BITWISE_AND) {
            return true;
        }

        if ($this->checkDefaultValues && self::isDefaultValueEquals($phpcsFile, $stackPtr)) {
            return true;
        }

        // The parent reads a `+` or `-` that starts a statement, as in `foo();` then `-$a->b();`, as binary.
        $isPlusMinus = in_array($tokens[$stackPtr]['code'], [T_PLUS, T_MINUS], true);
        if ($isPlusMinus && OperatorHelper::isUnary($phpcsFile, $stackPtr)) {
            return false;
        }

        return parent::isOperator($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a token is the `=` of a parameter's default value.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it's an `=` directly inside a function's parameter list.
     */
    private static function isDefaultValueEquals(File $phpcsFile, int $stackPtr): bool
    {
        return $phpcsFile->getTokens()[$stackPtr]['code'] === T_EQUAL
            && Parentheses::lastOwnerIn($phpcsFile, $stackPtr, Collections::functionDeclarationTokens()) !== false;
    }
}
