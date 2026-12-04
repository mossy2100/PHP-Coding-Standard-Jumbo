<?php

// The pipe operator (PHP 8.5), which PHP 8.4 reads as | and >: neither is spaced, so a fix doesn't split it.
$result = $value |> strlen(...);
$result = $value
    |> trim(...)
    |> strlen(...);
