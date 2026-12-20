<?php

// === INVALID ===

$name = isset($user['name']) ? $user['name'] : 'Guest';
$name = $user !== null ? $user : 'Guest';
$name = $user->name === null ? 'Guest' : $user->name;
$name = null !== $user->name ? $user->name : 'Guest';
$name = null === $user ? 'Guest' : $user;
$name = isset($user['name'])
    ? $user['name']
    : 'Guest'; // Nobody's logged in.
$name = $user === null
    ? 'Guest'
    : $user;
echo isset($user) ? $user : 'Guest', $user !== null ? $user : 'Guest';
foo(isset($user) ? $user : 'Guest', ['a' => isset($user) ? $user : 'Guest']);
if ($a) {
    run();
}
$user !== null ? $user : run();
$name = $user::$name !== null ? $user::$name : throw new Exception();

// Not fixed: a comment in the ternary, and a default that needs parentheses.
$name = isset($user['name'])
    ? $user['name'] // The account's name.
    : 'Guest';
$name = isset($user) /* Why. */ ? $user : 'Guest';
$name = $user !== null // Why.
    ? $user
    : 'Guest';
$name = $user === null
    ? 'Guest' // Why.
    : $user;
$name = $user === null ? $a ?: 1 : $user;

// === VALID ===

$b = 'x' . isset($a) ? $a : 1;
$b = $c ?? $a !== null ? $a : 1;
$b = (string) $a !== null ? $a : 1;
$b = (string) isset($a) ? $a : 1;
$b = $a->next() !== null ? $a->next() : 1;
$b = $a[$i++] !== null ? $a[$i++] : 1;
$b = !isset($a) ? 1 : $a;
$b = isset($a, $c) ? $a : 1;
$b = isset($a) ? $c : 1;
$b = isset($a) ? $a->b : 1;
$b = isset($a) && $c ? $a : 1;
$b = $a === null ? 1 : $a . 'x';
$b = $a === null ? 1 : $a->b;
$b = $a === null ? 1 : $a();
$b = $$a !== null ? $a : 1;
$b = $a !== false ? $a : 1;
$b = $a ?: 1;
$f = foo(isset($a), ?);

class Hooked
{
    public ?int $value {
        set(?int $value) => $value;
    }
}
