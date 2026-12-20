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

// Valid: a default that isn't null, which ?? would also give where the property is null, and a tested call, which ?->
// would make once, not twice.
$g = $object !== null ? $object->name : 'none';
$h = $object->find() !== null ? $object->find()->id : null;
$i = null === $object->find() ? null : $object->find()->id;

// Invalid: the mirror, with the default null.
$j = $object === null ? null : $object->name;

// Invalid, but not fixed: a comment in the ternary, or in a condition.
$k = $object !== null // Has one.
    ? $object->name
    : null;
$l = $object !== null /* Has one. */ && $object->name !== null;

// Invalid: the comment isn't in the ternary.
$m = $object !== null ? $object->name : null; // Has one.
