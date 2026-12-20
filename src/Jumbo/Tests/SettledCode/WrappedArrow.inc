<?php

declare(strict_types=1);

// A comment before an arrow function's wrapped arrow.
$double = static fn(int $value): int // Twice the value.
    => $value * 2;
