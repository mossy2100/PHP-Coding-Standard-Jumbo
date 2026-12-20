<?php

declare(strict_types=1);

// A protected constant in an enum, which is made private, so it can't be final.

enum Suit
{
    case Hearts;

    final protected const self Wild = self::Hearts;

    protected const self Other = self::Hearts;
}
