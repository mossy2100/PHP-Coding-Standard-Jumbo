<?php

// At least one space each side of a =>, as PER Coding Style 3.1 requires no more.
// phpcs:set Jumbo.WhiteSpace.ArrowSpacing allowSeveralSpaces true

// At least one space each side of an array's =>, so arrows may be lined up.
$valid = [
    'a'   => 1,
    'bcd' => 2,
];
$alsoValid = ['a'  =>  1, 'b' => 2];

// No space on one side, or either.
$invalid = ['a'=>1, 'b' =>2, 'c'=> 3];

// A match arm's => needs at least one space each side too, so arms may be lined up.
$value = match ($x) {
    1       => 'one',
    2       =>  'two',
    default => 'many',
    3=>'three',
};

// End of the arrays.
// End of the file.

// A yield's => needs at least one space each side, as an array's does.
function generate(): iterable
{
    yield 'a'=>1;
    yield 'b'   =>   2;
}
// phpcs:set Jumbo.WhiteSpace.ArrowSpacing allowSeveralSpaces false
