<?php

// A line indented 1 to 3 spaces too far, which the parent rounded down to the right level.
function partLevels(): int
{
    $a = 1;
     $b = 2;
      $c = 3;
       $d = 4;
    if ($a) {
        $e = 5;
          $f = 6;
    }

    return $a;
}

// A comment indented too far isn't checked by default.
function commentsOff(): int
{
    $a = 1;
        // Too far.
    return $a;
}

// phpcs:set Jumbo.WhiteSpace.ConsistentIndent checkComments true
function commentsOn(): int
{
    $a = 1;
        // Too far.
          # Too far.
        /* Too far, and not fixed,
           as it's on two lines. */
        /** Too far, a docblock on one line. */
    // Level with the code.
    $f = function () use ($a) {
        $b = $a;
            // Too far, in a closure.
        return $b;
    };

    return $a;
}

function docBlocksOn(): int
{
    $a = 1;
        /**
         * Too far, over several lines, which all move.
         *
         *   Indented text keeps its indent.
         */
    $b = 2;

    return $a + $b;
}

$top = 1;
    // Too far at the top level.
    /**
     * And a docblock before a class.
     */
class Top
{
}
// phpcs:set Jumbo.WhiteSpace.ConsistentIndent checkComments false
