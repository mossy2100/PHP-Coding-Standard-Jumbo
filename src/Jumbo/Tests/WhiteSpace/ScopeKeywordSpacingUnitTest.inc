<?php

// Valid: one space, with or without a comment on the line.
final class Valid
{
    private static int $count = 0;

    public /* Why. */ static int $total = 0;

    public static function make(): static // Why.
    {
        return new static // Why.
            ();
    }
}

// Two spaces, and a line break.
final  class Invalid
{
    private
        static int $count = 0;
}

// A comment and a line break after a modifier, which isn't fixed.
abstract // Why.
class Commented
{
    public // Why.
    static function handle(): void {}

    private
    // Why.
    static int $count = 0;

    public function __construct(
        private // Why.
        readonly int $a,
    ) {}

    use A {
        hello as private // Why.
            hi;
    }
}
