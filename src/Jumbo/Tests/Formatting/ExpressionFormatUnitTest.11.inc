<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat strict true
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// Too long: a value split after the `=`, at its operators, as a call, an arrow function, a chain, and a string.
$total = $subtotal + $shipping + $tax + 1;
$variable1 = $ternaryExpr ? 'fizz' : 'buzz';
$result = someFunction($first, $second, 1);
$total = fn($x) => $x * $rate + $fee + 1;
$result = $object->methodOne()->methodTwo();
$message = 'A string too long for a line';
$total += $subtotal + $shipping + $tax + 1;
const GREETING = 'A string too long for line';
// Nothing to split, so the `=` starts a line if the value fits there, and nothing changes if it doesn't. A string isn't
// split inside a word if it fits after a break.
$handler = A_REALLY_RIDICULOUS_LONG_CONSTANT;
$handler = AN_EVEN_MORE_REALLY_RIDICULOUS_LONG_CONSTANT;
$veryVeryVeryLongVariableNameHere = 'some text';
// Pairs, in an array, a `match` arm, and a `yield`.
$map = [
    'total' => $subtotal + $shipping + 1,
    'label' => 'A string too long for line',
];
$label = match ($code) {
    $other => $subtotal + $shipping + $tax,
};
yield $key => $subtotal + $shipping + 100;
// A written break before `=` that isn't needed.
$total
    = $subtotal + $shipping + $tax + 1;
// A key too long for its line, and one that fits on its line, but not with the `=>` and the value.
$map = [
    $prefix + $customerName + $separator + $id => $amount,
    $prefix + $customerName + $separator => $amount,
];
$map = [
    $prefix + $customerName + $separator + $id => foo($amount, $tax),
];
// A `::` stays with its class where anything else can be split.
$result = DayOfWeek::Monday->methodOne()->methodTwo();
$d = SomeClassName::method($argument, $a);
$handler = SomeClassName::A_LONG_CONSTANT;
// Otherwise, as few as needed start a line: in an operand, a chain, a call, an argument, and a `return`.
$handler = VeryLongClassName::A_VERY_LONG_CONSTANT;
$result = VeryLongClassName::A_VERY_LONG_CONSTANT->methodOne()->methodTwo();
$f = VeryLongClassName::A_VERY_LONG_CONSTANT->methodOne();
$g = VeryLongClassName::aVeryLongMethodName($a, $b, $c);
$h = VeryLongClassName::aVeryLongMethodName();
$k = VeryLongClassName::A_VERY_LONG_CONSTANT::ANOTHER_LONG_ONE::X;
$j = foo(VeryLongClassName::A_VERY_LONG_CONSTANT, $bbb);
return VeryLongClassName::A_VERY_LONG_CONSTANT;
// A break before `::` that isn't needed.
$a = Foo
    ::BAR;
$d = SomeClassName
    ::method($argument, $a);
return Foo
    ::BAR;
// Valid: a break before `::` that's needed.
$handler = VeryLongClassName
    ::A_VERY_LONG_CONSTANT;
// Valid: too long with the break too.
$handler = VeryLongClassName::A_VERY_VERY_VERY_VERY_LONG_CONSTANT;
// Left alone: a trait's rule, and a `case` label.
class Chatter
{
    use A, B {
        B::aVeryLongMethodNameHere as anotherName;
    }
}
switch ($a) {
    case VeryLongClassName::A_VERY_LONG_CONSTANT:
        break;
}
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
