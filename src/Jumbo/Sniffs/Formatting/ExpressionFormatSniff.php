<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Formatting;

use Jumbo\Helpers\CombinedAssignmentHelper;
use Jumbo\Helpers\ExpressionHelper;
use Jumbo\Helpers\ExpressionNode;
use Jumbo\Helpers\ExpressionParser;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\FunctionSignatureHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\StringHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires an expression to be split across lines only where it must be, at its loosest operators.
 *
 * PER Coding Style 3.1, section 2.3, says a line over the soft limit SHOULD be split, and section 6.4 lets an
 * expression be split before any operator. So by default, only an expression written on one line that's too long is
 * reported, as TooLong, and split before its loosest operators, which is a judgement call. Reports are warnings, as the
 * limit is soft. With strict on, as in Jumbo, an extra rule, the sniff works out the one layout an expression should
 * have, and reports it if it's written any other way, as ShouldBeSingleLine or IncorrectSplit:
 * - If the expression fits within the line length on one line, it's written on one line.
 * - Otherwise, it's split before the operators that bind most loosely, outside any grouping parentheses, such as the
 *   `||` in `$a && $b || $c`. Each line holds as many operands as fit, so a line only breaks before the operator whose
 *   operand wouldn't fit on it. Each new line is indented once past the line the expression starts on, or lined up
 *   with the first line of a control structure's condition, when that starts its own line.
 * - An operand too long for a line of its own is split the same way, at its own loosest operators. One without
 *   parentheses keeps the same indent, as `$b` then `&& $c` does in `$a` then `|| $b` then `&& $c`. One in grouping
 *   parentheses keeps them with its contents, and its new lines are indented once past the line with its `(`.
 *
 * A `key => value` pair, in an array, a `yield` or a `match` arm, an assignment, `$target = $value`, and an arrow
 * function, its signature as the key, are each one expression. One that doesn't fit on one line is laid out by the
 * first of these that applies:
 * - A key too long for its line is split, and the `=>` or `=` starts a line of its own.
 * - A value that fits on a line of its own goes there, after a break before the `=>` or `=`, indented once.
 * - Otherwise, the value stays after the key, and is split at its own operators, as a call or array, or as a string.
 * There's never a line break after a `=>` or `=`. An arrow function's signature split over lines ends at its last line,
 * as in `): int`, which the `=>` follows if the body fits there. Calls and arrays, chains, ternaries, nested arrow
 * functions, and `match` arms with several conditions have layouts of their own, described in the docs.
 *
 * An expression fits on its line if its own text, and any punctuation straight after it, such as a `;`, `,`, or `)`,
 * fit within the line length. What follows that, such as an array value after its key or a comment, has a place of its
 * own to break at, so it's never a reason to split the expression, or a string in it.
 *
 * An expression ends at anything that isn't part of it: a `;`, `,`, any other `=>`, an assignment that isn't a whole
 * `$target = $value`, or the brackets of a call, array or control structure. Each argument of a call is its own
 * expression. The sniff skips an expression with a comment, a heredoc, a nowdoc, a multi-line string, or a line break
 * inside an operand it doesn't read, such as `$a` then `->b` on the next line. It also skips a `case` condition, and an
 * expression with a closure or arrow function whose signature, on one line, is too long for it, as
 * Jumbo.Functions.FunctionSignatureLayout splits that where it is. It never splits an expression written on one line
 * that's too long, unless it's a whole statement, a value after `return` or the like, a `key => value` pair that starts
 * its line, or a control structure's condition on its own line, where a split can't clash with the layout of the code
 * around it.
 *
 * It covers every binary operator except `and`, `or` and `xor`, which bind more loosely than assignment. It only
 * decides where the lines break. An operator at the end of a line counts as a break at it, and
 * Jumbo.Operators.OperatorPlacement reports it there, and checks each line's indent. The fix puts each operator at the
 * start of its line, as that sniff does.
 */
class ExpressionFormatSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';
    public const string CODE_INCORRECT_SPLIT = 'IncorrectSplit';
    public const string CODE_TOO_LONG = 'TooLong';
    public const string CODE_INCORRECT_STRING_FORMAT = 'IncorrectStringFormat';
    public const string CODE_USE_HEREDOC = 'UseHeredoc';

    /**
     * Control structures whose header is indented as a condition, as Jumbo.Operators.OperatorPlacement does it.
     *
     * @var list<int|string>
     */
    private const array CONDITION_OWNERS = [T_IF, T_ELSEIF, T_WHILE, T_SWITCH, T_MATCH, T_FOR, T_FOREACH];

    /**
     * Operators that join a condition's parts, which line up with each other in a condition.
     *
     * @var list<int|string>
     */
    private const array BOOLEAN_OPERATORS = [T_BOOLEAN_AND, T_BOOLEAN_OR];

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Maximum line length.
     */
    public int $maxLineLength = 120;

    /**
     * Whether to rewrite string expressions as the fewest strings they can be written as, and split long strings.
     */
    public bool $reflowStringExpressions = false;

    /**
     * Whether to require the one layout: an expression that fits on one line, and one split anywhere but before its
     * loosest operators, are reported too. Off, only an expression written on one line that's too long is reported, as
     * PER allows any other layout.
     */
    public bool $strict = false;

    /**
     * The file whose expressions are in $checked.
     */
    private string $checkedFile = '';

    /**
     * The first token of each expression already checked in the current file, as each of its operators is registered.
     *
     * @var array<int, true>
     */
    private array $checked = [];

    /**
     * The string expressions in the current expression that start a line of their own and don't fit on it, which are
     * laid out as strings, with the code each should be, by the position of each one's first token.
     *
     * @var array<int, array{ExpressionNode, string, string}>
     */
    private array $delegated = [];

    /**
     * How each call or array in the current expression that's split is laid out, by the position of its opening
     * bracket: the indent of its arguments' lines, or null if one argument is hugged, and the hugged argument's index.
     *
     * @var array<int, array{?int, ?int}>
     */
    private array $callLayouts = [];

    /**
     * The indent of each `match` arm's conditions in the current expression that are split one per line, by the
     * position of the comma after the first.
     *
     * @var array<int, int>
     */
    private array $listLayouts = [];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [
            ...array_keys(ExpressionHelper::precedences()),
            T_CONSTANT_ENCAPSED_STRING,
            T_DOUBLE_QUOTED_STRING,
            T_ECHO,
            T_PRINT,
            T_OPEN_TAG_WITH_ECHO,
            T_OPEN_PARENTHESIS,
            T_OPEN_SHORT_ARRAY,
            T_MATCH_ARROW,
            T_INLINE_THEN,
            ...array_keys(array_diff_key(Tokens::ASSIGNMENT_TOKENS, [T_DOUBLE_ARROW => true])),
        ];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the operator.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];
        if (in_array($code, [T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING], true)) {
            if ($this->reflowStringExpressions) {
                $this->processLiteral($phpcsFile, $stackPtr);
            }

            return;
        }

        if (in_array($code, [T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO], true)) {
            // An `echo` with several values is laid out as a list, from its first value.
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
            $value = $code === T_ECHO && $first !== false ? ExpressionHelper::findExpression($phpcsFile, $first) : null;
            if ($value === null || $phpcsFile->getTokens()[$value[3]]['code'] !== T_COMMA) {
                return;
            }

            $stackPtr = $first;
        }

        $start = $code === T_ECHO ? $stackPtr : self::findStartToken($phpcsFile, $stackPtr);
        if ($start === null) {
            return;
        }

        $stackPtr = $start;

        if ($phpcsFile->getFilename() !== $this->checkedFile) {
            $this->checkedFile = $phpcsFile->getFilename();
            $this->checked = [];
        }

        // On PHP 8.4, a pipe operator is read as `|` and `>`, so an expression with one can't be laid out. Nor is one
        // with a closure whose attribute blocks Jumbo.Attributes.AttributeLayout has yet to lay out, or with a closure
        // or arrow function whose signature is too long for its line, which is split where it is first.
        $region = ExpressionHelper::findOutermostExpression($phpcsFile, $stackPtr, $this->strict);
        if (
            $region === null || isset($this->checked[$region[0]])
            || OperatorHelper::hasSplitPipe($phpcsFile, $region[0], $region[1])
            || self::hasUnlaidOutClosure($phpcsFile, $region[0], $region[1])
            || FunctionSignatureHelper::hasTooLongInSpan($phpcsFile, $region[0], $region[1], $this->maxLineLength)
        ) {
            return;
        }

        $this->checked[$region[0]] = true;

        $expression = ExpressionHelper::read($phpcsFile, $stackPtr, $region);
        if ($expression === null) {
            return;
        }

        [$root, $before, $after] = $expression;
        $start = $root->start;
        $end = $root->end;
        $tokens = $phpcsFile->getTokens();

        // `$a = $a . 'b'` becomes `$a .= 'b'` first, not `$a = "{$a}b"`.
        if (
            $this->reflowStringExpressions && $before >= 0 && $tokens[$before]['code'] === T_EQUAL
            && CombinedAssignmentHelper::isAppending($phpcsFile, $before)
        ) {
            return;
        }

        $column = $tokens[$start]['column'] - 1;
        $lineIndent = LayoutHelper::lineIndent($phpcsFile, $start);
        $conditionOpener = self::findConditionOpener($phpcsFile, $start);
        $isCondition = $conditionOpener !== null && LayoutHelper::startsLine($phpcsFile, $start);
        $continuationIndent = $lineIndent + $this->indent;
        if ($conditionOpener !== null) {
            $continuationIndent = LayoutHelper::lineIndent($phpcsFile, $conditionOpener) + $this->indent;
        }

        $isPromotedHook = PropertyHookHelper::isInPromotedPropertyHook($phpcsFile, $start);
        if (
            $this->reflowStringExpressions && !$isPromotedHook
            && $this->processStrings($phpcsFile, $root, $before, $after)
        ) {
            return;
        }

        $breaks = [];
        $trailing = LayoutHelper::attachedLength($phpcsFile, $end);
        $inCondition = $conditionOpener !== null;
        $this->delegated = [];
        $this->callLayouts = [];
        $this->listLayouts = [];
        $this->layout($phpcsFile, $root, $column, $lineIndent, $continuationIndent, $trailing, $inCondition, $breaks);

        // PER Coding Style 3.1, section 4.9, says a promoted property's hook must be on one line, however long.
        if ($isPromotedHook && $breaks !== []) {
            return;
        }

        $current = [];
        $misplaced = false;
        $this->findCurrentBreaks($phpcsFile, $root, $current, $misplaced);
        ksort($current);
        ksort($breaks);
        $isLaidOut = !$misplaced && array_keys($current) === array_keys($breaks);

        // A ternary's condition or value shares its lines with the rest of the ternary, so it's never split. An
        // expression on one line is only split where that can't clash with the layout around it. Neither is checked,
        // and nor are the strings laid out to fit the layout.
        $isLeftAlone = !$isLaidOut
            && (($breaks !== [] && ExpressionHelper::isInTernary($phpcsFile, $before, $after))
                || ($current === [] && !$misplaced && !$isCondition
                    && !ExpressionHelper::isSplittableAfter($phpcsFile, $before)
                    && !self::isPairOnItsOwnLine($phpcsFile, $root)
                    && !self::isElementOnItsOwnLine($phpcsFile, $start, $before))
                || ($breaks === [] && !$this->fitsWithRestOfLine($phpcsFile, $root, $column)));
        if ($isLeftAlone) {
            $this->delegated = [];
        }

        if ($this->reflowStringExpressions) {
            $this->processNestedStrings($phpcsFile, $root);
            foreach ($this->delegated as [$node, $code, $flat]) {
                $this->reportString($phpcsFile, $node->start, $node->end, $code, $flat);
            }
        }

        // An expression written on one line is too long. Any other difference is only a choice of layout.
        $isTooLong = $current === [] && !$misplaced;
        if ($isLaidOut || $isLeftAlone || (!$isTooLong && !$this->strict)) {
            return;
        }

        $this->reportLayout($phpcsFile, $root, $breaks, $isTooLong);
    }

    /**
     * Report an expression that isn't laid out as it should be, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $root The expression.
     * @param array<int, int> $breaks The line breaks it should have, as layout() finds them.
     * @param bool $isTooLong Whether it's written on one line, and too long for it.
     */
    private function reportLayout(File $phpcsFile, ExpressionNode $root, array $breaks, bool $isTooLong): void
    {
        $error = 'An expression too long for %s characters must be split outermost first: before its loosest operators,'
            . ' with as many operands on each line as fit, then its calls and arrays.';
        $code = $isTooLong ? self::CODE_TOO_LONG : self::CODE_INCORRECT_SPLIT;
        if ($breaks === []) {
            $error = 'An expression split across lines fits within %s characters, so it must be written on one line.';
            $code = self::CODE_SHOULD_BE_SINGLE_LINE;
        }

        if ($phpcsFile->addFixableWarning($error, $root->start, $code, [$this->maxLineLength])) {
            $phpcsFile->fixer->beginChangeset();
            $this->applyLayout($phpcsFile, $root, $breaks);
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check whether an expression joined onto one line would fit with what follows it on its last line now, such as the
     * rest of a ternary it's the condition of.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $root The expression.
     * @param int $column The number of characters before it on its first line.
     * @return bool True if it would.
     */
    private function fitsWithRestOfLine(File $phpcsFile, ExpressionNode $root, int $column): bool
    {
        // One with a body is never on one line, and its layout has measured each of its lines.
        if ($root->flatLength >= ExpressionNode::BODY_LENGTH) {
            return true;
        }

        $tokens = $phpcsFile->getTokens();
        $rest = 0;
        for ($i = $root->end + 1; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$root->end]['line']; $i++) {
            $rest += mb_strlen(rtrim($tokens[$i]['content'], "\r\n"));
        }

        return ($column + $root->flatLength + $rest) <= $this->maxLineLength;
    }

    /**
     * Check whether an expression holds a closure whose attribute blocks aren't laid out yet: a block, or the closure,
     * doesn't start its line. Section 12.2 puts each block on its own line, which Jumbo.Attributes.AttributeLayout
     * fixes, so a split or a join here before it has would only be undone.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return bool True if it holds one.
     */
    private static function hasUnlaidOutClosure(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            $closer = $tokens[$i]['attribute_closer'] ?? null;
            if ($tokens[$i]['code'] !== T_ATTRIBUTE || !is_int($closer)) {
                continue;
            }

            // The blocks, then their target.
            $isLaidOut = LayoutHelper::startsLine($phpcsFile, $i);
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            while ($next !== false && isset($tokens[$next]['attribute_closer'])) {
                $isLaidOut = $isLaidOut && LayoutHelper::startsLine($phpcsFile, $next);
                $closer = $tokens[$next]['attribute_closer'];
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            }

            $isClosure = $next !== false && TokenHelper::findClosureKeyword($phpcsFile, $next) !== null;
            if ($isClosure && !($isLaidOut && LayoutHelper::startsLine($phpcsFile, (int) $next))) {
                return true;
            }

            $i = $closer;
        }

        return false;
    }

    /**
     * Find the token to find a registered token's expression from: the token itself, for a binary operator, a call's or
     * array's opening bracket, or a `match` arm's `=>`, or the first value of a ternary, from its `?`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the registered token.
     * @return ?int The position, or null if the token isn't one whose expression is checked.
     */
    private static function findStartToken(File $phpcsFile, int $stackPtr): ?int
    {
        // A call or array is laid out with the expression it's in, which may have no operators, and so is a `match`
        // arm with several conditions, whose `=>` isn't an operator, and a ternary.
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];
        $isChecked = match ($code) {
            T_OPEN_PARENTHESIS, T_OPEN_SHORT_ARRAY => ExpressionHelper::isCallOpener($phpcsFile, $stackPtr),
            T_MATCH_ARROW, T_INLINE_THEN => true,
            default => ExpressionHelper::isBinary($phpcsFile, $stackPtr)
                || ExpressionHelper::isAssignmentPair($phpcsFile, $stackPtr),
        };
        if (!$isChecked) {
            return null;
        }

        // A ternary is found from its first value, which is widened to the whole ternary, as the `?` itself ends the
        // condition's expression.
        if ($code !== T_INLINE_THEN) {
            return $stackPtr;
        }

        $first = $phpcsFile->findNext([...array_keys(Tokens::EMPTY_TOKENS), T_INLINE_ELSE], $stackPtr + 1, null, true);

        return $first === false ? null : $first;
    }

    /**
     * Check whether a node is a `key => value` pair: an array element, or a `match` arm with one condition.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @return bool True if it is.
     */
    private static function isPair(File $phpcsFile, ExpressionNode $node): bool
    {
        $operator = $node->operators[0] ?? null;

        return $node->kind === ExpressionNode::LEVEL && is_int($operator)
            && (in_array($phpcsFile->getTokens()[$operator]['code'], [T_DOUBLE_ARROW, T_MATCH_ARROW, T_FN_ARROW], true)
                || ExpressionHelper::isAssignmentPair($phpcsFile, $operator));
    }

    /**
     * Check whether an expression is a `key => value` pair that starts its line, such as an element of a multi-line
     * array, which can be split without clashing with the code around it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $root The expression.
     * @return bool True if it is.
     */
    private static function isPairOnItsOwnLine(File $phpcsFile, ExpressionNode $root): bool
    {
        return self::isPair($phpcsFile, $root) && LayoutHelper::startsLine($phpcsFile, $root->start);
    }

    /**
     * Check whether an expression is an argument or array value that starts its own line, in a call or array split over
     * lines, where splitting it can't clash with the layout around it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $before The position of the token that ends the expression before it, or -1.
     * @return bool True if it is.
     */
    private static function isElementOnItsOwnLine(File $phpcsFile, int $start, int $before): bool
    {
        if ($before < 0 || !LayoutHelper::startsLine($phpcsFile, $start)) {
            return false;
        }

        $tokens = $phpcsFile->getTokens();
        $container = $tokens[$before]['code'] === T_COMMA ? TokenHelper::findContainer($phpcsFile, $before) : $before;

        return $container !== null && ExpressionHelper::isCallOpener($phpcsFile, $container);
    }

    /**
     * Check whether a node is a chain of `.` operations.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @return bool True if it is.
     */
    private static function isConcatenation(File $phpcsFile, ExpressionNode $node): bool
    {
        return $node->kind === ExpressionNode::LEVEL
            && $phpcsFile->getTokens()[$node->operators[0]]['code'] === T_STRING_CONCAT;
    }

    /**
     * Check whether a node is one string literal, or one in grouping parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @return bool True if it is.
     */
    private function isStringLiteral(File $phpcsFile, ExpressionNode $node): bool
    {
        if ($node->kind === ExpressionNode::GROUP && $node->opener === $node->start) {
            return $this->isStringLiteral($phpcsFile, $node->children[0]);
        }

        $code = $phpcsFile->getTokens()[$node->start]['code'];

        return $node->kind === ExpressionNode::OPERAND && $node->start === $node->end
            && in_array($code, [T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING], true);
    }

    /**
     * Check whether a string expression is laid out as a whole, including splitting its strings, rather than only
     * rewritten on one line, leaving its line breaks to the rest of the sniff.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @param int $before The position of the token that ends it before it, or -1.
     * @param int $after The position of the token that ends it after it.
     * @return bool True if it is.
     */
    private static function isStringLaidOut(File $phpcsFile, int $start, int $end, int $before, int $after): bool
    {
        $tokens = $phpcsFile->getTokens();

        return self::findConditionOpener($phpcsFile, $start) === null
            && (!ExpressionHelper::isInTernary($phpcsFile, $before, $after)
                || ExpressionHelper::isTernaryBranchOnItsOwnLine($phpcsFile, $before))
            && (ExpressionHelper::isSplittableAfter($phpcsFile, $before) || LayoutHelper::startsLine($phpcsFile, $start)
                || $tokens[$start]['line'] !== $tokens[$end]['line']);
    }

    /**
     * Check the string expressions in an expression: the whole of it, laid out, if it's a chain of `.` operations where
     * it can be, or else each chain of `.` operations in it, on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $root The expression.
     * @param int $before The position of the token that ends it before it, or -1.
     * @param int $after The position of the token that ends it after it.
     * @return bool True if the whole expression was checked as a string expression, so its layout is checked.
     */
    private function processStrings(File $phpcsFile, ExpressionNode $root, int $before, int $after): bool
    {
        if (
            self::isConcatenation($phpcsFile, $root)
            && self::isStringLaidOut($phpcsFile, $root->start, $root->end, $before, $after)
            && $this->operandsFitOnALine($phpcsFile, $root)
        ) {
            $helper = new StringHelper($phpcsFile);
            if ($helper->read($root)) {
                $this->reportString(
                    $phpcsFile,
                    $root->start,
                    $root->end,
                    $this->layoutString($phpcsFile, $helper, $root->start, $root->end),
                    $helper->flat(),
                );
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether each call or body in a chain of `.` operations fits on a line of its own, after the `. ` that
     * starts it, as a string's layout doesn't split them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The chain, or one of its operands.
     * @return bool True if they all fit.
     */
    private function operandsFitOnALine(File $phpcsFile, ExpressionNode $node): bool
    {
        if (self::isConcatenation($phpcsFile, $node)) {
            foreach ($node->children as $child) {
                if (!$this->operandsFitOnALine($phpcsFile, $child)) {
                    return false;
                }
            }

            return true;
        }

        $indent = LayoutHelper::lineIndent($phpcsFile, $node->start) + $this->indent;

        return !in_array($node->kind, [ExpressionNode::CALL, ExpressionNode::BODY], true)
            || $indent + 2 + $node->flatLength <= $this->maxLineLength;
    }

    /**
     * Check each chain of `.` operations in a node, rewritten on one line, leaving its line breaks as they are unless
     * it changes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     */
    private function processNestedStrings(File $phpcsFile, ExpressionNode $node): void
    {
        if ($this->isDelegated($node)) {
            return;
        }

        // Grouping parentheses around a string expression that becomes one string aren't needed.
        $inner = $node->children[0] ?? null;
        if (
            $node->kind === ExpressionNode::GROUP && $node->opener === $node->start && $inner !== null
            && (self::isConcatenation($phpcsFile, $inner) || $this->isStringLiteral($phpcsFile, $inner))
        ) {
            $helper = new StringHelper($phpcsFile);
            if ($helper->read($inner) && count($helper->segments()) === 1) {
                $this->rewriteNestedString($phpcsFile, $node, $helper->flat());
                return;
            }
        }

        if (!self::isConcatenation($phpcsFile, $node)) {
            foreach ($node->children as $child) {
                $this->processNestedStrings($phpcsFile, $child);
            }

            return;
        }

        $helper = new StringHelper($phpcsFile);
        if ($helper->read($node)) {
            $this->rewriteNestedString($phpcsFile, $node, $helper->flat());
        }
    }

    /**
     * Report a string expression inside a larger expression that isn't written as it should be, on one line, unless
     * that wouldn't fit on its line, as the line breaks it would need aren't checked here.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node to replace.
     * @param string $flat The code it should be.
     */
    private function rewriteNestedString(File $phpcsFile, ExpressionNode $node, string $flat): void
    {
        $tokens = $phpcsFile->getTokens();
        $current = '';
        for ($i = $node->start; $i <= $node->end; $i++) {
            $current .= $tokens[$i]['code'] === T_WHITESPACE ? ' ' : $tokens[$i]['content'];
        }

        $column = $tokens[$node->start]['column'] - 1;
        $attached = LayoutHelper::attachedLength($phpcsFile, $node->end);
        if ($current !== $flat && ($column + mb_strlen($flat) + $attached) <= $this->maxLineLength) {
            $this->reportString($phpcsFile, $node->start, $node->end, $flat);
        }
    }

    /**
     * Check a string literal that's a whole expression, which is split if it's too long.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the literal.
     */
    private function processLiteral(File $phpcsFile, int $stackPtr): void
    {
        // A literal written over several lines is one token per line, and checked from its first.
        if (StringHelper::isLiteralContinuation($phpcsFile, $stackPtr)) {
            return;
        }

        $last = StringHelper::findLiteralEnd($phpcsFile, $stackPtr);
        if ($last !== $stackPtr) {
            $this->processMultiLineLiteral($phpcsFile, $stackPtr, $last);
            return;
        }

        // A literal in a call on one line is part of the expression around the call, and checked with it.
        $region = ExpressionHelper::findOutermostExpression($phpcsFile, $stackPtr, $this->strict);
        if ($region === null) {
            return;
        }

        // Grouping parentheses around the literal aren't needed.
        [$start, $end, $before, $after] = $region;
        $tokens = $phpcsFile->getTokens();
        $innerStart = $start;
        $innerEnd = $end;
        while (
            $innerStart < $innerEnd && ExpressionHelper::isGrouping($phpcsFile, $innerStart)
            && $tokens[$innerStart]['parenthesis_closer'] === $innerEnd
        ) {
            $innerStart = (int) $phpcsFile->findNext(T_WHITESPACE, $innerStart + 1, $innerEnd, true);
            $innerEnd = (int) $phpcsFile->findPrevious(T_WHITESPACE, $innerEnd - 1, $innerStart, true);
        }

        $owner = $before >= 0 ? ($tokens[$before]['parenthesis_owner'] ?? null) : null;
        if (
            $innerStart !== $stackPtr || $innerEnd !== $stackPtr
            || ExpressionHelper::isSkipped($phpcsFile, $start, $end, $before)
            || (is_int($owner) && $tokens[$owner]['code'] === T_DECLARE)
        ) {
            return;
        }

        $node = ExpressionParser::parse($phpcsFile, $stackPtr, $stackPtr);
        $helper = new StringHelper($phpcsFile);
        if ($node === null || !$helper->read($node)) {
            return;
        }

        if (self::isStringLaidOut($phpcsFile, $start, $end, $before, $after)) {
            $code = $this->layoutString($phpcsFile, $helper, $start, $end);
            $this->reportString($phpcsFile, $start, $end, $code, $helper->flat());
        } elseif ($start !== $stackPtr) {
            $this->rewriteNestedString(
                $phpcsFile,
                new ExpressionNode(ExpressionNode::GROUP, $start, $end, 0),
                $helper->flat(),
            );
        }
    }

    /**
     * Lay out a string expression from where it starts.
     *
     * @param File $phpcsFile The file being scanned.
     * @param StringHelper $helper The expression, read.
     * @param int $start The position of the first token it replaces.
     * @param int $end The position of the last token it replaces.
     * @return string The code.
     */
    private function layoutString(File $phpcsFile, StringHelper $helper, int $start, int $end): string
    {
        $column = $phpcsFile->getTokens()[$start]['column'] - 1;
        $indent = LayoutHelper::lineIndent($phpcsFile, $start) + $this->indent;
        $attached = LayoutHelper::attachedLength($phpcsFile, $end);
        $code = $helper->layout($column, $indent, $attached, $this->maxLineLength);

        return str_replace("\n", $phpcsFile->eolChar, $code);
    }

    /**
     * Check a string literal written over several lines. If it's the whole of its expression, it's written as a heredoc
     * or nowdoc if it has two or more line breaks and doesn't fit on its line with them written as `\n`.
     *
     * Otherwise it's written on one line, with its line breaks as escapes, so the expression around it can be laid out.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The position of its first token.
     * @param int $last The position of its last token.
     */
    private function processMultiLineLiteral(File $phpcsFile, int $first, int $last): void
    {
        $node = ExpressionParser::parse($phpcsFile, $first, $last);
        $helper = new StringHelper($phpcsFile);
        if ($node === null || !$helper->read($node)) {
            return;
        }

        $region = ExpressionHelper::findExpression($phpcsFile, $first);
        $code = $region !== null && $region[0] === $first && $region[1] === $last
            ? $helper->layoutHeredoc(
                $phpcsFile->getTokens()[$first]['column'] - 1,
                LayoutHelper::lineIndent($phpcsFile, $first) + $this->indent,
                LayoutHelper::attachedLength($phpcsFile, $last),
                $this->maxLineLength,
            )
            : null;
        $this->reportString(
            $phpcsFile,
            $first,
            $last,
            str_replace("\n", $phpcsFile->eolChar, $code ?? $helper->flat()),
        );
    }

    /**
     * Report a string expression that isn't written as it should be, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @param string $code The code it should be.
     * @param ?string $flat The code it would be if it fitted on one line. One already written that way is only too
     * long.
     */
    private function reportString(File $phpcsFile, int $start, int $end, string $code, ?string $flat = null): void
    {
        $current = $phpcsFile->getTokensAsString($start, $end - $start + 1);
        if ($current === $code) {
            return;
        }

        // A heredoc's closing marker would run into a name straight after it, as in `"..."and $b`.
        $isHeredoc = str_starts_with($code, '<<<');
        $next = $phpcsFile->getTokens()[$end + 1]['content'] ?? '';
        if ($isHeredoc && preg_match('/^[A-Za-z0-9_\x80-\xff]/', $next) === 1) {
            $code .= ' ';
        }

        $error = $isHeredoc
            ? 'A string with two or more line breaks that doesn\'t fit within %s characters must be written as a '
                . 'heredoc or nowdoc.'
            : 'A string expression must be written as the fewest strings it can be, with variables interpolated, and '
                . 'split only where it doesn\'t fit within %s characters.';
        $errorCode = match (true) {
            $current === $flat => self::CODE_TOO_LONG,
            $isHeredoc => self::CODE_USE_HEREDOC,
            default => self::CODE_INCORRECT_STRING_FORMAT,
        };
        if (!$phpcsFile->addFixableWarning($error, $start, $errorCode, [$this->maxLineLength])) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $code);
        for ($i = $start + 1; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find the parentheses of the control structure whose condition, or header, an expression is directly in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @return ?int The position of the opening parenthesis, or null if it isn't in one.
     */
    private static function findConditionOpener(File $phpcsFile, int $start): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $openers = array_keys($tokens[$start]['nested_parenthesis'] ?? []);
        $opener = end($openers);
        $owner = is_int($opener) ? ($tokens[$opener]['parenthesis_owner'] ?? null) : null;

        return is_int($opener) && is_int($owner) && in_array($tokens[$owner]['code'], self::CONDITION_OWNERS, true)
            ? $opener
            : null;
    }

    /**
     * Work out where a node's lines break, splitting it only if it doesn't fit, and as few times as it can.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @param int $column The number of characters before the node on its first line.
     * @param int $lineIndent The indent of the node's first line.
     * @param int $indent The indent for a level's new lines.
     * @param int $trailing The number of characters straight after the node on its last line, which can't move to
     * another line without it, such as a `;` or `,`.
     * @param bool $inCondition Whether the node is directly in a control structure's condition, outside any group or
     * operator other than `&&` and `||`.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before the node's end, on its last line.
     */
    private function layout(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $indent,
        int $trailing,
        bool $inCondition,
        array &$breaks,
    ): int {
        // A body isn't laid out here. Its last line, its `}` or the end of a split signature, is level with the line it
        // starts on.
        if ($node->kind === ExpressionNode::BODY) {
            return $lineIndent + $node->tailLength;
        }

        $flatEnd = $column + $node->flatLength;
        if ($node->kind === ExpressionNode::OPERAND || ($flatEnd + $trailing) <= $this->maxLineLength) {
            return $flatEnd;
        }

        $end = match ($node->kind) {
            ExpressionNode::CALL => $this->layoutCall($phpcsFile, $node, $column, $lineIndent, $trailing, $breaks),
            ExpressionNode::LIST => $this->layoutList($phpcsFile, $node, $column, $lineIndent, $trailing, $breaks),
            ExpressionNode::CHAIN => $this->layoutChain($phpcsFile, $node, $column, $lineIndent, $trailing, $breaks),
            ExpressionNode::TERNARY
                => $this->layoutTernary($phpcsFile, $node, $column, $lineIndent, $indent, $trailing, $breaks),
            default => null,
        };
        if ($end !== null) {
            return $end;
        }

        if ($node->kind === ExpressionNode::GROUP) {
            return $this->layoutGroup($phpcsFile, $node, $column, $lineIndent, $trailing, $breaks);
        }

        $chain = self::findArrowChain($phpcsFile, $node);
        if ($chain !== null) {
            return $this->layoutArrowChain($phpcsFile, $chain, $column, $indent, $trailing, $breaks);
        }

        if (self::isPair($phpcsFile, $node)) {
            return $this->layoutPair($phpcsFile, $node, $column, $lineIndent, $indent, $trailing, $breaks);
        }

        // In a condition, the parts joined by `&&` and `||` line up, but any other operator's new lines are indented
        // once past the line its operand starts on, as Jumbo.Operators.OperatorPlacement requires.
        $tokens = $phpcsFile->getTokens();
        if ($inCondition && !in_array($tokens[$node->operators[0]]['code'], self::BOOLEAN_OPERATORS, true)) {
            $indent = $lineIndent + $this->indent;
            $inCondition = false;
        }

        // Each operand joins the line it follows if it fits, and starts a new line, with its operator, if it doesn't.
        $lastIndex = count($node->operators);
        $currentIndent = $lineIndent;
        $first = $node->children[0];
        $end = $this->layout($phpcsFile, $first, $column, $lineIndent, $indent, 0, $inCondition, $breaks);
        $isAfterSplitGroup = self::isSplitGroup($phpcsFile, $first, $end !== $column + $first->flatLength);
        foreach ($node->operators as $index => $operator) {
            $child = $node->children[$index + 1];
            $childTrailing = ($index + 1) === $lastIndex ? $trailing : 0;
            $operatorLength = mb_strlen($tokens[$operator]['content']);
            $joinedEnd = $end + $operatorLength + 2 + $child->flatLength;

            // After a group split over lines, the next operator starts a line.
            if (!$isAfterSplitGroup && ($joinedEnd + $childTrailing) <= $this->maxLineLength) {
                $end = $joinedEnd;
                continue;
            }

            // Breaking before the last operand saves nothing when it's a call or array too long for a line of its own
            // too: it stays after its operator, and is split there.
            $childColumn = $end + $operatorLength + 2;
            $ownLineEnd = $indent + $operatorLength + 1 + $child->flatLength + $childTrailing;
            if (
                !$isAfterSplitGroup && ($index + 1) === $lastIndex
                && in_array($child->kind, [ExpressionNode::CALL, ExpressionNode::BODY], true)
                && $ownLineEnd > $this->maxLineLength
                && ($childColumn + $child->firstLineLength()) <= $this->maxLineLength
            ) {
                $end = $this->layout(
                    $phpcsFile,
                    $child,
                    $childColumn,
                    $currentIndent,
                    $indent,
                    $childTrailing,
                    false,
                    $breaks,
                );
                continue;
            }

            $isAfterSplitGroup = false;
            $breaks[$operator] = $indent;
            $currentIndent = $indent;
            $childColumn = $indent + $operatorLength + 1;

            // A string expression that doesn't fit on its own line is laid out as a string, at the same indent.
            $stringEnd = $this->delegateString($phpcsFile, $child, $childColumn, $indent, $childTrailing, false);
            if ($stringEnd !== null) {
                $end = $stringEnd;
                continue;
            }

            $end = $this->layout(
                $phpcsFile,
                $child,
                $childColumn,
                $indent,
                $indent,
                $childTrailing,
                $inCondition,
                $breaks,
            );
            $isSplit = $end !== $childColumn + $child->flatLength;
            $isAfterSplitGroup = self::isSplitGroup($phpcsFile, $child, $isSplit);
        }

        return $end;
    }

    /**
     * Check whether an operand is a group split over lines, so the next operator starts a line. A group that holds a
     * closure with attributes always is, and is read as a body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The operand.
     * @param bool $isSplit Whether its layout has more than one line.
     * @return bool True if it's a split group.
     */
    private static function isSplitGroup(File $phpcsFile, ExpressionNode $node, bool $isSplit): bool
    {
        return $isSplit
            && ($node->kind === ExpressionNode::GROUP
                || ($node->kind === ExpressionNode::BODY && ExpressionHelper::isGrouping($phpcsFile, $node->start)));
    }

    /**
     * Work out the layout of a ternary that doesn't fit on its line: three lines, the condition, then `?` and its
     * value, then `:` and its value, each new line indented once, as PER Coding Style 3.1, section 6.4, says
     * "ternaries MUST occupy 3 lines, never 2". A short ternary takes two: the condition, then `?:` and its value. Each
     * part is then laid out in the room its line leaves it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The ternary.
     * @param int $column The number of characters before the ternary on its first line.
     * @param int $lineIndent The indent of the ternary's first line.
     * @param int $indent The indent for the ternary's new lines.
     * @param int $trailing The number of characters straight after the ternary on its last line.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before the ternary's end, on its last line.
     */
    private function layoutTernary(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $indent,
        int $trailing,
        array &$breaks,
    ): int {
        [$question, $colon] = $node->operators;
        $condition = $node->children[0];
        $this->layout($phpcsFile, $condition, $column, $lineIndent, $indent, 0, false, $breaks);
        $values = count($node->children) === 3
            ? [$question => $node->children[1], $colon => $node->children[2]]
            : [$question => $node->children[1]];
        $end = $indent;
        foreach ($values as $operator => $value) {
            $breaks[$operator] = $indent;
            $valueColumn = $indent + (count($values) === 1 ? 3 : 2);
            $valueTrailing = $operator === $question && count($values) === 2 ? 0 : $trailing;
            $continuation = $indent + $this->indent;
            $end = $this->delegateString($phpcsFile, $value, $valueColumn, $continuation, $valueTrailing, true)
                ?? $this->layout(
                    $phpcsFile,
                    $value,
                    $valueColumn,
                    $indent,
                    $continuation,
                    $valueTrailing,
                    false,
                    $breaks,
                );
        }

        return $end;
    }

    /**
     * Work out the layout of a list that doesn't fit on its line, one item per line: a `match` arm's conditions, level
     * with the first, each followed by a comma, or an `echo`'s values, each after the first indented once, with no
     * comma after the last.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The list.
     * @param int $column The number of characters before the list on its first line.
     * @param int $lineIndent The indent of the list's first line.
     * @param int $trailing The number of characters straight after the list on its last line.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before the list's end, on its last line.
     */
    private function layoutList(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $trailing,
        array &$breaks,
    ): int {
        $isEcho = self::isEchoList($phpcsFile, $node);
        $indent = $isEcho ? $lineIndent + $this->indent : $column;
        $breaks[$node->separators[0]] = $indent;
        $this->listLayouts[$node->separators[0]] = $indent;
        $end = $column;
        $last = count($node->children) - 1;
        foreach ($node->children as $index => $child) {
            $childColumn = $index === 0 ? $column : $indent;
            $end = $this->layout(
                $phpcsFile,
                $child,
                $childColumn,
                $index === 0 ? $lineIndent : $indent,
                $childColumn + $this->indent,
                $isEcho && $index === $last ? $trailing : 1,
                false,
                $breaks,
            );
        }

        return $isEcho ? $end : $end + 1;
    }

    /**
     * Check whether a list is an `echo`'s values.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The list.
     * @return bool True if it is.
     */
    private static function isEchoList(File $phpcsFile, ExpressionNode $node): bool
    {
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $node->start - 1, null, true);

        return $previous !== false && $phpcsFile->getTokens()[$previous]['code'] === T_ECHO;
    }

    /**
     * Work out how a call or array that doesn't fit on its line is split. It's chopped down, one argument per line, if
     * that lets each argument fit on its own line. Otherwise a call with one argument may hug it, as hugsItsArgument()
     * decides: the argument starts after the opening bracket, its new lines are indented once, and the closing bracket
     * follows its last line. Anything else is chopped down. An array's values are always chopped down.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The call or array.
     * @param int $column The number of characters before the node on its first line.
     * @param int $lineIndent The indent of the node's first line.
     * @param int $trailing The number of characters straight after the node on its last line.
     * @param array<int, int> $breaks The operators to break the line before, and the calls to split, with indents.
     * @return int The number of characters before the node's end, on its last line.
     */
    private function layoutCall(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $trailing,
        array &$breaks,
    ): int {
        // A call with no arguments can't be split.
        if ($node->children === []) {
            return $column + $node->flatLength;
        }

        $opener = (int) $node->opener;
        $argumentIndent = $lineIndent + $this->indent;
        $breaks[$opener] = $lineIndent;
        if ($this->hugsItsArgument($phpcsFile, $node, $column, $lineIndent)) {
            $this->callLayouts[$opener] = [null, 0];
            $child = $node->children[0];
            $childColumn = $column + $node->calleeLength() + 1;
            $end = $this->delegateString($phpcsFile, $child, $childColumn, $argumentIndent, $trailing + 1, true)
                ?? $this->layout(
                    $phpcsFile,
                    $child,
                    $childColumn,
                    $lineIndent,
                    $argumentIndent,
                    $trailing + 1,
                    false,
                    $breaks,
                );

            return $end + 1;
        }

        $this->callLayouts[$opener] = [$argumentIndent, null];
        // Each argument on its own line, followed by a comma, and its new lines indented once more.
        $continuation = $argumentIndent + $this->indent;
        foreach ($node->children as $child) {
            if ($this->delegateString($phpcsFile, $child, $argumentIndent, $continuation, 1, true) === null) {
                $this->layout($phpcsFile, $child, $argumentIndent, $argumentIndent, $continuation, 1, false, $breaks);
            }
        }

        return $lineIndent + 1;
    }

    /**
     * Check whether a call that doesn't fit on its line hugs its argument, rather than being chopped down.
     *
     * PER Coding Style 3.1, section 4.7, says "a single argument being split across multiple lines (as might be the
     * case with a closure or array) does not constitute splitting the argument list itself". Jumbo only allows it for a
     * call's only argument, when that's too long even on a line of its own, and is one of these:
     *
     * - An array, a call, or a `match`.
     * - An operator expression, ternary or chain, wrapped as it would be anywhere else.
     * - A string, when string expressions are reflowed.
     *
     * A closure, arrow function or anonymous class is never hugged. The call's first line must also have room for the
     * start of the argument.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The call or array.
     * @param int $column The number of characters before the call on its first line.
     * @param int $lineIndent The indent of the call's first line.
     * @return bool True if it hugs its argument.
     */
    private function hugsItsArgument(File $phpcsFile, ExpressionNode $node, int $column, int $lineIndent): bool
    {
        // Chopped down: on a line of its own, with a comma after it.
        $child = $node->children[0] ?? null;
        if (
            $node->isArray || $child === null || count($node->children) > 1
            || ($lineIndent + $this->indent + $child->flatLength + 1) <= $this->maxLineLength
        ) {
            return false;
        }

        // A string can be split anywhere, so it always has room.
        $isString = $this->reflowStringExpressions
            && (self::isConcatenation($phpcsFile, $child) || $this->isStringLiteral($phpcsFile, $child));
        $isHuggable = $isString || match ($child->kind) {
            ExpressionNode::BODY => $child->isMatch,
            ExpressionNode::LEVEL => $phpcsFile->getTokens()[$child->operators[0]]['code'] !== T_FN_ARROW,
            ExpressionNode::CALL, ExpressionNode::GROUP, ExpressionNode::TERNARY, ExpressionNode::CHAIN => true,
            default => false,
        };
        $lead = $isString ? 0 : $child->leadLength();

        return $isHuggable && ($column + $node->calleeLength() + 1 + $lead) <= $this->maxLineLength;
    }

    /**
     * Work out where a `key => value` pair's lines break, when it doesn't fit on one line.
     *
     * The key and the value each on a line of their own come first:
     *
     * - A key too long for its line is split, at its operators or as a string, and `=>` goes on a line of its own. The
     *   `=` after a split destructuring list follows its closing bracket instead, as in `] = $pair`.
     * - A value that fits on a line of its own goes there, starting with the `=>`.
     * - Otherwise there's no break before `=>`, as it would save nothing: the value is split after `key =>`, at its
     *   operators, as a call or array, or as a string. Only when `key =>` leaves no room for even the start of the
     *   value does `=>` start a line anyway, with the value's new lines indented once more. If the start of the value
     *   fits on neither line, there's no break, as it would gain nothing.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The pair.
     * @param int $column The number of characters before the pair on its first line.
     * @param int $lineIndent The indent of the pair's first line.
     * @param int $indent The indent for the pair's new lines.
     * @param int $trailing The number of characters straight after the pair on its last line.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before the pair's end, on its last line.
     */
    private function layoutPair(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $indent,
        int $trailing,
        array &$breaks,
    ): int {
        [$key, $value] = $node->children;
        $arrow = $node->operators[0];
        $arrowLength = mb_strlen($phpcsFile->getTokens()[$arrow]['content']);
        $keyEnd = $this->delegateString($phpcsFile, $key, $column, $indent, 0, true)
            ?? $this->layout($phpcsFile, $key, $column, $lineIndent, $indent, 0, false, $breaks);
        $isKeySplit = $keyEnd !== $column + $key->flatLength && !$node->operatorFollowsSplitKey($phpcsFile);

        // A string expression that becomes one string is one operand.
        $string = null;
        $valueLength = $value->flatLength;
        if ($this->reflowStringExpressions && self::isConcatenation($phpcsFile, $value)) {
            $helper = new StringHelper($phpcsFile);
            if ($helper->read($value) && count($helper->segments()) === 1) {
                $string = $helper;
                $valueLength = mb_strlen($helper->flat());
            }
        }

        $valueColumn = $keyEnd + $arrowLength + 2;
        if (!$isKeySplit && ($valueColumn + $valueLength + $trailing) <= $this->maxLineLength) {
            if ($string !== null) {
                $this->delegated[$value->start] = [$value, $string->flat(), $string->flat()];
            }

            return $valueColumn + $valueLength;
        }

        // On a line of its own, starting with the `=>`.
        $ownLineColumn = $indent + $arrowLength + 1;
        if ($isKeySplit || ($ownLineColumn + $valueLength + $trailing) <= $this->maxLineLength) {
            $breaks[$arrow] = $indent;
            if (($ownLineColumn + $valueLength + $trailing) <= $this->maxLineLength) {
                if ($string !== null) {
                    $this->delegated[$value->start] = [$value, $string->flat(), $string->flat()];
                }

                return $ownLineColumn + $valueLength;
            }

            return $this->layoutValue($phpcsFile, $value, $ownLineColumn, $indent, $trailing, $breaks);
        }

        // No room after `key =>` for even the start of the value: `=>` starts a line anyway, if the start fits there.
        // If it fits on neither line, as with a long string, the break gains nothing, so there's none. A string can be
        // split anywhere, so it always has room.
        $isString = $this->reflowStringExpressions
            && (self::isConcatenation($phpcsFile, $value) || $this->isStringLiteral($phpcsFile, $value));
        $leadLength = $value->leadLength();
        $hasRoomAfterKey = ($valueColumn + $leadLength) <= $this->maxLineLength;
        if (!$isString && !$hasRoomAfterKey && ($ownLineColumn + $leadLength) <= $this->maxLineLength) {
            $breaks[$arrow] = $indent;

            return $this->layoutValue($phpcsFile, $value, $ownLineColumn, $indent, $trailing, $breaks);
        }

        $valueLineIndent = $this->isDelegated($key) ? $indent : $lineIndent;

        return $this->delegateString($phpcsFile, $value, $valueColumn, $indent, $trailing, true)
            ?? $this->layout($phpcsFile, $value, $valueColumn, $valueLineIndent, $indent, $trailing, false, $breaks);
    }

    /**
     * Work out the layout of a group that doesn't fit on its line: its contents go on its first line, and any new lines
     * inside it are indented once past the line with its `(`, as Jumbo.Operators.OperatorPlacement requires.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The group.
     * @param int $column The number of characters before the group on its first line.
     * @param int $lineIndent The indent of the group's first line.
     * @param int $trailing The number of characters straight after the group on its last line.
     * @param array<int, int> $breaks The operators to break the line before, and the calls to split, with indents.
     * @return int The number of characters before the group's end, on its last line.
     */
    private function layoutGroup(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $trailing,
        array &$breaks,
    ): int {
        $inner = $node->children[0];
        $innerColumn = $column + ($node->flatLength - $inner->flatLength - 1);
        $innerIndent = $lineIndent + $this->indent;

        return $this->layout($phpcsFile, $inner, $innerColumn, $lineIndent, $innerIndent, $trailing + 1, false, $breaks)
            + 1;
    }

    /**
     * Work out the layout of a chain that doesn't fit on its line: each `->` or `?->` starts a line, indented once past
     * the line with the object, and each link is then laid out in the room its line leaves it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The chain.
     * @param int $column The number of characters before the chain on its first line.
     * @param int $lineIndent The indent of the chain's first line.
     * @param int $trailing The number of characters straight after the chain on its last line.
     * @param array<int, int> $breaks The operators to break the line before, and the calls to split, with indents.
     * @return int The number of characters before the chain's end, on its last line.
     */
    private function layoutChain(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $lineIndent,
        int $trailing,
        array &$breaks,
    ): int {
        $linkIndent = $lineIndent + $this->indent;
        $tokens = $phpcsFile->getTokens();
        $end = $this->layout($phpcsFile, $node->children[0], $column, $lineIndent, $linkIndent, 0, false, $breaks);
        $last = count($node->operators) - 1;
        foreach ($node->operators as $index => $arrow) {
            $breaks[$arrow] = $linkIndent;
            $end = $this->layout(
                $phpcsFile,
                $node->children[$index + 1],
                $linkIndent + mb_strlen($tokens[$arrow]['content']),
                $linkIndent,
                $linkIndent + $this->indent,
                $index === $last ? $trailing : 0,
                false,
                $breaks,
            );
        }

        return $end;
    }

    /**
     * Find the arrow functions in an arrow function whose body is another one, as in `fn($a) => fn($b) => $a + $b`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @return ?list<ExpressionNode> The arrow functions, outermost first, or null if the node isn't two or more.
     */
    private static function findArrowChain(File $phpcsFile, ExpressionNode $node): ?array
    {
        // One with a split signature is laid out as a pair, and the rest of the chain as its value.
        $chain = [];
        while (
            self::isPair($phpcsFile, $node) && $phpcsFile->getTokens()[$node->operators[0]]['code'] === T_FN_ARROW
            && $node->children[0]->kind !== ExpressionNode::BODY
        ) {
            $chain[] = $node;
            $node = $node->children[1];
        }

        return count($chain) >= 2 ? $chain : null;
    }

    /**
     * Work out where nested arrow functions that don't fit on one line break: the fewest breaks before their `=>` that
     * let every line fit with the body on one line, the outer arrows first on a tie. Each `=>` that breaks starts a
     * line indented once past the line before it. If no such layout fits, every `=>` breaks, and the body is split in
     * its line's room.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<ExpressionNode> $chain The arrow functions, outermost first.
     * @param int $column The number of characters before the outermost one on its first line.
     * @param int $indent The indent for its first new line.
     * @param int $trailing The number of characters straight after it on its last line.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before its end, on its last line.
     */
    private function layoutArrowChain(
        File $phpcsFile,
        array $chain,
        int $column,
        int $indent,
        int $trailing,
        array &$breaks,
    ): int {
        // The pieces after each `=>`: the next signature, then the body.
        $count = count($chain);
        $body = $chain[$count - 1]->children[1];
        $lengths = [];
        foreach ($chain as $index => $arrowFunction) {
            $lengths[] = $index < $count - 1 ? $chain[$index + 1]->children[0]->flatLength : $body->flatLength;
        }

        $start = $column + $chain[0]->children[0]->flatLength;
        $found
            = LayoutHelper::findChainBreaks($lengths, $start, $indent, $trailing, $this->maxLineLength, $this->indent);
        if ($found !== null) {
            [$broken, $end] = $found;
            foreach ($broken as $order => $index) {
                $breaks[$chain[$index]->operators[0]] = $indent + $order * $this->indent;
            }

            return $end;
        }

        $bodyIndent = $indent;
        foreach ($chain as $order => $arrowFunction) {
            $bodyIndent = $indent + $order * $this->indent;
            $breaks[$arrowFunction->operators[0]] = $bodyIndent;
        }

        return $this->layoutValue($phpcsFile, $body, $bodyIndent + 3, $bodyIndent, $trailing, $breaks);
    }

    /**
     * Lay out a pair's value that starts a line of its own, after `=>`, and doesn't fit on it. Its new lines are
     * indented once past that line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $value The value.
     * @param int $column The number of characters before the value on its line.
     * @param int $lineIndent The indent of that line.
     * @param int $trailing The number of characters straight after the value on its last line.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     * @return int The number of characters before the value's end, on its last line.
     */
    private function layoutValue(
        File $phpcsFile,
        ExpressionNode $value,
        int $column,
        int $lineIndent,
        int $trailing,
        array &$breaks,
    ): int {
        $indent = $lineIndent + $this->indent;

        return $this->delegateString($phpcsFile, $value, $column, $indent, $trailing, true)
            ?? $this->layout($phpcsFile, $value, $column, $lineIndent, $indent, $trailing, false, $breaks);
    }

    /**
     * Lay out a string expression that doesn't fit on its line as a string, whose line breaks aren't checked here.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @param int $column The number of characters before the node on its first line.
     * @param int $indent The indent for its new lines.
     * @param int $trailing The number of characters straight after it on its last line.
     * @param bool $includeLiteral Whether a single string literal is laid out too, not only a chain of `.` operations.
     * @return ?int The number of characters before its end, on its last line, or null if it isn't laid out.
     */
    private function delegateString(
        File $phpcsFile,
        ExpressionNode $node,
        int $column,
        int $indent,
        int $trailing,
        bool $includeLiteral,
    ): ?int {
        $isString = self::isConcatenation($phpcsFile, $node)
            || ($includeLiteral && $node->kind === ExpressionNode::OPERAND
                && $this->isStringLiteral($phpcsFile, $node));
        if (
            !$this->reflowStringExpressions || !$isString
            || ($column + $node->flatLength + $trailing) <= $this->maxLineLength
        ) {
            return null;
        }

        $helper = new StringHelper($phpcsFile);
        if (!$helper->read($node)) {
            return null;
        }

        $code = $helper->layout($column, $indent, $trailing, $this->maxLineLength);
        $this->delegated[$node->start] = [$node, str_replace("\n", $phpcsFile->eolChar, $code), $helper->flat()];
        $lastNewline = strrpos($code, "\n");

        return $lastNewline === false ? $column + mb_strlen($code) : mb_strlen(substr($code, $lastNewline + 1));
    }

    /**
     * Find the operators a node's lines break at now, before or after them, and whether a group's parentheses have a
     * line break inside them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @param array<int, true> $current The operators with a line break before or after them.
     * @param bool $misplaced Set if a group's parentheses don't hug its contents.
     */
    private function findCurrentBreaks(File $phpcsFile, ExpressionNode $node, array &$current, bool &$misplaced): void
    {
        if ($this->isStringOwned($phpcsFile, $node)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        foreach ($node->operators as $operator) {
            $previous = $phpcsFile->findPrevious(T_WHITESPACE, $operator - 1, null, true);
            $next = $phpcsFile->findNext(T_WHITESPACE, $operator + 1, null, true);
            if ($previous !== false && $tokens[$previous]['line'] !== $tokens[$operator]['line']) {
                $current[$operator] = true;
            }

            if ($next !== false && $tokens[$next]['line'] !== $tokens[$operator]['line']) {
                $current[$operator] = true;

                // With strict, a pair's `=>` always starts its line. OperatorPlacement checks every other operator.
                $isPairArrow = in_array($tokens[$operator]['code'], [T_DOUBLE_ARROW, T_MATCH_ARROW], true);
                $misplaced = $misplaced || ($this->strict && $isPairArrow);
            }
        }

        // A line break before a call's opening bracket is never a place to split.
        $misplaced = $misplaced || $node->calleeGaps !== [];
        if ($node->kind === ExpressionNode::GROUP && is_int($node->opener) && is_int($node->closer)) {
            $inner = $node->children[0];
            $misplaced = $misplaced || $tokens[$node->opener]['line'] !== $tokens[$inner->start]['line']
                || $tokens[$node->closer]['line'] !== $tokens[$inner->end]['line'];
        }

        // A `match` arm's conditions: one per line, or all on one.
        if ($node->kind === ExpressionNode::LIST) {
            $broken = [];
            foreach ($node->separators as $index => $comma) {
                $broken[] = $tokens[$comma]['line'] !== $tokens[$node->children[$index + 1]->start]['line'];
            }

            if (in_array(true, $broken, true)) {
                $current[$node->separators[0]] = true;
                $misplaced = $misplaced || in_array(false, $broken, true);
            }
        }

        // A call split over lines: as it should be, if it's chopped down or hugging the same argument as worked out.
        if ($node->kind === ExpressionNode::CALL && is_int($node->opener)) {
            $layout = $node->findLayout($phpcsFile);
            if ($layout !== ExpressionNode::FLAT) {
                $current[$node->opener] = true;
                $expected = $this->callLayouts[$node->opener] ?? null;
                $isExpected = $expected !== null
                    && (($layout === ExpressionNode::CHOPPED && $expected[0] !== null) || $layout === $expected[1]);
                $misplaced = $misplaced || ($expected !== null && !$isExpected) || $layout === ExpressionNode::OTHER;
            }
        }

        foreach ($node->children as $child) {
            $this->findCurrentBreaks($phpcsFile, $child, $current, $misplaced);
        }
    }

    /**
     * Set the whitespace around each operator and inside each group's parentheses to match the layout.
     *
     * @param File $phpcsFile The file being fixed.
     * @param ExpressionNode $node The node.
     * @param array<int, int> $breaks The operators to break the line before, with each one's indent.
     */
    private function applyLayout(File $phpcsFile, ExpressionNode $node, array $breaks): void
    {
        if ($this->isStringOwned($phpcsFile, $node)) {
            return;
        }

        foreach ($node->calleeGaps as $ptr => $content) {
            $phpcsFile->fixer->replaceToken($ptr, $content);
        }

        if ($node->kind === ExpressionNode::LIST && self::isEchoList($phpcsFile, $node)) {
            $this->applyListLayout($phpcsFile, $node);
        }

        // A `match` arm's conditions first, so a comma added after the last comes before the line break after it.
        foreach ($node->children as $child) {
            if ($child->kind === ExpressionNode::LIST) {
                $this->applyListLayout($phpcsFile, $child);
            }
        }

        // A short ternary's `?` and `:` are written together, as `?:`, after the condition.
        if ($node->kind === ExpressionNode::TERNARY && count($node->children) === 2) {
            [$question, $colon] = $node->operators;
            $before = isset($breaks[$question]) ? $phpcsFile->eolChar . str_repeat(' ', $breaks[$question]) : ' ';
            self::setGap($phpcsFile, $node->children[0]->end, $question, $before);
            self::setGap($phpcsFile, $question, $colon, '');
            self::setGap($phpcsFile, $colon, $node->children[1]->start, ' ');
        } else {
            // A chain's arrows have no space around them, unless one starts a line.
            $space = $node->kind === ExpressionNode::CHAIN ? '' : ' ';
            foreach ($node->operators as $index => $operator) {
                $before
                    = isset($breaks[$operator]) ? $phpcsFile->eolChar . str_repeat(' ', $breaks[$operator]) : $space;
                self::setGap($phpcsFile, $node->children[$index]->end, $operator, $before);
                self::setGap($phpcsFile, $operator, $node->children[$index + 1]->start, $space);
            }
        }

        if ($node->kind === ExpressionNode::GROUP && is_int($node->opener) && is_int($node->closer)) {
            self::setGap($phpcsFile, $node->opener, $node->children[0]->start, '');
            self::setGap($phpcsFile, $node->children[0]->end, $node->closer, '');
        }

        $argumentIndent = $this->callLayouts[$node->opener ?? -1][0] ?? null;
        if ($node->kind === ExpressionNode::CALL && is_int($argumentIndent) && is_int($node->closer)) {
            // Chopped down: each argument on its own line, with a comma after the last, and the closer on its own line.
            $newLine = $phpcsFile->eolChar . str_repeat(' ', $argumentIndent);
            self::setGap($phpcsFile, (int) $node->opener, $node->children[0]->start, $newLine);
            foreach ($node->separators as $index => $comma) {
                self::setGap($phpcsFile, $comma, $node->children[$index + 1]->start, $newLine);
            }

            $last = $node->children[count($node->children) - 1]->end;
            if ($node->trailingComma === null) {
                $phpcsFile->fixer->addContent($last, ',');
            }

            $closerLine = $phpcsFile->eolChar . str_repeat(' ', $argumentIndent - $this->indent);
            self::setGap($phpcsFile, $node->trailingComma ?? $last, $node->closer, $closerLine);
        } elseif (
            $node->kind === ExpressionNode::CALL && $node->children === []
            && $node->findLayout($phpcsFile) !== ExpressionNode::FLAT
        ) {
            self::setGap($phpcsFile, (int) $node->opener, (int) $node->closer, '');
        } elseif ($node->kind === ExpressionNode::CALL && $node->findLayout($phpcsFile) !== ExpressionNode::FLAT) {
            // Hugging an argument, or on one line: the list itself isn't split, so it has no trailing comma.
            self::setGap($phpcsFile, (int) $node->opener, $node->children[0]->start, '');
            foreach ($node->separators as $index => $comma) {
                self::setGap($phpcsFile, $comma, $node->children[$index + 1]->start, ' ');
            }

            self::setGap($phpcsFile, $node->children[count($node->children) - 1]->end, (int) $node->closer, '');
        }

        foreach ($node->children as $child) {
            $this->applyLayout($phpcsFile, $child, $breaks);
        }
    }

    /**
     * Set the whitespace between a `match` arm's conditions: one per line, level with the first, with a comma after the
     * last, or all on one line, without one.
     *
     * @param File $phpcsFile The file being fixed.
     * @param ExpressionNode $node The list of conditions.
     */
    private function applyListLayout(File $phpcsFile, ExpressionNode $node): void
    {
        $indent = $this->listLayouts[$node->separators[0]] ?? null;
        $last = $node->children[count($node->children) - 1]->end;
        $gap = $indent === null ? ' ' : $phpcsFile->eolChar . str_repeat(' ', $indent);
        foreach ($node->separators as $index => $comma) {
            self::setGap($phpcsFile, $comma, $node->children[$index + 1]->start, $gap);
        }

        if (self::isEchoList($phpcsFile, $node)) {
            return;
        }

        if ($indent !== null && $node->trailingComma === null) {
            $phpcsFile->fixer->addContent($last, ',');
        } elseif ($indent === null && $node->trailingComma !== null) {
            self::setGap($phpcsFile, $last, $node->trailingComma, '');
            $phpcsFile->fixer->replaceToken($node->trailingComma, '');
        }
    }

    /**
     * Check whether a node is a string expression laid out as a string, whose line breaks aren't checked here.
     *
     * @param ExpressionNode $node The node.
     * @return bool True if it is.
     */
    private function isDelegated(ExpressionNode $node): bool
    {
        return isset($this->delegated[$node->start]) && $this->delegated[$node->start][0] === $node;
    }

    /**
     * Check whether a node's line breaks are the string layout's: one laid out as a string, or, when string expressions
     * are reflowed, a chain of `.` operations that's read as one, with no call too long for a line of its own, which is
     * rewritten on one line if it fits.
     *
     * @param File $phpcsFile The file being scanned.
     * @param ExpressionNode $node The node.
     * @return bool True if they are.
     */
    private function isStringOwned(File $phpcsFile, ExpressionNode $node): bool
    {
        return $this->isDelegated($node)
            || ($this->reflowStringExpressions && self::isConcatenation($phpcsFile, $node)
                && $this->operandsFitOnALine($phpcsFile, $node) && new StringHelper($phpcsFile)->read($node));
    }

    /**
     * Replace the whitespace between two tokens, if it isn't what's wanted already.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $from The token before the gap.
     * @param int $to The token after the gap.
     * @param string $content The whitespace wanted.
     */
    private static function setGap(File $phpcsFile, int $from, int $to, string $content): void
    {
        if ($phpcsFile->getTokensAsString($from + 1, $to - $from - 1) !== $content) {
            FixerHelper::setBetween($phpcsFile, $from, $to, $content);
        }
    }
}
