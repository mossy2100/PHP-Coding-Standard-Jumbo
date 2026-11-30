<?php

// phpcs:set PERCS31.TypeHints.CompoundType joinSplitTypes true
// phpcs:set PERCS31.TypeHints.CompoundType maxLineLength 40
class Order
{
    // Valid: on one line, too long to join, or with a comment.
    public Customer|Guest $buyer;

    public CustomerAccount
        |GuestCheckoutSession $currentBuyer;

    public Customer // The usual one.
        |Guest $seller;

    // Invalid: a split type that fits on one line, a parameter's too.
    public Customer
        |Guest $payer;

    public function pay(
        Card
        |Cash $method,
    ): void {
    }

    /**
     * Doc types: one that fits joined, one too long, and one split after its |.
     *
     * @param Card
     *     |Cash $a
     * @param CustomerAccount
     *     |GuestSession $b
     * @param Card|
     *     Cash $c
     */
    public function refund($a, $b, $c): void
    {
    }

    /**
     * Doc types the doc parser can't read split: after a |, after a comma, in a shape, too long, and a description.
     *
     * @param int|
     *     string $a
     * @param list<int,
     *     int> $b
     * @param array{a: int,
     *     b: int} $c
     * @param array<CustomerAccount,
     *     Session> $d
     * @param int $e Ends in a pipe |
     *     and goes on.
     */
    public function parse($a, $b, $c, $d, $e): void
    {
    }
}
// phpcs:set PERCS31.TypeHints.CompoundType joinSplitTypes false
// phpcs:set PERCS31.TypeHints.CompoundType maxLineLength 120
