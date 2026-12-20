# Code Analysis

The sniffs that look for likely mistakes, dead code, and code that's too complex, rather than for layout. All are extra
rules, as PER Coding Style is about how code looks. The page covers the sniffs in the CodeAnalysis, Metrics, and
Variables folders.

Back to [Jumbo](Index.md).

---

## Generic.CodeAnalysis.EmptyStatement

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches unfinished code. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a control structure with an empty body, such as `if ($a) {}`. It's usually unfinished code, or a condition
that should be inverted. A body with only a comment counts as empty, unlike a function's. See
[A Body With Only a Comment](JudgementCalls.md#a-body-with-only-a-comment).

Jumbo excludes these codes:

- **An empty loop:** `DetectedWhile`, `DetectedDo`, `DetectedFor`, and `DetectedForeach`, as a loop's header can do the
  work, as in `while (next($items)) {}`. That's the form [`Jumbo.ControlStructures.ControlStructureEmptyStatement`](ControlStructures.md#jumbocontrolstructurescontrolstructureemptystatement) asks
  for in place of no body.
- **An empty `catch`:** `DetectedCatch`, as it's left to [`Squiz.Commenting.EmptyCatchComment`](Commenting.md#squizcommentingemptycatchcomment), which allows one with a
  comment saying why.

**Good:**

```php
if (!$ready) {
    wait();
}
```

```php
while (next($items)) {}
```

**Bad:**

```php
if ($ready) {
} else {
    wait();
}
```

**Codes:**

- `DetectedIf`, `DetectedElse`, `DetectedTry`, `DetectedSwitch`, and so on, for each structure: an empty body.
- `DetectedWhile`, `DetectedDo`, `DetectedFor`, and `DetectedForeach`: an empty loop. Excluded in Jumbo.
- `DetectedCatch`: an empty `catch`. Excluded in Jumbo.

---

## Generic.CodeAnalysis.UnconditionalIfStatement

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches debug code left behind. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for an `if` or `elseif` whose condition is only `true` or `false`. It's usually debug code left behind.

**Good:**

```php
if ($isDebug) {
    log($order);
}
```

**Bad:**

```php
if (true) {
    log($order);
}
```

**Codes:**

- `Found`: a warning for a condition that's only `true` or `false`.

---

## Generic.Metrics.NestingLevel

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** deep nesting is hard to follow. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for a function with blocks nested more than 5 deep, and an error for more than 10. An early `return` or
`continue`, or a smaller function, usually flattens it.

**Good:**

```php
/**
 * Counts the heavy items in the paid orders.
 *
 * @param list<Order> $orders
 */
function countLargeItems(array $orders): int
{
    $count = 0;
    foreach ($orders as $order) {
        if (!$order->isPaid) {
            continue;
        }

        foreach ($order->items as $item) {
            $count += (int) ($item->weight > 100);
        }
    }

    return $count;
}
```

**Bad:**

```php
/**
 * Counts the heavy items in the paid orders.
 *
 * @param list<Order> $orders
 */
function countLargeItems(array $orders): int
{
    $count = 0;
    if ($orders !== []) {
        foreach ($orders as $order) {
            if ($order->isPaid) {
                if ($order->items !== []) {
                    foreach ($order->items as $item) {
                        if ($item->weight > 100) {
                            $count++;
                        }
                    }
                }
            }
        }
    }

    return $count;
}
```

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
- **Extra rule:** PHP 8.5 deprecates it. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for returning a value from a constructor or destructor. PHP ignores the value when it's called by `new`, and
PHP 8.5 deprecates it. Jumbo only uses the `ReturnValueFound` code, so a return type on either isn't checked here. PHP
rejects one anyway.

**Good:**

```php
final class Report
{
    public function __construct(private string $title)
    {
        $this->title = trim($title);
    }
}
```

**Bad:**

```php
final class Report
{
    public function __construct()
    {
        return $this;
    }
}
```

**Codes:**

- `ReturnValueFound`: a warning for a `return` with a value in a constructor or destructor.

---

## Universal.CodeAnalysis.NoDoubleNegative

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** a double negative is easy to misread. PER Coding Style 3.1 doesn't cover it.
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
- `FoundDoubleWithInstanceof`: `!!` before an `instanceof` expression. It isn't fixed, as `(bool)` binds more tightly
  than `instanceof`.

---

## Universal.CodeAnalysis.StaticInFinalClass

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** in a final class, `static` can only mean `self`, so `self` says what the code does. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Requires `self` in place of `static` in a final class, an enum, or an anonymous class, where they mean the same: in
`static::`, `new static`, and `instanceof static`. A return type isn't checked: on PHP 8.4, `self` can't replace a
`static` return type that a parent declares, so the fix would cause a fatal error. Jumbo excludes that code.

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

## SlevomatCodingStandard.Variables.DuplicateAssignmentToVariable

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** catches a likely typo. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows assigning to a variable, and then straight away to the same variable again, as in `$total = $total = 1;`. It's
usually a typo for another variable. [`Jumbo.PHP.AssignmentPlacement`](PHP.md#jumbophpassignmentplacement) reports any other chain.

**Good:**

```php
$total = 0;
$count = 0;
```

**Bad:**

```php
$total = $total = 0;
```

**Codes:**

- `DuplicateAssignment`: the same variable assigned twice in a row.

---

## Jumbo.CodeAnalysis.DisallowVariableVariable

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Variables.DisallowVariableVariable`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** tools can't follow a variable variable. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a variable variable, as in `$$name`. Its name is only known when the code runs, so tools can't follow it, and
an array is almost always clearer.

One in a string, as in `"{$$name}"`, is reported too, which the Slevomat sniff misses. `"${name}"` reads `$name`, so
it's left to [`Jumbo.Strings.InterpolatedVariables`](Strings.md#jumbostringsinterpolatedvariables), which reports the deprecated syntax.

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

## Jumbo.CodeAnalysis.ForeachUniqueAssignment

- **From:** Jumbo, replacing `Universal.CodeAnalysis.ForeachUniqueAssignment`, from [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra)
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no, as only the developer knows which variable was meant

Disallows the same variable as a `foreach` loop's key and value, as in `foreach ($items as $k => $k)`. The value
overwrites the key, so it's always a mistake. The PHPCSExtra sniff's fix removes the key, which hides the typo.

**Good:**

```php
foreach ($prices as $name => $price) {
    echo "{$name}: {$price}";
}
```

**Bad:**

```php
foreach ($prices as $price => $price) {
    echo $price;
}
```

**Codes:**

- `NotUnique`: the same variable as the key and the value.

---

## Jumbo.CodeAnalysis.NoEchoSprintf

- **From:** Jumbo, replacing `Universal.CodeAnalysis.NoEchoSprintf`, from [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra)
- **Extra rule:** `printf()` does the same in one call. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires `printf()` in place of `echo sprintf()`, and `vprintf()` in place of `echo vsprintf()`.

A `sprintf()` that the file imports from a namespace, or declares, is left alone, as it isn't PHP's. The PHPCSExtra
sniff swaps that one for `printf()` too.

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

## Jumbo.CodeAnalysis.UselessOverridingMethod

- **From:** Jumbo, a subclass of `Generic.CodeAnalysis.UselessOverridingMethod`, from PHP_CodeSniffer
- **Extra rule:** finds dead code. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for a method that only calls the parent method of the same name, with the same arguments, so it could be
removed. It doesn't compare signatures, so an override that only widens the visibility, narrows a type, or changes a
default value needs a `// phpcs:ignore`.

A constructor that promotes a parameter is left alone, as removing it would remove the property. The PHP_CodeSniffer
sniff reports it.

**Good:**

```php
final class Admin extends User
{
    /**
     * Returns the user's name, marked as an admin.
     */
    #[Override]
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
    #[Override]
    public function name(): string
    {
        return parent::name();
    }
}
```

**Codes:**

- `Found`: a warning for a method that only calls its parent.
