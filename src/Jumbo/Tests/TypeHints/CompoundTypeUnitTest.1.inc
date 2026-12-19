<?php

// === VALID ===

function oneLine(int|string $a): ArrayAccess&Traversable {}

function unionPerLine(
    \ReflectionObject
    |\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function segmentPerLine(
    array
    |(ArrayAccess&Traversable)
    |(Traversable&Countable) $input,
) {}

class NotSplitAtSymbol
{
    public const int|string
        VALUE = 1;
}

// === INVALID ===

function twoTypesOnLine(
    \ReflectionObject|\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function splitIntersection(
    array
    |(ArrayAccess
    &Traversable) $input,
) {}

function intersectionPerLine(
    Countable
    &Traversable&Stringable $input,
) {}

function twoSegmentsOnLine(
    array|(ArrayAccess&Traversable)
    |(Traversable&Countable) $input,
) {}

// A set hook's parameter type.
class HookParameterTypes
{
    public int|string|array $valid {
        set(
            int
            |string
            |array $value,
        ) => $value;
    }

    public int|string|float $twoOnLine {
        set(
            int|string
            |float $value,
        ) => $value;
    }

    public int $operators {
        set(int $value) {
            foo(
                $value
                | 1|2,
            );
        }
    }
}

// A type that starts with a DNF group, split with one union segment per line.
function firstGroup(
    (A&B)
    |(C&D)
    |null $x,
    (A&B)
    |C $y,
    (A&B&E)
    |C
    |D $z,
): (A&B)
    |C {}

class FirstGroup
{
    public const (B&C)
        |D Z = 1;

    public (B&C)
        |D $x;

    public (B&C)|null $d {
        set(
            (B&C)
            |null $value,
        ) => $value;
    }
}

// Two union segments on one line, the first or a later one.
function firstGroupTwoOnLine(
    (A&B)|(C&D)
    |null $x,
    (A&B)
    |(C&D)|null $y,
): void {}

// An intersection split inside the first group, or a later one.
function firstGroupSplit(
    (A
    &B)
    |C $x,
    C
    |(A
    &B) $y,
): void {}

// A return type split after a single-line parameter list passes, as each line has one type.
function splitReturnType(): int
    |string
{
    return 1;
}

// The fix lines a new break up with the symbols that already start a line.
class HalfSplit
{
    public static int|string
        |float $a;
}

// The lines of a split type are level with its first line when the type starts that line, and once past it otherwise.
class SplitTypeIndent
{
    public A
        |B $right;

    public A
    |B $level;

    public const A
            |B TOO_FAR = self::X;

    public function right(
        A
        |B $c,
        private A
            |B $d,
    ): void {
        try {
            run();
        } catch (
            FirstException
            |SecondException $e
        ) {
            run();
        }
    }

    public function wrong(
        A
|B $c,
        A
            |B $d,
        private A
        |B $e,
    ): void {
        try {
            run();
        } catch (
            FirstException
                |SecondException $e
        ) {
            run();
        }
    }

    public function levelReturn(): int
    |string
    {
        return 1;
    }
}

// A | at the end of a line isn't also two types on a line.
function endsLineInSplit(
    A|
    B
    |C $id,
): void {}
