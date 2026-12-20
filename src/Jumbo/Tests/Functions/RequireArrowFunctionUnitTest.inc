<?php

// phpcs:set Jumbo.Functions.RequireArrowFunction checkEmptyOnly false

// Valid: not only a return.
$a = function ($x) {
    $y = $x * 2;

    return $y;
};

// Valid: a bare return, which has nothing to put after =>.
$b = function (): void {
    return;
};

// Valid: an outer variable, which the closure doesn't see but an arrow function would capture. The closure nested in
// the second is invalid, as its use list reads from the closure around it, and so would an arrow function.
$e = function () {
    return $outer;
};
$f = function () {
    return function () use ($outer) {
        return $outer;
    };
};

// Valid: a variable variable, or a nested arrow function, which aren't checked.
$g = function ($name) {
    return $$name;
};
$h = function () {
    return fn($y) => $y;
};

// Valid: a variable captured by reference, which an arrow function can't do.
$i = function () use (&$total) {
    return $total;
};

// Invalid: only a return, using only parameters, `use` variables, $this and superglobals.
$j = function ($x) {
    return $x * 2;
};
$k = function () use ($rate) {
    return $rate + 1;
};
$l = static function (int $x): int {
    return $x + count($_GET);
};
$m = function () {
    return $this->total;
};

// Invalid: an argument, a named argument, an array's element or a match arm, which has no operator beside it.
usort($list, function ($p, $q) {
    return $p <=> $q;
});
$o = [function () {
    return 2;
}, 'key' => function () {
    return 3;
}];
run(callback: function () {
    return 4;
});
$r = match ($v) {
    1 => function () {
        return 5;
    },
    default => null,
};

// Invalid: after return, yield or an arrow function's =>, which aren't operators.
function makers(): Generator
{
    yield function () {
        return 6;
    };
    yield 'key' => function () {
        return 7;
    };

    return function () {
        return 8;
    };
}
$s = fn() => function () {
    return 9;
};

// Invalid: an operator after the closure would join the arrow function's body, so it goes in parentheses.
$c = function () {
    return 1;
} ?? null;
$d = function () {
    return 'a';
} instanceof Closure;

// Invalid: an operator before the closure, or a ternary's : after it, so it goes in parentheses too. PHP requires them
// on the right of a pipe.
$n = $flag ? function () {
    return 1;
} : function () {
    return 2;
};
$t = $fallback ?? function () {
    return 3;
};
$u = 3 |> function ($v) {
    return $v + 1;
};
run($flag ? DEFAULT_HANDLER : function () {
    return 4;
});

// Invalid: static and the attributes go inside the parentheses.
$w = #[Pure] #[Fast] static function () {
    return 5;
} ?? null;

// Invalid: already in parentheses, so it gets no more.
$x = (function () {
    return 6;
})();

// Invalid: a nested closure, which only reads its use list from this scope.
$p = function ($x) {
    return function ($y) use ($x) {
        return $x + $y;
    };
};

// Invalid, but not fixed: a comment the fix would remove.
$q = function () {
    // Why.
    return 3;
};

// Valid: a closure in a constant expression (PHP 8.5), where an arrow function isn't allowed: a constant's value, in an
// array or as a named argument to new, a property's and a parameter's default, an attribute's argument, and a static
// variable's value.
class ConstantExpressions
{
    public const Closure DOUBLE = static function (int $v): int {
        return $v * 2;
    };
    public const array HANDLERS = ['a' => static function (): int {
        return 1;
    }, array(static function (): int {
        return 2;
    })];
    public Closure $handler = static function (): int {
        return 3;
    };

    #[Hook(static function (): int {
        return 4;
    })]
    public function run(Closure $callback = static function (): int {
        return 5;
    }): void {
        static $cache = static function (): int {
            return 6;
        };
    }
}
const HANDLER = new Handler(callback: static function (): int {
    return 7;
});

// Invalid: a closure inside one in a constant expression isn't in the constant expression.
const OUTER = static function (): Closure {
    return static function (): int {
        return 8;
    };
};

// phpcs:set Jumbo.Functions.RequireArrowFunction checkEmptyOnly true

// Valid: with checkEmptyOnly on, the default, a closure that only returns isn't checked.
$y = function ($x) {
    return $x * 2;
};

// Invalid: an empty closure should be an arrow function, where that's possible.
function arrowFunctions(): array
{
    return [
        function () {},
        function (int $a, ...$b) {},
        function () use ($a) {},
        static function () {},
        function (): ?int {},
        #[Foo] function () {},
        function () {
        },
        function (
            int $a,
        ) use ($b): ?int {
        },
        function () /* Why. */ {},
        function () use ($a, /* Why. */ $b) {},
        function (/* Why. */ $a) {},
        function /* Why. */ () {},
        function () // Why.
        {
        },
        // Not possible, or not empty.
        function (): void {},
        function (): never {},
        function &() {},
        function () use (&$a) {},
        function () {
            // Why.
        },
        fn() => null,
    ];
}

// Invalid: an empty closure with an operator before or after it goes in parentheses.
$z = function () {} instanceof Closure;
$aa = static function () {} ?: 1;
$ab = #[Foo] function () {} ?? 1;
$ac = $fallback ?? function () {};
$ad = $flag ? function ($x) {} : function ($x) {};

// Valid: an empty closure in a constant expression.
const NOOP = static function () {};

// Valid: an expression that reads variables by name, which an arrow function doesn't capture.
$ae = static function () use ($a): array {
    return compact('a');
};
$af = static function () use ($a): array {
    return \get_defined_vars();
};
$ag = static function () use ($a): mixed {
    return eval('return $a;');
};
$ah = static function () use ($a): mixed {
    return include __DIR__ . '/a.php';
};

// phpcs:set Jumbo.Functions.RequireArrowFunction checkEmptyOnly false
// Valid: a variable in a string that the closure doesn't have, in each form.
$ai = static function (string $greeting): string {
    return "{$greeting}, {$name}";
};
$aj = static function (array $a): string {
    return "Hello, $a[$key]";
};
$ak = static function (string $greeting): string {
    return <<<TEXT
        {$greeting}, $name
        TEXT;
};
$al = static function (string $greeting): string {
    return "${greeting}";
};

// Valid: code after the return.
$am = static function (int $x): int {
    return $x * 2;
    echo 'Never runs.';
};

// Invalid: only its own variables in a string.
$an = static function (string $greeting) use ($name): string {
    return "{$greeting}, $name \$other";
};

// Invalid: a static property isn't a variable from outside.
$ao = static function (): array {
    return self::$items;
};
$ap = static function (string $class): array {
    return $class::$items + Foo::$items;
};

// Valid: the class of a static property, and a variable static property, are.
$aq = static function (): array {
    return $class::$items;
};
$ar = static function (): array {
    return Foo::$$name;
};

// Valid: a method named by a variable.
$as = static function (): array {
    return Foo::$method();
};
