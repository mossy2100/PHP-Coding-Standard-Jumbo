<?php

// The brace and keyword checks, on headers that would otherwise be joined, without the parent's codes that the Jumbo
// ruleset excludes.
// phpcs:disable Jumbo.Classes.AnonClassDeclaration.ShouldBeSingleLine
// phpcs:disable Jumbo.Classes.AnonClassDeclaration.SpaceBeforeExtends, Jumbo.Classes.AnonClassDeclaration.SpaceBeforeImplements
// phpcs:disable Jumbo.Classes.AnonClassDeclaration.ExtendsLine, Jumbo.Classes.AnonClassDeclaration.ImplementsLine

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

// The space before extends and implements: two spaces, a line break, none beside a comment, and a line break after a
// comment, which isn't fixed.
$invalid = new class ($a)  extends Base  implements \Countable {
    public int $a = 1;
};
$invalid = new class ($a)
    extends Base {
    public int $a = 1;
};
$invalid = new class ($b)/* Why. */extends Base {
    public int $a = 1;
};
$invalid = new class ($a) // Why.
    extends Base {
    public int $a = 1;
};

// A brace on its own line with the wrong indent.
$invalid = new class extends Base
      {
    public int $a = 1;
};
foo(new class
{
    public int $a = 1;
}, new class
    {
        public int $a = 1;
    });

// Valid: the brace lines up with the class keyword when attributes come before it.
$valid = new
    #[Foo]
    class extends Base
    {
        public int $a = 1;
    };

// A brace on the line after split arguments, and with a comment before it, which isn't fixed.
$invalid = new class (
    $a,
    $b,
)
{
    public int $a = 1;
};
$invalid = new class (
    $a,
    $b,
) // Why.
{
    public int $a = 1;
};

// Valid: arguments that aren't split, or with something after them, leave the brace free to go on the next line.
$valid = new class ([
    $a,
])
{
    public int $a = 1;
};
$valid = new class (
    $a,
    $b,
) extends Base
{
    public int $a = 1;
};

// A blank line before the closing brace is Jumbo.WhiteSpace.BlockBody's, but the brace on the last member's line is
// reported.
$blankBeforeBrace = new class {
    public int $a = 1;

};
$braceAfterMember = new class {
    public int $a = 1; };
