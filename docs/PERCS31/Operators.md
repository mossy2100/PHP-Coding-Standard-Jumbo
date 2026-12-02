# PERCS31: Operators

The sniffs for the space around operators, and for where an operator goes when a statement wraps. The space after a cast
is on the [Formatting](Formatting.md#genericformattingspaceaftercast) page, the space around a compound type's `|` and
`&` on the [Type Hints](TypeHints.md) page, and the space around `=>` on the [White Space](WhiteSpace.md) page.

[Section 6](https://www.php-fig.org/per/coding-style/#6-operators) says "All operators not described here are left
undefined." See [Operators Not Listed](PER-CS_3.1_Judgement_Calls.md#operators-not-listed) for how PERCS31 reads that.

Back to [PERCS31](Index.md).

---

## PERCS31.Operators.OperatorPlacement

- **From:** PERCS31, new
- **PER-CS:** [6.4 Operator's Placement](https://www.php-fig.org/per/coding-style/#64-operators-placement): "A
  statement that includes an operator MAY be split across multiple lines, where each subsequent line is indented once.
  When doing so, the operator MUST be placed at the beginning of the new line; ternaries MUST occupy 3 lines, never 2."
  [7.1](https://www.php-fig.org/per/coding-style/#71-short-closures) says the same of an arrow function's `=>`.
- **Fixable:** yes, unless a comment follows an operator at the end of a line, or is next to a full ternary's `?` or
  `:`

Requires a binary operator to start the next line when a statement wraps at it, not end this one, and that line to be
indented once past the line its expression starts on. Operators within a line aren't affected. The spec says "a
statement", and that's read as applying wherever an expression is split, including a list item. See
[Where a Wrapped Operator Goes](PER-CS_3.1_Judgement_Calls.md#where-a-wrapped-operator-goes).

It covers every binary operator: assignment, arithmetic, comparison, bitwise, and logical operators, including `&&` and
`||` in a condition, `??`, `.`, `instanceof`, the short ternary `?:`, an arrow function's `=>`, and the pipe operator
`|>` (PHP 8.5).

It replaces:

- `Universal.Operators.ConcatPosition`, which only checks `.`.
- `PSR12.ControlStructures.BooleanOperatorPlacement`, which only checks `&&` and `||` in a condition, and whose fix
  splits at every one of them in the condition, however deeply nested.

Two more check part of it, but aren't used. `PhpCollective.Operators.OperatorPosition` misses `=`, the comparison
operators, `|`, `instanceof`, an arrow function's `=>`, and `|>`, and doesn't check the indent.
`PEAR.Formatting.MultiLineAssignment` only checks `=`, and can't fix it.

### The Indent

The expression starts after the nearest `;`, `,`, opening bracket, or full ternary `?` or `:`. Where it is decides the
indent:

- **A statement or a list item:** exactly once past the line the expression starts on. A list item is a call argument,
  an array element, or a `match` arm.
- **Grouping parentheses:** exactly once past the line with the `(`, as in `$x = $a && (`. So when the group's first
  value is on the line after the `(`, a wrapped operator lines up with it. That's the layout section 5.1's example gives
  a condition's parentheses: the lines in a group read as one level, and the group's own line shows that it continues
  the statement. See [Operators in Grouping Parentheses](PER-CS_3.1_Judgement_Calls.md#operators-in-grouping-parentheses).
- **An arrow function's `=>`:** exactly once past the line its own `fn` starts on, in grouping parentheses or not. So a
  nested arrow function's wrapped `=>` is indented once more than the one before it, at each level. The same goes for
  an operator wrapped in its body.
- **A control structure's condition:** at least once past the line with the `(`, as sections 5.1 to 5.4 say "at least
  once". With `requireExactConditionIndent` on, a line starting with a boolean operator is indented exactly once, and a
  line starting with any other operator exactly once past its operand's line. An expression nested in the condition,
  such as a call's argument, follows the rule above.
- **A multi-line `case` condition:** not checked here. See
  [`PERCS31.ControlStructures.SwitchDeclaration`](ControlStructures.md#percs31controlstructuresswitchdeclaration).

The indent is always 4 spaces, as [section 2.4](https://www.php-fig.org/per/coding-style/#24-indenting) requires. This
sniff doesn't use the `indent` property of `PERCS31.WhiteSpace.ScopeIndent`.

### What's Left to Other Sniffs

- **`=>` in an array or a `match` arm** isn't checked, as section 6.2 doesn't list it.
- **An assignment operator before a multi-line array's `[`** on the next line is left to
  [`PERCS31.Arrays.MultiLineArrayLayout`](Arrays.md#percs31arraysmultilinearraylayout), whose fix gives `$a = [`.
- **A short ternary with something between its `?` and `:`,** such as `$a ? : $b`, is joined by
  [`PERCS31.Operators.OperatorSpacing`](#percs31operatorsoperatorspacing) first, and checked here as `?:`.

### A Full Ternary

A ternary split at its `?` or `:` takes three lines, with `?` and `:` each starting a line, indented once.

- Each of `?` and `:` is followed by its value on the same line, so a `?` or `:` alone on a line is reported too.
- A blank line before the `?` or `:` adds a line, so it's reported.
- Only a value or condition that wraps over lines of its own may make a ternary longer than three lines.
- A ternary is split if there's a line break right before or after its `?` or `:`. A value or condition split over lines
  doesn't split it, so it's left alone, as other binary operators are.
- The `?` of a nullable type in a `set` hook's parameter, which PHP_CodeSniffer reads as a ternary's, is skipped.

`SlevomatCodingStandard.ControlStructures.DisallowTrailingMultiLineTernaryOperator` only reports a `?` at the end of a
line, so it isn't used. No inherited sniff reports a ternary on two lines, a trailing `:`, or the wrong indent. See
[When a Ternary Is Split](PER-CS_3.1_Judgement_Calls.md#when-a-ternary-is-split).

A ternary nested in another's middle operand is checked as a ternary of its own, so it's indented once past the line it
starts on:

```php
$label = $isActive
    ? $isAdmin
        ? 'Admin'
        : 'User'
    : 'Inactive';
```

**Good:**

```php
$label = $isActive
    ? 'Active'
    : 'Inactive';

$options = $isActive ? [
    'active' => true,
] : [];

$total = $price * $quantity
    + $shipping
    - $discount;

$label
    = $isActive ? 'Active' : 'Inactive';

$this->expectOutputString(
    'first'
        . 'second',
);

if (
    $isActive
    && $prefix
        . $name === 'admin'
) {
    run();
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

| Property                      | Default | Description                                                |
| ----------------------------- | ------- | ---------------------------------------------------------- |
| `requireExactConditionIndent` | `false` | Require the exact indent in a condition, not at least once |

---

## PERCS31.Operators.OperatorSpacing

- **From:** PERCS31, a subclass of `Squiz.WhiteSpace.OperatorSpacing`, from PHP_CodeSniffer
- **PER-CS:** [6.2 Binary Operators](https://www.php-fig.org/per/coding-style/#62-binary-operators): all binary
  operators MUST be preceded and followed by at least one space. Section 6 allows more, for readability.
- **Fixable:** yes, unless a comment is between a short ternary's `?` and `:`

Requires at least one space around binary operators, including `&&`, `||`, `and`, `or`, `xor`, `.`, and the pipe
operator `|>`. It replaces `PSR12.Operators.OperatorSpacing`, which doesn't know `|>`.

The Squiz sniff requires exactly one space. The ruleset excludes its codes for more than one space, so only a missing
space is reported. A standard that wants exactly one space turns them back on, as Jumbo does.

### Where It Differs From the Parent

- **`|>` (PHP 8.5):** PHP_CodeSniffer 4.0 doesn't define `T_PIPE` itself, but passes PHP's own token through on PHP
  8.5, so this sniff registers it when it's defined. On PHP 8.4, where `|>` is a parse error, PHP_CodeSniffer reads it
  as `|` and `>`, so this sniff leaves a `|` directly before a `>` alone, and a fix doesn't split the operator.
- **A unary `+` or `-`:** the parent reads one that starts a statement, as in `foo();` then `-$a->b();`, as binary, and
  reports the missing space before it. Section 6 leaves a unary operator undefined, so this sniff skips it.
- **`=&`:** the parent skips an `=` directly followed by `&`, so this sniff checks it. PHP has no `=&` operator. It
  reads an `=` and a reference `&`, so `$x=&$a` and `$x =&$a` are reported. This sniff adds the space after the `=`,
  and [`PERCS31.Operators.UnaryOperatorSpacing`](#percs31operatorsunaryoperatorspacing) removes any after the `&`, so
  `$x =& $a` is fixed to `$x = &$a` too. See [6.2 Binary Operators](PER-CS_3.1_Judgement_Calls.md#62-binary-operators).
- **`=>`:** not checked, as section 6.2 doesn't list it. Each use of `=>` has its own sniff, such as
  [`PERCS31.WhiteSpace.ArrowSpacing`](WhiteSpace.md#percs31whitespacearrowspacing) for a `match` arm's and an array's.
- **A default value's `=`** is a binary operator too, so `int $a    = 1` passes and `int $a=1` is reported.
  `Squiz.Functions.FunctionDeclarationArgumentSpacing` wants exactly one space, so the ruleset excludes its
  `SpaceBeforeEquals` and `SpaceAfterEquals` codes, and this sniff checks the `=` instead. Set `checkDefaultValues` to
  `false` to leave it to that sniff, as Jumbo does.
- **Not operators,** so skipped here and by `PERCS31.Operators.OperatorPlacement`:
  - the `|` in a multi-catch, as in `catch (A|B $e)`, which is a union type with no space either side, checked by
    [`PERCS31.TypeHints.CompoundType`](TypeHints.md#percs31typehintscompoundtype)
  - the `&` of a by-reference hook, as in `&get => $this->items;`
  - the `|`, `&`, and `?` of a `set` hook's parameter type, as in `set(int|string $value)`
  - a partial function application's placeholder, as in `foo(1, ?)` (PHP 8.6), which PHP_CodeSniffer reads as a
    ternary's `?`

### A Short Ternary

A short ternary must be written `?:`, with nothing between the `?` and `:`, as
[section 6.3](https://www.php-fig.org/per/coding-style/#63-ternary-operators) says it follows the rules for other binary
operators, and its examples write it as one. Anything between them, a line break included, is reported. The fix joins
them where the `:` is.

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
- `SpacingBefore`, `SpacingAfter`, `SpacingBeforeAmp`, and `SpacingAfterAmp`: more than one space. Excluded in PERCS31.

**Settings:**

| Property                         | Default | Description                                                  |
| -------------------------------- | ------- | ------------------------------------------------------------ |
| `checkDefaultValues`             | `true`  | Check the `=` of a parameter's default value                 |
| `ignoreNewlines`                 | `false` | Allow a line break as the space around an operator           |
| `ignoreSpacingBeforeAssignments` | `true`  | Allow more than one space before `=`, to line assignments up |

---

## PERCS31.Operators.UnaryOperatorSpacing

- **From:** PERCS31, new
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters):
  "When using the reference operator `&` before an argument, there MUST NOT be a space after it."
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
skipped, as [`PERCS31.Operators.OperatorSpacing`](#percs31operatorsoperatorspacing) checks it. The space in `- -$a` and
`+ +$a` is left alone, as without it PHP reads `--` or `++`.

Section 4.5 has the same rule for the spread operator `...`, which
[`Generic.WhiteSpace.SpreadOperatorSpacingAfter`](WhiteSpace.md#genericwhitespacespreadoperatorspacingafter) checks.
`Generic.WhiteSpace.IncrementDecrementSpacing` checks `++` and `--`, and a cast keeps the single space after it that
section 6.1 requires.

It replaces `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpacingAfterReference`, which only checks a
parameter. `SlevomatCodingStandard.PHP.ReferenceSpacing` isn't used, as it reads a bitwise `&` in a parameter's default
value as a reference, and its fix then fights the one that puts the space back.

**Good:**

```php
$total = &$totals[$key];

foreach ($items as &$item) {
    $item = trim($item);
}

function &find(array &$items, string $key): mixed
{
    return $items[$key];
}
```

**Bad:**

```php
$total = & $totals[$key];
$total =& $totals[$key];

foreach ($items as & $item) {
    $item = trim($item);
}

function & find(array & $items, string $key): mixed
{
    return $items[$key];
}
```

**Codes:**

- `WhitespaceAfter`: whitespace after a unary operator that's checked.

**Settings:**

| Property                    | Default | Description                                 |
| --------------------------- | ------- | ------------------------------------------- |
| `checkReferenceOperator`    | `true`  | Check the reference operator, as in `&$a`   |
| `checkPlusOperator`         | `false` | Check the unary plus operator, as in `+$a`  |
| `checkNegationOperator`     | `false` | Check the negation operator, as in `-$a`    |
| `checkNotOperator`          | `false` | Check the logical not operator, as in `!$a` |
| `checkBitwiseNotOperator`   | `false` | Check the bitwise not operator, as in `~$a` |
| `checkErrorControlOperator` | `false` | Check the error control operator, `@`       |
