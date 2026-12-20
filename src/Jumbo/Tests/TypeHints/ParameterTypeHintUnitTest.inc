<?php

// === VALID ===

class Valid
{
    // A hook on a promoted parameter: its $value isn't another parameter.
    public function __construct(public string $name { set => ucfirst($value); })
    {
    }
}

// === INVALID: the parent's checks still run ===

function untyped($value): void
{
}

// === A method that may override another: reported, not fixed ===

class Model
{
    public function setValue($value): void
    {
    }
}

class Order extends Model
{
    /**
     * @param string $value The value.
     */
    public function setValue($value): void
    {
    }

    /**
     * @param string $value The value.
     */
    public function __construct($value)
    {
    }

    /**
     * @param string $value The value.
     */
    private function store($value): void
    {
    }
}

trait Greets
{
    /**
     * @param string $name The name.
     */
    public function greet($name): void
    {
    }
}

// Overrides nothing: fixed.
final class Single
{
    /**
     * @param string $name The name.
     */
    public function greet($name): void
    {
    }
}

// A hook that uses $this outside a call: skipped.
class PromotedGetHook
{
    public function __construct(public string $name { get => $this->name; })
    {
    }
}

// Not fixed: a doc type PHP rejects as a native one.
/**
 * @param value-of<Status> $status The status.
 */
function setStatus($status): void {}

/**
 * @param object|Order $order The order.
 * @param string $note The note.
 */
function setOrder($order, $note): void {}

/**
 * @param true|false $a The first.
 * @param iterable<int>|\Traversable<int> $b The second.
 * @param never $c The third.
 * @param int&string $d The fourth.
 * @param static $e The fifth.
 */
function rejected($a, $b, $c, $d, $e): void {}

// Fixed.
/**
 * @param non-empty-string|null $a The first.
 * @param \Countable&\Traversable $b The second.
 */
function accepted($a, $b): void {}
