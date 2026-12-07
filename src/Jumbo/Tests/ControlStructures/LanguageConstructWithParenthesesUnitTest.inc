<?php

// === VALID ===

echo 'x';
exit();
die();
exit(1);

// The parentheses around a closure with attributes, which go on lines of their own.
return (
    #[Pure]
    static fn(int $x): int => $x
);

// === INVALID: the parent's checks still run ===

echo('x');
print('x');
