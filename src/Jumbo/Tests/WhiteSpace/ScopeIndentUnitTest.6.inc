<?php

// A comment between an array's elements is indented once past the line the array opens on.
function lists(): array
{
    $short = [
        'first',
        // Right.
        'second',
      // Too little, but more than the function's body.
        'third',
            // Too far.
        'fourth',
  // Less than the function's body.
        'fifth',
        [
            'a',
          // Nested, too little.
            'b',
                // Nested, too far.
        ],
        'k' => [
                // After a key, too far.
            'c',
        ],
        'sixth', // At the end of a line.
        foo(
            'x',
              // In a call, not an array, so only at least.
        ),
          /* A block comment, too far. */
        /**
         * A docblock, right.
         */
        'seventh',
    ];
    $long = array(
        'a',
          // Too far, in array().
    );
    $empty = [
            // The only line, too far.
    ];

    return [$short, $long, $empty];
}
