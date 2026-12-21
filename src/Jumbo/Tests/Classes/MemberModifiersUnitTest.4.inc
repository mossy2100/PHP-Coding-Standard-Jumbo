<?php

// MissingPropertyVisibility: promoted constructor parameters with no visibility, fixed by adding public after final, or
// before readonly. A set-visibility alone is allowed.
class PromotedVisibility
{
    public function __construct(
        readonly int $missing,
        final int $alsoMissing,
        #[Attr] readonly int $missingAfterAttribute,
        public readonly int $public,
        private(set) int $setOnly,
        protected readonly int $protected,
        int $notPromoted,
    ) {}
}

// MissingPropertyVisibility: fixed by adding public after final or abstract, or before any other modifier. VarUsed:
// fixed by replacing var with public.
abstract class MissingVisibility
{
    static $counter = 0;

    readonly int $id;

    static ?int $nullable = null;

    final static string $finalStatic = '';

    abstract string $abstractHook { get; }

    final string $finalHook {
        get => '';
    }

    #[Attr]
    static /* note */ int $commented = 0;

    var $oldStyle;

    public string $withHook {
        set {
            $local = $value;
            $this->withHook = $local;
        }
    }

    public function __construct(
        final readonly int $finalReadonly,
    ) {}
}

// MissingConstantVisibility: in a class, after final, in an interface, a trait and an enum. Allowed: an enum case and a
// global constant.
class Constants
{
    const A = 1;

    final const B = 2;

    public const C = 3;
}

interface HasConstant
{
    const D = 4;
}

trait TraitConstant
{
    const E = 5;
}

enum Suit
{
    case Hearts;

    const Wild = self::Hearts;
}

const GLOBAL_CONSTANT = 6;
