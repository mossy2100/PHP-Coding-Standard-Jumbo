<?php

declare(strict_types=1);

$sum = ($first + $second);
$sum .= ($first . $second);
$next = $list[($index + 1)];
$found = find($list, ($index + 1), ($last));
$found = find(start: ($index + 1));
$items = [($first + 1), ($last)];
$pairs = ['first' => ($first + 1), 'last' => ($last - 1)];
$double = static fn(int $x): int => ($x * 2);
$sizes = [($first) => 'first', ($second + 1) => 'second'];
$kind = match (true) {
    ($first > 1) => 'many',
    ($first < 0), ($first === 0) => 'none',
    default => 'one',
};
foreach (($list) as $item) {
    run($item);
}

$label = match ($size) {
    1 => ('one'),
    default => ('many'),
};
$isReady = (
    $first
    && $second
);
$isLong = ($firstCondition && $secondCondition && $thirdCondition && $fourthCondition && $fifthCondition && $sixthValue);
$isLonger = (
    $firstCondition && $secondCondition && $thirdCondition && $fourthCondition && $fifthCondition && $sixthCondition
    && $seventhCondition
);
$handler = (
    static function (int $x): void {
        run($x);
        run($x);
    }
);
if (($first > $second)) {
    echo('first');
    echo ($first), ($second);
}

for ($i = ($first + 1); ($i < $second); $i++) {
    print('x');
}

switch ($first) {
    case ($second + 1):
        run($first);
        break;

    case (
        $first > $second
        && $second > $thirdCondition
    ):
        run($second);
        break;

    case (
        $firstCondition && $secondCondition && $thirdCondition && $fourthCondition && $fifthCondition && $sixthValue
        && $seventhCondition
    ):
        run($third);
        break;
}

require_once(__DIR__ . '/bootstrap.php');

// Left alone.
$product = ($first + $second) * $third;
$either = ($first && $second) || $third;
$object = (clone($first))->value;
$pure = (
    #[Pure]
    static fn(int $x): int => $x * 2
);
$result = run(...) |> (static fn(callable $x): int => $x(1));
exit(1);
