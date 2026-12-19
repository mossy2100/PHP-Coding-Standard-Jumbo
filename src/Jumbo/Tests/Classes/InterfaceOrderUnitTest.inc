<?php

// Valid: in order, one name, and no list.
class Ordered implements \Countable, My\Iterator, Stringable {}

class One extends Zebra implements Aardvark {}

class None extends Base {}

interface Extended extends First, second, Third {}

// Out of order: a class, an interface, an enum, and an anonymous class.
class Unordered extends Zebra implements \Stringable, My\Iterator, Countable {}

interface UnorderedInterface extends Second, First {}

enum UnorderedEnum: int implements Second, First {}

$a = new class ($b) extends Base implements Second, First {};

// A split list stays split.
class Split extends Base implements
    Stringable,
    Countable,

    Iterator
{
    public int $a = 1;
}

// A list with a comment isn't fixed.
class Commented implements
    Stringable, // For echo.
    Countable
{
    public int $a = 1;
}
