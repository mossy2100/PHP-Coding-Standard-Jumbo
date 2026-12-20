<?php

// === VALID ===

function joined(int|string $a, (\Countable&\Traversable)|null $b): int|string
{
}

// Split before each symbol, as PER Coding Style 3.1, section 2.5, allows.
function split(
    \ReflectionObject
    |\ReflectionClass
    |\ReflectionProperty $reflect,
    array
    |(\ArrayAccess&\Traversable) $input,
): object {
}

// === INVALID ===

function spaced(int | string $a, int |string $b, int& \Countable $c): void
{
}

class Holder
{
    public int | string $value = 1;
}

function lineEnd(
    \ReflectionObject |
    \ReflectionClass $r,
): object {
}

// A set hook's parameter type.
class HookParameterTypes
{
    public int|string $valid {
        set(int|string $value) => $value;
    }

    public int|string $union {
        set(int | string $value) => $value;
    }

    public \Countable&\Stringable $intersection {
        set(\Countable & \Stringable $value) => $value;
    }

    public (\Countable&\Stringable)|null $dnf {
        set((\Countable&\Stringable) | null $value) => $value;
    }

    public (\Countable&\Stringable)|null $parentheses {
        set(( \Countable&\Stringable )|null $value) => $value;
    }

    public int|string $lineEnd {
        set(
            int|
            string $value,
        ) => $value;
    }

    public int $operators {
        set(int $value) {
            foo($value | 1);
            foo(($value | 1) + 2);
        }
    }
}

// A multi-catch's | is a union type's: no space around it, and a split before it is allowed.
try {
    run();
} catch (FirstException|SecondException $e) {
    report($e);
} catch (
    FirstException
    |SecondException $e
) {
    report($e);
} catch (FirstException | SecondException $e) {
    report($e);
} catch (
    FirstException|
    SecondException $e
) {
    report($e);
}

// A | that only a comment follows on its line can't be moved past it.
function commentAfter(
    int| // The ID.
    string $id,
    int|/* The ID. */
    string $other,
): void {}

// A space inside a DNF type's parentheses, wherever a type can appear.
class Parentheses
{
    public const ( A&B )|null LIMIT = null;
    public ( A&B)|null $first;

    /**
     * Finds.
     *
     * @param ( A&B )|null $a The first.
     * @param array<(A&B )|C> $b The second.
     * @param (A&B)|null $c The third.
     * @param callable(( A | B )): bool $d The fourth.
     */
    public function find((A&B )|null $a, array $b, (A&B)|null $c, callable $d): ( A&B )|null {}
}
