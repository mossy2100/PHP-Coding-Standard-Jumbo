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

    // No error: var and a missing visibility are PERCS31.Classes.MemberVisibility's.
    var $oldStyle;

    // Several properties: no error, as Slevomat's DisallowMultiPropertyDefinition reports it.
    public $first, $second;

    // SpacingAfterType: none, fixed.
    public string$noSpace = '';

    // SpacingAfterType: two spaces, fixed.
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

    // SpacingAfterType: a line break, fixed.
    public string
        $splitType;

    // SpacingAfterType: a comment in the way, so not fixed.
    public string  /* note */ $commented;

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
    // A double underscore isn't a single one, so it passes, as on a method.
    private string $__double = 'ok';

    public function __construct(
        private int $__promoted,
    ) {}
}
