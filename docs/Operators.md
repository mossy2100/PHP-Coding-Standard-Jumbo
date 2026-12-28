# Operators

The sniffs for the space around operators, for where an operator goes when a statement wraps, and for which operators to
use: `&&` and `||` in place of `and` and `or`, combined assignments, parentheses in a mix of boolean operators, and the
form of an increment. The space after a cast is on the [Formatting](Formatting.md#genericformattingspaceaftercast) page, the space around a compound type's `|` and `&`
on the [Type Hints](TypeHints.md) page, and the space around `=>` on the [White Space](WhiteSpace.md) page.

[Section 6](https://www.php-fig.org/per/coding-style/#6-operators) says "All operators not described here are left undefined." See [Operators Not Listed](JudgementCalls.md#operators-not-listed) for how that's read.

Back to [Jumbo](Index.md).

---

## Squiz.Operators.ValidLogicalOperators

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** catches a likely bug, as `and` and `or` bind more loosely than `=`. PER Coding Style 3.1 doesn't cover
  it.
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

## Jumbo.Operators.OperatorPlacement

- **From:** Jumbo, new
- **PER-CS:** [6.4 Operator's Placement](https://www.php-fig.org/per/coding-style/#64-operators-placement): "A statement that includes an operator MAY be split across multiple lines, where
  each subsequent line is indented once. When doing so, the operator MUST be placed at the beginning of the new line;
  ternaries MUST occupy 3 lines, never 2." [7.1](https://www.php-fig.org/per/coding-style/#71-short-closures) says the same of an arrow function's `=>`.
- **Extra rule:** a wrapped line in a control structure's condition indented exactly once past the line with the `(`,
  not at least once (`requireExactConditionIndent`), so a condition is laid out one way. PER only says "at least once".
- **Fixable:** yes, unless a comment follows an operator at the end of a line, or is next to a full ternary's `?` or `:`

Requires a binary operator to start the next line when a statement wraps at it, not end this one, and that line to be
indented once past the line its expression starts on. Operators within a line aren't affected. The spec says "a
statement", and that's read as applying wherever an expression is split, including a list item. See
[Where a Wrapped Operator Goes](JudgementCalls.md#where-a-wrapped-operator-goes).

It covers every binary operator: assignment, arithmetic, comparison, bitwise, and logical operators, including `&&` and
`||` in a condition, `??`, `.`, `instanceof`, the short ternary `?:`, an arrow function's `=>`, and the pipe operator
`|>` (PHP 8.5).

It replaces:

- `Universal.Operators.ConcatPosition`, which only checks `.`.
- `PSR12.ControlStructures.BooleanOperatorPlacement`, which only checks `&&` and `||` in a condition, and whose fix
  splits at every one of them in the condition, however deeply nested.

### The Indent

The expression starts after the nearest `;`, `,`, opening bracket, or full ternary `?` or `:`. Where it is decides the
indent:

- **A statement or a list item:** exactly once past the line the expression starts on. A list item is a call argument,
  an array element, or a `match` arm.
- **The value of an `=` or `=>` that starts a line:** exactly once past that line, so once more than the `=` or `=>`.
  That's any assignment operator, and the `=>` of an array item, a `match` arm, a `yield`, or an arrow function. It
  comes before the other rules here, unless the operator is in grouping parentheses in the value. See
  [The Value of an `=` or `=>` That Starts a Line](JudgementCalls.md#the-value-of-an--or--that-starts-a-line).
- **Grouping parentheses:** exactly once past the line with the `(`, as in `$x = $a && (`. So when the group's first
  value is on the line after the `(`, a wrapped operator lines up with it. That's the layout section 5.1's example gives
  a condition's parentheses: the lines in a group read as one level, and the group's own line shows that it continues
  the statement. See [Operators in Grouping Parentheses](JudgementCalls.md#operators-in-grouping-parentheses).
- **An arrow function's `=>`:** exactly once past the line its own `fn` starts on, in grouping parentheses or not. So a
  nested arrow function's wrapped `=>` is indented once more than the one before it, at each level. The same goes for an
  operator wrapped in its body, if the `=>` doesn't start a line.
- **A control structure's condition:** a line starting with any operator exactly once past the line with the `(`
  (`requireExactConditionIndent`), as in grouping parentheses. With the setting off, at least once past it, as sections
  5.1 to 5.4 say "at least once". An expression nested in the condition, such as a call's argument or an arrow
  function's body, follows the rules above.
- **A multi-line `case` condition:** not checked here. See [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration).

### What's Left to Other Sniffs

- **`=>` in an array or a `match` arm** isn't checked, as section 6.2 doesn't list it.
- **An assignment operator before a multi-line array's `[`** on the next line is left to
  [`Jumbo.Arrays.MultiLineArrayLayout`](Arrays.md#jumboarraysmultilinearraylayout), whose fix gives `$a = [`.
- **A short ternary with something between its `?` and `:`,** such as `$a ? : $b`, is joined by
  [`Jumbo.Operators.OperatorSpacing`](#jumbooperatorsoperatorspacing) first, and checked here as `?:`.

### A Full Ternary

A ternary split at its `?` or `:` takes three lines, with `?` and `:` each starting a line, indented once.

- Each of `?` and `:` is followed by its value on the same line, so a `?` or `:` alone on a line is reported too.
- A blank line before the `?` or `:` adds a line, so it's reported.
- Only a value or condition that wraps over lines of its own may make a ternary longer than three lines.
- A ternary is split if there's a line break right before or after its `?` or `:`. A value or condition split over lines
  doesn't split it, so it's left alone, as other binary operators are.
- The `?` of a nullable type in a `set` hook's parameter, which PHP_CodeSniffer reads as a ternary's, is skipped.

A split ternary that fits on one line is also reported by [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) as `ShouldBeSingleLine`,
which joins it instead. Both reports stand, as PER allows either form, and `phpcbf` ends on one line.

See [When a Ternary Is Split](JudgementCalls.md#when-a-ternary-is-split).

A ternary nested in another's middle operand is checked as a ternary of its own, so it's indented once past the line it
starts on:

```php
$label = $isActive
    ? $isAdmin
        ? 'Admin'
        : 'User'
    : 'Inactive';
```

### Examples and Codes

Jumbo joins a split expression that fits on one line, so the Good examples are all too long for one.

**Good:**

```php
$label = $subscription->isActive() && !$subscription->isCancelled()
    ? $translator->translate('subscription.active')
    : $translator->translate('subscription.inactive');

$total = $order->subtotalExcludingTax * $customer->exchangeRate + $order->shippingCost->amount
    - $customer->loyaltyDiscount->amount;

$subscriptionRenewalReminder = $configuration->subscriptionRenewalReminderTemplate
    ?? $defaultSubscriptionRenewalReminder;

$mailer->send(
    "{$customer->emailAddress}{$configuration->subjectSeparator}"
        . $translator->translate('subscription.renewed.subject.line'),
    $message,
);

if (
    $subscription->isActive() && $customer->hasVerifiedEmailAddress() && $configuration->renewalRemindersEnabled
    && $subscription->daysUntilRenewal() < 7
) {
    $mailer->sendReminder($customer);
}
```

**Bad:**

```php
$label = $isActive
    ? 'Active' : 'Inactive';

$label = $isActive ? 'Active' :
    'Inactive';

$options = $isActive ? [
    'active' => true,
]
    : [];

$total = $price * $quantity +
    $shipping -
    $discount;

$label =
    $isActive ? 'Active' : 'Inactive';

$sum = $a
        + $b;

$this->expectOutputString(
    'first'
    . 'second',
);
```

**Codes:**

- `AtEndOfLine`: an operator at the end of a line, where a statement wraps.
- `Indent`: a wrapped line not indented as above.
- `TernaryLayout`: a split ternary not on three lines, with `?` and `:` each starting one.
- `BlankLineInTernary`: a blank line before a split ternary's `?` or `:`.

**Settings:**

| Property                      | Default                   | Description                                           |
| ----------------------------- | ------------------------- | ----------------------------------------------------- |
| `requireExactConditionIndent` | `true` | Require the exact condition indent, not at least once |
| `indent`                      | `4`                       | The number of spaces in one indent level              |

---

## Jumbo.Operators.OperatorSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.OperatorSpacing`, from PHP_CodeSniffer
- **PER-CS:** [6.2 Binary Operators](https://www.php-fig.org/per/coding-style/#62-binary-operators): "All binary operators MUST be preceded and followed by at least one space", and
  [6.3 Ternary Operators](https://www.php-fig.org/per/coding-style/#63-ternary-operators), which says the same of a ternary's `?` and `:`, and that without its middle operand it "MUST
  follow the same style rules as other binary comparison operators" (`SplitShortTernary`)
- **Extra rule:** exactly one space, not at least one, including before an assignment, so nothing is lined up
  (`SpacingBefore`, `SpacingAfter`, `SpacingBeforeAmp`, and `SpacingAfterAmp`). PER allows more, for readability.
- **Fixable:** yes, unless a comment is next to the space, or between a short ternary's `?` and `:`

Requires exactly one space around binary operators, including `&&`, `||`, `and`, `or`, `xor`, `.`, and the pipe operator
`|>`. A line break counts as the space (`ignoreNewlines`). It replaces `PSR12.Operators.OperatorSpacing`, which doesn't
know `|>`.

### Where It Differs From the Parent

- **`|>` (PHP 8.5):** it's checked when PHP_CodeSniffer runs on PHP 8.5. On PHP 8.4, where `|>` is a parse error, it's
  left alone.
- **A unary `+` or `-`:** the parent reads one that starts a statement, as in `foo();` then `-$a->b();`, as binary, and
  reports the missing space before it. Section 6 leaves a unary operator undefined, so this sniff skips it.
- **`=&`:** the parent skips an `=` directly followed by `&`, so this sniff checks it. PHP has no `=&` operator. It
  reads an `=` and a reference `&`, so `$x=&$a` and `$x =&$a` are reported. This sniff adds the space after the `=`, and
  [`Jumbo.Operators.UnaryOperatorSpacing`](#jumbooperatorsunaryoperatorspacing) removes any after the `&`, so `$x =& $a` is fixed to `$x = &$a` too. See
  [6.2 Binary Operators](JudgementCalls.md#62-binary-operators).
- **`=>`:** not checked, as section 6.2 doesn't list it. Each use of `=>` has its own sniff, such as
  [`Jumbo.WhiteSpace.ArrowSpacing`](WhiteSpace.md#jumbowhitespacearrowspacing) for a `match` arm's and an array's.
- **A default value's `=`** is a binary operator too, which this sniff checks with `checkDefaultValues` on. It's off by
  default, leaving the `=` to [`Squiz.Functions.FunctionDeclarationArgumentSpacing`](Functions.md#squizfunctionsfunctiondeclarationargumentspacing)'s `SpaceBeforeEquals` and
  `SpaceAfterEquals`, which also require exactly one space, so `int $a = 1` passes and `int $a=1` is reported.
- **Not operators,** so skipped here and by `Jumbo.Operators.OperatorPlacement`:
  - the `|` in a multi-catch, as in `catch (A|B $e)`, which is a union type with no space either side, checked by
    [`Jumbo.TypeHints.CompoundType`](TypeHints.md#jumbotypehintscompoundtype)
  - the `&` of a by-reference hook, as in `&get => $this->items;`
  - the `|`, `&`, and `?` of a `set` hook's parameter type, as in `set(int|string $value)`
  - a partial function application's placeholder, as in `foo(1, ?)` (PHP 8.6), which PHP_CodeSniffer reads as a
    ternary's `?`

### A Short Ternary

A short ternary must be written `?:`, with nothing between the `?` and `:`, as [section 6.3](https://www.php-fig.org/per/coding-style/#63-ternary-operators) says it follows the rules for
other binary operators, and its examples write it as one. Anything between them, a line break included, is reported. The
fix joins them where the `:` is.

**Good:**

```php
$slug = $title |> trim(...) |> strtolower(...);
$name = $given ?: $default;
```

**Bad:**

```php
$slug = $title|>trim(...)|>strtolower(...);
$name = $given ? : $default;
```

**Codes:**

- `NoSpaceBefore` and `NoSpaceAfter`: no space before or after an operator.
- `NoSpaceBeforeAmp` and `NoSpaceAfterAmp`: no space before or after a bitwise `&`.
- `SplitShortTernary`: something between a short ternary's `?` and `:`.
- `SpacingBefore`, `SpacingAfter`, `SpacingBeforeAmp`, and `SpacingAfterAmp`: more than one space.

**Settings:**

| Property                         | Default                   | Description                                         |
| -------------------------------- | ------------------------- | --------------------------------------------------- |
| `checkDefaultValues`             | `false` | Check the `=` of a parameter's default value        |
| `ignoreNewlines`                 | `true`  | Allow a line break as the space around an operator  |
| `ignoreSpacingBeforeAssignments` | `false` | Allow more than one space before `=`, for alignment |

---

## Jumbo.Operators.UnaryOperatorSpacing

- **From:** Jumbo, new
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "When using the reference operator `&` before an argument, there MUST
  NOT be a space after it."
- **Extra rule:** no whitespace after a prefix unary `+`, `-`, `!`, `~`, or `@` either, which section 6 leaves undefined
  (the five settings for them set to `true`), as the operator belongs to its operand.
- **Fixable:** yes, unless a comment is between the operator and its operand

Disallows whitespace, including a line break, after a reference `&`. It can also check a prefix unary `+`, `-`, `!`,
`~`, and `@`, which are off by default, as section 6 leaves them undefined. Jumbo turns them on.

Section 4.5's rule is read as the rule for the operator, wherever it's used:

- a parameter, and a closure's `use` list
- a reference assignment, as in `$x = &$a`
- a `foreach` value
- an array's values, and a destructuring list's
- a function, closure, or arrow function that returns by reference, as in `function &find()`
- a by-reference hook, as in `&get`

A bitwise `&` isn't a reference, so it's skipped, including in a parameter's default value. A binary `+` or `-` is
skipped, as [`Jumbo.Operators.OperatorSpacing`](#jumbooperatorsoperatorspacing) checks it. The space in `- -$a` and `+ +$a` is left alone, as without it
PHP reads `--` or `++`.

Section 4.5 has the same rule for the spread operator `...`, which [`Generic.WhiteSpace.SpreadOperatorSpacingAfter`](WhiteSpace.md#genericwhitespacespreadoperatorspacingafter)
checks. [`Jumbo.WhiteSpace.IncrementDecrementSpacing`](WhiteSpace.md#jumbowhitespaceincrementdecrementspacing) checks `++` and `--`, and a cast keeps the single space after it
that section 6.1 requires.

It replaces `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpacingAfterReference`, which only checks a
parameter.

**Good:**

```php
$total = &$totals[$key];

foreach ($items as &$item) {
    $item = trim($item);
}

function &increment(int &$count): int
{
    $count++;

    return $count;
}
```

**Bad:**

```php
$total = & $totals[$key];
$total =& $totals[$key];

foreach ($items as & $item) {
    $item = trim($item);
}

function & increment(int & $count): int
{
    $count++;

    return $count;
}
```

**Codes:**

- `WhitespaceAfter`: whitespace after a unary operator that's checked.

**Settings:**

| Property                    | Default                   | Description                                 |
| --------------------------- | ------------------------- | ------------------------------------------- |
| `checkReferenceOperator`    | `true`                    | Check the reference operator, as in `&$a`   |
| `checkPlusOperator`         | `true` | Check the unary plus operator, as in `+$a`  |
| `checkNegationOperator`     | `true` | Check the negation operator, as in `-$a`    |
| `checkNotOperator`          | `true` | Check the logical not operator, as in `!$a` |
| `checkBitwiseNotOperator`   | `true` | Check the bitwise not operator, as in `~$a` |
| `checkErrorControlOperator` | `true` | Check the error control operator, `@`       |

---

## Jumbo.Operators.BooleanOperatorPrecedence

- **From:** Jumbo, a fork of `Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence`, from PHP_CodeSniffer 4.0,
  with the same message and code. It isn't a subclass, as the Generic sniff's state is private, and its one `process()`
  method reports with no fix, so a subclass would replace all of it.
- **Extra rule:** makes plain that `&&` binds tighter than `||`. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly

Requires parentheses where different boolean operators are mixed in an expression, as in `($a && $b) || $c`. `&&` binds
tighter than `||`, but a reader shouldn't have to remember that. The Generic sniff has no fix.

A mix of `&&` and `||` is fixed by wrapping each `&&` group in parentheses, which is how PHP already reads it. That's
done only when every token in the expression binds tighter than `&&`, such as a variable, a call, a comparison, or `!`,
with anything in brackets taken as one operand. These are reported but not fixed:

- An assignment after the operators, as in `$a || $b && $c = 1`, which takes everything after the `=` as its value.
- A mix with `and`, `or`, or `xor`, which [`Squiz.Operators.ValidLogicalOperators`](#squizoperatorsvalidlogicaloperators) reports anyway.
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
- **Extra rule:** one form reads the same everywhere, and an increment hidden in an expression is easy to miss. PER
  Coding Style 3.1 doesn't cover it.
- **Fixable:** partly: `PreIncrement` unless a comment is before the variable, and the others where it's safe

Requires an increment or decrement to be a statement of its own, after its variable, and in place of adding or
subtracting 1.

It replaces `SlevomatCodingStandard.Operators.RequireOnlyStandaloneIncrementAndDecrementOperators` and
`Squiz.Operators.IncrementDecrementUsage`'s `Found` code, which report the same, but have no fix. Squiz's `NotAllowed`
and `NoBrackets` codes are left out, as `NotStandalone` reports those lines.

### After the Variable

`$i++;`, not `++$i;`, where it's standalone: a statement of its own, or a `for` loop's step, where its value isn't used,
so the two forms do the same. One whose value is used, as in `$x = ++$i`, is left alone.

### In Place of Adding or Subtracting 1

`$i++;`, not `$i += 1;`, and `$i--;`, not `$i -= 1;`. `$i = $i + 1;` is left to
[`Jumbo.Operators.RequireCombinedAssignmentOperator`](#jumbooperatorsrequirecombinedassignmentoperator), whose fix gives `$i += 1;`.

It's only fixed when standalone and the variable is certainly a number, as `++` does nothing to a `bool`, where `+= 1`
gives `1` or `2`, and it increments the letters of a string. A variable is certainly a number when:

- It's a parameter typed `int` or `float`, or every write to it in the function is a number: a numeric literal, or
  arithmetic on it and numeric literals.
- Nothing else may write to it: not `&`, `global`, `static`, `foreach`, `list()`, a call that may take it by reference,
  or `extract()`, `eval()`, `include`, or a variable variable in the function.
- For a decrement, it's also defined, as `--` does nothing to `null`: a typed parameter, or a first use that assigns it
  a number, directly in the function's body.

### A Statement of Its Own

An increment or decrement used for its value, as in `$items[$i++] = $value;`, is reported. A `for` loop's step with
several, as in `$i++, $j--`, counts as standalone, as their values aren't used.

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

---

## Jumbo.Operators.RequireCombinedAssignmentOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Operators.RequireCombinedAssignmentOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** the variable is named once, so a reader doesn't have to check that the two are the same. PER Coding
  Style 3.1 doesn't cover it.
- **Fixable:** yes, apart from an array element whose operand isn't a number, or with a comment before the operator

Requires a combined assignment operator, such as `+=` or `.=`, in place of repeating the variable, as in
`$total = $total + $tax`. An array element is treated with care, as it may be a string offset: one whose operand is a
string isn't reported, and one whose operand isn't a number is reported but not fixed.

An assignment whose value has an operator that binds more loosely than the first one, outside any brackets, isn't
reported, as no combined operator gives the same result. So `$a = $a + $b |> abs(...)` is left alone, as
`$a += $b |> abs(...)` pipes only `$b`. The same goes for a `.`, a comparison, `&&`, `||`, or a ternary after a `+`. A
`.` after a `.` is fine, as `$a .= $b . 'px'` gives the same string.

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
