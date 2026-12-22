<?php

$a = 1;


$b = 2; // A trailing comment.


$c = 3;

// A comment on its own line.



$d = 4;
# A hash comment.


// phpcs:ignore Generic.Files.LineLength -- Why.


$e = 5;
/* A block comment. */


$f = 6; // One blank line.

#region A region


$g = 7;

/*
 * Blank lines inside a block comment are part of it.


// The same.


 */
$h = 8;

// The blank lines in an empty body pass, as Jumbo.WhiteSpace.BlockBody reports the body.
function emptyBody(): void
{


}
