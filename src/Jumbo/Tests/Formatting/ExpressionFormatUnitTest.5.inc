<?php
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40

// Valid: fits, or already split.
$short = foo($a, $b);
$result = calculate(
    $firstValue,
    $secondValue,
);

// Too long: chopped down, one argument per line.
$result = calculate($firstValue, $secondValue, $thirdValue);
foo($alpha, $beta, $gamma, $delta, $eps);

// Too long: chopped down, so the array fits on its own line.
$a = merge($defaults, ['colour' => 'red']);

// Too long: the array is too long even on its own line, so it's hugged, through two calls, but only as a call's one
// argument. With another, the call is chopped down, and the array split on its own lines.
$a = merge($defaults, ['colour' => 'red', 'size' => 'large']);
$a = foo(bar(['colour' => 'red', 'size' => 'large']));

// Outermost first: the operator, unless the call after it is too long for its own line too, so it stays after it.
$ok = $admin || in_array($r, ['a', 'b'], true);
$ok = $admin || in_array($role, ['admin', 'editor', 'author'], true);

// An array's values, one per line, and an argument on its own line in a split call.
$list = ['alpha', 'beta', 'gamma', 'delta'];
$a = foo(
    bar($firstValue, $secondValue, $third),
);

// In strict, a call split over lines that fits on one is joined, and one hugging beside another argument is chopped.
// phpcs:set Jumbo.Formatting.ExpressionFormat strict true
$short = foo(
    $a,
    $b,
);
$a = merge($defaults, [
    'colour' => 'red',
]);
$a = merge(
    $defaults,
    [
        'colour' => 'red',
        'size' => 'large',
    ],
);
$a = $b
    + foo(
        $c,
    );
// A call's one argument is hugged when it's too long for a line of its own: an array, a call however it's split, an
// operator expression, a ternary, a chain, a string or a match. A closure, arrow function or anonymous class never is,
// and nor is an argument with others. (Moved bodies are re-indented by Jumbo.WhiteSpace.ScopeIndent.)
usort($items, function ($a, $b) {
    return $a <=> $b;
});
$c = foo(
    $x,
    function () {
        return 1;
    },
);
$c = foo(function () {
    return 1;
});
$d = foo(match ($b) {
    1 => 'one',
    default => 'many',
});
$e = foo(bar($first, $second, $third, $fourth));
$e = foo(data: ['colour' => 'red', 'size' => 'large']);
$e = sqrt($first + $second * $third - $x);
$e = sqrt($first + $second * $third - $fourth + $fifth);
$e = foo($condition && $other ? $first : $second);
$e = foo($this->repository->findAll()->first());
$e = foo(fn($x) => $x + $first + $second + $third);
$e = foo(new class {
    public $a;
});
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
throw new Exception('The given value is out of range for this operation.');
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
// Pairs: a value that fits on its own line goes there, even with operators or as an array; a split key puts `=>` on a
// line of its own; and with no room after `key =>`, `=>` starts a line anyway.
$a = match ($b) {
    'some longer key' => $first + $second,
    $first > 10 && $second > 20 && $third > 30 => 'big',
    'abcdefghijklmnopqrstuvwxyz0123' => $first + $second + $third + $fourth,
};
$x = [
    'customer' => ['Shaun', 'Moss', 'XV', 55],
];
// A match arm with several conditions: a value on its own line, the conditions one per line with `=>` on its own, and
// conditions split that fit, joined without their trailing comma.
$a = match ($b) {
    42, 3.1416, 1000000 => 'this is slightly tricksy',
    0b01010101, 0b10101010, 0b00001111, 0b11110000 => 'blammo',
    1,
    2, => 'fits',
};
// Ternaries: three lines, or two for `?:`, even with a call in the condition; one in a group, after which the next
// operator starts a line; one as a pair's value, its condition kept whole; and one that fits, joined.
$label = $count === 1 ? 'one item' : "{$count} items";
$needle = strlen($a) === strlen($b) ? $other : null;
$v = $someLongVariableName ?: $anotherLongName;
$c = $here + $is + ($aLonger ? $result : $determined) * $from - $anExpression;
$x = [
    'key' => $count > 0 ? 'some items' : 'none',
];
$fits = $a
    ? $b
    : $c;
