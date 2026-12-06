<?php

// === VALID: Standard indentation ===

class StandardIndent
{
    public string $name = 'foo';

    public function method(): string
    {
        if (true) {
            return 'yes';
        } else {
            return 'no';
        }
    }

    public function loops(): void
    {
        for ($i = 0; $i < 10; $i++) {
            echo $i;
        }

        foreach ([1, 2, 3] as $item) {
            echo $item;
        }

        while (false) {
            break;
        }
    }

    public function switchCase(): string
    {
        return match (true) {
            true => 'yes',
            false => 'no',
        };
    }
}

// === VALID: Property hooks with correct indentation ===

class ValidHookIndent
{
    public string $arrowHook {
        get => 'value';
    }

    public string $blockHook {
        get {
            return 'value';
        }
        set {
            $this->blockHook = $value;
        }
    }

    public string $complexHook {
        get {
            if (true) {
                return 'nested';
            }
            return 'default';
        }
        set {
            foreach (['a', 'b'] as $item) {
                echo $item;
            }
            $this->complexHook = $value;
        }
    }

    public string $withDefault = 'default' {
        get => $this->withDefault;
        set => $this->withDefault = $value;
    }

    public string $afterHooks = 'still correct';
}

// === ERRORS: Property hooks with wrong indentation ===

class ErrorHookIndent
{
    // Incorrect: hook body under-indented.
    public string $underIndent {
        get {
        return 'value';
        }
    }

    // Incorrect: code after hooks over-indented (exact check after closer).
        public string $afterHooksWrong = 'bad';
}

class ClosureInMethodWithTypedParameters
{
    // Correct: a typed parameter is not a property, so the closure body is not a property hook.
    public function run(Foo $foo, int $count): array
    {
        return array_map(
            static function (int $value) use ($count): int {
                return $value * $count;
            },
            $foo->values
        );
    }

    // Correct: a promoted constructor parameter with a hook.
    public function __construct(
        public string $name {
            set => trim($value);
        },
    ) {
    }
}

// Correct: an anonymous class with attributes, indented once from new (PER Coding Style 3.1, section 8).
$valid = new
    #[Attribute]
    class {
        public int $x = 1;
    };

// Incorrect: the class not indented from new, so its body and closing brace aren't either.
$invalid = new
    #[Attribute]
class {
    public int $x = 1;
};

// A match arm, valid.
$a = match ($x) {
    1 => 2,
    default => 3,
};

$b = match ($x) {
    1,
    2 => 3,
    default => 4,
};

$c = match ($x) {
    1 => foo(
        2,
        3,
    ),
    2 => [
        4,
        5,
    ],
    3 => static function () {
        return 6;
    },
    4 => $y
        + 7,
    default => match ($y) {
        1 => 2,
        default => 3,
    },
};

$d = foo(match ($x) {
    1 => 2,
    default => 3,
});

$e = foo(
    match ($x) {
        1 => 2,
        default => 3,
    },
);

$f = $y
    ?? match ($x) {
        1 => 2,
        default => 3,
    };

$g = match (true) {
    // A comment.
    $x > 1 => 2,

    /* Another. */
    default => 3,
};

$h = [
    'a' => match ($x) {
        1 => 2,
        default => 3,
    },
];

function f(int $x): int
{
    return match ($x) {
        1 => 2,
        default => 3,
    };
}

class C
{
    public int $p {
        get => match ($this->q) {
            1 => 2,
            default => 3,
        };
    }

    public function m(): int
    {
        return match ($this->q) {
            1 => 2,
            default => 3,
        };
    }
}

$i = match ($x) { 1 => 2, default => 3 };

$j = match (
    $x
) {
    1 => 2,
    default => 3,
};

// A later condition in an arm, split over lines, isn't checked.
$m = match ($x) {
    1,
    2 => 3,
    3,
        4 => 5,
    default => 6,
};

// A match arm indented too far.
$k = match ($x) {
        1 => 2,
    default => 3,
};

$l = match ($x) {
    1 => 2,
        default => 3,
};

$n = match ($x) {
    1 => match ($y) {
            1 => 2,
        default => 3,
    },
    default => 4,
};

function matchInFunction(int $x): int
{
    return match ($x) {
            1 => 2,
        default => 3,
    };
}

// === VALID: a body's first line, indented once ===

if (
    $a
    && $b
) {
    foo();
}

foo(function () {
    return 1;
});

foo(
    $a,
    function () {
        return 1;
    },
);

$a = [
    'x' => function () {
        return 1;
    },
];

$a->b()
    ->c(function () {
        return 1;
    });

switch ($a) {
    case 1:
        // A comment.
        foo();
        break;
    default:
        bar();
}

class FirstLineValid
{
    public function __construct(
        public string $name {
            set {
                if ($value === '') {
                    throw new Exception();
                }
            }
        },
    ) {
        foo();
    }
}

// === INVALID: a body's first line, indented too far ===

if ($a) {
        foo();
}

function firstLine()
{
        return 1;
}

if ($a) {
    foo();
} else {
        bar();
}

$f = function () {
        return 1;
};

foo(function () {
        return 1;
});

foo(
    function () {
            return 1;
    },
);

switch ($a) {
    case 1:
            foo();
}

if ($a) {
    // A comment.
        foo();
}

class FirstLineInvalid
{
    public string $a {
        get {
                return 1;
        }
    }

    public string $b {
            get => 1;
    }
}

// A hook's closing brace, and a hook list's, indented too far.
class HookClosers
{
    public string $name {
        get {
            return $this->name;
            }
        }

    public string $title {
        get {
            return $this->title;
        }
    }
}

// A case that falls through to one with a braced body. The original sniff wanted the braced case indented once more.
switch ($a) {
    case 5:
        $b = 5;
        // no break
    case 6: {
        $b = 6;
        break;
    }
}

switch ($a) {
    case 5:
        $b = 5;
        // no break
        case 6: {
            $b = 6;
            break;
        }
}

// A body after a return type split over lines is measured from the parameter list's line, not the type's last line.
function splitReturnType(
    int $x,
): A
    |B {
    return $x;
}

$splitReturnType = function () use (
    $x,
): A
    |B {
    return $x;
};

// A block in a case, with statements after it. PHP_CodeSniffer reads the block as the case's whole body, so the
// original sniff wanted its closing brace level with the case, and the fix left the lines after it indented wrongly.
switch ($a) {
    case 7:
        {
            $b = 7;
        }
        $c = 7;
        break;
}

// An array or call in a ternary branch in a match arm, valid: its closing bracket doesn't start an arm.
$a = match (true) {
    $x === 1 => $y
        ? [
            foo(
                2,
            ),
        ]
        : null,
    default => $z
        ? bar(
            3,
        )
        : null,
};

// A match arm in a call indented too little, after the first.
$a = foo(
    match (true) {
        $x === 1 => 1,
    default => 2,
    },
);

// A match arm after a subject split at an operator or a chain, valid: once past the line with the match's (.
$a = match ($x
    + $y) {
    1 => 2,
    default => 3,
};
$a = match ($x
    ->y()) {
    default => 3,
};

function matchWithSplitSubject(int $x, int $y): int
{
    return match ($x
        + $y) {
        default => 3,
    };
}

// A match arm indented twice after a split subject, once past its opening brace's line.
$a = match ($x
    + $y) {
        default => 3,
};

// A case body after a condition split with no parentheses is indented once past the case, not past the colon's line:
// right, then too far.
switch ($a) {
    case $b
        && $c:
        run();
        break;
    case // Why.
        4:
            run();
        break;
}
