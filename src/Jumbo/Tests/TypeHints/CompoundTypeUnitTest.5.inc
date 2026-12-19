<?php

// phpcs:set Jumbo.TypeHints.CompoundType sortTypes true
// phpcs:set Jumbo.TypeHints.CompoundType checkRedundantTypes true

// Sorted, in native and doc types, multi-catch and DNF included.
function sorted(string|int $a, (B&A)|C $b): void
{
    try {
        run();
    } catch (B|A $e) {
    }
}

/**
 * @param string|int|null $a Null stays last.
 * @param int|int|string $b Repeated.
 * @param true|bool $c Redundant, not fixed.
 * @param list<float>|array $d Redundant, not fixed.
 */
function docs($a, $b, $c, $d) {}

/**
 * Types that differ in case or by a leading \ aren't repeated, but a name in another case is.
 *
 * @param 'asc'|'ASC' $a The direction.
 * @param array{id: int}|array{ID: int} $b The row.
 * @param Foo::BAR|Foo::Bar $c The constant.
 * @param \Foo|Foo $d The class.
 * @param int|INT|string $e Repeated.
 */
function identity($a, $b, $c, $d, $e) {}

/**
 * No ?T for a type that can't have one, and null is redundant beside mixed.
 *
 * @param mixed|null $a The value.
 * @param ?mixed $b The value.
 * @return void|null Nothing.
 */
function notShort($a, $b) {}

/**
 * Parentheses are kept, and a nested type is fixed too.
 *
 * @param string|(callable(int): string)|null $a The filter.
 * @param string|array<string|int>|null $b Nested.
 * @param callable(): (null|int) $c The return type's own.
 * @param array{ // The row.
 *     b: int,
 * }|A $d A comment in a member.
 */
function parentheses($a, $b, $c, $d) {}

/**
 * A DNF group is sorted by its first type, as in code.
 *
 * @param (\Countable&\Stringable)|Bar|null $a The value.
 * @param (D&C)|Bar|null $b The value.
 */
function group((\Countable&\Stringable)|Bar|null $a, Bar|(C&D)|null $b): void {}

// phpcs:set Jumbo.TypeHints.CompoundType sortTypes false
// phpcs:set Jumbo.TypeHints.CompoundType checkRedundantTypes false
// phpcs:set Jumbo.TypeHints.CompoundType nullPosition first
// phpcs:set Jumbo.TypeHints.CompoundType checkShortNullable false

// null first, and no ?T.
function first(int|null $a, null|string $b): void {}

/** @param string|null $a Null last. */
function firstDoc($a) {}

// phpcs:set Jumbo.TypeHints.CompoundType nullPosition
// null anywhere.
function anywhere(int|null|string $a): void {}

// phpcs:set Jumbo.TypeHints.CompoundType nullPosition last
// phpcs:set Jumbo.TypeHints.CompoundType checkShortNullable true

// phpcs:set Jumbo.TypeHints.CompoundType sortTypes true
// A multi-catch with no variable, whose closing parenthesis isn't part of its types.
try {
    run();
} catch (D|C) {
}
// phpcs:set Jumbo.TypeHints.CompoundType sortTypes false
