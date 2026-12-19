<?php

// Valid doc types: null last, ?T, no spaces, and a type that doesn't parse.
/**
 * @param ?string $a The value.
 * @param string|int|null $b Not sorted, which is allowed by default.
 * @param list<int|string|null> $c A union inside a generic.
 * @param int|int $d A repeat, allowed by default.
 * @return array{a: int|string}
 */
function valid($a, $b, $c, $d) {}

// Invalid doc types: null not last, ?T, and spaces, in each kind of tag and inside a generic.
/**
 * @param null|string $a The value.
 * @param int | string $b Spaced.
 * @param null|int|string $c Null first.
 * @return array<string, null|Foo>|false
 */
function invalid($a, $b, $c) {}

/** @var null|Foo $x */
$x = null;

// phpcs:set Jumbo.TypeHints.CompoundType checkRedundantTypes true
/**
 * A generic form beside its own base type, then generic forms that nothing covers.
 *
 * @param list|list<int> $a The first.
 * @param non-empty-array|non-empty-list<int> $b The second.
 * @param class-string|class-string<Foo> $c The third.
 * @param iterable|iterable<int> $d The fourth.
 * @param array<int>|list<string> $e The fifth.
 * @param non-empty-list|list<string> $f The sixth.
 */
function redundant($a, $b, $c, $d, $e, $f) {}
// phpcs:set Jumbo.TypeHints.CompoundType checkRedundantTypes false
