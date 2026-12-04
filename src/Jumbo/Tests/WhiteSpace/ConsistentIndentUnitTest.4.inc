<?php

// === VALID ===

switch ($a) {
    case 1:
        break;

        deadButLevel();
    default:
        return foo(
            1,
        );

        alsoLevel();
}

// === INVALID ===

switch ($b) {
    case 1:
        break;

                foo();
    case 2:
        return;

    bar();
    default:
        break;
}
