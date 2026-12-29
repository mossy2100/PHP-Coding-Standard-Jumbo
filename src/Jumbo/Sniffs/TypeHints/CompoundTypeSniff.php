<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use DomainException;
use Jumbo\Helpers\CompoundTypeHelper;
use Jumbo\Helpers\DocBlockHelper;
use Jumbo\Helpers\DocTypeHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\SplitDocTypeHelper;
use Jumbo\Helpers\TypeSetHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\GetTokensAsString;
use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use SlevomatCodingStandard\Helpers\Annotation;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\PhpDocParserHelper;

/**
 * Checks a compound type: its layout, and where `null` goes in a union.
 *
 * The layout: no space around its `|` and `&`, and when it's split across lines, one type, or one union segment, per
 * line, with the symbol at the start of each line.
 *
 * PER Coding Style 3.1, section 2.5, says the union symbol `|` and intersection symbol `&` MUST NOT have a leading or
 * trailing space, and that if a compound type is split across lines:
 * - If it contains only unions or only intersections, each line MUST have a single type.
 * - If it contains both, each line MUST have a single union segment, and all intersections in a segment MUST be on the
 *   same line.
 * - The symbol it's split on MUST be at the start of each line.
 *
 * The spacing: a space before or after a symbol, on its line, is reported as SpaceAroundOperator, and removed. A line
 * break before a symbol is allowed. A symbol at the end of a line is reported as OperatorAtEndOfLine, and the fix moves
 * it to the start of the next line. A space just inside a DNF type's parentheses is reported as SpaceInsideParentheses,
 * and removed. SlevomatCodingStandard.TypeHints.DNFTypeHintFormat and Universal.Operators.TypeSeparatorSpacing count
 * that line break as a space, so they reject every split type, and aren't used for this.
 *
 * The lines: a type is split if any `|` or `&` outside parentheses starts a line. Then every one of them must start a
 * line, and the fix breaks the line before each that doesn't. A `&` inside a DNF type's parentheses must never start a
 * line, and the fix joins it to the line before.
 *
 * Section 2.5 doesn't say how a split type's lines are indented. Its examples, "correct ways to format compound types",
 * are in parameter lists, where the type starts its line, and each `|` line is level with it. So that's required where
 * a type starts its line, as in a parameter list or a multi-catch. Where other code comes before the type on its line,
 * as in `public A`, `public const A`, or `): A`, each `|` line continues that line, so it's indented once past it, as
 * section 6.4 indents any line that continues another. The fix sets the indent.
 *
 * It also covers the `|` between a multi-catch's types, e.g. `catch (A|B $e)`, which is read as a union type's. It
 * replaces PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing there, which reports a type split before the `|`, and
 * can't fix one split after it.
 *
 * It also covers a `set` hook's parameter type, e.g. `set(int|string $value)`. PHP_CodeSniffer doesn't know about
 * hooks, so it gives those symbols and parentheses other tokens.
 *
 * `null`: section 2.5 also says that if one of the ORed conditions is `null`, it MUST be the last item, and that a
 * union of a single simple type with `null` SHOULD be written `?T`.
 *
 * SlevomatCodingStandard.TypeHints.DNFTypeHintFormat checks both, but gets some cases wrong:
 * - It skips the `null` position in any type with an intersection, such as `null|(A&B)`.
 * - For `null|int`, it only reports the missing `?T`, not the position. `?T` is a SHOULD, so with that code set to a
 *   warning, the MUST is lost below warning level.
 * - It doesn't check a typed constant (PHP 8.3), or a `set` hook's parameter, which PHP_CodeSniffer reads as an
 *   expression.
 * - Its `?T` fix deletes `static` from a return type, so `static|null` becomes `?`, which is a parse error.
 *
 * So this sniff makes both checks in every type, and the Jumbo ruleset doesn't use Slevomat's sniff. Set nullPosition
 * to `first`, or to an empty value to leave `null` anywhere, and checkShortNullable to false to allow `T|null`.
 *
 * Set sortTypes to sort the types in each union or intersection, as php-cs-fixer's `ordered_types` does, ignoring case
 * and a leading `\`, as NotSorted. `null` isn't sorted, as nullPosition places it. Set checkRedundantTypes to report a
 * repeated type, as DuplicateType, which the fix removes, and, in a union, a type another member covers, such as `true`
 * beside `bool` or `list<int>` beside `array`, as RedundantType, which isn't fixed, as the more specific type may be
 * the one meant. PHP rejects both in a native type, so only doc types are checked for them.
 *
 * Doc comment types, in `@param`, `@return`, `@var`, and the rest, follow the same rules as native ones, except the
 * indent of a split type's lines, which PER doesn't set there. With joinSplitTypes, one that fits on its tag's line is
 * joined, as ShouldBeSingleLine, unless it has a `//` comment in it. Otherwise its other codes are reported, but not
 * fixed. That covers any doc type in a `@param`, `@return`, `@var`, `@property`, or `@throws` tag split after a `|`,
 * `&`, or `,`, or inside brackets, as in `array<int,` then `string>`, which is found from the tag's text, as the doc
 * parser can't read a split after `|`.
 *
 * A type split across lines, or with a comment in it, is reported but not fixed.
 */
class CompoundTypeSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MULTIPLE_TYPES_ON_LINE = 'MultipleTypesOnLine';
    public const string CODE_SPLIT_INTERSECTION = 'SplitIntersection';
    public const string CODE_INDENT = 'Indent';
    public const string CODE_SPACE_AROUND_OPERATOR = 'SpaceAroundOperator';
    public const string CODE_OPERATOR_AT_END_OF_LINE = 'OperatorAtEndOfLine';
    public const string CODE_SPACE_INSIDE_PARENTHESES = 'SpaceInsideParentheses';
    public const string CODE_NULL_POSITION = 'NullPosition';
    public const string CODE_SHORT_NULLABLE = 'ShortNullable';
    public const string CODE_NOT_SORTED = 'NotSorted';
    public const string CODE_DUPLICATE_TYPE = 'DuplicateType';
    public const string CODE_REDUNDANT_TYPE = 'RedundantType';
    public const string CODE_SHOULD_BE_SINGLE_LINE = 'ShouldBeSingleLine';

    /**
     * The messages used for both a native type and a doc type.
     */
    private const string PARENTHESES_ERROR = 'There must be no space just inside the parentheses of a compound type';
    private const string LINE_END_ERROR = 'A compound type split across lines must have the "%s" at the start of the '
        . 'line, not the end';
    private const string REDUNDANT_ERROR = 'The type "%s" is redundant in "%s", as "%s" covers it';
    private const string SPLIT_INTERSECTION_ERROR = 'All intersections in a union segment must be on the same line';
    private const string ONE_TYPE_ERROR = 'A compound type split across lines must have a single type on each line';
    private const string ONE_SEGMENT_ERROR = 'A compound type split across lines must have a single union segment on '
        . 'each line';

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Whether to report a union of one simple type with `null`, which should be written `?T`.
     */
    public bool $checkShortNullable = true;

    /**
     * Where `null` goes in a union: `first`, `last`, or null or an empty string to allow it anywhere.
     */
    public ?string $nullPosition = 'last';

    /**
     * Whether to sort the types in each union and intersection.
     */
    public bool $sortTypes = false;

    /**
     * Whether to report a repeated type, and a type another member of a union covers, in a doc comment.
     */
    public bool $checkRedundantTypes = false;

    /**
     * Whether to join a type split across lines when the line it then makes fits within maxLineLength. PER allows the
     * split, so this is an extra rule, on in Jumbo.
     */
    public bool $joinSplitTypes = false;

    /**
     * The longest line a split type is joined onto, with joinSplitTypes.
     */
    public int $maxLineLength = 120;

    /**
     * The doc types not fixed, as they're split over lines, by the object ID of the type as parsed.
     *
     * @var array<int, true>
     */
    private array $unfixable = [];

    /**
     * The doc types with a space around a `|` or `&`, or just inside their parentheses, by the object ID of the type as
     * parsed.
     *
     * @var array<int, true>
     */
    private array $spaced = [];

    /**
     * The doc types split over lines to be joined, with joinSplitTypes, by the object ID of the type as parsed.
     *
     * @var array<int, true>
     */
    private array $joined = [];

    /**
     * The doc types in a DNF type's parentheses, by the object ID of the type as parsed.
     *
     * @var array<int, true>
     */
    private array $groups = [];

    /**
     * Where each doc type being fixed now starts in the doc comment's tokens. One around it is fixed on the next pass.
     *
     * @var list<int>
     */
    private array $rewritten = [];

    /**
     * The tokens of the doc comment being checked, as parsed.
     *
     * @var list<array{string, int, int}>
     */
    private array $docTokens = [];

    /**
     * The column of the doc comment being checked, where its first line starts.
     */
    private int $docColumn = 1;

    /**
     * The tags in the doc comment being checked whose type is reported as split where the doc parser can't read it.
     *
     * @var array<int, true>
     */
    private array $brokenTags = [];

    /**
     * The tags whose value starts with a type, without a `phpstan-` or `psalm-` prefix.
     */
    private const array TYPE_TAGS = ['param', 'return', 'var', 'property', 'property-read', 'property-write', 'throws'];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [
            T_TYPE_UNION,
            T_TYPE_INTERSECTION,
            T_BITWISE_OR,
            T_BITWISE_AND,
            T_OPEN_PARENTHESIS,
            T_TYPE_OPEN_PARENTHESIS,
            T_DOC_COMMENT_OPEN_TAG,
        ];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @throws DomainException If nullPosition isn't 'first', 'last' or empty.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (!in_array($this->nullPosition, ['first', 'last', '', null], true)) {
            throw new DomainException(
                "The nullPosition property must be 'first', 'last' or empty; found '{$this->nullPosition}'.",
            );
        }

        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$stackPtr]['code'];
        if ($code === T_DOC_COMMENT_OPEN_TAG) {
            $this->processDocComment($phpcsFile, $stackPtr);
            return;
        }

        if ($code === T_OPEN_PARENTHESIS || $code === T_TYPE_OPEN_PARENTHESIS) {
            if ($code === T_TYPE_OPEN_PARENTHESIS || PropertyHookHelper::isInHookParameterList($phpcsFile, $stackPtr)) {
                self::checkTypeParentheses($phpcsFile, $stackPtr);
            }

            return;
        }

        $isHook = $code === T_BITWISE_OR || $code === T_BITWISE_AND;
        if (!CompoundTypeHelper::isTypeSymbol($phpcsFile, $stackPtr)) {
            return;
        }

        self::checkSpacing($phpcsFile, $stackPtr);
        $symbols = CompoundTypeHelper::findSymbols($phpcsFile, $stackPtr, $isHook);

        // Check each type once, from its first symbol.
        if ($symbols[0] !== $stackPtr) {
            return;
        }

        [$typeStart, $typeEnd] = CompoundTypeHelper::findTypeBounds($phpcsFile, $stackPtr, $isHook);
        if (!$this->joinSplitType($phpcsFile, $typeStart, $typeEnd)) {
            $this->checkLines($phpcsFile, $typeStart, $typeEnd);
        }

        $this->checkNull($phpcsFile, $typeStart, $typeEnd);
        $this->checkSorting($phpcsFile, $typeStart, $typeEnd);
    }

    /**
     * Check the lines of a compound type split across lines: one type, or one union segment, on each, and each indented
     * as the type's first line requires.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $typeStart The position of the type's first token.
     * @param int $typeEnd The position of the type's last token.
     */
    private function checkLines(File $phpcsFile, int $typeStart, int $typeEnd): void
    {
        $tokens = $phpcsFile->getTokens();
        [$topLevel, $grouped] = CompoundTypeHelper::splitSymbols($phpcsFile, $typeStart, $typeEnd);

        foreach ($grouped as $symbol) {
            if (LayoutHelper::startsLine($phpcsFile, $symbol)) {
                self::reportSplitIntersection($phpcsFile, $symbol);
            }
        }

        $isSplit = false;
        foreach ($topLevel as $symbol) {
            $isSplit = $isSplit || LayoutHelper::startsLine($phpcsFile, $symbol);
        }

        if (!$isSplit) {
            return;
        }

        $error = $grouped === [] ? self::ONE_TYPE_ERROR : self::ONE_SEGMENT_ERROR;
        // Each line is level with the type's first line when the type starts that line, as in a parameter list. When
        // other code comes first, as in `public A` or `): A`, each line continues that one, so it's indented once more.
        $indent = LayoutHelper::lineIndent($phpcsFile, $typeStart);
        if (!LayoutHelper::startsLine($phpcsFile, $typeStart)) {
            $indent += $this->indent;
        }
        foreach ($topLevel as $symbol) {
            // One that ends its line is reported as OperatorAtEndOfLine.
            if (self::endsLine($phpcsFile, $symbol)) {
                continue;
            }

            if (!LayoutHelper::startsLine($phpcsFile, $symbol)) {
                self::reportMultipleTypesOnLine($phpcsFile, $symbol, $error, $indent);
            } elseif (($tokens[$symbol]['column'] - 1) !== $indent) {
                self::reportIndent($phpcsFile, $symbol, $indent);
            }
        }
    }

    /**
     * With joinSplitTypes, join a type split across lines if the line it then makes fits within maxLineLength.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $typeStart The position of the type's first token.
     * @param int $typeEnd The position of the type's last token.
     * @return bool True if the type is reported for joining, so its lines aren't checked.
     */
    private function joinSplitType(File $phpcsFile, int $typeStart, int $typeEnd): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (
            !$this->joinSplitTypes || $tokens[$typeStart]['line'] === $tokens[$typeEnd]['line']
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $typeStart, $typeEnd + 1) !== false
        ) {
            return false;
        }

        // The joined line: what comes before the type on its first line, the type, and the rest of its last line.
        $joined = '';
        for ($i = $typeStart; $i <= $typeEnd; $i++) {
            $joined .= $tokens[$i]['code'] === T_WHITESPACE ? '' : $tokens[$i]['content'];
        }

        $rest = '';
        for ($i = $typeEnd + 1; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$typeEnd]['line']; $i++) {
            $rest .= $tokens[$i]['content'];
        }

        $length = $tokens[$typeStart]['column'] - 1 + mb_strlen($joined) + mb_strlen(rtrim($rest, "\r\n"));
        if ($length > $this->maxLineLength) {
            return false;
        }

        $fix = $phpcsFile->addFixableError(
            'A compound type split across lines fits within %s characters, so it must be written on one line',
            $typeStart,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
        if ($fix) {
            self::replaceType($phpcsFile, $typeStart, $typeEnd, $joined);
        }

        return true;
    }

    /**
     * Check that `null` is where nullPosition puts it in a union, and that a union of one simple type with `null` is
     * written `?T`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     */
    private function checkNull(File $phpcsFile, int $start, int $end): void
    {
        $members = self::findMembers($phpcsFile, $start, $end);
        $nullIndex = self::findNull($phpcsFile, $members);
        if ($nullIndex === null || count($members) < 2) {
            return;
        }

        $fixable = self::isFixable($phpcsFile, $start, $end);
        $type = self::typeText($phpcsFile, $start, $end);
        $isPlaced = $this->isNullPlaced($nullIndex, count($members));
        if (!$isPlaced) {
            $error = 'null must be the %s type in a union; found "%s"';
            $data = [(string) $this->nullPosition, $type];
            $nullPtr = $members[$nullIndex][0];
            if (
                FixerHelper::addFixableErrorIf($phpcsFile, $fixable, $error, $nullPtr, self::CODE_NULL_POSITION, $data)
            ) {
                self::replaceType($phpcsFile, $start, $end, $this->canonicalText($phpcsFile, $members, true));
            }
        }

        if ($this->checkShortNullable && count($members) === 2) {
            $other = $members[1 - $nullIndex];
            if ($other[0] === $other[1]) {
                // Fix it once null is placed, so the two fixes don't clash.
                self::reportShortNullable($phpcsFile, $start, $end, $other[0], $type, $fixable && $isPlaced);
            }
        }
    }

    /**
     * Check that the types in each union and intersection are sorted, if sortTypes is on.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     */
    private function checkSorting(File $phpcsFile, int $start, int $end): void
    {
        if (!$this->sortTypes) {
            return;
        }

        $members = self::findMembers($phpcsFile, $start, $end);
        $sorted = $this->canonicalText($phpcsFile, $members, true);
        $unsorted = $this->canonicalText($phpcsFile, $members, false);
        if ($sorted === $unsorted) {
            return;
        }

        $error = 'The types in a compound type must be in alphabetical order; found "%s", expected "%s"';
        $data = [self::typeText($phpcsFile, $start, $end), $sorted];
        $fixable = self::isFixable($phpcsFile, $start, $end);
        if (FixerHelper::addFixableErrorIf($phpcsFile, $fixable, $error, $start, self::CODE_NOT_SORTED, $data)) {
            self::replaceType($phpcsFile, $start, $end, $sorted);
        }
    }

    /**
     * Check whether `null` is where nullPosition puts it.
     *
     * @param int $nullIndex The index of the `null` member.
     * @param int $count The number of members.
     * @return bool True if it is.
     */
    private function isNullPlaced(int $nullIndex, int $count): bool
    {
        return match ($this->nullPosition) {
            'first' => $nullIndex === 0,
            'last' => $nullIndex === ($count - 1),
            default => true,
        };
    }

    /**
     * Write a native type as it should be: `null` placed, and, with sortTypes on, sorted.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<array{int, int}> $members The first and last tokens of each union member.
     * @param bool $sort Whether to sort the types, if sortTypes is on.
     * @return string The type's code.
     */
    private function canonicalText(File $phpcsFile, array $members, bool $sort): string
    {
        $sort = $sort && $this->sortTypes;
        $texts = [];
        foreach ($members as [$first, $last]) {
            $text = GetTokensAsString::noEmpties($phpcsFile, $first, $last);
            $texts[] = $sort ? self::sortIntersection($text) : $text;
        }

        $nullIndex = self::findNull($phpcsFile, $members);
        $others = array_values(array_filter($texts, static fn(string $text): bool => strtolower($text) !== 'null'));
        if ($sort) {
            $others = TypeSetHelper::sort($others, static fn(string $text): string => $text);
        }

        return implode('|', $this->placeNull($others, $nullIndex === null ? null : $texts[$nullIndex], $nullIndex));
    }

    /**
     * Sort the types of an intersection, or a DNF type's group, written as code.
     *
     * @param string $text The member's code, such as `B&A` or `(B&A)`.
     * @return string The code, sorted.
     */
    private static function sortIntersection(string $text): string
    {
        if (!str_contains($text, '&')) {
            return $text;
        }

        $isGroup = str_starts_with($text, '(') && str_ends_with($text, ')');
        $parts = explode('&', $isGroup ? substr($text, 1, -1) : $text);
        $sorted = implode('&', TypeSetHelper::sort($parts, static fn(string $part): string => $part));

        return $isGroup ? "({$sorted})" : $sorted;
    }

    /**
     * Put `null` among a union's other members, where nullPosition says, or where it was.
     *
     * @template T
     * @param list<T> $others The other members, in order.
     * @param ?T $null The `null` member, or null if there's none.
     * @param ?int $nullIndex Where `null` was.
     * @return list<T> The members.
     */
    private function placeNull(array $others, mixed $null, ?int $nullIndex): array
    {
        if ($null === null || $nullIndex === null) {
            return $others;
        }

        $index = match ($this->nullPosition) {
            'first' => 0,
            'last' => count($others),
            default => min($nullIndex, count($others)),
        };
        array_splice($others, $index, 0, [$null]);

        return $others;
    }

    /**
     * Replace a native type's code.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     * @param string $code The new code.
     */
    private static function replaceType(File $phpcsFile, int $start, int $end, string $code): void
    {
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $code);
        for ($i = $start + 1; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a line of a split type that isn't indented as the type's first line requires, and fix its indent.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $symbol The position of the symbol that starts the line.
     * @param int $indent The number of spaces the line should be indented by.
     */
    private static function reportIndent(File $phpcsFile, int $symbol, int $indent): void
    {
        $error = 'A line of a compound type split across lines is indented incorrectly; expected %s spaces but found '
            . '%s';
        $found = $phpcsFile->getTokens()[$symbol]['column'] - 1;
        FixerHelper::reportIndent($phpcsFile, $symbol, $indent, $error, self::CODE_INDENT, [$indent, $found]);
    }

    /**
     * Report a `&` inside parentheses that starts a line, and fix it by joining it to the line before.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $symbol The position of the symbol.
     */
    private static function reportSplitIntersection(File $phpcsFile, int $symbol): void
    {
        $error = self::SPLIT_INTERSECTION_ERROR;
        $prev = $phpcsFile->findPrevious(T_WHITESPACE, $symbol - 1, null, true);
        $prevContent = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $symbol - 1, null, true);
        if ($prev === false || $prev !== $prevContent) {
            // A comment before the symbol would end up inside the type's line, so leave that to a person.
            $phpcsFile->addError($error, $symbol, self::CODE_SPLIT_INTERSECTION);
            return;
        }

        $fix = $phpcsFile->addFixableError($error, $symbol, self::CODE_SPLIT_INTERSECTION);
        if (!$fix) {
            return;
        }

        FixerHelper::replaceBetween($phpcsFile, $prev, $symbol, '');
    }

    /**
     * Report a `|` or `&` outside parentheses that doesn't start a line, and fix it by breaking the line before it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $symbol The position of the symbol.
     * @param string $error The message.
     * @param int $indent The number of spaces to indent the new line by.
     */
    private static function reportMultipleTypesOnLine(File $phpcsFile, int $symbol, string $error, int $indent): void
    {
        $fix = $phpcsFile->addFixableError($error, $symbol, self::CODE_MULTIPLE_TYPES_ON_LINE);
        if (!$fix) {
            return;
        }

        FixerHelper::breakLineBefore($phpcsFile, $symbol, $indent);
    }

    /**
     * Check the spacing around a type's `|` or `&`: no space either side on its line, and not at the end of a line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the symbol.
     */
    private static function checkSpacing(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $before = $tokens[$stackPtr - 1];
        $after = $tokens[$stackPtr + 1];
        // An indent before the symbol, at the start of its line, isn't a space before it.
        $hasSpaceBefore = $before['code'] === T_WHITESPACE
            && $tokens[$stackPtr - 2]['line'] === $tokens[$stackPtr]['line'];
        $hasSpaceAfter = $after['code'] === T_WHITESPACE;
        $data = [$tokens[$stackPtr]['content']];

        if (self::endsLine($phpcsFile, $stackPtr)) {
            self::reportLineEnd($phpcsFile, $stackPtr, $hasSpaceBefore);
            return;
        }

        if (!$hasSpaceBefore && !$hasSpaceAfter) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'There must be no space around the "%s" in a compound type',
            $stackPtr,
            self::CODE_SPACE_AROUND_OPERATOR,
            $data,
        );
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        if ($hasSpaceBefore) {
            $phpcsFile->fixer->replaceToken($stackPtr - 1, '');
        }

        if ($hasSpaceAfter) {
            $phpcsFile->fixer->replaceToken($stackPtr + 1, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether a symbol is the last thing on its line, apart from a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $symbol The position of the symbol.
     * @return bool True if it is.
     */
    private static function endsLine(File $phpcsFile, int $symbol): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $symbol + 1, null, true);

        return $next !== false && $tokens[$next]['line'] > $tokens[$symbol]['line'];
    }

    /**
     * Report whitespace just inside the parentheses of a DNF type, and fix it by removing it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     */
    private static function checkTypeParentheses(File $phpcsFile, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
        if (
            !is_int($closer)
            || ($tokens[$opener + 1]['code'] !== T_WHITESPACE && $tokens[$closer - 1]['code'] !== T_WHITESPACE)
        ) {
            return;
        }

        $fix = $phpcsFile->addFixableError(self::PARENTHESES_ERROR, $opener, self::CODE_SPACE_INSIDE_PARENTHESES);
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $opener + 1; $tokens[$i]['code'] === T_WHITESPACE; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        for ($i = $closer - 1; $tokens[$i]['code'] === T_WHITESPACE; $i--) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report a symbol at the end of a line, and fix it by moving it to the start of the next line, unless a comment is
     * in the way.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the symbol.
     * @param bool $hasSpaceBefore Whether a space, on the same line, comes before the symbol.
     */
    private static function reportLineEnd(File $phpcsFile, int $stackPtr, bool $hasSpaceBefore): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = (int) $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        $fix = FixerHelper::addFixableErrorIf(
            $phpcsFile,
            !isset(Tokens::COMMENT_TOKENS[$tokens[$next]['code']]),
            self::LINE_END_ERROR,
            $stackPtr,
            self::CODE_OPERATOR_AT_END_OF_LINE,
            [$tokens[$stackPtr]['content']],
        );
        if (!$fix) {
            return;
        }

        // The symbol moves to just before the first type on the next line, after its indent.

        $phpcsFile->fixer->beginChangeset();
        if ($hasSpaceBefore) {
            $phpcsFile->fixer->replaceToken($stackPtr - 1, '');
        }

        $phpcsFile->fixer->replaceToken($stackPtr, '');
        $phpcsFile->fixer->addContentBefore($next, $tokens[$stackPtr]['content']);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Split a type into the members of its union, outside any DNF parentheses.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     * @return list<array{int, int}> The first and last tokens of each member.
     */
    private static function findMembers(File $phpcsFile, int $start, int $end): array
    {
        $tokens = $phpcsFile->getTokens();
        [$topLevel] = CompoundTypeHelper::splitSymbols($phpcsFile, $start, $end);
        $unions = array_filter(
            $topLevel,
            static fn(int $symbol): bool => in_array($tokens[$symbol]['code'], [T_TYPE_UNION, T_BITWISE_OR], true),
        );

        $members = [];
        $from = $start;
        foreach ([...$unions, $end + 1] as $to) {
            $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $from, $to, true);
            $last = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $to - 1, $from, true);
            if ($first !== false && $last !== false) {
                $members[] = [$first, $last];
            }

            $from = $to + 1;
        }

        return $members;
    }

    /**
     * Find which member of a union is `null`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<array{int, int}> $members The first and last tokens of each member.
     * @return ?int The member's index, or null if no member is `null`.
     */
    private static function findNull(File $phpcsFile, array $members): ?int
    {
        $tokens = $phpcsFile->getTokens();
        foreach ($members as $index => [$first, $last]) {
            if ($first === $last && strtolower($tokens[$first]['content']) === 'null') {
                return $index;
            }
        }

        return null;
    }

    /**
     * Check whether a type can be fixed: it's on one line, with no comment in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     * @return bool True if it can.
     */
    private static function isFixable(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();

        return $tokens[$start]['line'] === $tokens[$end]['line']
            && $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $start, $end + 1) === false;
    }

    /**
     * Get a type's text for a message, without whitespace or comments.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     * @return string The type.
     */
    private static function typeText(File $phpcsFile, int $start, int $end): string
    {
        return GetTokensAsString::noEmpties($phpcsFile, $start, $end);
    }

    /**
     * Report a union of one simple type with `null`, and fix it by writing it as `?T`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the type's first token.
     * @param int $end The position of the type's last token.
     * @param int $otherPtr The position of the type that isn't `null`.
     * @param string $type The type's text, for the message.
     * @param bool $fixable Whether to fix it.
     */
    private static function reportShortNullable(
        File $phpcsFile,
        int $start,
        int $end,
        int $otherPtr,
        string $type,
        bool $fixable,
    ): void {
        $shortForm = "?{$phpcsFile->getTokens()[$otherPtr]['content']}";
        $warning = 'A union of one type and null should be written as ?T; found "%s", use "%s"';
        $data = [$type, $shortForm];
        if (!$fixable) {
            $phpcsFile->addWarning($warning, $otherPtr, self::CODE_SHORT_NULLABLE, $data);
            return;
        }

        $fix = $phpcsFile->addFixableWarning($warning, $otherPtr, self::CODE_SHORT_NULLABLE, $data);
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($start, $shortForm);
        FixerHelper::blankBetween($phpcsFile, $start, $end + 1);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check the compound types in a doc comment, and fix them all at once.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the doc comment's `/**`.
     */
    private function processDocComment(File $phpcsFile, int $opener): void
    {
        // A doc type split where the doc parser can't read it is joined first, and the rest checked on the next pass.
        if ($this->checkBrokenDocTypes($phpcsFile, $opener)) {
            return;
        }

        $parsed = DocCommentHelper::parseDocComment($phpcsFile, $opener);
        if ($parsed === null) {
            return;
        }

        $this->docTokens = $parsed->getTokens()->getTokens();
        $this->unfixable = [];
        $this->spaced = [];
        $this->joined = [];
        $this->groups = [];
        $this->rewritten = [];
        $this->docColumn = (int) $phpcsFile->getTokens()[$opener]['column'];
        $fix = false;
        foreach (DocTypeHelper::findAnnotations($phpcsFile, $opener) as $annotation) {
            if ($annotation->isInvalid()) {
                continue;
            }

            foreach ([UnionTypeNode::class, IntersectionTypeNode::class] as $class) {
                foreach (AnnotationHelper::getAnnotationNodesByType($annotation->getNode(), $class) as $node) {
                    if ($node instanceof UnionTypeNode || $node instanceof IntersectionTypeNode) {
                        $fix = $this->checkDocType($phpcsFile, $annotation, $node) || $fix;
                    }
                }
            }

            $this->checkNullableMixed($phpcsFile, $annotation);
        }

        if (!$fix) {
            return;
        }

        $content = DocTypeHelper::transformTypes($phpcsFile, $opener, $this->canonicalDocType(...));
        if ($content !== null) {
            DocTypeHelper::replace($phpcsFile, $opener, $content);
        }
    }

    /**
     * Report a doc type of `?mixed`, as `mixed` covers `null`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param Annotation<PhpDocTagValueNode> $annotation The tag to check.
     */
    private function checkNullableMixed(File $phpcsFile, Annotation $annotation): void
    {
        foreach (AnnotationHelper::getAnnotationNodesByType($annotation->getNode(), NullableTypeNode::class) as $node) {
            $type = $node->type;
            if (
                $this->checkRedundantTypes && $type instanceof IdentifierTypeNode && strtolower($type->name) === 'mixed'
            ) {
                $data = ['null', "?{$type->name}", $type->name];
                $phpcsFile->addError(
                    self::REDUNDANT_ERROR,
                    $annotation->getStartPointer(),
                    self::CODE_REDUNDANT_TYPE,
                    $data,
                );
            }
        }
    }

    /**
     * Check a union or intersection in a doc comment: its lines, the space around its symbols, where `null` goes, `?T`,
     * the order, and repeated and redundant types.
     *
     * @param File $phpcsFile The file being scanned.
     * @param Annotation<PhpDocTagValueNode> $annotation The tag it's in.
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return bool True if any report is to be fixed now.
     */
    private function checkDocType(File $phpcsFile, Annotation $annotation, TypeNode $node): bool
    {
        $ptr = $annotation->getStartPointer();
        $texts = array_map(fn(TypeNode $type): string => $this->docTypeSource($type, true), array_values($node->types));
        $symbol = $node instanceof UnionTypeNode ? '|' : '&';
        $whole = implode($symbol, $texts);
        foreach ($node->types as $type) {
            if ($node instanceof UnionTypeNode && $type instanceof IntersectionTypeNode) {
                $this->groups[spl_object_id($type)] = true;
            }
        }

        [$isSplit, $isSpaced] = $this->findDocSpacing($node);
        $fix = $isSplit && $this->joinDocType($phpcsFile, $ptr, $node);
        $fixable = !$isSplit || isset($this->joined[spl_object_id($node)]);
        if (!$fixable) {
            $this->unfixable[spl_object_id($node)] = true;
            $this->checkDocLines($phpcsFile, $ptr, $node);
        }

        if ($isSpaced) {
            $this->spaced[spl_object_id($node)] = true;
            $error = 'Expected no space around the | and & in a compound type; found "%s"';
            $data = [$this->docTypeSource($node)];
            $fix = FixerHelper::addFixableErrorIf(
                $phpcsFile,
                $fixable,
                $error,
                $ptr,
                self::CODE_SPACE_AROUND_OPERATOR,
                $data,
            );
        }

        if ($fixable && $this->hasSpacedParentheses($node)) {
            $this->spaced[spl_object_id($node)] = true;
            $fix = $phpcsFile->addFixableError(self::PARENTHESES_ERROR, $ptr, self::CODE_SPACE_INSIDE_PARENTHESES)
                || $fix;
        }

        $nullIndex = $node instanceof UnionTypeNode ? self::findDocNull($node->types) : null;
        if ($nullIndex !== null && count($node->types) > 1 && !$this->isNullPlaced($nullIndex, count($node->types))) {
            $error = 'null must be the %s type in a union; found "%s"';
            $data = [(string) $this->nullPosition, $whole];
            $fix = FixerHelper::addFixableErrorIf($phpcsFile, $fixable, $error, $ptr, self::CODE_NULL_POSITION, $data)
                || $fix;
        }

        $other = $nullIndex === null || count($node->types) !== 2 ? null : $node->types[1 - $nullIndex];
        if ($this->checkShortNullable && self::canBeShort($other)) {
            $warning = 'A union of one type and null should be written as ?T; found "%s", use "?%s"';
            $data = [$whole, (string) $other];
            $fix = ($fixable
                ? $phpcsFile->addFixableWarning($warning, $ptr, self::CODE_SHORT_NULLABLE, $data)
                : $phpcsFile->addWarning($warning, $ptr, self::CODE_SHORT_NULLABLE, $data))
                || $fix;
        }

        $others = $node->types;
        $null = null;
        if ($nullIndex !== null) {
            [$null] = array_splice($others, $nullIndex, 1);
        }

        $others = array_values($others);
        $sorted = TypeSetHelper::sort($others, self::docSortText(...));
        if ($this->sortTypes && $sorted !== $others) {
            $error = 'The types in a compound type must be in alphabetical order; found "%s", expected "%s"';
            $expected = array_map(
                fn(TypeNode $type): string
                    => $type instanceof IntersectionTypeNode
                        ? '(' . self::docSortText($type) . ')'
                        : $this->docTypeSource($type, true),
                $this->placeNull($sorted, $null, $nullIndex),
            );
            $data = [$whole, implode($symbol, $expected)];
            $fix = FixerHelper::addFixableErrorIf($phpcsFile, $fixable, $error, $ptr, self::CODE_NOT_SORTED, $data)
                || $fix;
        }

        return $this->checkRedundantDocTypes($phpcsFile, $ptr, $node, $fixable) || $fix;
    }

    /**
     * Report a repeated type in a doc comment's union or intersection, and a type another member of a union covers.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position to report at.
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @param bool $fixable Whether the type can be fixed.
     * @return bool True if any report is to be fixed now.
     */
    private function checkRedundantDocTypes(File $phpcsFile, int $ptr, TypeNode $node, bool $fixable): bool
    {
        if (!$this->checkRedundantTypes) {
            return false;
        }

        $members = array_values($node->types);
        $texts = array_map(fn(TypeNode $type): string => $this->docTypeSource($type, true), $members);
        $whole = implode($node instanceof UnionTypeNode ? '|' : '&', $texts);
        $fix = false;
        $seen = [];
        foreach ($members as $index => $type) {
            $key = TypeSetHelper::identityKey($type);
            if (isset($seen[$key])) {
                $error = 'The type "%s" is repeated in "%s"';
                $data = [$texts[$index], $whole];
                $fix = FixerHelper::addFixableErrorIf(
                    $phpcsFile,
                    $fixable,
                    $error,
                    $ptr,
                    self::CODE_DUPLICATE_TYPE,
                    $data,
                ) || $fix;
                continue;
            }

            $seen[$key] = true;
            $covering = $node instanceof UnionTypeNode ? TypeSetHelper::findCovering($type, $members) : null;
            if ($covering !== null && $key !== TypeSetHelper::identityKey($covering)) {
                $data = [$texts[$index], $whole, (string) $covering];
                $phpcsFile->addError(self::REDUNDANT_ERROR, $ptr, self::CODE_REDUNDANT_TYPE, $data);
            }
        }

        return $fix;
    }

    /**
     * Check each doc type split across lines where its first line can't end: after a `|`, `&` or `,`, or inside
     * brackets, as in `@param array<int,` then `string> $map`. The doc parser can't read a split after `|` or `&` at
     * all, and a generic or array shape split after a comma isn't a compound type, so the type is found from the tag's
     * text: its lines up to where its brackets close.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the doc comment's opener.
     * @return bool True if any is being fixed now.
     */
    private function checkBrokenDocTypes(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $fix = false;
        $this->brokenTags = [];
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            $name = strtolower(
                (string) preg_replace('/^@(?:phpstan-|psalm-)?/', '', (string) $tokens[$tag]['content']),
            );
            $string = $tag + 2;
            if (
                !in_array($name, self::TYPE_TAGS, true) || ($tokens[$string]['code'] ?? null) !== T_DOC_COMMENT_STRING
                || $tokens[$string]['line'] !== $tokens[$tag]['line']
            ) {
                continue;
            }

            $lines = SplitDocTypeHelper::findLines($phpcsFile, $string);
            if ($lines !== null) {
                $fix = $this->checkBrokenDocType($phpcsFile, $tag, [$string, ...$lines]) || $fix;
            }
        }

        return $fix;
    }

    /**
     * Check a doc type found from its tag's text. With joinSplitTypes, it's joined when the tag's line then fits within
     * maxLineLength, unless it has a comment in it. Otherwise, each of its lines must not end with a `|` or `&`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param non-empty-list<int> $lines The positions of the text of each of its lines.
     * @return bool True if it's being fixed now.
     */
    private function checkBrokenDocType(File $phpcsFile, int $tag, array $lines): bool
    {
        $tokens = $phpcsFile->getTokens();
        $texts = array_map(static fn(int $line): string => (string) $tokens[$line]['content'], $lines);
        $joined = SplitDocTypeHelper::join($texts);
        $innerLines = array_slice($texts, 0, -1);
        $length = $tokens[$tag]['column'] - 1 + mb_strlen((string) $tokens[$tag]['content']) + 1 + mb_strlen($joined);
        if (
            !$this->joinSplitTypes || $length > $this->maxLineLength
            || array_any($innerLines, SplitDocTypeHelper::hasComment(...))
        ) {
            $symbols = array_filter(array_map(SplitDocTypeHelper::findLastSymbol(...), $innerLines));
            if ($symbols !== []) {
                $data = [$symbols[array_key_first($symbols)]];
                $phpcsFile->addError(self::LINE_END_ERROR, $tag, self::CODE_OPERATOR_AT_END_OF_LINE, $data);
            }

            return false;
        }

        $this->brokenTags[$tag] = true;
        $error = 'A doc type split across lines fits within %s characters, so it must be written on one line';
        if (!$phpcsFile->addFixableError($error, $tag, self::CODE_SHOULD_BE_SINGLE_LINE, [$this->maxLineLength])) {
            return false;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($lines[0], $joined);
        $last = $lines[count($lines) - 1];
        for ($i = $lines[0] + 1; $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();

        return true;
    }

    /**
     * Check the lines of a split doc type, as checkLines() does for a native one: one type, or one union segment, on
     * each, and a DNF type's group all on one. Its indent isn't checked, as PER sets none there, and nor is a symbol at
     * the end of a line, which checkBrokenDocType() reports. None is fixed.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position to report at.
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     */
    private function checkDocLines(File $phpcsFile, int $ptr, TypeNode $node): void
    {
        $startsLine = false;
        $isOnLine = false;
        foreach ($this->findDocGaps($node) as $gap) {
            $types = array_column($gap, Lexer::TYPE_OFFSET);
            $symbol = array_find_key(
                $types,
                static fn(int $type): bool => $type === Lexer::TOKEN_UNION || $type === Lexer::TOKEN_INTERSECTION,
            );
            $break = array_search(Lexer::TOKEN_PHPDOC_EOL, $types, true);
            $startsLine = $startsLine || ($break !== false && $break < $symbol);
            $isOnLine = $isOnLine || $break === false;
        }

        if (!$startsLine) {
            return;
        }

        if (isset($this->groups[spl_object_id($node)])) {
            $phpcsFile->addError(self::SPLIT_INTERSECTION_ERROR, $ptr, self::CODE_SPLIT_INTERSECTION);
        } elseif ($isOnLine) {
            $hasGroup = array_any(
                $node->types,
                static fn(TypeNode $type): bool => $type instanceof IntersectionTypeNode,
            );
            $error = $hasGroup ? self::ONE_SEGMENT_ERROR : self::ONE_TYPE_ERROR;
            $phpcsFile->addError($error, $ptr, self::CODE_MULTIPLE_TYPES_ON_LINE);
        }
    }

    /**
     * With joinSplitTypes, join a doc type split across lines if the line it then makes fits within maxLineLength, as a
     * native type is: what comes before the type on its first line, the type on one line, and the rest of its last.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position to report at.
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return bool True if it's to be fixed now.
     */
    private function joinDocType(File $phpcsFile, int $ptr, TypeNode $node): bool
    {
        $docTokens = $this->docTokens;
        $start = $node->getAttribute(Attribute::START_INDEX);
        $end = $node->getAttribute(Attribute::END_INDEX);
        if (!$this->joinSplitTypes || !is_int($start) || !is_int($end) || isset($this->brokenTags[$ptr])) {
            return false;
        }

        // A comment would hide what's joined after it.
        if (in_array(Lexer::TOKEN_COMMENT, array_column(array_slice($docTokens, $start, $end - $start), 1), true)) {
            return false;
        }

        // The text before the type on its line, from the line break before it, or the start of the doc comment.
        $before = '';
        $indent = $this->docColumn - 1;
        for ($i = $start - 1; $i >= 0; $i--) {
            [$value, $type] = [$docTokens[$i][Lexer::VALUE_OFFSET], $docTokens[$i][Lexer::TYPE_OFFSET]];
            if ($type === Lexer::TOKEN_PHPDOC_EOL) {
                $before = ltrim($value, "\r\n") . $before;
                $indent = 0;
                break;
            }

            $before = "{$value}{$before}";
        }

        $after = '';
        $count = count($docTokens);
        for ($i = $end + 1; $i < $count && $docTokens[$i][Lexer::TYPE_OFFSET] !== Lexer::TOKEN_PHPDOC_EOL; $i++) {
            $after .= $docTokens[$i][Lexer::VALUE_OFFSET];
        }

        $joined = $this->docTypeSource($node, true);
        if ($indent + mb_strlen("{$before}{$joined}" . rtrim($after)) > $this->maxLineLength) {
            return false;
        }

        $this->joined[spl_object_id($node)] = true;

        return $phpcsFile->addFixableError(
            'A compound type split across lines fits within %s characters, so it must be written on one line',
            $ptr,
            self::CODE_SHOULD_BE_SINGLE_LINE,
            [$this->maxLineLength],
        );
    }

    /**
     * Find whether a doc type's members are split over lines, or have a space around a symbol between them.
     *
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return array{bool, bool} Whether it's split, and whether it has a space around a symbol on a line.
     */
    private function findDocSpacing(TypeNode $node): array
    {
        $types = array_column(array_merge(...$this->findDocGaps($node)), Lexer::TYPE_OFFSET);
        $isSplit = in_array(Lexer::TOKEN_PHPDOC_EOL, $types, true);

        return [$isSplit, !$isSplit && in_array(Lexer::TOKEN_HORIZONTAL_WS, $types, true)];
    }

    /**
     * Check whether a doc type has a space just inside its own parentheses, if it has any.
     *
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return bool True if it has.
     */
    private function hasSpacedParentheses(TypeNode $node): bool
    {
        $types = array_values($node->types);
        $start = $node->getAttribute(Attribute::START_INDEX);
        $end = $node->getAttribute(Attribute::END_INDEX);
        $from = $types[0]->getAttribute(Attribute::START_INDEX);
        $to = $types[count($types) - 1]->getAttribute(Attribute::END_INDEX);

        return is_int($start) && is_int($end) && is_int($from) && is_int($to)
            && preg_match('/\h/', $this->docSource($start, $from - 1, false) . $this->docSource($to + 1, $end, false))
            === 1;
    }

    /**
     * Get the tokens between each two members of a doc type: the symbol, and any space, line break or comment.
     *
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return list<list<array{string, int, int}>> The tokens of each gap.
     */
    private function findDocGaps(TypeNode $node): array
    {
        $gaps = [];
        $types = array_values($node->types);
        foreach (array_slice($types, 1) as $index => $type) {
            $from = $types[$index]->getAttribute(Attribute::END_INDEX);
            $to = $type->getAttribute(Attribute::START_INDEX);
            if (is_int($from) && is_int($to)) {
                $gaps[] = array_slice($this->docTokens, $from + 1, $to - $from - 1);
            }
        }

        return $gaps;
    }

    /**
     * Get a doc type's code as it's written.
     *
     * @param TypeNode $node The type, as parsed.
     * @param bool $join Whether to join its lines.
     * @return string The code.
     */
    private function docTypeSource(TypeNode $node, bool $join = false): string
    {
        $start = $node->getAttribute(Attribute::START_INDEX);
        $end = $node->getAttribute(Attribute::END_INDEX);

        return is_int($start) && is_int($end)
            ? $this->docSource($start, $end, $join)
            : PhpDocParserHelper::getPrinter()->print($node);
    }

    /**
     * Get the code of a range of the doc comment's tokens.
     *
     * @param int $start The index of the first token.
     * @param int $end The index of the last token.
     * @param bool $join Whether to join its lines.
     * @return string The code.
     */
    private function docSource(int $start, int $end, bool $join): string
    {
        $lines = [''];
        foreach (array_slice($this->docTokens, $start, $end - $start + 1) as $token) {
            if ($token[Lexer::TYPE_OFFSET] === Lexer::TOKEN_PHPDOC_EOL) {
                $lines[] = '';
            } else {
                $lines[count($lines) - 1] .= $token[Lexer::VALUE_OFFSET];
            }
        }

        // The doc printer adds the `*` at the start of each line.
        return $join ? SplitDocTypeHelper::join($lines) : implode("\n", $lines);
    }

    /**
     * Get the code a member of a doc type is sorted by: a group's, with its own types sorted, as a native one's is.
     *
     * @param TypeNode $type The member.
     * @return string The code.
     */
    private static function docSortText(TypeNode $type): string
    {
        $text = PhpDocParserHelper::getPrinter()->print($type);

        return $type instanceof IntersectionTypeNode ? self::sortIntersection($text) : $text;
    }

    /**
     * Check whether a doc type can be written `?T`: it's a single name, and not one PHP rejects there.
     *
     * @param ?TypeNode $type The type, or null if there's none.
     * @return bool True if it can.
     */
    private static function canBeShort(?TypeNode $type): bool
    {
        return $type instanceof IdentifierTypeNode
            && !in_array(strtolower($type->name), ['mixed', 'never', 'null', 'void'], true);
    }

    /**
     * Find which member of a doc type's union is `null`.
     *
     * @param array<TypeNode> $types The members.
     * @return ?int The member's index, or null if none is `null`.
     */
    private static function findDocNull(array $types): ?int
    {
        foreach (array_values($types) as $index => $type) {
            if ($type instanceof IdentifierTypeNode && strtolower($type->name) === 'null') {
                return $index;
            }
        }

        return null;
    }

    /**
     * Rewrite a doc comment's union or intersection as it should be, for the fix. Each member's code is kept as it's
     * written, with any parentheses, so one with a type in it that's being fixed now is left for the next pass.
     *
     * @param TypeNode $node A copy of the type, whose Attribute::ORIGINAL_NODE is the type as parsed.
     * @return ?TypeNode The new type, or null to keep it.
     */
    private function canonicalDocType(TypeNode $node): ?TypeNode
    {
        $original = $node->getAttribute(Attribute::ORIGINAL_NODE);
        if (!($original instanceof UnionTypeNode || $original instanceof IntersectionTypeNode)) {
            return null;
        }

        $id = spl_object_id($original);
        $start = $original->getAttribute(Attribute::START_INDEX);
        $end = $original->getAttribute(Attribute::END_INDEX);
        $types = array_values($original->types);
        $from = $types[0]->getAttribute(Attribute::START_INDEX);
        $to = $types[count($types) - 1]->getAttribute(Attribute::END_INDEX);
        if (
            isset($this->unfixable[$id]) || !is_int($start) || !is_int($end) || !is_int($from) || !is_int($to)
            || array_any($this->rewritten, static fn(int $index): bool => $index >= $start && $index <= $end)
        ) {
            return null;
        }

        $result = $this->canonicalMembers($original);
        $isJoined = isset($this->joined[$id]);
        $codes = array_map(fn(TypeNode $type): string => $this->docTypeSource($type, $isJoined), $result);
        $code = implode($original instanceof UnionTypeNode ? '|' : '&', $codes);
        $null = self::findDocNull($result);
        $other = count($result) === 2 && $null !== null ? $result[1 - $null] : null;
        if ($this->checkShortNullable && $original instanceof UnionTypeNode && self::canBeShort($other)) {
            $code = "?{$other}";
        } elseif ($result === $types && !isset($this->spaced[$id]) && !$isJoined) {
            return null;
        }

        $this->rewritten[] = $start;

        // The type's own parentheses, if it has any, are before its first member and after its last.
        $before = preg_replace('/\h+/', '', $this->docSource($start, $from - 1, $isJoined));
        $after = preg_replace('/\h+/', '', $this->docSource($to + 1, $end, $isJoined));

        return new IdentifierTypeNode("{$before}{$code}{$after}");
    }

    /**
     * Get the members of a doc comment's union or intersection as they should be: none repeated, sorted, and `null`
     * placed.
     *
     * @param IntersectionTypeNode|UnionTypeNode $node The type.
     * @return list<TypeNode> The members.
     */
    private function canonicalMembers(TypeNode $node): array
    {
        $types = array_values($node->types);
        if ($this->checkRedundantTypes) {
            $unique = [];
            foreach ($types as $type) {
                $unique[TypeSetHelper::identityKey($type)] ??= $type;
            }

            $types = array_values($unique);
        }

        $nullIndex = $node instanceof UnionTypeNode ? self::findDocNull($types) : null;
        $null = $nullIndex === null ? null : $types[$nullIndex];
        $others = array_values(array_filter($types, static fn(TypeNode $type): bool => $type !== $null));
        if ($this->sortTypes) {
            $others = TypeSetHelper::sort($others, self::docSortText(...));
        }

        return $this->placeNull($others, $null, $nullIndex);
    }
}
