<?php

// The split layout checks, on signatures that would otherwise be joined.
// phpcs:disable Jumbo.Functions.FunctionDeclaration.ShouldBeSingleLine

// === VALID ===

// A comment after the opening brace.
$counter = static function (int $count): int { // Start from one.
    return $count + 1;
};

function counter(int $count): int
{ // Start from one.
    return $count + 1;
}

function splitCounter(
    int $count,
): int { /* Start from one. */ // Then add.
    return $count + 1;
}

// A list on one line, beside one that's split.
$format = static function (
    string $messageTemplate,
    bool $escapeHtml,
) use ($locale, $fallback): string {
    return $messageTemplate;
};

$format = static function (string $messageTemplate, bool $escapeHtml) use (
    $locale,
    $fallback,
): string {
    return $messageTemplate;
};

// === INVALID ===

$counter = static function (int $count): int { /* Start from one. */ return $count + 1;
};

$format = static function (
    string $messageTemplate, bool $escapeHtml,
) use ($locale, $fallback): string {
    return $messageTemplate;
};
