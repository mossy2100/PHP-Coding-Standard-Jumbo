<?php

namespace App;

use Vendor\Sub;
use function Vendor\Text\format;
use function Vendor\Text\member;
use function Vendor\Text\unused;
use const Vendor\Database\COLUMN_NAME;
use const Vendor\Database\HEREDOC_KEY;
use const Vendor\Database\lower_case;

// A constant, a function, or a namespace used only in a string's embedded expression is used.
function describe(array $row, callable $show, object $item): string
{
    $text = "Name: {$row[COLUMN_NAME]}, {$show(format('1'))}, {$show(Sub\run())}.";
    $text .= <<<TEXT
        Key: {$row[HEREDOC_KEY]}
        TEXT;

    // A member after -> or ::, and a constant in another case, are not.
    return $text . "{$item->member} {$row[\App\Item::unused]} {$row[LOWER_CASE]}";
}
