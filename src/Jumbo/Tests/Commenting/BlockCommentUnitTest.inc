<?php

// === VALID ===

/*
Text at the same indent as the opener.

A blank line is allowed.
    Indented further is allowed.
*/

/* Text on the opener's line
and on the closer's line. */

/*
 * A star on each line.
 */

/* On one line. */

/** A docblock isn't checked.*/

/*
* A list,
    * with another inside it.
*/

/**
   * Nor is one over several lines.
       */

if ($a) {
    /*
    Indented with the code.
    */
    $b = /* something */ $a->eatMeal();
    $c = foo(/* none */ $a, $b /* first */, [/* x */ 1]);
    $d = $c; /* After a statement. */
}

// Where there's code after a comment, the space each side of it isn't checked. More than one may come before it.
$g = 2;    /* Four spaces before. */
$h = $a/* No space before or after. */->b;
$i = $a   /* Three spaces either side. */   ->b;

// === INVALID ===

if ($a) {
    /*
  Indented too little.
    */
    $b = 1;

    /*
    The closer is too far right.
        */
    $c = 2;

    /*
     * A star on each line, with the closer too far right.
       */
    $d = 3;

    /* Text on the opener's line
  and too little indent on the closer's. */
    $e = 4;
}

/*No space inside.*/
/*  Two spaces inside.  */

if ($a) {
    /*
         * Stars further in than the opener,
         * as when the opener has moved.
    */
    $f = 5;

    /*
foreach ($b as $c) {
    foo($c);
}
    */
    $g = 6;

    /* Stars that don't line up,
    * one way
      * or the other. */
    $h = 7;
}

/*
 * A star on each line, with the closer under the opener.
*/

$i = 8;/* No space before. */
$j = foo(/* No space before. */
    1,/* After a comma. */
);
