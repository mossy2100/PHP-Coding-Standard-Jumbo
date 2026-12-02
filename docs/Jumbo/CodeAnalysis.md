# Jumbo: Code Analysis

The sniffs Jumbo adds that look for likely mistakes, dead code, and code that's too complex, rather than for layout.
PERCS31 has none, as PER Coding Style is about how code looks. It covers the sniffs in the CodeAnalysis, Metrics, and
Variables folders.

Back to [Jumbo](Index.md).

---

## Generic.CodeAnalysis.EmptyStatement

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows a control structure with an empty body, such as `if ($a) {}`. It's usually unfinished code, or a condition
that should be inverted.

An empty `catch` is left to [`Squiz.Commenting.EmptyCatchComment`](Commenting.md#squizcommentingemptycatchcomment),
which allows one with a comment saying why, so Jumbo excludes `DetectedCatch`.

**Good:**

```php
if (!$ready) {
    wait();
}
```

**Bad:**

```php
if ($ready) {
} else {
    wait();
}
```

**Codes:**

- `DetectedIf`, `DetectedElse`, `DetectedForeach`, `DetectedWhile`, and so on, for each structure: an empty body.
- `DetectedCatch`: an empty `catch`. Excluded in Jumbo.

---

## Generic.CodeAnalysis.UnconditionalIfStatement

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

A warning for an `if` or `elseif` whose condition is only `true` or `false`. It's usually debug code left behind.

**Bad:**

```php
if (true) {
    log($order);
}
```

**Codes:**

- `Found`: a warning for a condition that's only `true` or `false`.

---

## Generic.CodeAnalysis.UnusedFunctionParameter

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no, as removing a parameter breaks the code that calls it

A warning for a parameter the function's body never uses. Jumbo excludes two groups of its codes:

- **A class that extends a class or implements an interface** is skipped, as the parent or the interface may fix the
  signature.
- **An unused parameter before a used one** is allowed, as it can't be dropped without moving the used one, which a
  callback's caller may not allow, as in `fn($value, $key) => $key > 0`.

**Good:**

```php
function total(int $price, int $quantity): int
{
    return $price * $quantity;
}
```

**Bad:**

```php
function total(int $price, int $quantity): int
{
    return $price;
}
```

**Codes:**

- `Found` and `FoundAfterLastUsed`: a warning for an unused parameter.
- `FoundBeforeLastUsed`, and the six `FoundInExtendedClass` and `FoundInImplementedInterface` codes. Excluded in Jumbo.

**Settings:**

| Property          | Default | Description                              |
| ----------------- | ------- | ---------------------------------------- |
| `ignoreTypeHints` | `[]`    | Skip a parameter with one of these types |

---

## Generic.CodeAnalysis.UselessOverridingMethod

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

A warning for a method that only calls the parent method of the same name, with the same arguments, so it could be
removed. It doesn't compare signatures, so an override that only widens the visibility or narrows a type needs a
`// phpcs:ignore`.

**Good:**

```php
final class Admin extends User
{
    /**
     * Returns the user's name, marked as an admin.
     */
    #[\Override]
    public function name(): string
    {
        return parent::name() . ' (admin)';
    }
}
```

**Bad:**

```php
final class Admin extends User
{
    /**
     * Returns the user's name.
     */
    #[\Override]
    public function name(): string
    {
        return parent::name();
    }
}
```

**Codes:**

- `Found`: a warning for a method that only calls its parent.

---

## Generic.Metrics.NestingLevel

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

A warning for a function with blocks nested more than 5 deep, and an error for more than 10. Deep nesting is hard to
follow, and an early `return` or a smaller function usually flattens it.

**Codes:**

- `TooHigh`: a warning for nesting deeper than `nestingLevel`.
- `MaxExceeded`: an error for nesting deeper than `absoluteNestingLevel`.

**Settings:**

| Property               | Default | Description                          |
| ---------------------- | ------- | ------------------------------------ |
| `nestingLevel`         | `5`     | The deepest nesting before a warning |
| `absoluteNestingLevel` | `10`    | The deepest nesting before an error  |

---

## Universal.CodeAnalysis.ConstructorDestructorReturn

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** no

A warning for returning a value from a constructor or destructor. PHP ignores the value when it's called by `new`, and
PHP 8.5 deprecates it. Jumbo only uses the `ReturnValueFound` code, so a return type on either isn't checked here. PHP
rejects one anyway.

**Bad:**

```php
public function __construct()
{
    return $this;
}
```

**Codes:**

- `ReturnValueFound`: a warning for a `return` with a value in a constructor or destructor.

---

## Universal.CodeAnalysis.ForeachUniqueAssignment

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes

Disallows the same variable as a `foreach` loop's key and value, as in `foreach ($items as $k => $k)`. The value
overwrites the key, so it's always a mistake.

**Codes:**

- `NotUnique`: the same variable as the key and the value.

---

## Universal.CodeAnalysis.NoDoubleNegative

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes, apart from beside `instanceof`

Disallows a double negative. `!!$x` is fixed to `(bool) $x`, which says what it does, and `!!!$x` to `!$x`.

**Good:**

```php
$isSet = (bool) $value;
```

**Bad:**

```php
$isSet = !!$value;
```

**Codes:**

- `FoundDouble`: `!!`.
- `FoundTriple`: `!!!`.

---

## Universal.CodeAnalysis.NoEchoSprintf

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes

Requires `printf()` in place of `echo sprintf()`, and `vprintf()` in place of `echo vsprintf()`.

**Good:**

```php
printf('%d items', $count);
```

**Bad:**

```php
echo sprintf('%d items', $count);
```

**Codes:**

- `Found`: `echo` of `sprintf()` or `vsprintf()`.

---

## Universal.CodeAnalysis.StaticInFinalClass

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes

Requires `self` in place of `static` in a final class, where they mean the same: in `static::`, `new static`, and
`instanceof static`. A return type isn't checked: on PHP 8.4, `self` can't replace a `static` return type that a parent
declares, so the fix would cause a fatal error. Jumbo excludes that code.

**Good:**

```php
final class Thing
{
    public static function make(): self
    {
        return new self();
    }
}
```

**Bad:**

```php
final class Thing
{
    public static function make(): self
    {
        return new static();
    }
}
```

**Codes:**

- `ScopeResolution`, `NewInstance`, and `InstanceOf`: `static` where `self` would do.
- `ReturnType`: a `static` return type. Excluded in Jumbo.

---

## SlevomatCodingStandard.Variables.DisallowVariableVariable

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Disallows a variable variable, as in `$$name`. Its name is only known when the code runs, so tools can't follow it, and
an array is almost always clearer.

**Good:**

```php
$value = $values[$name];
```

**Bad:**

```php
$value = $$name;
```

**Codes:**

- `DisallowedVariableVariable`: a variable variable.

---

## SlevomatCodingStandard.Variables.DuplicateAssignmentToVariable

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Disallows assigning to the same variable twice in one statement, as in `$total = $total = 1;`. It's usually a typo for
another variable.

**Codes:**

- `DuplicateAssignment`: the same variable assigned twice in a statement.
