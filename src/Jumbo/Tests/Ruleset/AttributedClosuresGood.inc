<?php

declare(strict_types=1);

$doubled = array_map(
    #[Pure]
    static fn(int $x): int => $x * 2,
    $items,
);
usort(
    $items,
    #[A]
    #[B]
    static function ($a, $b) use (&$calls): int {
        run($a);
        return $a <=> $b;
    },
);
$items->each(
    callback: (
        #[Pure]
        static function ($item): void {
            run($item);
            run($item);
        }
    ),
);
$items->each(
    callback: static function ($item): void {
        run($item);
        run($item);
    },
);
$fits = (
    #[A]
    #[B]
    static fn($x) => $x
);
$oneLine = (
    #[A]
    #[B]
    static fn($x) => $x
);
$notIndented = (
    #[A]
    #[B]
    static fn($x) => $x
);
$closure = (
    #[A]
    #[B]
    static function ($x): void {
        run($x);
        run($x);
    }
);
$handlers = [
    'save' => (
        #[A]
        #[B]
        static function ($x): void {
            run($x);
            run($x);
        }
    ),
    'load' => (
        #[Pure]
        static fn(int $x): int => $x
    ),
];
$callbacks = [
    #[Pure]
    static fn(int $x): int => $x,
    'strlen',
];
$chosen = $flag
    ? $default
    : (
        #[Pure]
        static fn(int $x): int => $x * 3
    );
$pureCallbackForTheThing = (
    #[Attribute1]
    #[Attribute2]
    static fn(int $value): int => $value * $value + $value * 3 + $value ** 2 + $value * 4
);
$p = (
    #[Attribute1]
    #[Attribute2]
    static fn(int $value): int => $value * $value + $value * 3 + $value ** 2 + $value * 4
)(5) + 100;
$called = (
    #[Pure]
    static fn(int $x): int => $x * $x
)(5) + 100;
$make = static function (): Closure {
    run(1);
    return (
        #[Pure]
        static fn(int $x): int => $x * 2
    );
};
