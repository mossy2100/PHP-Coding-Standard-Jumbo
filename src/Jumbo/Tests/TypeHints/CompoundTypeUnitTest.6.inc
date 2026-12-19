<?php

// phpcs:set Jumbo.TypeHints.CompoundType joinSplitTypes true
// phpcs:set Jumbo.TypeHints.CompoundType maxLineLength 40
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
class SplitDocTypes
{
    /**
     * A comment would hide what's joined after it. A quoted bracket isn't one, so only the description is split.
     *
     * @param array{
     *     a: int, // The (first.
     *     b: int,
     * } $a
     * @param '>'|'>=' $b The operator,
     *     which is > by default.
     * @param array{
     *     a: int,
     *     b: int,
     * } $c
     * @param Card
     *     |(callable(): int) $d
     */
    public function join($a, $b, $c, $d): void
    {
    }

    /**
     * The lines of a split type that's too long to join.
     *
     * @param CustomerAccount|GuestSession
     *     |StaffAccount $a Two on a line.
     * @param CustomerAccount|
     *     GuestCheckoutSession $b At the end.
     * @param CustomerAccount
     *     |(GuestCheckoutSession
     *     &StaffAccountCheckoutSession) $c
     * @param CustomerAccount
     *     |GuestCheckoutSession $d Right.
     */
    public function lines($a, $b, $c, $d): void
    {
    }
}

// phpcs:set Jumbo.TypeHints.CompoundType joinSplitTypes false
// phpcs:set Jumbo.TypeHints.CompoundType maxLineLength 120
