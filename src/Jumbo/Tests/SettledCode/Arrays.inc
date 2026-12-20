<?php

declare(strict_types=1);

// A comment before a key isn't a value.
$keyed = [
    'first' => 'a fairly long value so that this array will never fit on a line',
    /* Inline. */ 'second' => 'a fairly long value so that this array will never fit on a line',
];

// An annotation, then a blank line.
$annotated = [
    'first value that is fairly long so that this array will never fit on one line',
    'second value',
    // phpcs:ignore Generic.Foo -- Reason.

];

// An argument of an anonymous class.
$box = new class (
    [
        'first value that is fairly long so that this array will never fit on one line',
        'second value, which is also fairly long',
    ],
) {
    // ...
};

// A comma that starts a line, after a comment.
$comma = [
    'first value that is fairly long so that this array will never fit on one line' // Note.
    , 'second',
];

// A destructuring list too long for one line, whose `=` follows the closing bracket.
['customerName' => $customerName, 'customerEmail' => $customerEmail, 'customerPhoneNumber' => $customerPhoneNumber, 'customerAddress' => $customerAddress] = $this->customerRepository->findContactDetails($customerId);
