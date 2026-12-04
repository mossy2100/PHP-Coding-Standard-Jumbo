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
