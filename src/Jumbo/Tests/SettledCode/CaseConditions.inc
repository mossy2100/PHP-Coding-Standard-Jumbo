<?php

declare(strict_types=1);

// A case condition that only a closure, a match, or a comment splits over lines.
switch (true) {
    case array_any($items, static function (int $x): bool {
        $y = $x * 2;

        return $y > 10;
    }):
        run();
        break;
    case match ($size) {
        1 => true,
        default => false,
    }:
        run();
        break;
    case in_array($a, [
        'a', // First.
        'b',
    ], true):
        run();
        break;
}
