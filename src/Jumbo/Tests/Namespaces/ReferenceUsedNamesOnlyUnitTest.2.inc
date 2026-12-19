<?php

namespace Acme;

// The file calls PHP's file_get_contents(), so importing Safe's would change it: reported, not fixed. Another name in
// full on the same line isn't fixed either.
function settings(string $path): string
{
    if (!is_file($path)) {
        return file_get_contents(__DIR__ . '/defaults.json') ?: '{}';
    }

    return \Safe\file_get_contents($path) . \Vendor\other();
}

// No global use of the short name: fixed.
function other(): string
{
    return \Vendor\Text\trimmed(PHP_EOL) . \Vendor\Text\SEPARATOR;
}

// A constant whose short name is also used for the global one.
function eol(): string
{
    return PHP_EOL . \Vendor\Text\PHP_EOL;
}
