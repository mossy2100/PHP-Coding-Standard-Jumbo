<?php

// === INVALID: the space between a catch's type and its variable ===

try {
    foo();
} catch (FirstException  $e) {
    foo();
} catch (SecondException$e) {
    foo();
} catch (A|B   $e) {
    foo();
}

// === VALID: a catch ===

try {
    foo();
} catch (FirstException $e) {
    foo();
} catch (SecondException) {
    foo();
} catch (
    A
    | B $e
) {
    foo();
} catch (ThirdException /* Why. */  $e) {
    foo();
}

// === INVALID: a line break before the variable, after one type, and after a split multi-catch ===

try {
    foo();
} catch (
    \Exception
    $e
) {
    foo();
} catch (
    A
    | B
    $e
) {
    foo();
}
