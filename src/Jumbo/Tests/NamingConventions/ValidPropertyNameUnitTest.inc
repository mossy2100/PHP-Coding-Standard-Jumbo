<?php

// === VALID: Basic properties ===

class ValidBasicProperties
{
    public string $name = 'foo';

    protected int $age = 0;

    private array $items = [];

    public static int $count = 0;

    public readonly string $id = 'abc';
}

// === VALID: Property hooks (variables inside should NOT trigger errors) ===

class ValidHookProperties
{
    public string $arrowHook {
        get => 'value';
    }

    public string $blockHook {
        get {
            $temp = 'hello';
            return $temp;
        }
        set {
            $this->blockHook = $value;
        }
    }

    public string $withDefault = 'default' {
        get => $this->withDefault;
        set => $this->withDefault = $value;
    }

    public private(set) string $aviz = 'test';

    final public string $finalHook {
        get => 'final';
    }
}

abstract class ValidAbstractProperties
{
    abstract public string $abstractProp { get; set; }
}

// === ERRORS ===

class ErrorProperties
{
    // LeadingUnderscore: an error.
    public string $_underscored = 'bad';

    // No error: var and a missing visibility are Jumbo.Classes.MemberVisibility's.
    var $oldStyle;

    // Several properties: no error, as Jumbo.Classes.DisallowMultiPropertyDefinition reports it.
    public $first, $second;

    // LeadingUnderscore: on a later property of a statement too.
    public int $third = 1, $_fourth = 2;

    // No error: the space after the type is Slevomat's PropertyDeclaration's.
    public string  $twoSpaces = '';

    // Modifier order: no error, as Slevomat's PropertyDeclaration reports it.
    static public int $staticFirst = 0;

    // Modifier order: no error (Slevomat).
    readonly public string $readonlyFirst = 'a';

    // Modifier order: no error (Slevomat).
    protected(set) public string $avizWrong = '';

    // Modifier order: no error (Slevomat).
    public final string $finalAfter {
        get => '';
    }
}

abstract class ErrorAbstractProperties
{
    // Modifier order: no error (Slevomat).
    public abstract string $abstractAfter { get; set; }
}

class MoreProperties
{
    // Valid: a set hook with an explicit parameter.
    public string $explicit {
        set(string $value) {
            $this->explicit = trim($value);
        }
    }

    // Valid: local variables and variables in strings are not properties.
    public function run(): string
    {
        $local = 'x';
        return "Value: $local";
    }
}

enum Status
{
    // Not reported: a property in an enum is a parse error, which getMemberProperties() rejects.
    public $invalid;
}

class PromotedProperties
{
    // LeadingUnderscore: an error on each promoted parameter, but not on the plain one.
    public function __construct(
        public readonly int $_promoted,
        private string $_alsoPromoted,
        int $_notPromoted,
        public int $fine,
    ) {
    }
}

class DoubleUnderscore
{
    // LeadingUnderscore: a double underscore too, and on a promoted parameter.
    private string $__double = 'bad';

    public function __construct(
        private int $__promoted,
    ) {}
}

// camelCase passes; snake_case, a capital first letter, and a digit first fail, on a static property and a promoted
// parameter too. Leading underscores are left out of the check, so `$_` and `$__double2` get only LeadingUnderscore. A
// hook's parameter and local, and a property that's only used, aren't checked.
class CaseChecked
{
    public int $camelCase = 0;
    public int $count = 0;
    public int $snake_case = 0;
    public static int $Static_prop = 0;
    private int $_snake_under = 0;
    private int $_2a = 0;
    private int $_ = 0;
    private int $__double2 = 0;

    public string $hooked {
        set(string $Hook_param) {
            $local_var = $Hook_param;
            $this->hooked = $local_var;
        }
    }

    public function __construct(private int $promoted_prop = 0, int $plain_param = 0)
    {
        echo $this->other_prop, self::$Other_static, $plain_param;
    }
}

// A property in an interface, and in an anonymous class.
interface HasName
{
    public string $_name { get; }
}

$a = new class {
    public int $_anon = 0;
};

// A closure in a property's default value (PHP 8.5) has variables of its own, which aren't properties.
class HoldsClosure
{
    public \Closure $handler = static function (int $_x): int {
        $_y = $_x;

        return $_y;
    };
}
