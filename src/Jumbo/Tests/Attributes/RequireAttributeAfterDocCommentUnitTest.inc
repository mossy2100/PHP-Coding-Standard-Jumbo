<?php

// === VALID ===

/**
 * A marker.
 */
#[Marker] // Why.
final class A {}

#[Marker]
// Not a docblock.
final class B {}

// === INVALID ===

#[Marker]
/**
 * A marker.
 */
final class C
{
    // After a comment at the end of the attribute's line.
    #[Column] // Why.
    /**
     * The size.
     */
    public int $size = 1;

    // After two attributes, with a comment after the first.
    #[Column] // Why.
    #[Label]

    /**
     * The width.
     */
    public int $width = 1;

    public function run(
        #[SensitiveParameter]
        /** The value. */
        int $x,
    ): void {}
}

// The docblock shares a line with code, or the attribute does: not fixable.
#[Marker]
/** A marker. */ final class D {}

function e(#[SensitiveParameter] /** The value. */ int $x): void {}

function f(#[SensitiveParameter]
    /** The value. */
    int $x): void {}
