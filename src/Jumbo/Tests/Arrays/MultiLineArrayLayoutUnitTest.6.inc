<?php

// === VALID ===

$valid = [
    1,
    2,
];

$singleLine = [1, 2];

$blankBetweenValues = [
    1,

    2,
];

$comment = [
    1, // A note.
    // Another note.
];

$blankBeforeComment = [
    1,

    // A note.
];

// A destructuring assignment isn't an array declaration.
[
    $a,
    $b,

] = $c;

foreach ($d as [
    $e,

]) {
    echo $e;
}

// === INVALID ===

$oneBlank = [
    1,
    2,

];

$twoBlank = [
    1,
    2,


];

$keyed = [
    'a' => 1,

];

$long = array(
    1,

);

$nested = [
    [
        1,

    ],
];

$comment = [
    1,
    // A note.

];

// A blank line after the opening bracket, then two, the long array syntax, and a comment first.
$blankAfterOpener = [

    1,
];

$twoAfterOpener = [


    'a' => 1,
];

$longAfterOpener = array(

    1,
);

$commentFirst = [

    // A note.
    1,
];

// A comment that ends the bracket's line is part of that line: a line comment, then a block comment, with two blank
// lines.
$commentOnBracketLine = [ // A note.

    1,
];

$blockCommentOnBracketLine = [ /* A note. */


    1,
];

// A comment on the line after the bracket's comment is the first thing in the array.
$commentAfterComment = [ // A note.
    // Another.

    1,
];

// A blank line after an annotation.
$annotationLast = [
    1,
    // phpcs:ignore Generic.Foo -- Reason.

];

// Valid: an empty array is left to Squiz.Arrays.ArrayDeclaration.
$empty = [

];
