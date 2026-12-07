# Jumbo: Control Structures

The control structure sniffs Jumbo adds to [PERCS31's](../PERCS31/ControlStructures.md), which all run in Jumbo too.
PER Coding Style has no rule for any of these. Jumbo's changes to PERCS31's control structure sniffs are listed under
[PERCS31](Index.md#percs31).

Most of these replace a longer form with a shorter one that says the same thing: `??`, `?:`, `?->`, a ternary, or a
plain `return`.

Back to [Jumbo](Index.md).

---

## SlevomatCodingStandard.ControlStructures.DisallowContinueWithoutIntegerOperandInSwitch

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows `continue` with no number inside a `switch`. PHP treats it as `break`, and warns, so it's almost always a
mistake for `continue 2`. The fix changes it to `break`, which is what it does.

**Good:**

```php
foreach ($items as $item) {
    switch ($item) {
        case 1:
            continue 2;
        default:
            break;
    }
}
```

**Bad:**

```php
foreach ($items as $item) {
    switch ($item) {
        case 1:
            continue;
        default:
            break;
    }
}
```

**Codes:**

- `DisallowedContinueWithoutIntegerOperandInSwitch`: `continue` with no number in a `switch`.

---

## SlevomatCodingStandard.ControlStructures.RequireNullCoalesceEqualOperator

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `??=` where a variable is assigned its own value `??` another.

**Good:**

```php
$options['limit'] ??= 10;
```

**Bad:**

```php
$options['limit'] = $options['limit'] ?? 10;
```

**Codes:**

- `RequiredNullCoalesceEqualOperator`: an assignment that could use `??=`.

**Settings:**

| Property            | Default | Description                                                  |
| ------------------- | ------- | ------------------------------------------------------------ |
| `checkIfConditions` | `false` | Report `if (!isset($a)) { $a = 'x'; }` and similar `if`s too |

---

## SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `??` in place of a ternary that tests `isset()` or `null`.

**Good:**

```php
$name = $user['name'] ?? 'Guest';
```

**Bad:**

```php
$name = isset($user['name']) ? $user['name'] : 'Guest';
```

**Codes:**

- `NullCoalesceOperatorNotUsed`: a ternary that could be `??`.

---

## SlevomatCodingStandard.ControlStructures.RequireTernaryOperator

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, unless a comment is in the way

Requires a ternary in place of an `if`-`else` whose branches each only assign to the same variable, or only return a
value.

**Good:**

```php
$sign = $value >= 0 ? '+' : '-';
```

**Bad:**

```php
if ($value >= 0) {
    $sign = '+';
} else {
    $sign = '-';
}
```

**Codes:**

- `TernaryOperatorNotUsed`: an `if`-`else` that could be a ternary.

**Settings:**

| Property          | Default | Description                                              |
| ----------------- | ------- | -------------------------------------------------------- |
| `ignoreMultiLine` | `false` | Skip an `if`-`else` whose condition or value spans lines |

---

## SlevomatCodingStandard.ControlStructures.UselessIfConditionWithReturn

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, where the condition is certainly a boolean

Disallows an `if` that only returns `true` or `false`, when returning the condition would do. Where the condition might
not be a boolean, it's reported but not fixed, as the fix would need a `(bool)` cast.

**Good:**

```php
return $age >= 18;
```

**Bad:**

```php
if ($age >= 18) {
    return true;
}

return false;
```

**Codes:**

- `UselessIfCondition`: an `if` that only returns `true` or `false`.

**Settings:**

| Property                                         | Default | Description                                         |
| ------------------------------------------------ | ------- | --------------------------------------------------- |
| `assumeAllConditionExpressionsAreAlreadyBoolean` | `false` | Fix every case, as if each condition were a boolean |

---

## SlevomatCodingStandard.ControlStructures.UselessTernaryOperator

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, where the condition is certainly a boolean

Disallows a ternary that only gives `true` or `false`, as in `$a > $b ? true : false`.

**Good:**

```php
$isBig = $size > 10;
```

**Bad:**

```php
$isBig = $size > 10 ? true : false;
```

**Codes:**

- `UselessTernaryOperator`: a ternary that only gives `true` or `false`.

**Settings:**

| Property                                         | Default | Description                                         |
| ------------------------------------------------ | ------- | --------------------------------------------------- |
| `assumeAllConditionExpressionsAreAlreadyBoolean` | `false` | Fix every case, as if each condition were a boolean |

---

## SlevomatCodingStandard.Exceptions.RequireNonCapturingCatch

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires a `catch` with no variable where the variable isn't used, as PHP 8.0 allows.

**Good:**

```php
try {
    run();
} catch (Exception) {
    stop();
}
```

**Bad:**

```php
try {
    run();
} catch (Exception $e) {
    stop();
}
```

**Codes:**

- `NonCapturingCatchRequired`: a `catch` variable that isn't used.

---

## PhpCollective.ControlStructures.UnneededElse

- **From:** [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer)
- **Fixable:** yes

Disallows an `else` or `elseif` after branches that all end with `return`, `throw`, `continue`, or `break`. The fix
removes the `else`, and moves its body out, which leaves less nesting.

**Good:**

```php
if ($value > 0) {
    throw new RangeException();
}

log($value);
```

**Bad:**

```php
if ($value > 0) {
    throw new RangeException();
} else {
    log($value);
}
```

**Codes:**

- `UnneededElse`: an `else` or `elseif` after a branch that exits.

---

## Jumbo.ControlStructures.HeaderLayout

- **From:** Jumbo, new
- **Fixable:** yes

Requires a control structure's header on one line if it fits, and split over lines if it doesn't. It covers `if`,
`elseif`, `while`, a `do`-`while`'s `while`, `foreach`, `for`, `switch`, `match`, and `catch`.

PER allows either layout for a header that fits on one line, so joining one is an extra rule. For one that doesn't fit,
PER shows the layout, but no other sniff makes it. A header split over lines is also often left over after
[`Jumbo.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#jumboformattingexpressionformat) joins an array in
it.

- **A header split over lines** is joined if the whole line, up to and including ` {`, fits. A header with a comment,
  heredoc, multi-line string, or closure body is left alone. A multi-catch's types are joined with no space around the
  `|`.
- **A header on one line that's too long** is split. Its condition goes on its own line after the `(`, indented once,
  and `) {` on the next line, level with the keyword. A `for` header's expressions go on a line each, and so do a
  multi-catch's types, each after the first starting with its `|`, and the variable on the last type's line.

The condition itself isn't changed. If it's still too long on its own line, `ExpressionFormat` splits it, and
[`Jumbo.ControlStructures.ControlStructureSpacing`](../PERCS31/ControlStructures.md#jumbocontrolstructurescontrolstructurespacing)
puts a `foreach`'s `as` on its own line.

**Good:**

```php
foreach ([$m->inv(), $m->pow(-1)] as $inverse) {
    $this->check($inverse);
}

if (
    is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)
) {
    return true;
}

try {
    $this->run();
} catch (
    InvalidArgumentException
    |UnexpectedValueException
    |Vendor\Package\Exceptions\VeryLongExceptionNameThatPushesTheLinePastTheLimit $e
) {
    $this->log($e);
}
```

**Bad:**

```php
foreach (
    [$m->inv(), $m->pow(-1)] as $inverse
) {
    // ...
}

try {
    // ...
} catch (
    \RuntimeException $e
) {
    // ...
}

if (is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)) {
    return true;
}
```

**Codes:**

- `ShouldBeSingleLine`: a split header that fits on one line.
- `ShouldBeMultiLine`: a warning for a header on one line that's too long, as the line length is a soft limit.

**Settings:**

| Property        | Default | Description                               |
| --------------- | ------- | ----------------------------------------- |
| `maxLineLength` | `120`   | The longest line a joined header may make |
| `indent`        | `4`     | The number of spaces in one indent level  |

---

## Jumbo.ControlStructures.LanguageConstructWithParentheses

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows parentheses around a language construct's argument, as in `echo('x')`, except for `exit` and `die`.

The Slevomat sniff reports `die()`, and fixes it to `die`. But PER says `exit()` and `die()` SHOULD have parentheses,
which [`Universal.PHP.RequireExitDieParentheses`](../PERCS31/PHP.md#universalphprequireexitdieparentheses) checks, so the two sniffs would undo each other's fixes. The subclass
skips `exit` and `die`.

It also allows the parentheses around a closure with attributes, as in `return (` then `#[Pure]`, which
[`Jumbo.Attributes.AttributeLayout`](../PERCS31/Attributes.md#jumboattributesattributelayout) adds to give the attribute a line of its own. Everything else is left to the parent.

**Good:**

```php
echo $value;

exit();

return (
    #[Pure]
    static fn(int $x): int => $x * 2
);
```

**Bad:**

```php
echo($value);
```

**Codes:**

- `UsedWithParentheses`: parentheses around a language construct's argument.

---

## Jumbo.ControlStructures.MatchArmWrapIndent

- **From:** Jumbo, new
- **Fixable:** yes, unless a comment is among the arm's parts

Sets the indent of a `match` arm that's wrapped over lines. PER doesn't say how a wrapped arm is laid out, so this is an
extra rule, which keeps each arm distinct.

- **The conditions stay on one line.** A line that starts with the `=>`, or with the value after it, is indented one
  level past the arm's first line.
- **The conditions are split,** one per line with a trailing comma, as PERCS31 requires. Each is level with the first,
  and the `=>` starts the next line, indented once. That makes the trailing comma useful: adding a condition then
  changes one line.

The sniff also has two codes for where an arm's lines break, which Jumbo excludes, as that's
[`Jumbo.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#jumboformattingexpressionformat)'s job.

**Good:**

```php
$label = match ($code) {
    200, 201 => 'OK',
    $thisIsALongCondition, $andThisIsAnotherOne, $andAThirdCondition, $andAFourthCondition, $andAFifthCondition
        => $this->describe($code),
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
    $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne,
        => 'Long',
    default => 'Error',
};
```

**Bad:**

```php
$label = match ($code) {
    $thisIsALongCondition, $andThisIsAnotherOne, $andAThirdCondition, $andAFourthCondition, $andAFifthCondition
    => $this->describe($code),
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
        $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne,
        => 'Long',
    default => 'Error',
};
```

**Codes:**

- `Indent`: a wrapped line of an arm not indented one level past its first line.
- `ConditionIndent`: a split condition not level with the first.
- `ShouldBeSingleLine`: an arm that's wrapped, but fits on one line. Excluded in Jumbo.
- `ArrowNotOnOwnLine`: the `=>` on the last condition's line, when the conditions are split. Excluded in Jumbo.

**Settings:**

| Property        | Default | Description                                   |
| --------------- | ------- | --------------------------------------------- |
| `indent`        | `4`     | The number of spaces in one indent level      |
| `maxLineLength` | `120`   | The longest line an arm's first line may make |

---

## Jumbo.ControlStructures.RequireNullSafeObjectOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireNullSafeObjectOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `?->` in place of a ternary that tests for `null` before using an object.

PHP doesn't allow `?->` on a method call that makes a closure: a first-class callable, as in `$a?->b(...)`, or a
partial function application, as in `$a?->b(?)`. The Slevomat sniff makes that fix anyway, which PHP rejects. The
subclass skips a statement with a method call like that, and leaves everything else to the parent.

**Good:**

```php
$country = $user?->getCountry();
```

**Bad:**

```php
$country = $user !== null ? $user->getCountry() : null;
```

**Codes:**

- `RequiredNullSafeObjectOperator`: a `null` test that could be `?->`.

---

## Jumbo.ControlStructures.RequireShortTernaryOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireShortTernaryOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `$a ?: $b` in place of `$a ? $a : $b`.

PHP_CodeSniffer reads two other `?`s as a ternary's: the one in `set(?int $value)`, as it doesn't know about property
hooks, and a partial function application's placeholder, as in `foo(1, ?)`. The Slevomat sniff then looks for a `:`
that isn't there, and the error stops the file being checked. The subclass skips those `?`s, and leaves everything else
to the parent.

**Good:**

```php
$label = $title ?: 'Untitled';
```

**Bad:**

```php
$label = $title ? $title : 'Untitled';
```

**Codes:**

- `RequiredShortTernaryOperator`: a ternary that could be `?:`.

---

## Jumbo.ControlStructures.SimplifyForLoop

- **From:** Jumbo, new
- **Fixable:** yes, unless a comment is in a part the fix would remove

Requires a `while` loop where a `for` loop has only a condition, or none. A `for` loop with nothing to set up or step
is a `while` loop, written less plainly. A condition of several expressions, as in `for (; $a, $b;)`, can't be a
`while` loop's, so it's left alone.

It replaces `Generic.CodeAnalysis.ForLoopShouldBeWhileLoop`, which only warned, and adds php-cs-fixer's
`empty_loop_condition`.

**Good:**

```php
while ($i < 10) {
    $i++;
}

while (true) {
    break;
}
```

**Bad:**

```php
for (; $i < 10;) {
    $i++;
}

for (;;) {
    break;
}
```

**Codes:**

- `CanSimplify`: a `for` loop with only a condition.
- `Infinite`: `for (;;)`.
