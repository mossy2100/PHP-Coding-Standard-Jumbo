<?php

/**
 * Finds.
 *
 * @param int[] $a An array.
 * @param callable(string[]): bool $b In a callable.
 * @param ?int[] $c Nullable.
 * @param int[][] $d Nested.
 * @param (int|string)[]|null $e With a union.
 * @param \Countable|int[] $f Beside a class.
 * @param array<int> $g Valid.
 * @param $this->items[] $h Not a type.
 * @return \Generator<int, string[]> In a generic.
 */
function find(array $a, callable $b, ?array $c, iterable $d, ?array $e, $f, $g, $h): \Generator
{
    /** @var array{ids: int[], names: string[]} $row */
    $row = first();
}

/**
 * ```php
 * @var int[] $ids
 * ```
 */
function example(): void {}
