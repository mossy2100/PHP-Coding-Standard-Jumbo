<?php

declare(strict_types=1);

namespace App;

////////////////////
// Opening times
////////////////////

$opens = 9;// The hour.
///Closing time.
$closes = [
    17,// On weekdays.
    12,/* On Saturdays. */
];/* The hours. */

/*****************/
/* Opening times */
/*****************/

if ($opens) {
    $opens = 8;
} //Closed on Mondays.

if ($closes) {
        /*
         * Open on every day of the week.
         * The hours are:
         */
    $opens = 9;

    /*
foreach ($days as $day) {
    printHours($day);
}
    */
    $opens = 10;
}

/*********************
 * Opening hours
 *********************/

/**
 * Get the opening hour.
 *
 * @return int The hour.
 */
function getOpeningHour(): int
{
    return/**/9;
}

/*** Closing hours ***/

/*** Get the closing hour. ***/
function getClosingHour(): int
{
    $hours = [
        'weekday' => [
            /** Sundays are in the next list.
             * @see $sundays
             */
            'opens' => 9,
        ],
    ];

    return $hours['weekday']['opens'];
}

foo(// The first.
    1,
    2,
);
foo(/* The first. */
    1,
    2,
);
foo(/**/);

/**
  * Adds a label to a class.
*/
trait HasLabel
{
    /**
      * The label.
    */
    #[Column]
    public string $label = '';
}

/**
  *The size limit.
*/
const LIMIT = 10;
