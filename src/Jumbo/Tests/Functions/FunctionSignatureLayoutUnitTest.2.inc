<?php
// phpcs:set Jumbo.Functions.FunctionSignatureLayout maxLineLength 40

// Valid: fits, no items to split, split and too long to join, and an arrow function whose `=> body` isn't counted.
function short(int $a): int
{
    return $a;
}
function abcdefghijklmnopqrstuvwxyzabcdef(): int
{
    return 1;
}
function long(
    int $alphabetical,
    int $betamaxing,
): void {
}
$f = fn(int $alpha): int => $alpha * $alpha * $alpha;

// Invalid: a function, an abstract method, an interface method, an arrow function, and items with commas in them.
function product(int $alpha, int $beta): int
{
    return $alpha * $beta;
}
abstract class Shape
{
    abstract public function area(int $wide, int $high): int;
}
interface Sized
{
    public function size(int $wide, int $high): int;
}
$f = fn(int $alphabetical, int $beta): int => 1;
function defaults(array $a = [1, 2], int ...$b): void
{
}

// Invalid: closures, splitting the wider list, then the other, then both, the parameters on a tie.
$f = function ($alpha, $beta) use ($gamma) {
    return 1;
};
$f = function ($a) use ($alpha, $beta, $gamma) {
    return 1;
};
$f = function ($alpha, $beta, $gamma) use ($delta, $epsilon, $zeta, $theta) {
    return 1;
};
$this->h = static function ($a, $b) use ($cc, $dd) {
    return 1;
};
$f = function ($alpha, $beta) use ($gamma, $delt) {
    return 1;
};
$f = function () use ($alphabetical, $beta) {
    return 1;
};

// Invalid, not fixed: a comment, and a promoted property's hook.
function why(int $alpha /* Why. */, int $b): int
{
    return 1;
}
class Named
{
    public function __construct(public string $name { set => ucfirst($value); })
    {
    }
}

// Invalid: the commas in an attribute block don't start a new item.
function check(#[A, B(1, 2)] string $alpha): bool
{
    return true;
}

// phpcs:set Jumbo.Functions.FunctionSignatureLayout maxLineLength 120
