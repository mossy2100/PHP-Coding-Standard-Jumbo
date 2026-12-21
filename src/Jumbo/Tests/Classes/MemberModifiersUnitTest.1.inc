<?php

// Protected: allowed in a class that isn't final, extends a class or uses a trait.
class One
{
    protected $a;
}

final class Two extends One
{
    protected $b;
}

final class Three
{
    use SomeTrait;

    protected $c;
}

// Protected: reported.
final class Four
{
    protected const A = 1;
    protected int $b = 2;
    public protected(set) int $c = 3;

    public function __construct(protected int $d)
    {
        $e = new class {
            protected $f;
        };
    }

    protected function g(): void
    {
    }
}

// Static methods: allowed.
class Five extends One
{
    private function a(): int
    {
        return $this->b;
    }

    private function b(): int
    {
        return parent::b();
    }

    private function c(): int
    {
        return $this->a() + self::d();
    }

    private function d(): string
    {
        return "{$this->b}";
    }

    private function e(): callable
    {
        return fn() => 1;
    }

    private function f(): string
    {
        return get_class();
    }

    private function g(): int
    {
        return self::inherited();
    }

    private static function h(): int
    {
        return 1;
    }

    public function i(): int
    {
        return 1;
    }

    private function __clone()
    {
    }
}

// Static methods: reported.
class Six
{
    private function a(int $x): int
    {
        return $x * self::b() + static::b();
    }

    private static function b(): callable
    {
        return static fn() => 1;
    }

    public function c(): int
    {
        return $this->a(1) + $this->a(2);
    }

    private function d(object $x): string
    {
        return get_class($x) . strlen('$this');
    }
}

// Protected in an enum: EnumProtected, as section 9 requires private there.
enum Seven
{
    use SomeTrait;

    protected const A = 1;
}

enum Eight
{
    protected const B = 2;

    protected function c(): void
    {
    }
}

// Final in a final class: reported on a method, a constant, a property and a promoted property, and in a trait alias,
// fixed by removing it, but not for an alias of only `as final;`.
final class Nine
{
    use SomeTrait {
        a as final b;
        c as final;
    }

    final public const D = 1;

    final public string $e = '';

    public function __construct(
        final public int $f,
    ) {}

    final public function g(): void {}

    final /* note */ public function h(): void {}

    public function i(): object
    {
        return new class {
            final public function j(): void {}
        };
    }
}

// Final in a class that isn't final: allowed.
class Ten
{
    final public function k(): void {}
}

// Not static: a private method that runs code which can use $this.
class Eleven
{
    private function render(string $file): void
    {
        include $file;
    }

    private function run(string $code): void
    {
        eval($code);
    }
}

// Not static: the class uses a trait, which may require an instance method.
class Twelve
{
    use Greets;

    private function name(): string
    {
        return 'Ann';
    }
}

// Not static: a call by a class's name that could be the parent's, and calls to a method whose name isn't known.
class Thirteen extends Base
{
    private function number(): int
    {
        return Base::id();
    }

    private function field(string $name): int
    {
        return self::$name();
    }

    private function braces(string $name): int
    {
        return self::{$name}();
    }

    private function constant(): int
    {
        return Base::ID;
    }
}

// A call by the class's own name, to an instance method and to a static one, and by another class's name.
class Fourteen
{
    private function own(): int
    {
        return Fourteen::instance();
    }

    private function ownStatic(): int
    {
        return Fourteen::make();
    }

    private function other(): int
    {
        return Other::make();
    }

    private static function make(): int
    {
        return 1;
    }

    public function instance(): int
    {
        return $this->a;
    }
}

// Final as a property's only modifier becomes public, as it would have none.
final class Fifteen
{
    final string $currency = 'AUD';

    final /* Why. */ $untyped;

    final readonly int $a;

    public function __construct(final int $cents)
    {
    }
}
