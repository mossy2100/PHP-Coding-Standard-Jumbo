<?php

// === VALID ===

declare(ticks=1) {
    $a = 1;

    $b = 2;
}

declare(ticks=1);

class Valid
{
    public string $a {
        get {
            $b = 'a';

            return $b;
        }

        set {
            $this->a = $value;
        }
    }

    public string $c { get => 'c'; }

    public string $d {
        get => 'd';
    }
}

interface ValidInterface
{
    public string $e { get; set; }
}

// === INVALID ===

// A block declare.
declare(ticks=1) {

    $a = 1;

}

class Invalid
{
    // A hook list, and a hook's body.
    public string $a {

        get {

            return 'a';

        }

        set {


            $this->a = $value;
        }

    }

    // A hook list with short hooks.
    public string $b {

        get => 'b';

    }
}

// An anonymous class: empty, then laid out well, then with a blank line after its opening brace. The one before its
// closing brace is Jumbo.Classes.AnonClassDeclaration's.
$empty = new class {};
$good = new class {
    public int $a = 1;
};
$bad = new class {

    public int $a = 1;

};

// A comment that ends the opening brace's line is part of that line, so a blank line after it is reported: a block
// declare, a hook list, and a hook's body. A blank line after a comment on the next line passes.
declare(ticks=1) { // A note.

    $a = 1;
}

class CommentOnBraceLine
{
    public string $a { // A note.

        get { /* A note. */

            return 'a';
        }
    }

    public string $b {
        // A note.

        get => 'b';
    }
}

// A control structure whose body starts or ends with a function, a class, or a docblock. The rest is left to
// Squiz.WhiteSpace.ControlStructureSpacing.
if (!function_exists('greet')) {

    /**
     * Greets someone.
     */
    function greet(string $name): string
    {
        return "Hello {$name}";
    }

} else { // Why.

    class Greeter {}


}

foreach ($items as $item) {

    /** @var int $item */
    run($item);

}

if ($ready) {

    run();

}

if (!class_exists('Greeter')) {
    class Greeter {}
}
