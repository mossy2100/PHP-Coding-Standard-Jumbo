<?php
// The sniff's defaults.
// The pipe operator, PHP 8.5 only.

// === VALID ===

$a = $b |> trim(...);
$a = $b
    |> trim(...);

// === INVALID ===

$a = $b|>trim(...);
$a = $b  |>  trim(...);
