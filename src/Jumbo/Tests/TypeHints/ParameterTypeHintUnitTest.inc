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
