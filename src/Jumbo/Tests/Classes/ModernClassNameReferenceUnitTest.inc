<?php

// === VALID ===

// The class using the trait may have no parent.
trait Describes
{
    public function a(): void
    {
        get_parent_class();
        get_parent_class($this);
    }
}

// A class with no parent, and an anonymous one in a class with one.
final class NoParent
{
    public function a(): void
    {
        \get_parent_class();
        get_parent_class($this);
    }
}

class Child extends Base
{
    public function a(): object
    {
        return new class {
            public function b(): void
            {
                get_parent_class();
            }
        };
    }
}

// Outside a class.
function a(): string
{
    return __CLASS__;
}

// === INVALID ===

final class Grandchild extends Child
{
    private const string NAME = __CLASS__;

    public function b(): object
    {
        get_class();
        get_class($this);
        get_called_class();
        get_parent_class();
        get_parent_class($this);
        array_map(static fn(): string => __CLASS__, []);

        return new class extends Base {
            public function c(): void
            {
                get_parent_class();
            }
        };
    }
}

trait Names
{
    public function a(): void
    {
        __CLASS__;
    }
}
