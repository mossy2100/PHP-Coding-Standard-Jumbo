<?php

declare(strict_types=1);

$fits = #[A] #[B] static fn($x) => $x;
$closure = (
    #[A]
    #[B]
    static function ($x): void {
        run($x);
    }
);
$handlers = [
    'save' => (
        #[A]
        #[B]
        static function ($x): void {
            run($x);
        }
    ),
];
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
