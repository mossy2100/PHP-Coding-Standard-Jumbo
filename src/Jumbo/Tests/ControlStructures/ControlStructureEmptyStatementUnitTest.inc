<?php

// === VALID ===

while (next($items)) {}

do {
    run();
} while ($ready);

// The while that ends a do loop with no braces isn't a loop with no body.
do
    $i++;
while ($i < 10);

do run(); while ($ready);

do if ($ready) {
    run();
} while ($other);

do do $i++; while ($ready); while ($other);

if ($ready) {
    run();
} elseif ($other) {
    run();
} else {}

if ($ready) {
    run();
} else if ($other) {
    run();
}

// === INVALID ===

while (next($items));
for ($i = 0; $i < 10; $i++);
foreach ($items as $item);
if ($ready);

if ($ready) {
    run();
} elseif ($other);

if ($ready) {
    run();
} else;

if ($ready) {
    run();
} else ;

if ($ready) {
    run();
} else /* Why. */ ;

// Another else after it, which would then belong to the outer if, so it's left to a person.
if ($ready)
    if ($other) run(); else;
else stop();
