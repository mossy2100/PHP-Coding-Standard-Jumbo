<?php // After the open tag.

// === VALID ===

// On its own line.
    // Indented, on its own line.
$a = 1; // One space.
$b = 2; # One space, with a hash.
$c = foo(
    1, // After an argument.
);
$d = 4;/* A block comment isn't checked here. */
$f = 6;    // Lined up with the next.
$ff = 66;  // Lined up with the one before.

// === INVALID ===

$e = 5;// No space.
$g = 7;# No space, with a hash.
$h = foo(
    1,// After an argument.
);
if ($a) {// After a brace.
    $i = 8;
}
