<?php

// Valid: on one line, or a comment.
$a = new class implements B, C {
    public int $d;
};
$e = new class implements
    // Why.
    F
{
    public int $g;
};

// Invalid: fits on one line.
$u = new class implements
    V,
    W
{
    public int $x;
};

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
