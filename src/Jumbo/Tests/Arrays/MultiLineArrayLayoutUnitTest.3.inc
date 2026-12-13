<?php

// An array that starts a split foreach or match header may start a line, as the header's first expression goes on the
// line after its (. Whether it does, or is hugged, is Jumbo.ControlStructures.ControlStructureSpacing's to decide.
foreach (
    [
        'alpha',
        'beta',
    ]
    as $item
) {
    run();
}

$result = match (
    [
        'alpha',
        'beta',
    ]
) {
    default => 'other',
};

// The bracket is still reported anywhere else.
$array =
    [
        'alpha',
        'beta',
    ];
