<?php

// phpcs:set Jumbo.Classes.ClassDeclaration maxLineLength 40

// Valid: fits, nothing to split, or fits with single spaces (left to the spacing checks).
final class Abc implements First, Second
{
    public int $a = 1;
}

final class LongNameHereXyz extends LongBaseNameXyz
{
    public int $a = 1;
}

class Abcdefgh implements  First,  Second
{
    public int $a = 1;
}

// Invalid: too long, split one interface per line.
final class Example extends Base implements First, Second
{
    public int $a = 1;
}

final class Empty1 extends Base implements First, Second {}

interface Repository extends Countable, IteratorAggregate, Second
{
}

enum Suit: string implements First, Second, Third
{
    case A = 'a';
}

final class One implements AVeryLongInterfaceNameXyz
{
    public int $a = 1;
}

// An anonymous class, whose brace goes on its own line, and one with another class in its arguments.
$a = new class (1) extends Base implements First, Second {
    public int $a = 1;
};

$b = new class (new class implements C {}) implements First, Second {
    public int $a = 1;
};

// A comment on the header's line (not fixable).
final class Commented implements First, Second // Why.
{
    public int $a = 1;
}

// A line break before extends in a header too long to join: PER puts extends on the class name's line.
// phpcs:disable Jumbo.Classes.ClassDeclaration.ExtendsLine
class LineBreakLongNameXyz
    extends LongBaseNameXyz
{
    public int $a = 1;
}
// phpcs:enable

// phpcs:set Jumbo.Classes.ClassDeclaration maxLineLength 120
