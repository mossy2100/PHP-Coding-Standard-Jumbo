<?php

// Valid: a value wrapped after its =>, in a nested array, a heredoc, and after elements with a closure, an arrow
// function, a long array and a match. A foreach, a yield and a match arm's => aren't an array's.
$a = [
    'b' =>
        'c',
    'd' => [
        'e' =>
            'f',
    ],
    'g' => <<<'EOT'
    h
    EOT,
];

$afterArrowFunction = [
    'callback' => static fn(int $x): int => $x * 2,
    'description' =>
        'A value on the line after its key.',
];

$afterClosure = [
    'callback' => function () {
        return 1;
    },
    'description' =>
        'A value on the line after its key.',
];

$afterLongArray = [
    'values' => array(1, 2),
    'description' =>
        'A value on the line after its key.',
];

$afterMatch = [
    'label' => match ($code) {
        1 => 'one',
        default => 'many',
    },
    'description' =>
        'A value on the line after its key.',
];

foreach ($a as $k =>
    $v) {
}

function gen()
{
    yield 'k' =>
            'v';
}

$m = match ($x) {
    1 =>
            'one',
};
?>
<div>
    <?php $t = [
        'k' =>
            'v',
    ]; ?>
</div>
<?php

// Invalid: indented too far, too little, and in a long array.
$b = [
    'i' =>
                'j',
    'k' =>
    'l',
];

$c = array(
    'm' =>
      'n',
);
