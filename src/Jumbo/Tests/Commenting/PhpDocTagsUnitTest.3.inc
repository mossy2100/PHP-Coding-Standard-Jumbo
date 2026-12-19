<?php

class A
{
    /** @var list<string> */
    public array $valid = [];

    /** @var list<string> $names */
    public array $names = [];

    /** @var string */
    public int $wrong = 0;

    /**@var int*/
    public int $tight = 0;

    /** @var   int   The count. */
    public int $spaced = 0;

    /** @var int */
    public const int LIMIT = 1;

    /** @var */
    public $nothing;

    public function run(): void
    {
        /** @var int $a */
        $a = foo();

        /** @var $b int */
        $b = foo();

        /* @var int $c */
        $c = foo();
    }
}

function names(): void
{
    // The word after the name isn't a type, so the type is missing: reported, not reordered.
    /** @var $count The number of users. */
    $count = foo();

    // A type, with a description: reordered.
    /** @var $total int The total. */
    $total = foo();

    /** @var $list list<int> The IDs. */
    $list = foo();

    // A type with a space in it is moved whole.
    /** @var $map array<int, string> The map. */
    $map = foo();

    // No type can be read: reported, not fixed.
    /** @var $odd <int> The odd one. */
    $odd = foo();
}
