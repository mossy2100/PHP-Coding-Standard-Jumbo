<?php

// Valid: on one line, too long to collapse, or a comment.
class A implements B, C
{
    public int $d;
}
class Abcdefghijklmnopqrstuvwxyz implements
    Bbcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz,
    Cbcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyz,
    Dbcdefghijklmnopqrstuvwxyz
{
    public int $e;
}
class F implements
    // Why.
    G
{
    public int $h;
}

// Invalid: all of these fit.
class I implements
    J,
    K
{
    public int $l;
}
interface M extends
    N,
    O
{
    public function p(): void;
}
enum Q: int implements
    R,
    S
{
    case T = 1;
}
$u = new class implements
    V,
    W
{
    public int $x;
};

// An empty body, whose `{}` goes on the header's line: one character too long, and just fits.
final class Yxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx implements
    Countable,
    Stringable
{
}
final class Zxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx implements
    Countable,
    Stringable
{
}

// An anonymous class, whose `{` goes there: one character too long, and just fits.
$a = new class extends Bxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx implements
    Countable,
    Stringable
{
    public int $x;
};
$b = new class extends Bxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx implements
    Countable,
    Stringable
{
    public int $x;
};
