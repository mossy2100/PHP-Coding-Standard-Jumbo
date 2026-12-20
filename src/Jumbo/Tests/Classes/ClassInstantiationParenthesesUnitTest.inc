<?php

// === VALID ===

$a = new Foo()->bar();
$b = (new Foo() ?: new Bar())->baz();
$c = ($condition ? new Foo() : new Bar())->baz();
$d = new self(new Foo())->bar();
$e = foo(new Foo())->bar();
$f = (new Foo)->bar();
$g = (new Foo() . 'x');
$h = (new Foo());

// === INVALID ===

$i = (new Foo())->bar();
$j = (new Foo())?->bar();
$k = (new Foo())::CONSTANT;
$l = ( new \Vendor\Foo() )->bar();
$m = (new $class())->bar();
$n = (new class {
    public int $x = 1;
})->x;

// A comment between the parentheses and the expression (not fixable).
$o = (/* c1 */ new Foo() /* c2 */)->bar();
$p = (new Foo() // Why.
)->bar();

// A keyword straight before the parentheses, where the fix puts a space in their place.
function keywords()
{
    echo(new Foo())->bar();
    print(new Foo())->bar();
    yield(new Foo())->bar();
    throw(new Factory())->make();
    return(new Foo())->bar();
}

// The parentheses after clone are left to Jumbo.PHP.RequireCloneParentheses.
$copy = clone(new Foo())->bar;

// A call through an array, a string or an expression. The parentheses hold its arguments, so they stay.
$made = [$factory, 'make'](new Foo())->bar();
$made = 'make'(new Foo())->bar();
$made = "make"(new Foo())->bar();
$made = $factories['foo'](new Foo())->bar();
$made = $factory->{$method}(new Foo())->bar();
$made = (fn($x) => $x)(new Foo())->bar();

// A block's closing brace before the parentheses doesn't make them a call's.
if ($ready) {
    run();
}
(new Foo())->bar();

// include and require are keywords, so the parentheses after them group the expression.
$loaded = include (new Foo())->path();
$loaded = include_once(new Foo())->path();
$loaded = require (new Foo())->path();
$loaded = require_once(new Foo())->path();

// An anonymous class that's readonly, or has attributes.
$name = (new readonly class {
    public string $name;
})->name;
$name = (new #[A] #[B(1)] /* Why. */ readonly class ($a) {
    public string $name;
})->name;

// The class from a property, an array, a static property, or an expression, and the first value of a short array.
$b = (new $this->handler())->run();
$c = (new $this->handlers['job']())->run();
$d = (new $foo::$bar())->run();
$e = (new ($prefix . 'Handler')())->run();
$f = (new $this->{$name}())->run();
$totals = [(new Calculator())->add(1, 2)];

// The class's parentheses, with no argument list after them.
$g = (new ($prefix . 'Handler'))->run();