// Arrow functions and `yield` pairs, laid out as pairs, the signature as the key; an arrow function as an ordinary
// argument; empty brackets and a destructuring list joined; one with a skipped element left alone.
function generate()
{
    yield $someLongKey => $someLongValue;
}
$f = fn(int $x): int => $x * $factor + $offset;
$h = static fn(int $value): int => $value * $someLongMultiplier + $offset + $more;
$r = array_map(fn($a) => $a + 1, $someList);
$empty = [
];
[
    $first,
    $second,
] = $pair;
[
    $a,
    ,
    $c,
] = $list;
// Nested arrow functions: the fewest breaks, the outer arrow first; every arrow broken when the body must be split.
$n = fn($first) => fn($b) => $first + $b + $cc;
$n = fn($first) => fn($second) => $first + $second + $third;
$n = fn($first) => fn($second) => $first + $second + $third + $fourth + $fifth;
$n = fn($a) => fn($b) => fn($c) => $a + $b + $c + $dd;
// Assignments as pairs: a value that fits on its own line goes there, after a break before `=`; one that doesn't is
// split after `=`; a split that fits is joined, a property's default and a compound operator too; and an assignment in
// a ternary's branch is left to the ternary.
$this->items[$key] = $someValue + $otherValue;
$total = $price + $tax + $shipping - $discount + $x;
$total =
    $price;
$total += $price * $quantity + $tax * $rate;
class Order
{
    public int $count
        = 1;
}
$found ? $first = $someLongValueName : $second = 2;
// Chains: every `->` and `?->` on its own line, property accesses too; `::` stays with the object; a single arrow is a
// call; the operator before a chain breaks first; a split chain that fits is joined.
$this->em->persist($someLongUserVariable);
$users = $query->where('active', 1)?->orderBy('name')->get();
Foo::create($someArgument)->run()->get();
$this->process($firstArgument, $secondArgument);
$ok = $value !== null && $repository->findUser($id)->isActive();
$x = $a
    ->b()
    ->c();
// A line break before a call's opening bracket is joined, as after `new` or before `::`; an `echo` list is a call
// without brackets: joined if it fits, otherwise one value per line, with no trailing comma.
$order = new
    Order($customer);
$x = [$a->b()?->c()
    ::d()];
echo $greeting,
    $name;
echo $greeting, $someLongName, $punctuation;
// A partial function application's placeholder is an argument like any other: chopped down when too long, and joined
// when split but fits.
$result = calculate($firstValue, ?, $thirdValue);
$short = foo(
    ?,
    $b,
);
// A pair split after its `=>`, whose value fits on a line of its own: the break goes before the `=>`.
$customer = [
    'surname' =>
        'Hemsworth-Smithington',
];
function names(): Generator
{
    yield 'surname' =>
        'Hemsworth-Smithington';
}
$name = match ($key) {
    'surname' =>
        'Hemsworth-Smithington',
};
// Valid: a value that fits neither after `=` nor on its own line stays where it is, as a break gains nothing.
$name = 'Hemsworth-Smithington-Featherstonehaugh';
$name .= 'Hemsworth-Smithington-Featherstonehaugh';
$names = [
    'surname' => 'Hemsworth-Smithington-Featherstonehaugh',
];
// Valid: a destructuring list too long for one line, with the `=` after its closing bracket.
[
    'customerName' => $customerName,
    'customerEmail' => $customerEmail,
] = $contactDetails;
// A destructuring list too long for one line: the `=` follows the closing bracket, and a value too long for that line is
// split after it. One that fits on a line keeps the `=` with the value on the next.
[$firstName, $middleName, $lastName, $title] = $names;
[
    $firstName,
    $middleName,
    $lastName,
    $title,
]
    = $names;
['customerName' => $customerName, 'email' => $email] = $this->findContact($customerId);
['customerName' => $customerName, 'email' => $email] = $this->findContactDetails($customerId, $orderId);
[$firstName, $lastName] = $names->findAll();
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
