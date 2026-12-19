<?php

// InStatement, fixed: after echo, print, yield, yield from, throw and return, an echo with more values, and a chain.
function a(): iterable
{
    echo $b = 2;
    print $c = trim(' 3 ');
    yield $d = 4;
    yield from $e = make();
    echo $f = first(), second();
    if ($b) {
        throw $g = new Exception();
    }

    return $h = $i = 5;
}

// InStatement, not fixed: a property, an array element, a comment in the value, and, or or xor after it, a reference,
// not starting its line, and in an expression.
function b(array $items): mixed
{
    echo $this->label = 'a';
    echo $items[0] = 'b';
    echo $j = 1 /* one */;
    echo $k = 1 and $items;
    echo $l = &$items;
    $m = 1; return $n = 2;
}

// Each check turned off.
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInCondition false
if ($o = foo()) {
}
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInCondition true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInWhileCondition false
while ($p = foo()) {
}
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInWhileCondition true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInStatement false
echo $q = 1;
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInStatement true
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInExpression false
$r = $s = 1;
// phpcs:set Jumbo.PHP.AssignmentPlacement checkInExpression true

// InStatement, not fixed: the key of a yield.
function c(): iterable
{
    yield $key = 1 => 'one';
}

// InStatement and InExpression in a property hook, but not a property's default.
class Foo
{
    public string $name = 'a' {
        set(string $value) {
            $this->name = $other = trim($value);
            foo($a = 1);
            $c = new class () {
                public int $d = 1;
            };
        }
        get {
            return $b = 'x';
        }
    }

    public int $size = 1;
}

// Valid: after a braceless else or do, and after a function with a heredoc as a parameter's default.
if ($ready) {
    run();
} else
    $count = 2;

do
    $count = 3;
while ($count < 1);

function withHeredoc(
    string $b = <<<'TXT'
        x
        TXT,
): void {}

$c = 1;
