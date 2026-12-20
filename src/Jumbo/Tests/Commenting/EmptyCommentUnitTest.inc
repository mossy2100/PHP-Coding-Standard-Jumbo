<?php

// === VALID ===

// Two paragraphs.
//
// With an empty line between them.

/*****************/
/* Opening times */
/*****************/

/* *** */

/*
 * Text over several lines.
 */

/** @var int $a */
$a = 1;

// === INVALID ===

//

/**/

/** */

/***/

/*
 *
 */

/************
 *
 ************/
function a(): int
{
    $a = 1; //
    foo(/**/);
    foo( /* */$a);

    /**/$b = 2;
    if ($a) {
        return/**/9;
    }

    return /* */$b;
}
