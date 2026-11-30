<?php

// === VALID ===

class Valid
{
    // A hook on a promoted parameter: the signature is left as it is, as the parent's fix would break it.
    public function __construct(
        public string $name { set => ucfirst($value); },
    ) {
    }

    // A token with a line break in it: the parent's fix would break the code, or change the string's value.
    public function comment(
        int $x, // The x.
        int $y,
    ): void {
    }

    public function string(
        string $s = 'line one
line two',
    ): void {
    }

    public function heredoc(
        string $s = <<<'TEXT'
            text
            TEXT,
    ): void {
    }
}

// === INVALID: the parent's checks still run ===

class Invalid
{
    public function short(
        int $a,
    ): void {
    }
}
