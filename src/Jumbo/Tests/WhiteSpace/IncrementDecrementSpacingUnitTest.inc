<?php

// The operands the parent knows.
$i ++;
-- $i;
$a['b'] ++;
$o->b ++;

// A property named by an expression.
$o->{$name} ++;
$o?->{$name}
    --;
Foo::${'name'} ++;
$o->{$name} /* Why. */ ++;
$o->{$name}++;

// A prefix operator before another operand.
++ self::$count;
-- static::$count;
++ parent::$count;
++ (clone $o)->count;
-- /* Why. */ self::$count;
++self::$count;

// Not an operand's brace.
if ($i) {
    run();
}
++$i;
if ($i) {
}
++self::$count;
