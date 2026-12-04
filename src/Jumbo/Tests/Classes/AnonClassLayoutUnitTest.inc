<?php // phpcs:disable Jumbo.Classes.AnonClassLayout.BraceOnNewLine

// Valid: one space before a brace on the declaration's line, or the brace on the next line.
$valid = new class {
    public int $a = 1;
};
$valid = new class ($a) extends Base implements \Countable {
    public int $a = 1;
};
$valid = new class extends Base implements
    \Countable,
    \Stringable
{
    public int $a = 1;
};
$valid = new class {};
foo(new class {
    public int $a = 1;
});

// No space, and two spaces, before the brace.
$invalid = new class extends Base{
    public int $a = 1;
};
$invalid = new class ($a)  {
    public int $a = 1;
};

// Code, and a comment, after the brace.
$invalid = new class { public int $a = 1;
};
$invalid = new class
{ // Why.
    public int $a = 1;
};

// A named class isn't checked here.
class Named{
}

// No space between the arguments and extends or implements.
$invalid = new class ($a)extends Base {
    public int $a = 1;
};
$invalid = new class ($a)implements \Countable {
    public int $a = 1;
};
