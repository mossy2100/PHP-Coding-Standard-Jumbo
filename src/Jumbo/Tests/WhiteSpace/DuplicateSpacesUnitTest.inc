<?php

// The default: lined-up comments after code are reported, as by the parent.
$a = 1;    // Lined up.
$bb = 22;  // Lined up.
$c  = 3;

// phpcs:set Jumbo.WhiteSpace.DuplicateSpaces ignoreSpacesBeforeComment true

// With ignoreSpacesBeforeComment on, the spaces before a comment after code are allowed.
$d = 4;    // Lined up.
$ee = 55;  # Lined up, with a hash.
$f = 6;    /* A block comment. */

// Other runs of spaces are still reported.
$g  = 7;   // After a run.
foo($h,  $i);
