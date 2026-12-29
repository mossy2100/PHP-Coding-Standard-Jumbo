<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set Jumbo.Formatting.ExpressionFormat strict true
// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces false
// Valid: already as few strings as they can be, or left alone.
$a = 'cat dog';
$a = "Hi $name, welcome";
$a = 'Len: ' . strlen($s);
$a = 'Sum: ' . $x + 1;
$a = 'a' . PHP_EOL . 'b';
$a = 'Pi is ' . 3.14;
echo $x, $y;
$a = 'Some long text that goes on for quite a while, then some more, and then even more text, ' . strlen($text)
    . ' and the rest.';
$a = 'A long literal that fits.';
$k = 'a' . ($x ?: 'y');

// Invalid: text, variables and string conversions that can be written as one string.
$a = 'cat ' . 'dog';
$a = "I love " . $animals;
$a = "Your age is " . $user->age;
$a = "The distance from here to the Sun is " . $earth->distSun . 'km';
$a = "Your age is " . $user->computeAge();
$a = $a . ' ' . (string) $b;
$a = 'Result: ' . $z->__toString();
$a = '$' . 'a';
$a = '$' . $a;
$a = 'C:\dir\\' . $f;
$a = "Line\n" . $x;
$a = 'Len: ' . (string) strlen($s);
$a = 'Page ' . 5 . ' of ' . 'ten';
$a = 'City: ' . $u->addr->city;
$a = 'Key: ' . $arr['k'];
$a = 'Idx: ' . $arr[0];
$a = '{' . $a . '}';
$a = "Hi $name" . ', welcome';
$a = $b ?? 'x' . $c;
$a = 'a' . ('b' . $c);
$a = $isMatch ? 'Yes, ' . $name : 'no';
$name = $quantityType === null ? '' : (' ' . $quantityType->name);
$ok = ('a' . $b) === $c;
$name = $quantityType === null ? '' : (" $quantityType->name");
$ok = (('a')) === $c;
$b = (('y')) . $c;
foo(('z'));

// Invalid: too long, so split before the last `.`, else after the last run or character that fits.
$message = "The distance from here to the Sun is " . $earth->distSun . "km, which takes light about " . $minutes . ' minutes to cross the gap.';
$message = 'This is a really long literal on its own that goes on and on past the line length limit of one hundred twenty chars.';
$message = 'Supercalifragilisticexpialidocious-supercalifragilisticexpialidocious-supercalifragilisticexpialidocious-abcdefghijk';
$message = 'Some long text that goes on for quite a while, then some more, and then even more text, '
    . 'and the rest.';

// Invalid: too long, and split next to a variable, which is then written without quotes, as the `.` converts it.
$message = "The quick brown fox jumps over the lazy dog and keeps on running on until the very end of the long line {$a->b()}";
$message = 'The quick brown fox jumps over the lazy dog and keeps on running on until the very end of the long line ' . $customer->name;
$message = "The quick brown fox jumps over the lazy dog and keeps on running on until the very end of the long line in $e[key]";
$message = "{$f->g()}Supercalifragilisticexpialidocious-supercalifragilisticexpialidocious-supercalifragilisticexpialidocious";

// Invalid: too long, as a ternary branch on its own line, or an operand on its own line.
$result = $n < 0
    ? 'Looks like ' . $n . ' is negative!' . " Although it's difficult to say for sure. " . "What even is '\$n'?" . " Is it " . M_PI
        . " or " . M_E . " or " . sqrt(2)
    : $monkeys->monkeyNames();
$result = $cachedValueFromSomewhere ?? 'Some long message about the ' . $thing . ' that goes on and on and on past the limit of the line';

// Invalid: too long, as an argument of an attribute on a class, which ends where the argument does.
#[Description(
    'A description of the class that goes on and on and on, well past the line length limit of one hundred and twenty chars.',
)]
class Described {}

// Valid: an operand with a body over several lines can't be written on one line, so the expression is left alone.
$result = mb_substr($result, 0, $truncateAt) . '...' . match ($type) {
    'string' => $result[0],
    'array' => ']',
};
$result = 'a' . 'b' . new class {
    public int $a = 1;
};

// Invalid: an octal or hex escape before a digit from the next string is written in full.
$a = "\0" . "5";
$a = "\x4" . '1';
// Invalid: a variable needs braces before text that would read a property or an element of it.
$a = 'Cannot read ' . $class . '->size';
$a = 'Cannot read ' . $class . '?->size';
$a = 'Cannot read ' . $class . '[0]';
$a = 'Cannot read ' . $class . '-size';

// Valid: a cast or a call of __toString() that converts only part of an operand.
$a = (string) $b + $c . ' in total';
$a = $b + $c->__toString() . ' in total';
$a = -$b->__toString() . ' in total';
$a = (int) $b->__toString() . ' in total';
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces true
