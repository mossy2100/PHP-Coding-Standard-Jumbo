<?php

// === VALID ===

if ($a > 1) {
    $b = match ($c) {
        default => 1,
    };
}

while (next($items));

do {
    $a = fn() => 1;
} while ($a === null);

// === INVALID ===

if ($a) run();

// The statement's end is after a match, an anonymous class, a closure, or an arrow function.
if ($a > 1) $b = match ($c) {
    1 => 'one',
    default => 'other',
};
if ($a > 1) return new class {};
if ($a > 1) $b = [fn(int $x): int => $x + 1, 2];
if ($a > 1) $b = [function () {
    return 1;
}, 2];
if ($a > 1) $b = fn() => 1; // Why.
foreach ($a as $b)
    $c = match ($b) {
        default => 1,
    } + 1; /* Why,
        at length. */

// With an else, an elseif, and a do.
if ($a) $b = fn() => 1; else $b = fn() => 2;
if ($a)
    $b = fn() => 1; // One.
elseif ($c)
    $b = match ($d) { default => 2 };
else
    $b = new class {};
do $a = match ($b) { default => null }; while ($a === null);

// One in another is fixed from the inside out.
if ($a) if ($b) $c = match ($d) {
    default => 1,
};

function run(): void
{
    if ($a) $b = array_map(function ($c) {
        if ($c) return match ($c) { default => 1 };
        return 2;
    }, $d) + [match ($a) { default => 1 }];
}

// phpcs:set Jumbo.ControlStructures.InlineControlStructure error false
if ($a) $b = match ($c) { default => 1 };
// phpcs:set Jumbo.ControlStructures.InlineControlStructure error true
?>
<p><?php if ($a) echo match ($b) { default => 1 } ?></p>
