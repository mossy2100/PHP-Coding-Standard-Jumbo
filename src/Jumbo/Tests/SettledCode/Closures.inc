<?php

declare(strict_types=1);

$format = static function (string $messageTemplate, array $replacementValues, bool $escapeHtml) use ($locale, $fallback) {
    run($messageTemplate, $replacementValues, $escapeHtml);
    run($locale, $fallback);
};

$counter = static function (int $count): int { // Start from one.
    $count++;

    return $count;
};
