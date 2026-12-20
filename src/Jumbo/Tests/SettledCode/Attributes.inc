<?php

declare(strict_types=1);

// A comment in each place one can come between an attribute and what it's on, or inside it.

#[Entity(/* Options to come. */)]
final class Order
{
    #[Column]
    // Stored in cents.
    public int $total = 0;

    #[Zed]
    #[Alpha] // Why Alpha.

    /**
     * The size.
     */
    public int $size = 1;

    public function run(#[SensitiveParameter] /** The value. */ int $x): int
    {
        return $x;
    }
}
