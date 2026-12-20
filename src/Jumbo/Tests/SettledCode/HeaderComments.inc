<?php

declare(strict_types=1);

// A comment after a split header's parenthesis, and one after its brace that's too long for the joined line.
if ( // Both must be ready.
    $alphaReady // The first.
    && $betaReady // The second.
) {
    run();
}

if (
    $alpha > $beta
) { // This comment would take the joined line past the limit, if the line's length counted it, which it doesn't.
    run();
}
