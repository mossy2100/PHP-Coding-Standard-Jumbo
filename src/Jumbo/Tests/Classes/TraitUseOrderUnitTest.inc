<?php

// === VALID ===

class NoTraits {}

class InOrder
{
    use Alpha;
    use beta;
    use Gamma, Zeta;
}

// A closure's use in a property hook isn't a trait's.
class HookClosure
{
    use Sorts;

    public array $rows {
        get {
            $key = $this->key;
            usort($this->data, static function (array $a, array $b) use ($key): int {
                return $a[$key] <=> $b[$key];
            });

            return $this->data;
        }
    }
}

// === INVALID ===

class OutOfOrder
{
    use Zeta;
    use Alpha;
    use \Gamma\Delta;

    public array $rows {
        get => array_map(function ($a) use ($zeta, $alpha) {
            return $a;
        }, $this->data);
    }
}

enum Names
{
    use Beta, Alpha;
}

// A comment stays with its trait: at the end of its line, or on the lines above it.
class Talker
{
    use Waver; // Only on Fridays.
    use Greeter;
}

trait Commented
{
    // The traits.

    // Waves.
    // Both hands.
    use Waver; /* Only on
        Fridays. */
    /**
     * Greets.
     */
    use Greeter { // Hello.
        hello as protected;
    } // Goodbye.
    use Alpha;
}

class Marked
{
    #region Traits
    use Waver;
    // Greets.
    use Greeter;
    #endregion
}

// Only the statements of the class itself are sorted, not those of a class in it.
class Outer
{
    use Alpha;

    public function make(): object
    {
        return new class {
            use Waver;
            use Greeter;
        };
    }
}

// A comment among the names of one statement is in the way.
class OneStatement
{
    use Waver, // Waves.
        Greeter;
}
