# Jumbo: Operators

The operator sniffs Jumbo adds to [PERCS31's](../PERCS31/Operators.md), which all run in Jumbo too. PER Coding Style has
no rule for any of these.

Jumbo also tightens PERCS31's operator sniffs: exactly one space around each operator, no space after a unary operator,
and the exact indent in a wrapped condition. Those changes are listed under [PERCS31](Index.md#percs31).

Back to [Jumbo](Index.md).

---

## Squiz.Operators.ValidLogicalOperators

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no, as the fix would change the precedence

Requires `&&` and `||` in place of `and` and `or`, which bind more loosely than `=`. So `$ok = $a and $b;` assigns `$a`
to `$ok`, then throws the result of the `and` away.

**Good:**

```php
$ok = $isValid && $isSaved;
```

**Bad:**

```php
$ok = $isValid and $isSaved;
```

**Codes:**

- `NotAllowed`: `and` or `or`.

---

## SlevomatCodingStandard.Operators.RequireCombinedAssignmentOperator

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, apart from an array element whose operand isn't a number

Requires a combined assignment operator, such as `+=` or `.=`, in place of repeating the variable, as in
`$total = $total + $tax`. An array element is treated with care, as it may be a string offset: one whose operand is a
string isn't reported, and one whose operand isn't a number is reported but not fixed.

**Good:**

```php
$total += $tax;
$message .= '!';
```

**Bad:**

```php
$total = $total + $tax;
$message = $message . '!';
```

**Codes:**

- `RequiredCombinedAssignmentOperator`: an assignment that could use a combined operator.

---

## Jumbo.Operators.BooleanOperatorPrecedence

- **From:** Jumbo, a fork of `Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence`, from PHP_CodeSniffer,
  with the same message and code
- **Fixable:** partly

Requires parentheses where different boolean operators are mixed in an expression, as in `($a && $b) || $c`. `&&` binds
tighter than `||`, but a reader shouldn't have to remember that. The Generic sniff has no fix.

A mix of `&&` and `||` is fixed by wrapping each `&&` group in parentheses, which is how PHP already reads it. That's
done only when every token in the expression binds tighter than `&&`, such as a variable, a call, a comparison, or `!`,
with anything in brackets taken as one operand. These are reported but not fixed:

- An assignment after the operators, as in `$a || $b && $c = 1`, which takes everything after the `=` as its value.
- A mix with `and`, `or`, or `xor`, which
  [`Squiz.Operators.ValidLogicalOperators`](#squizoperatorsvalidlogicaloperators) reports anyway.
- A token that might bind more loosely, such as `fn`, `match`, or a closure.
- Operators either side of a looser one, as in `$a && $b ?? $c || $d`, which are separate expressions.

**Good:**

```php
if (($user !== null && $user->isActive()) || $isAdmin) {
    grant();
}
```

**Bad:**

```php
if ($user !== null && $user->isActive() || $isAdmin) {
    grant();
}
```

**Codes:**

- `MissingParentheses`: different boolean operators mixed without parentheses.

---

## Jumbo.Operators.IncrementStyle

- **From:** Jumbo, new. `PreIncrement` is Laravel Pint's `increment_style`, with the post form.
- **Fixable:** partly: `PreIncrement` always, and the others where it's safe

Requires an increment or decrement to be a statement of its own, after its variable, and in place of adding or
subtracting 1. One form reads the same everywhere, and an increment hidden in an expression is easy to miss.

It replaces `SlevomatCodingStandard.Operators.RequireOnlyStandaloneIncrementAndDecrementOperators` and
`Squiz.Operators.IncrementDecrementUsage`'s `Found` code, which report the same, but have no fix. Squiz's `NotAllowed`
and `NoBrackets` codes are left out, as `NotStandalone` reports those lines.

### After the Variable

`$i++;`, not `++$i;`, where it's standalone: a statement of its own, or a `for` loop's step, where its value isn't used,
so the two forms do the same. One whose value is used, as in `$x = ++$i`, is left alone.

### In Place of Adding or Subtracting 1

`$i++;`, not `$i += 1;` or `$i = $i + 1;`, and `$i--;`, not `$i -= 1;` or `$i = $i - 1;`. It's only fixed when
standalone and the variable is certainly a number, as `++` does nothing to `null` or a `bool`, where `+= 1` gives `1`
or `2`, and it increments the letters of a string. A variable is certainly a number when:

- It's a parameter typed `int` or `float`, or every write to it in the function is a number: a numeric literal, or
  arithmetic on it and numeric literals.
- Nothing else may write to it: not `&`, `global`, `static`, `foreach`, `list()`, a call that may take it by reference,
  or `extract()`, `eval()`, `include`, or a variable variable in the function.
- For a decrement, it's also defined, as `--` does nothing to `null`: a typed parameter, or a first use that assigns it
  a number, directly in the function's body.

### A Statement of Its Own

An increment or decrement used for its value, as in `$items[$i++] = $value;`, is reported. A `for` loop's step with
several, as in `$i++, $j--`, counts as standalone, which Slevomat's didn't, as their values aren't used.

The fix moves a prefix increment to a statement before, and a postfix one to a statement after, so
`$items[$i++] = $value;` becomes `$items[$i] = $value;` and `$i++;`. That's only done for a plain variable in a
function, named once in the statement, which is a whole statement on its own line, not `return`, `throw`, or a control
structure's header. Nothing in it may skip the increment, as `&&`, `??`, `?:`, `?->`, or `match` can, or reach the
variable another way, as a closure, `compact()`, or a variable variable can. And the function can't make the variable a
reference or a global.

**Good:**

```php
for ($i = 0; $i < 10; $i++) {
    $count--;
}
```

**Bad:**

```php
for ($i = 0; $i < 10; ++$i) {
    --$count;
}
```

**Codes:**

- `PreIncrement`: a standalone `++$i` or `--$i`.
- `IncrementAssignment`: adding or subtracting 1 in place of an increment or decrement.
- `NotStandalone`: an increment or decrement used for its value.
