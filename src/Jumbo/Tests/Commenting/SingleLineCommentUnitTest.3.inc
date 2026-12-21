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
$dd = [
    1,// After a comma, which Universal.WhiteSpace.CommaSpacing checks.
];
$f = 6;    // Lined up with the next.
$ff = 66;  // Lined up with the one before.

//   More than one space, as in a list.
//
////////////////////
// Between two lines of slashes.
////////////////////

// === INVALID ===

$e = 5;// No space.
$g = 7;# No space, with a hash.
$h = foo(
    1// After an argument.
);
if ($a) {// After a brace.
    $i = 8;
}
//No space after the slashes.
///Three slashes.
//////// A heading ////////
if ($a) {
    $j = 9;
} //After a closing brace.
$k = 10;//Neither space.
#No space after a hash: HashComment's fix adds it.
