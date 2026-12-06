<?php

declare(strict_types=1);

// Valid.
$a = clone($b);
$a = clone($b, ['foo' => 'bar']);
$a = clone(
    $b,
    ['foo' => 'bar'],
);
$a = clone($b, [
    'foo' => 'bar',
]);
$a = clone $b;

// Grouping parentheses aren't an argument list.
$a = clone ($b)->c;
$a = clone( $b )->c;

// A space before the parentheses, and just inside them.
$a = clone ( $b );

// Spaces just inside the parentheses.
$a = clone( $b );
$a = clone( $b, [1] );

// A split list: the first argument on the next line, one per line, indented once.
$a = clone($b,
    [1],
);
$a = clone(
    $b, [1],
);
$a = clone(
        $b,
);

// A set hook's parameter list isn't a call, so its spacing isn't checked here.
final class Hooks
{
    public string $a {
        set ( string $value ) {
            $this->a = $value;
        }
    }

    public string $b {
        set( string $value ) => trim($value);
    }
}

// A first-class callable split over lines is left to Universal.WhiteSpace.FirstClassCallableSpacing.
$a = strlen(...);
$a = $b->c(...);
$a = strlen(
    ...
);
$a = $b->c(
    ...
);
$a = D::e(
    ...);

// With a comment too.
$a = strlen(
    // Why.
    ...
);

// `require` and `include` are language constructs, so parentheses after one only group its expression.
$b = include ($a ? 'x' : 'y') . '.php';
require_once (__DIR__) . '/x.php';
$c = require ($base . '/file.php');

// A comment before the parentheses is reported, but left to a person.
$a = clone /* Why. */ ($b);
$a = foo /* Why. */ ($b);

// A heredoc or nowdoc argument indented too little, or too far. Only the `<<<` line moves, as moving the closing marker
// without the body is a parse error. Jumbo.Strings.HeredocLayout moves the body and the marker together.
foo(
  <<<'EOT'
      This
      EOT,
);
foo(
        <<<EOT
            Hello $name
            EOT,
);

// An argument on a new line after a closure or a match split over lines splits the list, so the first argument goes
// on the next line too. One closure split over lines doesn't split it.
foo(function () {
    return 1;
},
    $b);
bar(match ($a) {
    1 => 2,
},
    $b,
);
baz(function () {
    return 1;
});

// A comment that ends the opening parenthesis's line is part of that line, so a blank line after it is reported: a line
// comment, then a block comment. A comment on the next line is the first thing in the list, so one after it passes.
foo( // A note.

    $a,
    $b,
);
foo( /* A note. */

    $a,
    $b,
);
foo(
    // A note.

    $a,
    $b,
);
