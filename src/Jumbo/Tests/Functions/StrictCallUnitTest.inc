<?php

// Valid.
$a = in_array($b, $c, true);
$a = array_search($b, $c, true);
$a = array_keys($c);
$a = array_keys($c, $b, true);
$a = \base64_decode($b, true);
$a = in_array($b, $c, strict: true);
$a = in_array(haystack: $c, needle: $b, strict: true);
$a = in_array($b, $c, $isStrict);
$a = in_array(...$d);
$a = in_array($b, ...$d);
$a = base64_decode(...);
$a = $object->in_array($b, $c);
$a = Foo::in_array($b, $c);
$a = new in_array($b, $c);

// Invalid: no strict argument.
$a = in_array($b, $c);
$a = IN_ARRAY($b, $c,);
$a = array_search($b, $c);
$a = array_keys($c, $b);
$a = \base64_decode($b);
$a = in_array(haystack: $c, needle: $b);
$a = array_search($b, match ($d) {
    1 => [1],
    default => [2],
});

// Invalid: the strict argument set to false.
$a = in_array($b, $c, false);
$a = in_array($b, $c, strict: false);
$a = in_array(strict: FALSE, needle: $b, haystack: $c);
$a = base64_decode($b, \false);
$a = in_array(match ($d) {
    1, 2 => 1,
    default => 2,
}, $c, false);
