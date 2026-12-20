<?php
// phpcs:set Jumbo.Commenting.DocBlock maxLineLength 40

// === VALID ===

/** @var list<int> $counts The list. */
$counts = [];

/**
 * Reads the counts from the cache, or
 * loads them.
 *
 * Text ending in a full stop.
 * then a lower-case line, never joined.
 * A line ending in a colon is a break too:
 *
 * @param int $a Abcdefghijklmnopqrstuvwxyz
 * @param string $countsReadFromTheCacheByName
 * @method static int compare(string $a, string $b) Compare.
 * @return list<int> The counts.
 */
function first(int $a, string $countsReadFromTheCacheByName): array
{
    return [];
}

/**
 * Has a fence, never joined.
 *
 * ```php
 * $a = foo(
 *     $b);
 * ```
 */
function second(): void
{
}

// === INVALID ===

/** @var array<string, int> $map The map of names. */
$map = [];

/**
 * Reads the
 * counts, from the cache.
 */
function third(): void
{
}

/**
 * Sums the counts.
 *
 * @param list<int> $counts The counts to sum, if any.
 * @return int Counts, as `count($a, 1)`.
 * @throws DomainException If any count is
 * negative, or the list is empty.
 */
function fourth(array $counts): int
{
    /** A docblock with no tag, in a body, stays on one line. */
    return 0;
}

/**
 * Reads the
 * Cache class, then the counts.
 */
function fifth(): void
{
}

/**
 * Reads the
 *  Cache, never joined after a second space.
 */
function sixth(): void
{
}

/**
 * Finds the `{`.
 *
 * Reads the tokens from
 * its start.
 */
function seventh(): void
{
}

/**
 * Formats the list.
 *
 * @param array $args {
 *     The arguments, one
 *     for each item.
 * }
 */
function eighth(array $args): void
{
}

/**
 * Counts the
 * mantissa - counts, always.
 */
function ninth(): void
{
}

/**
 * Counts the digits of a list
 * mantissa - counts.
 */
function tenth(): void
{
}

/**
 * Reads the
 * value 1. Then the @var tag.
 *
 * @param int $a The count of items - all.
 */
function eleventh(int $a): void
{
}
