<?php

// Fixed by the parent: a variable, a call, and an array element.
$a = $fn->__invoke(1);
$a = $this->make()->__invoke();
$a = $handlers['a']->__invoke();

// Fixed, with the object in parentheses: a property, a static property, a constant, a property named by an
// expression, and a property of a new object.
$a = $this->handler->__invoke(1);
$a = $this->make()->handler->__invoke();
$a = Runner::$handler->__invoke();
$a = HANDLER->__invoke();
$a = $this->{$name}->__invoke();
$a = new Runner()->handler->__invoke();

// Not fixed: a property after ?->, and a comment.
$a = $runner?->handler->__invoke();
$a = $fn-> /* call it */ __invoke();

// Not reported: a static call, and a method of another name.
$a = Runner::__invoke();
$a = $fn->invoke();
