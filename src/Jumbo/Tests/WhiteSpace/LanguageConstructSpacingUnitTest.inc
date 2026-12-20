<?php

function valid()
{
    $a = yield;
    $b = (yield);
    foo(yield);
    $c = [yield, yield];
    yield;
    yield $a => $b;
    yield from g();
    return;
    return $a;
    return ($a);
    return [
        1,
    ];
    return <<<'X'
        d
        X;
    return function () {
        return 1;
    };
    echo $a;
    print $a;
    throw new E();
    include 'a.php';
    require_once 'a.php';
    goto e;
    e:
    // A comment after a construct is left to a person.
    return // Comment.
        $a;
    // PER Coding Style 3.1, section 8, puts new on its own line before an anonymous class's attributes.
    $f = new
        #[Attribute]
        class {
            public int $g;
        };
    $h = function () use ($a) {
        return 1;
    };
}

function invalid()
{
    return
        $a;
    return  $a;
    return
        <<<'X'
            b
            X;
    echo
        $a;
    print
        $a;
    throw
        new E();
    yield
        $a;
    include
        'a.php';
    // Two spaces after a closure's use are left to Jumbo.Functions.MultiLineFunctionDeclaration.
    $c = function () use  ($a) {
        return 1;
    };
}

// Two spaces after new, before a class and an anonymous class, and after the other constructs. A line break after new.
function newAndOthers()
{
    $a = new  Foo();
    $b = new  class {};
    echo  $a;
    print  $a;
    throw  new \RuntimeException();
    return  1;
    yield  1;
    goto  end;
    end:
    $c = new
        Foo();
    // A comment before an anonymous class's attributes, on the line after new, is allowed too.
    $d = new
        // Why.
        #[Attribute]
        class {};
}

function globals()
{
    global $a;
    global  $b;
    global
        $c;
}

// No space between new and a class name in parentheses.
$list = new($class)();
$list = new ($class)();
echo('x');
