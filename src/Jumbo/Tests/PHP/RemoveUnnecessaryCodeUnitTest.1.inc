<?php

// Nullsafe $this: allowed, then reported.
$a = $that?->b;
$a = $this->b?->c;
$a = $this?->b;
$a = $this?->b();

// Binary strings: allowed, then reported.
$a = 'b';
$a = B'abc';
$a = b"abc";
$a = b<<<EOT
    abc
    EOT;
$a = b<<<'EOT'
    abc
    EOT;

// Braces: allowed.
if ($a) {
}
$a = function () {
};
$a->{'b'} = 1;
switch ($a) {
    case 1: {
        foo();
        break;
    }
}
{
    function bar()
    {
    }
}

// Braces: reported.
{
    foo();
}
switch ($a) {
    case 1: {
        foo();
    }
        break;
}
{ foo(); }

// Return: allowed.
function one()
{
    if ($a) {
        return;
    }

    foo();
}
function two()
{
    return 1;
}

// Return: reported.
function three()
{
    foo();

    return;
}
$a = function () {
    foo();
    return; // Done.
};
function four()
{
    return /* nothing */;
}

// Masked catches, reported and not fixed: after a catch of Throwable, imported or not; the same class twice; one of
// a union's types; a subclass after its parent, alone and in a union; and one type of a union.
use Throwable as AnyError;

try {
    run();
} catch (\Exception $e) {
    log1($e);
} catch (\Throwable $e) {
    log2($e);
} catch (\Error $e) {
    log3($e);
}

try {
    run();
} catch (AnyError $e) {
    log1($e);
} catch (\Exception $e) {
    log2($e);
}

try {
    run();
} catch (\App\NotFound $e) {
    log1($e);
} catch (\App\NotFound $e) {
    log2($e);
}

try {
    run();
} catch (\App\NotFound|\App\Forbidden $e) {
    log1($e);
} catch (\App\Forbidden $e) {
    log2($e);
}

try {
    run();
} catch (\Exception $e) {
    log1($e);
} catch (\RuntimeException $e) {
    log2($e);
} catch (\LogicException|\TypeError $e) {
    log3($e);
}

try {
    run();
} catch (\RuntimeException $e) {
    log1($e);
} catch (\LogicException|\UnexpectedValueException $e) {
    log2($e);
}

// Allowed: a narrower class before its parent, and a parent of a user class, which can't be known.
try {
    run();
} catch (\RuntimeException $e) {
    log1($e);
} catch (\Exception $e) {
    log2($e);
} catch (\App\NotFound $e) {
    log3($e);
}

// UnnecessaryStringConversion: around a whole argument of echo, print or <?=, and with a comment after the cast, which
// stays.
echo (string) $x;
echo $x->__toString(), (string) $y;
print (string) foo();
echo (string) /* Why. */ $x;

// Allowed: a conversion in a concatenation, which Jumbo.Formatting.ExpressionFormat removes, and a comment in the
// call.
echo (string) $a . 'b';
echo $x->/* Why. */__toString();
?>
<?= (string) $total ?>
