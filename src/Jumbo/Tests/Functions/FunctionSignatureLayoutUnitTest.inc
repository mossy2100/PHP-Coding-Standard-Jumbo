<?php

// Valid: on one line, split and too long to join, or split with a comment, a hook, a multi-line string or a heredoc.
function a(int $b): void
{
    foo();
}
function abcdefghijklmnopqrstuvwxyz(
    int $abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz,
    int $bbcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz,
): void {
    foo();
}
function f(
    // Why.
    int $g,
): void {
    foo();
}
class Valid
{
    public function __construct(
        public string $name { set => ucfirst($value); },
    ) {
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

// Valid: a closure whose line, with its ` {`, would be 121 characters.
$f = function (
    $cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc,
) {
    return 1;
};

// Invalid: all of these fit.
function h(
    int $i,
): void {
    foo();
}
function j(
    A
    |B $k,
): void {
    foo();
}
function l(int $m): A
    |B {
    foo();
}
$n = function (
    $o,
) {
    return 1;
};
$p = function () use (
    $q,
) {
    return 1;
};
$r = function (
    $s,
) use (
    $t,
): int {
    return 1;
};
function u(
    #[V]
    int $w,
): void {
    foo();
}
abstract class Invalid
{
    public function short(
        int $a,
    ): void {
    }

    abstract public function area(
        int $wide,
    ): int;
}
$x = fn(
    int $y,
): int => $y * 2;

// Invalid: a function whose line is 120 characters, without its `{`.
function eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee(
    int $a,
): void {
    foo();
}
