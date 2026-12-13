<?php

// === VALID ===

function valid(string $name, string $greeting = 'Hello'): void {}

// A variadic parameter isn't required.
function variadic(int $count = 1, string ...$names): void {}

// A null default that makes the type nullable is NullableTypeForNullDefaultValue's.
function implicit(string $name = null, string $greeting): void {}

function implicitNamespaced(Foo\Bar $bar = null, string $greeting): void {}

// === INVALID ===

function scalar(int $count = 1, string $name): void {}

function nullable(?string $name = null, string $greeting): void {}

function unionNull(int|null $id = null, string $name): void {}

function nullUnion(null|int $id = NULL, string $name): void {}

function dnf((A&B)|null $value = \null, string $name): void {}

function mixedType(mixed $value = null, string $name): void {}

function untyped($value = null, $name): void {}

// Two defaults before a required parameter, and one with a comment after it.
function two(int $first = 1, int $second = 2 /* two */, string $name, int $last = 3): void {}

$closure = function (int $count = 1, string $name): void {};

$arrow = fn(int $count = 1, string $name): int => $count;

final class Promoted
{
    public function __construct(
        private int $count = 1,
        private string $name,
    ) {}
}
