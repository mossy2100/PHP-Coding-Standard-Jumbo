<?php

namespace App;

// === VALID ===

/**
 * Generic types.
 *
 * @template T of array<string, int>
 * @param array<string, int> $labels The counts, written as "a,b" => 3 or array<int,int>.
 * @param array<'a,b', array{a:int,b: int}> $shapes The shapes.
 * @param array<
 *     string,
 *     int
 * > $lines A type over several lines.
 * ```php
 * @var array<int,int> $example
 * ```
 */
function valid(array $labels, array $shapes, array $lines): void {}

class User extends Base
{
    /**
     * Returns a new one.
     *
     * @return self A copy.
     */
    public function copy(): self
    {
        if ($this->isFrozen) {
            return $this;
        }

        return clone $this;
    }

    /**
     * Returns another class.
     *
     * @return Base The user.
     */
    public function base(): Base
    {
        return $this;
    }

    /**
     * Yields, and has no return of its own.
     *
     * @return self The user.
     */
    public function inner(): self
    {
        $a = function () {
            return $this;
        };
    }
}

// === INVALID ===

/**
 * Print the totals.
 *
 * @param array< string, int > $totals The totals.
 * @param array<string,  int> $counts The counts, as "a,b".
 * @param ?array<string,int> $limits The limits.
 * @param int|list<array<string,int>> $sizes The sizes.
 * @param \Foo<'a,b' ,int> $foo The foo.
 * @throws Failure<int,string> Sometimes.
 */
function printTotals(array $totals, array $counts, ?array $limits, int|array $sizes, \Foo $foo): void {}

/**
 * Reads the rows.
 *
 * @extends Base<int,string>
 * @property array<int,string> $rows The rows.
 */
class Rows extends Base
{
    /** @var array< string,int > */
    private array $a;

    /**
     * Sets the name.
     *
     * @return self
     */
    public function setName(): self
    {
        return $this;
    }

    /**
     * Sets the name.
     *
     * @return Rows The same rows.
     */
    #[Pure]
    public function setOther(): self
    {
        $a = function (): int {
            return 1;
        };
        if ($b) {
            return parent::setOther();
        }

        return $this;
    }

    /**
     * Sets the name.
     *
     * @return \App\Rows|null
     */
    public function setFull(): ?self
    {
        return /* The same. */ $this;
    }
}
