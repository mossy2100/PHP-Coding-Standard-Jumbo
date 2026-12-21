<?php

// phpcs:set Jumbo.Classes.AnonClassDeclaration maxLineLength 40

// An anonymous class, whose brace goes on its own line, and one with another class in its arguments.
$a = new class (1) extends Base implements First, Second {
    public int $a = 1;
};

$b = new class (new class implements C {}) implements First, Second {
    public int $a = 1;
};

// A comment on the header's line (not fixable).
$c = new class implements First, Second { // Why.
    public int $a = 1;
};

// phpcs:set Jumbo.Classes.AnonClassDeclaration maxLineLength 120
