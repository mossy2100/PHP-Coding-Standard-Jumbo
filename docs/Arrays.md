# Arrays

The sniffs that check arrays, for [Section 11](https://www.php-fig.org/per/coding-style/#11-arrays) of PER Coding Style 3.1, and for an array's trailing comma, [Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas).
Also the extra rules Jumbo adds for arrays, such as no duplicate keys, and keys on all of an array's values or none.

Back to [Jumbo](Index.md).

---

## Generic.Arrays.ArrayIndent

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "each subsequent line is indented once"
- **Fixable:** yes

Indents each element of a multi-line array one level past the line its `[` is on, and puts the `]` back at that line's
indent. Only an element that starts a line is checked. A comment between the elements is checked by
[`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), which indents it as an element.

**Good:**

```php
$paths = [
    'https://www.example.com/customers/orders',
    'https://www.example.com/customers/invoices',
    'https://www.example.com/customers/addresses',
];
```

**Bad:**

```php
$paths = [
        'https://www.example.com/customers/orders',
  'https://www.example.com/customers/invoices',
    'https://www.example.com/customers/addresses',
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
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained on a single line, then the last item MUST NOT have a
  trailing comma", and [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays), by example (no space in `[]`)
- **Fixable:** yes

Checks two things: no trailing comma in a single-line array, and nothing between an empty array's brackets.
[Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example) explains why an example counts. The sniff's other checks are excluded, as they aren't PER
rules, or other sniffs make them.

**Good:**

```php
$single = [1, 2, 3];
$empty = [];
```

**Bad:**

```php
$single = [1, 2, 3,];
$empty = [ ];
```

**Codes:**

- `CommaAfterLast`: a trailing comma in a single-line array.
- `SpaceInEmptyArray`: a space or line break in `[]`.

---

## Universal.Arrays.DuplicateArrayKey

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a key used twice in one array. PHP keeps the last value without a warning, so the first is lost. The sniff
works out what a key really is, so `1`, `'1'`, and `true` count as the same key.

**Good:**

```php
$config = ['host' => 'localhost', 'port' => 3306];
```

**Bad:**

```php
$config = ['host' => 'localhost', 'port' => 3306, 'host' => 'db.example.com'];
```

**Codes:**

- `Found`: a string key already used in the array.
- `FoundForPHPgte80`: an integer key already used in the array.
- `FoundForPHPlt80`: an integer key already used, as PHP reads it before 8.0, which changed the key after a negative
  one. It only shows if a project sets [`php_version`](../README.md#setting-the-php-version) below 8.0.

---

## SlevomatCodingStandard.Arrays.ArrayAccess

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** keeps an index attached to what it indexes, as every example in the spec writes it. PER Coding Style
  3.1 has no rule for it.
- **Fixable:** yes

Disallows white space before the `[` of an array access, after a variable or between two accesses.

**Good:**

```php
$first = $values[0];
$cell = $grid[0][1];
```

**Bad:**

```php
$first = $values [0];
$cell = $grid[0] [1];
```

**Codes:**

- `NoSpaceBeforeBrackets`: white space between a variable and `[`.
- `NoSpaceBetweenBrackets`: white space between `]` and the next `[`.

---

## SlevomatCodingStandard.Arrays.DisallowImplicitArrayCreation

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** catches a likely bug, a misspelt variable name. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows creating an array by assigning to an element of a variable that doesn't exist yet, as in `$items[] = 'a';`.
PHP creates the array without complaint, so a misspelt variable name goes unnoticed. A parameter, a closure's `use`
variable, and a superglobal such as `$_GET` don't need creating.

**Good:**

```php
$items = [];
$items[] = 'first';
```

**Bad:**

```php
function collect(): array
{
    $items[] = 'first';

    return $items;
}
```

**Codes:**

- `ImplicitArrayCreationUsed`: an element assigned to a variable not yet created in its scope.

---

## SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a mix hides which integer keys the other values get, as in `[1, 'k' => 2, 3]`, where `3` gets key `1`,
  and is often a mistake. PER Coding Style 3.1 allows it, and its own example in section 11 has one.
- **Fixable:** no

Requires every value in an array to have a key, or none of them.

**Good:**

```php
$list = ['first', 'second'];
$map = ['first' => 1, 'second' => 2];
```

**Bad:**

```php
$values = ['first', 'key' => 'second'];
```

**Codes:**

- `DisallowedPartiallyKeyed`: an array with keys on some values but not others.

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
$paths = [
    'https://www.example.com/customers/orders',
    'https://www.example.com/customers/invoices',
    'https://www.example.com/customers/addresses',
];

[
    'customerName' => $customerName,
    'customerEmail' => $customerEmail,
    'customerPhoneNumber' => $customerPhoneNumber,
    'customerAddress' => $customerAddress,
] = $contactDetails;
```

**Bad:**

```php
$paths = [
    'https://www.example.com/customers/orders',
    'https://www.example.com/customers/invoices',
    'https://www.example.com/customers/addresses'
];
```

**Codes:**

- `MissingTrailingComma`: no comma after the last element.

**Settings:**

| Property             | Default | Description                                                                         |
| -------------------- | ------- | ----------------------------------------------------------------------------------- |
| `enableAfterHeredoc` | `null`  | Require the comma after a heredoc's closing marker. `null` means yes from PHP 7.3   |

---

## Jumbo.Arrays.MultiLineArrayLayout

- **From:** Jumbo, new
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays): "the opening bracket MUST NOT be placed on its own line", "the first value in the array MUST
  be on the next line, and there MUST be only one value per line", "each subsequent line is indented once", and "The
  closing bracket MUST be placed on the next line after the last value"
- **Extra rule:** one variable per line in a destructuring list, as in every other split list
- **Fixable:** yes, except a `[` after a comment or a comma

Checks four things in a multi-line array. No inherited sniff checks the first or the third. The second replaces
`Squiz.Arrays.ArrayDeclaration`'s `ValueNoNewline` and `IndexNoNewline`, which take an attribute on a value for an
earlier value. The fourth replaces `PhpCollective.Arrays.ArrayBracketSpacing`, which only checks the `]`, and can't fix
a blank line after a comment.

**The `[` isn't on a line of its own,** as it would be after `=` or `return`. Some arrays have to start a line, so these
are allowed:

- An element of a multi-line array, as PER's own example shows.
- An argument in a split argument list, as section 4.7 puts each one on its own line.
- A condition of a `match` arm, as an arm starts a line.
- The first condition of a split `if`, `elseif`, `while`, `switch`, or `for`, as sections 5.1 to 5.4 put it on the line
  after the `(`.
- A destructuring assignment, such as `[$a, $b] = pair();`, split over lines.
- The first expression of a split `foreach` or `match` header, which is left to
  [`Jumbo.ControlStructures.ControlStructureSpacing`](ControlStructures.md#jumbocontrolstructurescontrolstructurespacing). It goes on the line after the `(` if it fits there, and the header
  hugs it, as in `foreach ([`, if it doesn't.

**Each value starts a line,** the first included. This covers an array with one value, and one where only some values
have keys, which the Squiz checks missed. An attribute is part of its value, so a closure's attribute starts the value's
line, with the closure on the line after it. A comment isn't a value, so one may come before a value on its line.

So does each variable in a destructuring list split over lines, after `=` or in a `foreach`.

**A value wrapped after its `=>` is indented once,** past the line the `=>` is on. A heredoc or nowdoc is left to
[`Jumbo.Strings.HeredocLayout`](Strings.md#jumbostringsheredoclayout). The `=>` of a `foreach`, a `yield`, or a `match` arm isn't an array's, so it isn't
checked.

**No blank line is after the `[` or before the `]`.** A comment that ends the `[` line, as in `[ // Why.`, is part of
that line, so a blank line after it is reported. A comment on a line of its own counts as the first thing in the array,
so a blank line after that one isn't. Nor is one in a destructuring list, which isn't an array declaration, so section
2.3 allows it. See [Blank Lines in a List](JudgementCalls.md#blank-lines-in-a-list).

The fix moves the `[` up to the end of the line before, starts the value on a new line, sets a wrapped value's indent,
or removes the blank line. `Generic.Arrays.ArrayIndent` then indents the elements.

**Good:**

```php
$response = $client->post([
    'name' => $customer->fullName(),
    'email' => $customer->primaryEmailAddress(),
    'phone' => $customer->primaryPhoneNumber(),
]);

$rows = [
    [
        'id' => 1,
        'name' => 'Alice Example',
        'email' => 'alice@example.com',
        'address' => '1 Example Street, Example Town',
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

$options = [
    'debug' => true, 'cache' => false,
];

$labels = [
    'description' =>
            'A value on the line after its key.',
];

$names = [

    'first',
    'second',

];
```

**Codes:**

- `OwnLine`: a `[` on a line of its own.
- `ValueNoNewline`: a value, or a variable in a destructuring list, that doesn't start a line.
- `ValueIndent`: a value on the line after its `=>`, not indented once.
- `BlankLineAfterOpener`: a blank line after `[`.
- `BlankLineBeforeCloser`: a blank line before `]`.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Arrays.SingleLineArrayWhitespace

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Arrays.SingleLineArrayWhitespace`
- **PER-CS:** [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays), by example
- **Fixable:** yes

Disallows a space inside a single-line array's brackets. The spec has no rule for it, but every example in it is written
this way. [Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example) explains why that counts.

The Slevomat sniff skips an array nested in a multi-line one, such as `'values' => [ 1, 2 ],`. This one checks every
array, and a destructuring list.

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

| Property                | Default | Description                                                                                |
| ----------------------- | ------- | ------------------------------------------------------------------------------------------ |
| `spacesAroundBrackets`  | `0`     | The number of spaces inside the brackets                                                   |
| `enableEmptyArrayCheck` | `false` | Report a space in `[ ]`. Off, as `Squiz.Arrays.ArrayDeclaration.SpaceInEmptyArray` does it |

> [!TIP]
> To write `[ 1, 2, 3 ]`, which PER's examples don't, set `spacesAroundBrackets` to `1`.
