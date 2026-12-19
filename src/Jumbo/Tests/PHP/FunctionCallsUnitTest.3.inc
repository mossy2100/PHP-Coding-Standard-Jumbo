<?php

// A polyfill's own function would call itself, but a call outside it is to the global function.
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return strpos($haystack, $needle) !== false;
    }
}

$a = strpos($b, $c) !== false;
