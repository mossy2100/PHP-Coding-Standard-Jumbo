# PERCS31: Type Hints

The sniffs for union, intersection, and DNF types, in code and in doc comments. The spelling and case of a type's name
are [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes)'s, and the space around a return type's `:` is
[`PSR12.Functions.ReturnTypeDeclaration`](Functions.md#psr12functionsreturntypedeclaration)'s.

Back to [PERCS31](Index.md).

---

## SlevomatCodingStandard.TypeHints.DNFTypeHintFormat

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types), whose DNF
  examples have no space inside the parentheses
- **Fixable:** yes

Disallows a space inside the parentheses of a DNF type, as in `( A&B )|null`. Only the `withSpacesInsideParentheses`
property is set. The sniff's other properties are left unset, which turns their checks off, as
[`Jumbo.TypeHints.CompoundType`](#jumbotypehintscompoundtype) makes them better:

- **The space around `|` and `&`:** the Slevomat sniff counts a line break as a space, so it rejects every split type,
  including PER's own examples.
- **Where `null` goes, and `?T`:** the Slevomat sniff skips a type with an intersection, a typed constant, and a `set`
  hook's parameter, and its `?T` fix turns a `static|null` return type into `?`, a parse error.

**Good:**

```php
function find((A&B)|null $item): void {}
```

**Bad:**

```php
function find(( A&B )|null $item): void {}
```

**Codes:**

- `DisallowedWhitespaceInsideParentheses`: a space inside a DNF type's parentheses.
- The rest, such as `RequiredShortNullable` and `NullTypeHintNotOnLastPosition`, are off, as their properties aren't
  set.

**Settings:**

| Property                      | Default | PERCS31 | Description                                                   |
| ----------------------------- | ------- | ------- | ------------------------------------------------------------- |
| `withSpacesInsideParentheses` | unset   | `no`    | `yes` or `no` to require or disallow a space; unset is off    |
| `withSpacesAroundOperators`   | unset   |         | `yes` or `no` to require or disallow a space around `\|`, `&` |
| `shortNullable`               | unset   |         | `yes` or `no` to require or disallow `?T`                     |
| `nullPosition`                | unset   |         | `first` or `last`                                             |
| `enableForDocComments`        | `false` |         | Check doc comments too                                        |

---

## Jumbo.TypeHints.CompoundType

- **From:** Jumbo, new
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "The union
  symbol `|` and intersection symbol `&` MUST NOT have a leading or trailing space." A compound type MAY be split over
  lines, and then "The symbol on which the compound type is split MUST be at the start of each line." "If one of the
  ORed conditions is `null`, it MUST be the last item in the list."
- **Fixable:** yes, unless a comment comes before a `&` that starts a line inside parentheses

Checks a union, intersection, or DNF type, in code and in doc comments: no space around its `|` and `&`, one type per
line when it's split, and `null` last, with `?T` recommended for a union of one type with `null`. Optionally, it sorts
the types, joins a split type that fits on one line, and reports a repeated or redundant type, which Jumbo turns on.

Besides parameters, return types, properties, and typed constants, it checks:

- **The `|` between a multi-catch's types,** as in `catch (A|B $e)`, which is read as a union type's, so the types may
  be split before a `|` too. `PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing` reports that split, and can't fix a
  `|` at the end of a line, so it isn't used.
- **A `set` hook's parameter type,** as in `set(int|string $value)`, and the space inside a DNF type's parentheses
  there. PHP_CodeSniffer reads that type as an expression, so the Slevomat sniff doesn't see it.
- **A doc comment's types,** in `@param`, `@return`, `@var`, or any other tag, including inside generics, as in
  `array<string, int|null>`. See
  [Compound Types in Doc Comments](JudgementCalls.md#compound-types-in-doc-comments). A doc type split over
  lines is reported, but not fixed. All of a doc comment's types are fixed at once, and the rest of it is kept as
  written.

### The Spacing

A space before or after a symbol, on its line, is reported. A type may be split before a symbol, so a line break there
is allowed. A symbol at the end of a line is reported, and moved to the start of the next.

It replaces the `DisallowedWhitespaceAroundOperator` check of
[`SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`](#slevomatcodingstandardtypehintsdnftypehintformat), which counts
the line break as a space.

### The Lines

A type is split if any `|` or `&` outside parentheses starts a line. Then every one of them must, and a `&` inside a DNF
type's parentheses never can: section 2.5 says each line of a split DNF type MUST have a single union segment, with all
of its intersections on that line. No inherited sniff checks the lines.

Each line that starts with a `|` or `&` must be indented as the type's first line requires:

- **Level with it,** when the type starts that line, as in a parameter list or a multi-catch.
- **Once past it,** when other code comes before the type, as in `public A`, `public const A`, or `): A`.

Section 2.5 doesn't set the indent. See
[The Indent of a Split Type](JudgementCalls.md#the-indent-of-a-split-type).

### `null`

`null` must be the last type in a union, and a union of one type with `null` should be written `?T`, a warning, as it's
a SHOULD. Both are checked wherever a type can appear, doc comments included. This replaces the
`NullTypeHintNotOnLastPosition` and `RequiredShortNullable` checks of the DNF sniff, which gets some cases wrong:

- It skips the `null` position in a type with an intersection, such as `null|(A&B)`.
- For `null|int`, it only reports the missing `?T`, not the position. `?T` is a SHOULD, so with that code set to a
  warning, the MUST is lost below warning level.
- It doesn't check a typed constant, or a `set` hook's parameter.
- Its `?T` fix deletes `static` from a return type, so `static|null` becomes `?`, which is a parse error.

In Jumbo, this also replaces `SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition`.

### Options PER Doesn't Require

These are off by default, and on in Jumbo:

- **Sorting** (`sortTypes`): the types in each union and intersection, a DNF type's groups and a multi-catch included,
  in alphabetical order, ignoring case and a leading `\`, as PHP-CS-Fixer's `ordered_types` does. `null` isn't sorted,
  as `nullPosition` places it.
- **Joining** (`joinSplitTypes`): a type split over lines is joined when the line it then makes fits within
  `maxLineLength`, as in `public Customer` then `|Guest $buyer;`. Its lines then aren't checked. A doc type is joined
  onto its tag's line the same way, as in `@param Card` then `* |Cash $method`. So is any type in a `@param`, `@return`,
  `@var`, `@property`, or `@throws` tag split after a `|`, `&`, or `,`, or inside brackets, as in `@param array<int,`
  then `* string> $map`, which becomes `@param array<int, string> $map`, with a space after each comma.
- **Repeated and redundant types** (`checkRedundantTypes`), in doc types only, as PHP rejects both in a native type. A
  repeated type, as in `int|int`, is removed. In a union, a type another member covers, going by
  [PHPStan's types](https://phpstan.org/writing-php-code/phpdoc-types), is reported, but not fixed, as the more specific
  type may be the one meant: `positive-int|int`, `list<float>|array`, `true|bool`, `array<Foo>|array`. A class is only
  compared with itself, as subclassing can't be known without loading code.

A `null` or sorting fix isn't made in a type split over lines, or with a comment in it.

**Good:**

```php
function reflect(
    \ReflectionObject
    |\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function iterate(
    array
    |(ArrayAccess&Traversable)
    |(Traversable&Countable) $input,
) {}

class Reflector
{
    public \ReflectionObject
        |\ReflectionClass $reflect;
}

function find((A&B)|null $a): int|string|null
{
    return null;
}

class Limits
{
    public const ?int MAX = null;
}
```

**Bad:**

```php
function reflect(
    \ReflectionObject|\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function iterate(
    array
    |(ArrayAccess
    &Traversable) $input,
) {}

function indent(
    array
        |string $input,
) {}

class Reflector
{
    public \ReflectionObject
    |\ReflectionClass $reflect;
}

function spaced(
    \ReflectionObject |
    \ReflectionClass $reflect,
): int | string {}

function find(null|(A&B) $a): int|null|string
{
    return null;
}

class Limits
{
    public const int|null MAX = null;
}
```

**Codes:**

- `SpaceAroundOperator`: a space before or after a `|` or `&`, on its line.
- `OperatorAtEndOfLine`: a `|` or `&` at the end of a line.
- `MultipleTypesOnLine`: more than one type, or union segment, on a line of a split type.
- `SplitIntersection`: a `&` inside a DNF type's parentheses that starts a line.
- `Indent`: a line of a split type not indented as above.
- `SpaceInsideParentheses`: a space inside the parentheses of a DNF type in a `set` hook's parameter.
- `NullPosition`: `null` not where `nullPosition` puts it.
- `ShortNullable`: a warning for a union of one simple type with `null`, which should be `?T`.
- `NotSorted`: the types not in alphabetical order, with `sortTypes` on.
- `ShouldBeSingleLine`: a split type that fits on one line, with `joinSplitTypes` on.
- `DuplicateType`: a repeated type in a doc comment, with `checkRedundantTypes` on.
- `RedundantType`: a type in a doc comment that another member covers, with `checkRedundantTypes` on. Not fixed.

**Settings:**

| Property              | Default | Jumbo               | Description                                               |
| --------------------- | ------- | ------------------- | --------------------------------------------------------- |
| `checkShortNullable`  | `true`  |                     | Report a union of one simple type with `null`             |
| `nullPosition`        | `last`  |                     | Where `null` goes: `first`, `last`, or empty for anywhere |
| `sortTypes`           | `false` | `true`              | Sort the types in each union and intersection             |
| `checkRedundantTypes` | `false` | `true`              | Report repeated and redundant types in doc comments       |
| `joinSplitTypes`      | `false` | `true`              | Join a split type that fits on one line                   |
| `maxLineLength`       | `120`   | Jumbo's line length | The longest line a split type is joined onto              |
| `indent`              | `4`     |                     | The number of spaces in one indent level                  |

Any other `nullPosition` stops the run with an error.
