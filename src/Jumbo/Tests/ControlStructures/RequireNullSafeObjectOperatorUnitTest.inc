<?php

// Invalid: a null check before a method call or a property.
$a = $object !== null ? $object->run() : null;
$b = $object !== null ? $object->run(...$arguments) : null;

// Valid: a nullsafe call can't make a closure, so a first-class callable or a partial function application is skipped.
$c = $object !== null ? $object->run(...) : null;
$d = $object !== null ? $object->run(1, ?) : null;
$e = $object === null ? null : $object->run(?);

// Invalid: checking carries on after them.
$f = $object !== null ? $object->value : null;
