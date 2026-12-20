<?php

// === VALID ===

/*********************
 * Opening hours
 *********************/

/**
 * Get the opening hour.
 */
function getOpeningHour(): void {}

/***** Closing hours *****/

/**
 * Get the closing hour.
 *
 * ***** Notes *****
 ***** More notes *****
 */
function getClosingHour(): void {}

/***********************/
/***********************/
function afterDivider(): void {}

/**
 * Has a docblock.
 */
/*** A heading in the way ***/
function hasDocBlock(): void {}

// === INVALID ===

/*** A heading before it. ***/

/***
 * A star too many at the start,
 * and at the end.
 **/
function starTooMany(): void {}

/** Text on the line of the opener.
 * More text.
 */
function contentAfterOpen(): void {}

/**
   Text with no star.
 */
function noStar(): void {}

/**
  * A star too far in.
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

$hours = [
    'weekday' => [
        /** Sundays are in the next list.
         * @see $sundays
         * @var int $opens
       */
        'opens' => 9,
    ],
];

/**
 * A list of:
 *
 * - One thing.
 *- Another, with no space after the star.
 */
function list_of(): void {}
