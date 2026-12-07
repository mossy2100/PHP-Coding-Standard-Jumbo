# PERCS31: Arrays

The sniffs that check arrays, for [Section 11](https://www.php-fig.org/per/coding-style/#11-arrays) of PER Coding Style 3.1, and for an array's trailing comma, [Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas).
[Jumbo](../Jumbo/Arrays.md) adds more.

Back to [PERCS31](Index.md).

---

## Generic.Arrays.ArrayIndent

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "each subsequent line is indented once"
- **Fixable:** yes

Indents each element of a multi-line array one level past the line its `[` is on, and puts the `]` back at that line's
indent. Only an element that starts a line is checked.

**Good:**

```php
$values = [
    'first',
    'second',
];
```

**Bad:**

```php
$values = [
        'first',
  'second',
    ];
```

**Codes:**

- `KeyIncorrect`: an element not indented one level.
- `CloseBraceIncorrect`: a `]` not at the indent of the line with the `[`.
- `CloseBraceNotNewLine`: a `]` on the same line as the last element.
- `OpenBraceIncorrect`: a `[` that starts a line, indented less than its statement.

**Settings:**

| Property | Default | Description                    |
| -------- | ------- | ------------------------------ |
| `indent` | `4`     | The number of spaces per level |

> [!TIP]
> To change the indent, set `indent` on the whole standard, as [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent) shows, so every sniff that
> measures an indent agrees.

---

## Generic.Arrays.DisallowLongArraySyntax

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "Arrays MUST be declared using the short array syntax"
- **Fixable:** yes

Requires `[]`, not `array()`.

**Good:**

```php
$values = [1, 2, 3];
```

**Bad:**

```php
$values = array(1, 2, 3);
```

**Codes:**

- `Found`: an array declared with `array()`.

---

## Squiz.Arrays.ArrayDeclaration

- **From:** PHP_CodeSniffer, Squiz standard
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "there MUST be only one value per line", and [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained
  on a single line, then the last item MUST NOT have a trailing comma"
- **Fixable:** yes

A large sniff with many checks. PERCS31 keeps the three that are PER rules, and excludes the rest.

**Good:**

```php
$single = [1, 2, 3];
$empty = [];

$options = [
    'debug' => true,
    'cache' => false,
];
```

**Bad:**

```php
$single = [1, 2, 3,];
$empty = [ ];

$options = [
    'debug' => true, 'cache' => false,
];
```

**Codes:**

- `CommaAfterLast`: a trailing comma in a single-line array.
- `IndexNoNewline`: two keyed values on one line, in a multi-line array whose values all have keys.
  `Jumbo.Arrays.MultiLineArrayLayout` checks every other multi-line array.
- `SpaceInEmptyArray`: a space or line break in `[]`.

---

## SlevomatCodingStandard.Arrays.SingleLineArrayWhitespace

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays), by example
- **Fixable:** yes

Disallows a space inside a single-line array's brackets. The spec has no rule for it, but every example in it is written
this way. [Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example) explains why that counts.

**Good:**

```php
$values = [1, 2, 3];
```

**Bad:**

```php
$values = [ 1, 2, 3 ];
```

**Codes:**

- `SpaceAfterArrayOpen`: a space after `[`.
- `SpaceBeforeArrayClose`: a space before `]`.

**Settings:**

| Property                | Default | Description                                     |
| ----------------------- | ------- | ----------------------------------------------- |
| `spacesAroundBrackets`  | `0`     | The number of spaces inside the brackets        |
| `enableEmptyArrayCheck` | `false` | Report a space in `[ ]`, as `SpaceInEmptyArray` |

> [!TIP]
> To write `[ 1, 2, 3 ]`, set `spacesAroundBrackets` to `1`.

---

## SlevomatCodingStandard.Arrays.TrailingArrayComma

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If the list is split across multiple lines, then the last item MUST have a trailing
  comma"
- **Fixable:** yes

Requires a comma after the last element of a multi-line array, and of a multi-line destructuring list written with
brackets. A heredoc's closing marker can take the comma, as in `EOT,`. `list()` is checked by
`Jumbo.Formatting.TrailingComma`.

**Good:**

```php
$values = [
    'first',
    'second',
];

[
    $first,
    $second,
] = $pair;
```

**Bad:**

```php
$values = [
    'first',
    'second'
];
```

**Codes:**

- `MissingTrailingComma`: no comma after the last element.

**Settings:**

| Property             | Default | Description                                                                         |
| -------------------- | ------- | ----------------------------------------------------------------------------------- |
| `enableAfterHeredoc` | `null`  | Require the comma after a heredoc. `null` means yes, unless the PHP version is <7.3 |

---

## Jumbo.Arrays.ArrayBracketSpacing

- **From:** Jumbo, a subclass of `PhpCollective.Arrays.ArrayBracketSpacing`, from [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer)
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "the first value in the array MUST be on the next line", and "The closing bracket MUST be
  placed on the next line after the last value"
- **Fixable:** yes, except a blank line before the `]` that follows a comment

Disallows a blank line after a multi-line array's `[`, or before its `]`. `Generic.Arrays.ArrayIndent` only checks that
the `]` starts a line.

The parent only checks the `]`. The subclass adds the check after the `[`, and skips a destructuring assignment, as it
isn't an array declaration, so section 2.3 allows the blank line.

A comment that ends the `[` line, as in `[ // Why.`, is part of that line, so a blank line after it is reported. A
comment on a line of its own counts as the first thing in the array, so a blank line after that one isn't. See
[Blank Lines in a List](JudgementCalls.md#blank-lines-in-a-list).

**Good:**

```php
$values = [
    'first',
    'second',
];
```

**Bad:**

```php
$values = [

    'first',
    'second',

];
```

**Codes:**

- `BlankLineAfterOpener`: a blank line after `[`.
- `ExtraBlankLineBeforeCloser`: a blank line before `]`.

---

## Jumbo.Arrays.MultiLineArrayLayout

- **From:** Jumbo, new
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "the opening bracket MUST NOT be placed on its own line", "the first value in the array MUST
  be on the next line, and there MUST be only one value per line", and "each subsequent line is indented once"
- **Fixable:** yes, except a `[` after a comment

Checks three things in a multi-line array. No inherited sniff checks the first or the third. The second replaces
`Squiz.Arrays.ArrayDeclaration`'s `ValueNoNewline`, which can't be fixed by a subclass.

**The `[` isn't on a line of its own,** as it would be after `=` or `return`. Some arrays have to start a line, so these
are allowed:

- An element of a multi-line array, as PER's own example shows.
- An argument in a split argument list, as section 4.7 puts each one on its own line.
- A condition of a `match` arm, as an arm starts a line.
- The first condition of a split `if`, `elseif`, `while`, `switch`, or `for`, as sections 5.1 to 5.4 put it on the line
  after the `(`.
- A destructuring assignment, such as `[$a, $b] = pair();`, split over lines.

A `foreach` and a `match` have no split rule in PER, so `foreach ([` and `match ([` are required.

**Each value starts a line,** the first included. This covers an array with one value, and one that mixes keyed and
unkeyed values, which the Squiz check missed. An attribute is part of its value, so a closure's attribute starts the
value's line, with the closure on the line after it. An array whose values all have keys is left to
`Squiz.Arrays.ArrayDeclaration`'s `IndexNoNewline`.

**A value wrapped after its `=>` is indented once,** past the line the `=>` is on. A heredoc or nowdoc is left to
[`Jumbo.Strings.HeredocLayout`](Strings.md#jumbostringsheredoclayout). The `=>` of a `foreach`, a `yield`, or a `match` arm isn't an array's, so it isn't
checked.

The fix moves the `[` up to the end of the line before, starts the value on a new line, or sets a wrapped value's
indent. `Generic.Arrays.ArrayIndent` then indents the elements.

**Good:**

```php
$response = $client->post([
    'name' => $customer->fullName(),
    'email' => $customer->primaryEmailAddress(),
]);

$rows = [
    [
        'id' => 1,
        'name' => 'Alice Example',
    ],
];

$handlers = [
    #[Pure]
    static fn(int $x): int => $x,
    #[Pure]
    static fn(int $x): int => $x * 2,
];
```

**Bad:**

```php
$payload =
    [
        'name' => $customer->fullName(),
        'email' => $customer->primaryEmailAddress(),
    ];

$values = ['first',
    'second', 'third',
];

$labels = [
    'description' =>
            'A value on the line after its key.',
];
```

**Codes:**

- `OwnLine`: a `[` on a line of its own.
- `ValueNoNewline`: a value that doesn't start a line.
- `ValueIndent`: a value on the line after its `=>`, not indented once.

**Settings:**

| Property               | Default | Description                                                               |
| ---------------------- | ------- | ------------------------------------------------------------------------- |
| `splitForeachAndMatch` | `false` | Let an array that starts a split `foreach` or `match` header start a line |
| `indent`               | `4`     | The number of spaces in one indent level                                  |

Jumbo turns `splitForeachAndMatch` on, as it gives a split `foreach` or `match` header the same layout as the other
control structures.
