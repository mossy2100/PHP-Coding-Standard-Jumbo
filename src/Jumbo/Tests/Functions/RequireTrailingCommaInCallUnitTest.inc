<?php

declare(strict_types=1);

namespace Vendor\Package;

// Valid: a trailing comma in a split call, and none needed on one line.
$a = strlen($b);
$a = max(
    $b,
    $c,
);

// A split call with no trailing comma.
$a = max(
    $b,
    $c
);
$a = $d->e(
    $b
);

// A first-class callable isn't an argument list, so its ... never takes a comma.
$a = strlen(...);
$a = strlen(
    ...
);
$a = $d->e(
    ...
);
$a = F::g(
    // Why.
    ...
);

// A spread argument is an argument.
$a = max(
    ...$b
);

// Valid: one argument split over lines doesn't split the list.
$app->get('/hello', function ($name) {
    return $name;
});
foo([
    1,
    2,
]);

// The comma goes before a comment, and after a heredoc's closing marker.
$a = max(
    $b,
    $c // Why.
);
$a = max(
    $b,
    <<<'EOT'
        Text.
        EOT
);

// The parameter list of a function that returns by reference, and of a set hook, aren't a call's arguments.
function &find(
    array $list,
    int $key
): int {
    return $list[$key];
}

class Hooked
{
    public string $a {
        set(
            string $value
        ) {
            $this->a = $value;
        }
    }
}
