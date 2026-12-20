<?php

namespace App;

// === VALID ===

/**
 * A documented class.
 */
class Documented
{
    /**
     * Two related constants, sharing a docblock.
     */
    public const int A = 1;
    public const int B = 2;

    /**
     * A property.
     */
    public int $count = 0;

    /**
     * A property with hooks, which need no docblock.
     */
    public int $total {
        get => $this->count;
    }

    /**
     * A constructor with a promoted property.
     *
     * @param int $id The id.
     */
    public function __construct(public int $id) {}

    /**
     * A method, with an annotation between it and its docblock.
     */
    // phpcs:ignore Generic.Something
    public function method(): void
    {
        $closure = function (): void {};
        $arrow = fn(): int => 1;
        $object = new class {
            public int $a = 0;

            public function undocumented(): void {}
        };
    }
}

/**
 * An enum, whose cases need no docblock.
 */
enum Suit
{
    case Hearts;
    case Spades;
}

// === INVALID ===

class Undocumented
{
    public const int C = 3;

    public int $d = 0;

    public function method(): void {}
}

interface Shape
{
    public function area(): float;
}

trait Helps
{
}

enum Colour
{
}

function undocumented(): void {}

const GLOBAL_CONSTANT = 1;

/**
 * A parent class.
 */
class Base
{
    /**
     * The name.
     */
    public string $name = '';

    /**
     * Describe it.
     */
    public function describe(): string
    {
        return '';
    }
}

/**
 * A child class.
 */
final class Child extends Base implements Shape
{
    public string $name = 'child';

    public function describe(): string
    {
        return 'child';
    }

    public function area(): float
    {
        return 0.0;
    }

    #[\Override]
    public function elsewhere(): void {}
}

/**
 * A parent class with a promoted property.
 */
class Tally
{
    /**
     * Make one.
     */
    public function __construct(public int $count = 0) {}
}

/**
 * A child class.
 */
final class ChildTally extends Tally
{
    public int $count = 1;
}

/**
 * A child class with comments above its methods.
 */
final class CommentedChild extends Base
{
    private string $name = 'private';

    // phpcs:ignore Jumbo.NamingConventions.ValidFunctionName
    public function describe(): string
    {
        return $this->name;
    }

    #[\Override] // Called by the shop.
    public function elsewhere(): void {}

    public int $count = 0; // The count.
    #[\Override]
    /* Called by the shop,
       and the stall. */
    public function nowhere(): void {}
}
