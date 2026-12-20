<?php

// phpcs:set Jumbo.WhiteSpace.DuplicateSpaces ignoreSpacesBeforeComment false
// With ignoreSpacesBeforeComment off, lined-up comments after code are reported, as by the parent.
$a = 1;    // Lined up.
$bb = 22;  // Lined up.
$c  = 3;

// phpcs:set Jumbo.WhiteSpace.DuplicateSpaces ignoreSpacesBeforeComment true

// The default: the spaces before a comment after code are allowed, and so are lined-up tags in a docblock.
$d = 4;    // Lined up.
$ee = 55;  # Lined up, with a hash.
$f = 6;    /* A block comment. */

// Other runs of spaces are still reported.
$g  = 7;   // After a run.
foo($h,  $i);

/**
 * Lined  up.
 *
 * @param int    $a  The first.
 * @param string $bb The second.
 */
function linedUp(int $a, string $bb): void {}
