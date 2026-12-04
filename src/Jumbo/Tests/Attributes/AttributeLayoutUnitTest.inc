<?php

// === VALID ===

#[Attribute]
final class Valid
{
    #[Deprecated]
    public const int OLD = 1;

    #[Deprecated]
    public int $property = 1;

    #[Override]
    #[Deprecated]
    public function method(#[SensitiveParameter] string $password, #[Unused] int $count): void
    {
        $closure = static function (#[SensitiveParameter] string $secret): void {
        };
        $arrow = static fn(#[SensitiveParameter] string $secret): string => $secret;
    }

    public function multiLine(
        #[SensitiveParameter]
        string $password,
        int $count,
    ): void {
    }

    public function __construct(#[SensitiveParameter] private string $promoted)
    {
    }
}

#[Attribute]
function plainFunction(#[SensitiveParameter] string $password): void
{
}

// === INVALID ===

#[Attribute] final class Invalid
{
    #[Deprecated] public const int OLD = 1;

    #[Deprecated] public int $property = 1;

    #[Override] #[Deprecated] public function method(): void
    {
    }

    public function multiLine(
        #[SensitiveParameter] string $password,
        int $count,
    ): void {
    }

    #[Deprecated] /* why */ public function commented(): void
    {
    }
}

#[Attribute] function invalidFunction(): void
{
}

function anonymousClasses(): array
{
    $valid = new
        #[Attribute]
        class {
            public int $x = 1;
        };

    $validTwo = new
        #[Attribute]
        #[Deprecated]
        class {};

    $sameLine = new #[Attribute] class {};

    $notIndented = new
    #[Attribute]
    class {};

    $classOnSameLine = new
        #[Attribute] class {};

    $twoOnOneLine = new #[Attribute] #[Deprecated] class ($a) {};

    $commented = new /* why */ #[Attribute] class {};

    consume(new #[Attribute] class {});

    return [new class {}];
}

class BlankLines
{
    /**
     * Valid: the docblock, then the attributes, then the method.
     */
    #[Foo]
    #[Bar]
    public function valid(#[Foo] int $a): void
    {
    }

    // Valid: a blank line between a parameter and the next one's attributes.
    public function blankBeforeParameterAttribute(
        int $a,

        #[Foo]
        int $b,
    ): void {
    }

    /**
     * A blank line after the docblock.
     */

    #[Foo]
    public function docblockGap(): void
    {
    }

    #[Foo]

    #[Bar]
    public function blockGap(): void
    {
    }

    public function parameterSpacing(#[Foo]  int $a, #[Bar]int $b): void
    {
    }
}

// A closure's attribute, as a call's argument: inline in a single-line list, on its own line in a split one.
$doubled = array_map(#[Pure] static fn(int $x): int => $x * 2, $items);
usort($items, #[Pure] static function (int $a, int $b): int {
    return $a <=> $b;
});
$split = array_map(
    #[Pure]
    static fn(int $x): int => $x,
    $items,
);
$spaced = array_map(#[Pure]  static fn(int $x): int => $x, $items);
$sameLine = array_map(
    #[Pure] static fn(int $x): int => $x,
    $items,
);
$misIndented = array_map(
#[Pure]
    static fn(int $x): int => $x,
    $items,
);

// Elsewhere, PER says nothing about placement, so only the single space after the attribute is checked.
$pure = #[Pure]  fn(int $x): int => $x;
$plain = #[Pure]
    function (): int {
        return 1;
    };

$inline = #[Pure] fn(int $x): int => $x;
$handlers = [
    'save' => #[Pure] static fn(int $x): int => $x,
];
$twoSpaces = #[Pure]  fn(int $x): int => $x;
$ownLine = #[Pure]
    fn(int $x): int => $x;
$inArray = [
    #[Pure]
    fn(int $x): int => $x,
];

// Nothing between the last attribute and its target: no blank line, and no comment (not fixable).
#[Attribute]

final class BlankAfter
{
    #[Deprecated]
    // A comment.
    public function commented(): void
    {
    }
}

// A comment at the end of the attribute's line is fine, and is kept when a blank line after it is removed.
final class TrailingComment
{
    #[Deprecated] // Old.
    public function kept(): void
    {
    }

    #[Deprecated] // Old.

    public function blank(): void
    {
    }
}

// A named argument's closure keeps its attribute inline, even in a split list, as section 4.7 requires one space after
// the colon. The positional closure beside it has its attribute on the line before.
foo(
    #[Pure]
    function () {
        return 1;
    },
    callback: #[Pure] function () {
        return 2;
    },
    other: #[Pure] fn() => 3,
);

foo(callback: #[Pure] fn() => 1);

enum AttributesOnCases
{
    #[Label] case Same;

    #[Label]
    case Before;

    #[Label, Other] case Compound;

    #[Label] case Reported;

    #[Label]
    case Allowed;

    #[Label] /* A comment. */ case NotFixable;

    #[Label] public const int LIMIT = 1;
}

function commentsBeforeParameters(
    #[Pure]
    // A comment, reported.
    int $a,
    // More comments.
    #[Pure]
    // A comment.
    int $b,
    #[Pure] // A comment at the end of the line.
    int $c,

    #[Pure]

    int $d,
    // End of the comments.
): void {
}

class Hooks
{
    public string $a {
        #[C] get => 'a';
    }

    public string $b {
        #[C]
        get => 'b';
    }

    public string $c {
        #[C] set(string $value) {
            $this->c = $value;
        }
    }

    public array $d {
        #[C] &get => $this->d;
    }

    public string $e {
        #[C] final get => 'e';
    }

    public string $f { #[C] get => 'f'; }

    // A hook's parameter follows the parameter rule.
    public string $g {
        set(#[C] string $value) {
            $this->g = $value;
        }
    }

    public string $h {
        set(#[C]  string $value) {
            $this->h = $value;
        }
    }

    public string $i {
        set(
            #[C]
            string $value,
        ) {
            $this->i = $value;
        }
    }

    public string $j {
        set(
            #[C] string $value,
        ) {
            $this->j = $value;
        }
    }

    // A method called get is still a method.
    #[C] public function get(): void {}
}

class SameLineSpacing
{
    public string $a {
        #[C]  get => 'a';
    }

    // Two spaces are reported.
    public string $b {
        #[C]  get => 'b';
    }

    public string $c {
        #[C]  &get => $this->c;
    }

    public string $d {
        #[C] get => 'd';
    }

    public string $e {
        #[C]
        get => 'e';
    }

    public string $f {
        #[C] /* A comment. */  get => 'f';
    }
}

enum SameLineSpacingEnum
{
    #[C]  case A;

    #[C] case B;

    #[C]
    case D;
}

$twoSpaces = #[Pure]  fn(int $x): int => $x;
$inline = #[Pure] fn(int $x): int => $x;
$ownLine = #[Pure]
    fn(int $x): int => $x;
$inArray = [
    #[Pure]  fn(int $x): int => $x,
];
// End of the same-line cases.

enum SpacingCheckedEnum
{
    #[C]  case A;
}

$checked = #[Pure]  fn(int $x): int => $x;

// === TWO OR MORE ATTRIBUTE BLOCKS ===

enum MultipleBlocks
{
    #[A] #[B] case X;

    #[A]
    #[B] case Y;

    #[A, B] case Z;

    #[A] #[B] /* A comment. */ case W;
}

class MultipleBlockHooks
{
    public string $a {
        #[A] #[B] get => 'a';
    }
}

// In a single-line list, blocks stay inline, each followed by a single space.
function multipleBlocks(#[A] #[B] int $c, int $d = 1): void {}

usort($items, #[A] #[B] fn($x) => $x);

function oneBlock(#[A, B] int $c): void {}

function blockSpacing(#[A]  #[B] int $c): void {}

usort($items, #[A]   #[B] fn($x) => $x);

// Code before the blocks, over two lines, so the target goes on a line of its own.
$pure = #[A]
    #[B] fn($x) => $x;

// A readonly anonymous class: `readonly class` goes on the line after the attributes.
$valid = new
    #[A]
    readonly class {
        public int $a;
    };

$invalid = new #[A] readonly class {
    public int $a;
};

$invalid = new
    #[A] readonly class {
        public int $a;
    };

// === A HOOK WITH A BODY IN BRACES ===

// It's laid out like a method, so its attribute goes on the line before.
class BlockHooks
{
    public string $a {
        #[C] get {
            return 'a';
        }
    }

    public string $b {
        #[C]
        get {
            return 'b';
        }
    }

    public string $c {
        #[A] #[B] final set(string $value) {
            $this->c = $value;
        }
    }

    // A short hook with a parameter list fits on a line, so its attribute may share it.
    public string $d {
        #[C] set(string $value) => strtolower($value);
    }
}

// An attribute with no space before its target.
#[A]class Glued
{
    #[B]public int $a = 1;
}

// An attribute after other code on its line.
class NotOnOwnLine
{
    public int $e = 1; #[F]
    public function g(): void {}

    public const int A = 1; #[G]
    public const int B = 2;

    public string $k { #[A]
        get {
            return $this->k;
        }
    }

    // A short hook's attribute may share its line, so it isn't reported here.
    public string $l {
        get => $this->l; #[A] set => $value;
    }
}

enum NotOnOwnLineCases
{
    case Hearts; #[A]
    case Spades;
}

// === THE FIRST ATTRIBUTE OF AN ANONYMOUS CLASS ===

$blankAfterNew = new

    #[A]
    class {};

// A comment between them is allowed.
$commentAfterNew = new
    // Why.
    #[A]
    class {};

$blankAfterComment = new
    // Why.

    #[A]
    class {};

// === A COMMENT BETWEEN ATTRIBUTE BLOCKS ===

#[A]
// Between blocks.
#[B]
class CommentBetweenBlocks
{
    #[A]
    /* Between blocks. */
    #[B]
    public int $a = 1;

    #[A] // At the end of the line.
    #[B] // At the end of the last line.
    public int $b = 1;

    public function multiLine(
        // Before the blocks.
        #[A]
        #[B]
        int $a = 1,
        #[A]
        // Between blocks.
        #[B]
        int $b = 1,
        #[A]
        #[B]
        // Before the parameter.
        int $c = 1,
        #[A] // At the end of the line.
        #[B] // At the end of the last line.
        int $d = 1,
    ): void {}

    public function inlineBlocks(#[A] #[B] int $a = 1): void {}

    public function commentBeforeBlocks(/* Before the blocks. */ #[A] #[B] int $a = 1): void {}

    public function commentBetweenBlocks(#[A] /* Between blocks. */ #[B] int $a = 1): void {}

    public function commentBeforeParameter(#[A] #[B] /* Before the parameter. */ int $a = 1): void {}
}

// === TWO OR MORE BLOCKS: WHERE EVERYTHING IS ON ONE LINE ===

// An arrow function all on the blocks' line, outside a call.
$oneLine = #[A] #[B] static fn($x) => $x;
$handlers = [
    'save' => #[A] #[B] static fn($x) => $x,
];
$named = array_map(
    callback: #[A] #[B] static fn($x) => $x,
    array: $items,
);

interface ShortHooks
{
    public string $a { #[A] #[B] get; }
}

// One block may always stay on the closure's line.
$oneBlock = #[A] static function ($x) {
    return $x;
};
$oneBlockWrapped = #[A] static fn($x)
    => $x ** 3;

// Two blocks over several lines, as a continuation, indented once.
$continued = #[A]
    #[B]
    static fn($x) => $x;
$continuedClosure = #[A]
    #[B]
    static function ($x) {
        return $x;
    };
$ownParentheses = (#[A]
    #[B]
    static fn(int $value): int => $value * $value
)(5) + 100;
$parenthesised = (
    #[A]
    #[B]
    static function ($x) {
        return $x;
    }
);

// Two blocks too close together on one line.
$spaced = #[A]  #[B] static fn($x) => $x;

// === TWO OR MORE BLOCKS: OVER SEVERAL LINES ===

#[A] #[B]
class TwoBlocksOnClass {}

class TwoBlocksOnHooks
{
    public string $a {
        #[A] #[B]
        get => 'a';
    }

    public string $b {
        #[A] /* A comment. */ #[B]
        get => 'b';
    }

    public int $c = 1; #[A] #[B]
    public int $d = 2;
}

// A `function` closure is always over several lines, and so is a wrapped arrow function.
$closure = #[A] #[B] static function ($x) {
    return $x;
};
$wrapped = #[A] #[B] static fn($x)
    => $x;
$inArray = [
    'save' => #[A] #[B] static function ($x) {
        return $x;
    },
];

function returned(): Closure
{
    return #[A] #[B] static fn($x)
        => $x;
}

// A continuation not indented once: not indented, lined up with the first block, and a closure's body moves too.
$notIndented = #[A]
#[B]
static fn($x) => $x;
$linedUp = #[A]
           #[B]
           static fn($x) => $x;
$closureBody = #[A]
    #[B]
static function ($x) {
    return $x;
};

// An argument that starts on a later line than the one before it ends splits the list, so a closure's attribute goes
// on the line before it.
usort($items,
    #[Pure]
    static fn(int $a, int $b): int => $a <=> $b);
