<?php

// phpcs:set Jumbo.Attributes.AttributesOrder orderAlphabetically true
// phpcs:set Jumbo.Attributes.AttributesOrder order[]
// === VALID ===

#[Alpha] // Why Alpha.
#[Beta(
    1,
)]
#[Zed]
final class A {}

#[Zed]
final class B {}

// === INVALID ===

#[Zed]
#[Alpha(
    1,
)]
#[Beta]
final class C {}

// A comment that ends a block's line goes with the block.
#[Zed]
#[Alpha] // Why Alpha.
final class D
{
    #[Zed] // Why Zed.
    #[Beta]
    #[Alpha] /* Why Alpha. */ // And why.
    public int $a = 1;

    #[Zed] /* Why Zed. */
    #[Alpha] // Why Alpha.
    public int $b = 1;

    public function e(#[Zed] #[Alpha] int $x): void {}
}

// A comment on a line of its own, or before code on its line: not fixable.
#[Zed]
// Why Alpha.
#[Alpha]
final class F {}

#[Zed] /* Why. */ #[Alpha]
final class G {}

#[Zed] #[Alpha] // Why.
final class H {}

#[Zed] // Why Zed.
#[Beta] #[Alpha]
final class I {}
