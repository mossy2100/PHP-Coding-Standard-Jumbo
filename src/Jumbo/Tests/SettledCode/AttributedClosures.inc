<?php

declare(strict_types=1);

// Two closures with attributes, joined by an operator.
$pipe = 3 |> (#[Pure] static fn(int $v): int => $v * 2) |> (#[Pure] static fn(int $v): int => $v + 1);
$calls = f(#[A] static fn(): int => 1) . g(#[B] static fn(): int => 2);
