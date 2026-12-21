<?php

// Valid: a visibility on every method, and functions that aren't methods.
class Valid
{
    public function a(): void {}

    final protected static function b(): void {}

    private function c(): void
    {
        $closure = function () {};
        $arrow = fn () => 1;
    }
}

function notAMethod(): void {}

// Missing: fixed by adding public after abstract or final, or before static.
abstract class Missing
{
    function plain(): void {}

    static function onlyStatic(): void {}

    final function onlyFinal(): void {}

    abstract function onlyAbstract(): void;

    final static function finalStatic(): void {}

    abstract /* note */ static function commented(): void;

    #[Attr]
    function withAttribute(): void {}

    /**
     * A docblock.
     */
    static function withDocBlock(): void {}
}

interface Contract
{
    function inInterface(): void;
}

trait Helper
{
    function inTrait(): void {}
}

enum Suit
{
    function inEnum(): void {}
}

$anon = new class {
    function inAnonymousClass(): void {}
};

// An anonymous class that's an argument: its properties aren't parameters.
$repository->add(new class {
    static int $count = 0;

    readonly int $id;

    var $name;

    public int $valid = 0;

    public function __construct(readonly int $a, int $b) {}
});

// An anonymous class inside a property hook, where a static variable isn't a property.
class HasHook
{
    public object $a {
        get {
            static $cache = null;

            return $cache ??= new class {
                static int $count = 0;
            };
        }
    }
}
