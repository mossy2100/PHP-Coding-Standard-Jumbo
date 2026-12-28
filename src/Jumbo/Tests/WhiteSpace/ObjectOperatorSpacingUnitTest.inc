<?php

// === VALID ===

$foo->bar($arg1);
$foo?->bar($arg1);
Foo::bar($arg2, $arg3);
$a = self::Spades . static::NAME . Foo::$count . Foo::class;
$b = $foo->bar->baz;

$someInstance
    ->create()
    ?->prepare()
    ->run();

class Talker
{
    use A, B {
        A::smallTalk insteadof B;
    }
}

// === INVALID ===

// A space around ->, each side and both.
$foo ->bar();
$foo-> bar();
$foo -> bar;

// A space around ?->.
$foo ?->bar();
$foo?-> bar();

// A space around ::, each side and both.
Foo ::bar();
Foo:: bar();
$c = self :: Spades;
$d = Foo :: class;

// A line break before ::, which is allowed, and after it.
Foo
    ::bar();
Foo::
    bar();

// A space around :: in a trait use block.
class Chatter
{
    use A, B {
        B :: bigTalk insteadof A;
    }
}

// A comment beside ::, which isn't fixed. One with no white space around it is left alone.
$date = DateTimeImmutable // The clock.
    ::createFromFormat('Y', '2026');
$date = DateTimeImmutable /* The clock. */ ::createFromFormat('Y', '2026');
$date = DateTimeImmutable:: // The year.
    createFromFormat('Y', '2026');
$date = DateTimeImmutable/* The clock. */::createFromFormat('Y', '2026');
$order // The order.
    ->run();
