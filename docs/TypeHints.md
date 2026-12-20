# Type Hints

The sniffs for types, in code and in doc comments: the layout of union, intersection, and DNF types, and a native type
wherever PHP allows one, with a doc type only where it says more than the native one. PER Coding Style has no rule for
where a type is required, so those checks are extra rules.

The spelling and case of a type's name are [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes)'s, and the
space around a return type's `:` is
[`PSR12.Functions.ReturnTypeDeclaration`](Functions.md#psr12functionsreturntypedeclaration)'s. Strict types in every
file are required by `Jumbo.Files.DeclareStatement`'s [`requireStrictTypes`](Files.md#strict_types) setting.

Back to [Jumbo](Index.md).

---

## SlevomatCodingStandard.TypeHints.DNFTypeHintFormat

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types), whose DNF examples have no space inside the parentheses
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

| Property                      | Default               | Description                                                   |
| ----------------------------- | --------------------- | ------------------------------------------------------------- |
| `withSpacesInsideParentheses` | unset (`no` in Jumbo) | `yes` or `no` to require or disallow a space; unset is off    |
| `withSpacesAroundOperators`   | unset                 | `yes` or `no` to require or disallow a space around `\|`, `&` |
| `shortNullable`               | unset                 | `yes` or `no` to require or disallow `?T`                     |
| `nullPosition`                | unset                 | `first` or `last`                                             |
| `enableForDocComments`        | `false`               | Check doc comments too                                        |

---

## SlevomatCodingStandard.TypeHints.DisallowArrayTypeHintSyntax

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires the generic syntax for an array type in a doc comment, as in `array<int>`, not `int[]`. The fix writes
`array<T>`. Narrow it to `list<T>` by hand where the keys are sequential.

**Good:**

```php
function ids(): int
{
    /** @var array<int> $ids */
    $ids = [];

    return count($ids);
}
```

**Bad:**

```php
function ids(): int
{
    /** @var int[] $ids */
    $ids = [];

    return count($ids);
}
```

**Codes:**

- `DisallowedArrayTypeHintSyntax`: `T[]` in a doc comment.

---

## SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** PHP 8.4 deprecates an implicit nullable type. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires a nullable type on a parameter with a `null` default. PHP 8.4 deprecates the implicit nullable type that
`int $a = null` gives.

**Good:**

```php
function find(?int $id = null): void {}
```

**Bad:**

```php
function find(int $id = null): void {}
```

**Codes:**

- `NullabilityTypeMissing`: a parameter with a `null` default and a type that isn't nullable.

---

## Jumbo.TypeHints.ClassConstantTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.ClassConstantTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a native type lets PHP check the value. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, where the value is one literal, one array, or a negative number, apart from a `null` that a child
  class could override

Requires a native type on a class constant, which PHP 8.3 added, and removes a `@var` that only repeats it, with no
description. A constant with no native type keeps its `@var`.

The Slevomat sniff takes the type from the first token of the value, so it typed `1 / 3` as `int`, which PHP rejects.
It typed `false` as `false` too, so a child class couldn't set the constant to `true`. The subclass only adds a type
where the value is one literal, one array, or a negative number, and types `true` and `false` as `bool`. A `null`
constant is only fixed where it's private or final, or its class is final. Any other constant, and a statement that
declares more than one, is reported without a fix.

**Good:**

```php
final class Limits
{
    public const int MAX = 10;
}
```

**Bad:**

```php
final class Limits
{
    public const MAX = 10;
}
```

**Codes:**

- `MissingNativeTypeHint`: a constant with no native type.
- `UselessVarAnnotation`: a `@var` that only repeats the native type.
- `UselessDocComment`: a docblock that holds only a useless `@var`.

**Settings:**

| Property                | Default | Description                                              |
| ----------------------- | ------- | -------------------------------------------------------- |
| `enableNativeTypeHint`  | unset   | Require the native type; unset means on from PHP 8.3     |
| `fixableNativeTypeHint` | `yes`   | `yes`, `no`, or `private` to fix only a private constant |

---

## Jumbo.TypeHints.CompoundType

- **From:** Jumbo, new
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "The union symbol `|` and intersection symbol `&` MUST NOT have a leading or
  trailing space." A compound type MAY be split over lines, and then "The symbol on which the compound type is split
  MUST be at the start of each line." "If one of the ORed conditions is `null`, it MUST be the last item in the list."
- **Extra rule:** `?T` as an error, where PER says SHOULD, and the types sorted, repeated or redundant doc types
  reported, and a split type that fits joined (`sortTypes`, `checkRedundantTypes`, and `joinSplitTypes` set to
  `true`); a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless a comment is in the way, or a doc type is split and too long to join

Checks a union, intersection, or DNF type, in code and in doc comments: no space around its `|` and `&`, one type per
line when it's split, and `null` last, with `?T` for a union of one type with `null`. Optionally, it sorts the types,
joins a split type that fits on one line, and reports a repeated or redundant type, which Jumbo turns on.

Besides parameters, return types, properties, and typed constants, it checks:

- **The `|` between a multi-catch's types,** as in `catch (A|B $e)`, which is read as a union type's, so the types may
  be split before a `|` too. `PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing` reports that split, and can't fix a
  `|` at the end of a line, so it isn't used.
- **A `set` hook's parameter type,** as in `set(int|string $value)`, and the space inside a DNF type's parentheses
  there. PHP_CodeSniffer reads that type as an expression, so the Slevomat sniff doesn't see it.
- **A doc comment's types,** in `@param`, `@return`, `@var`, or any other tag, including inside generics, as in
  `array<string, int|null>`. See [Compound Types in Doc Comments](JudgementCalls.md#compound-types-in-doc-comments). The
  lines of a split doc type are checked too, apart from their indent, which PER doesn't set there. Nothing in one is
  fixed unless it's joined, as below. The rest of a doc comment is kept as written.

### The Spacing

A space before or after a symbol, on its line, is reported. A type may be split before a symbol, so a line break there
is allowed. A symbol at the end of a line is reported, and moved to the start of the next, unless a comment follows it.

It replaces the `DisallowedWhitespaceAroundOperator` check of [`SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`](#slevomatcodingstandardtypehintsdnftypehintformat),
which counts the line break as a space.

### The Lines

A type is split if any `|` or `&` outside parentheses starts a line. Then every one of them must, and a `&` inside a DNF
type's parentheses never can: section 2.5 says each line of a split DNF type MUST have a single union segment, with all
of its intersections on that line. No inherited sniff checks the lines.

Each line that starts with a `|` or `&` must be indented as the type's first line requires:

- **Level with it,** when the type starts that line, as in a parameter list or a multi-catch.
- **Once past it,** when other code comes before the type, as in `public A`, `public const A`, or `): A`.

Section 2.5 doesn't set the indent. See [The Indent of a Split Type](JudgementCalls.md#the-indent-of-a-split-type).

### `null`

`null` must be the last type in a union, and a union of one type with `null` should be written `?T`, apart from a doc
type such as `mixed|null`, as PHP has no `?mixed`. That's a warning by default, as PER says SHOULD, and an error in
Jumbo. Both are checked wherever a type can appear, doc comments included. This replaces the
`NullTypeHintNotOnLastPosition` and `RequiredShortNullable` checks of the DNF sniff, which gets some cases wrong:

- It skips the `null` position in a type with an intersection, such as `null|(A&B)`.
- For `null|int`, it only reports the missing `?T`, not the position. `?T` is a SHOULD, so with that code set to a
  warning, the MUST is lost below warning level.
- It doesn't check a typed constant, or a `set` hook's parameter.
- Its `?T` fix deletes `static` from a return type, so `static|null` becomes `?`, which is a parse error.

It also replaces `SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition`.

### Options PER Doesn't Require

These are off by default, and on in Jumbo:

- **Sorting** (`sortTypes`): the types in each union and intersection, a DNF type's groups and a multi-catch included,
  in alphabetical order, ignoring case and a leading `\`, as PHP-CS-Fixer's `ordered_types` does. `null` isn't sorted,
  as `nullPosition` places it. A DNF group is sorted by its first type.
- **Joining** (`joinSplitTypes`): a type split over lines is joined when the line it then makes fits within
  `maxLineLength`, as in `public Customer` then `|Guest $buyer;`. Its lines then aren't checked. A doc type is joined
  onto its tag's line the same way, as in `@param Card` then `* |Cash $method`. So is any type in a `@param`, `@return`,
  `@var`, `@property`, or `@throws` tag split after a `|`, `&`, or `,`, or inside brackets, as in `@param array<int,`
  then `* string> $map`, which becomes `@param array<int, string> $map`, with a space after each comma, and none before
  a closing bracket. A type with a `//` comment in it isn't joined.
- **Repeated and redundant types** (`checkRedundantTypes`), in doc types only, as PHP rejects both in a native type. A
  repeated type, as in `int|int`, is removed. A name can be in any case, but literals, constants, and array shape keys
  are compared as written. In a union, a type another member covers, going by
  [PHPStan's types](https://phpstan.org/writing-php-code/phpdoc-types), is reported, but not fixed, as the more specific
  type may be the one meant: `positive-int|int`, `list<float>|array`, `true|bool`, `array<Foo>|array`, `mixed|null`,
  `?mixed`. A class is only compared with itself, as subclassing can't be known without loading code.

A `null` or sorting fix isn't made in a type split over lines, or with a comment in it.

**Good:**

```php
function ship(
    AustralianShippingAddressWithDeliveryInstructions
    |InternationalShippingAddressWithCustomsDeclaration
    |NewZealandShippingAddressWithDeliveryInstructions $address,
): void {}

function export(
    array
    |(CustomerOrderHistoryInterface&ExportableToSpreadsheetInterface)
    |(ExportableToSpreadsheetInterface&InvoiceHistoryInterface) $source,
): void {}

class Shipment
{
    public AustralianShippingAddressWithDeliveryInstructions
        |InternationalShippingAddressWithCustomsDeclaration $address;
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
function ship(
    AustralianShippingAddressWithDeliveryInstructions|InternationalShippingAddressWithCustomsDeclaration
    |NewZealandShippingAddressWithDeliveryInstructions $address,
): void {}

function export(
    array
    |(CustomerOrderHistoryInterfaceWithCancelledOrders
    &ExportableToSpreadsheetInterfaceWithColumnHeadingsAndTotals) $source,
): void {}

function pack(
    AustralianShippingAddressWithDeliveryInstructions
        |InternationalShippingAddressWithCustomsDeclaration
        |NewZealandShippingAddressWithDeliveryInstructions $address,
): void {}

class Shipment
{
    public AustralianShippingAddressWithDeliveryInstructions
    |InternationalShippingAddressWithCustomsDeclaration $address;
}

function label(
    AustralianShippingAddressWithDeliveryInstructions |
    InternationalShippingAddressWithCustomsDeclaration
    |NewZealandShippingAddressWithDeliveryInstructions $address,
): int | string {}

function join(
    array
    |string $input,
): void {}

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
- `ShortNullable`: a union of one simple type with `null`, which should be `?T`. A warning by default, an error in
  Jumbo.
- `NotSorted`: the types not in alphabetical order, with `sortTypes` on.
- `ShouldBeSingleLine`: a split type that fits on one line, with `joinSplitTypes` on.
- `DuplicateType`: a repeated type in a doc comment, with `checkRedundantTypes` on.
- `RedundantType`: a type in a doc comment that another member covers, with `checkRedundantTypes` on. Not fixed.

**Settings:**

| Property              | Default                   | Description                                               |
| --------------------- | ------------------------- | --------------------------------------------------------- |
| `checkShortNullable`  | `true`                    | Report a union of one simple type with `null`             |
| `nullPosition`        | `last`                    | Where `null` goes: `first`, `last`, or empty for anywhere |
| `sortTypes`           | `false` (`true` in Jumbo) | Sort the types in each union and intersection             |
| `checkRedundantTypes` | `false` (`true` in Jumbo) | Report repeated and redundant types in doc comments       |
| `joinSplitTypes`      | `false` (`true` in Jumbo) | Join a split type that fits on one line                   |
| `maxLineLength`       | `120`                     | The longest line a split type is joined onto              |
| `indent`              | `4`                       | The number of spaces in one indent level                  |

Any other `nullPosition` stops the run with an error.

---

## Jumbo.TypeHints.ParameterTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.ParameterTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a native type lets PHP check the value. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly, as the parent

Requires a native type on each parameter of a function or method, a doc type for what's in an array or other iterable,
and removes a `@param` that only repeats the native type, with no description.

Closures and arrow functions aren't checked. The subclass fixes four problems in the parent:

- **A hook on a promoted constructor parameter:** the parent treats every variable between a function's parentheses as
  a parameter, so `$value` or `$this` in the hook is reported as a parameter with no type. The other parameters of that
  function aren't checked either. [Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) allows a
  single short hook there, so the subclass skips a function with one. See
  [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks).
- **A long or miscased doc type:** the parent copies the `@param` type as it's written, so `@param double $a` gave
  `double $a`, which PHP reads as a class name. The subclass waits while the doc comment has a type that
  [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes) fixes, and checks the function on phpcbf's next pass.
- **An override:** PHP requires a method's parameter to accept what the parameter it overrides accepts, so where that
  one has no native type, adding one is a fatal error. The class may be in another file or package, so the subclass
  reports the missing type without a fix on a method that may override another: one that isn't private or a
  constructor, in a trait, or in a class, interface, or enum that extends, implements, or uses another. The parent
  only skips a method with `#[\Override]` or `@inheritDoc`.
- **A doc type PHP rejects as a native one:** the parent copies `value-of<Status>` as `value - of`, a parse error, and
  `object|Order` as it is, a fatal one. The subclass reports the missing types of a function with one without a fix.

**Good:**

```php
/**
 * Adds up the prices.
 *
 * @param list<int> $prices The prices.
 */
function total(array $prices): int
{
    return array_sum($prices);
}
```

**Bad:**

```php
function total($prices): int
{
    return array_sum($prices);
}
```

**Codes:**

- `MissingAnyTypeHint`: a parameter with no type at all.
- `MissingNativeTypeHint`: a parameter with a doc type that could be native.
- `MissingTraversableTypeHintSpecification`: an iterable type with no doc type saying what's in it.
- `UselessAnnotation`: a `@param` that only repeats the native type.
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported. The tag needs the parent's name, as in
  `@phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingAnyTypeHint`. A `phpcs:ignore` takes the
  Jumbo one.

**Settings:**

The `enable*` properties, such as `enableUnionTypeHint`, are unset by default, which turns each on from the PHP version
that added it, going by phpcs's `php_version`.

| Property               | Default | Description                                             |
| ---------------------- | ------- | ------------------------------------------------------- |
| `traversableTypeHints` | `[]`    | More classes that need a doc type saying what's in them |

---

## Jumbo.TypeHints.PropertyTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.PropertyTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a native type lets PHP check the value. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly: a native type that a `@var` gives, where it's safe, and a useless annotation

Requires a native type on a property, a doc type for what's in an array or other iterable, and removes a `@var` that
only repeats the native type, with no description.

The Slevomat sniff adds the native type that a `@var` gives, which can break the code. The subclass reports these
without a fix:

- **A property that may override another, or be overridden:** PHP requires a property and its parent's to have the
  same type, or none, so typing `protected $table` in a Laravel model is a fatal error. A property that isn't private,
  in a class that extends another, uses a trait, or isn't final, isn't fixed.
- **A property that's `null` until it's set:** an untyped property with no value is `null`, but a typed one can't be
  read until it's set, and `string $title = null` is a fatal error. A property with no default, or a `null` one, is
  only fixed where its `@var` allows `null`, as in `?Formatter $formatter = null`.
- **A doc type PHP rejects as a native one,** such as `value-of<Status>` or `object|Order`.

It also waits while the doc comment has a type that [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes)
fixes, as the Slevomat sniff copies the `@var` type as it's written: `@var double` gave `double $rate`, a class name.

**Good:**

```php
final class Basket
{
    /**
     * The items in the basket.
     *
     * @var list<Item>
     */
    private array $items = [];
}
```

**Bad:**

```php
final class Basket
{
    private $items = [];
}
```

**Codes:**

- `MissingAnyTypeHint`: a property with no type at all.
- `MissingNativeTypeHint`: a property with a doc type that could be native.
- `MissingTraversableTypeHintSpecification`: an iterable type with no doc type saying what's in it.
- `UselessAnnotation`: a `@var` that only repeats the native type.
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported. The tag needs the parent's name, as in
  `@phpcsSuppress SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingAnyTypeHint`. A `phpcs:ignore` takes the
  Jumbo one.

**Settings:**

The `enable*` properties, such as `enableUnionTypeHint`, are unset by default, which turns each on from the PHP version
that added it, going by phpcs's `php_version`.

| Property               | Default | Description                                             |
| ---------------------- | ------- | ------------------------------------------------------- |
| `traversableTypeHints` | `[]`    | More classes that need a doc type saying what's in them |

---

## Jumbo.TypeHints.ReturnTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.ReturnTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a native type lets PHP check the value. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly: a native type that a `@return` gives, and a useless annotation

Requires a native return type on a function or method, a doc type for what's in a returned array or other iterable,
and removes a `@return` that only repeats the native type, with no description.

The parent knows that `__construct`, `__destruct`, and `__clone` take no `void` return type, but it compares the name
as it's written. PHP's method names aren't case-sensitive, so `__Construct()` is a constructor too. The parent's fix
gives it `: void`, which is a fatal error. The subclass skips such a method.
[`Jumbo.PHP.BuiltInNameCase`](PHP.md#jumbophpbuiltinnamecase) fixes the name, and on phpcbf's next pass the parent
reads it correctly.

The parent also copies the `@return` type as it's written, so `@return double` gave `: double`, which PHP reads as a
class name. The subclass waits while the doc comment has a type that
[`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes) fixes, and checks the function on phpcbf's next pass. It
waits too while [`Jumbo.Commenting.PhpDocTags`](Commenting.md#jumbocommentingphpdoctags) reads the `@return`'s first
word as the start of its description, as in `@return True on success, false on failure.`, where the parent took `True`
for the type.

The parent's fix for a less specific native type changes `bool` to the `@return`'s `true` or `false`, and `void` to
`never`, so the function throws a `TypeError` if the doc type is wrong. A fix never changes what code does because of a
doc comment, so the subclass reports it without a fix.

The parent's fix for a missing native type is also reported without a fix where it breaks the code:

- **A method that may be overridden,** one that isn't private or final, in an interface, a trait, or a class that isn't
  final, as an override with no return type would then be a fatal error. The parent only skips the override, where it
  has `#[\Override]` or `@inheritDoc`, and the class it overrides may be in another file or package.
- **A bare `return;`,** unless the function is only `void`. The parent only looks at the first `return`, so a function
  that returns a value further down was given `void`, and a bare `return;` can't be in a function with any other
  type. With no `@return`, it's reported as `MissingAnyTypeHint`, as `return;` must become `return null;` first. A
  closure with both isn't reported, as it's only asked for `void`.
- **A doc type PHP rejects as a native one,** such as `value-of<Status>` or `object|Order`.

A function with a heredoc or nowdoc as a parameter's default is skipped, as PHP_CodeSniffer doesn't find its body, and
the parent could stop the run there.

An empty closure that an arrow function can replace isn't reported, as
[`Jumbo.Functions.RequireArrowFunction`](Functions.md#jumbofunctionsrequirearrowfunction) asks for `fn() => null`, which
can't return `void`.

Everything else is left to the parent.

**Good:**

```php
/**
 * Returns the IDs.
 *
 * @return list<int>
 */
function ids(): array
{
    return [];
}
```

**Bad:**

```php
function ids()
{
    return [];
}
```

**Codes:**

- `MissingAnyTypeHint`: a function with no return type at all.
- `MissingNativeTypeHint`: a function with a doc return type that could be native, or a closure with no `void`.
- `SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint`: a function or method with no `void`. The
  parent reports this one under its own full name, so that's the name to use for it in a ruleset or a `phpcs:ignore`.
- `LessSpecificNativeTypeHint`: a native `bool` where the `@return` says `true` or `false`, or `void` where it says
  `never`. Not fixed.
- `MissingTraversableTypeHintSpecification`: an iterable return type with no doc type saying what's in it.
- `UselessAnnotation`: a `@return` that only repeats the native type.
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported. The tag needs the parent's name, as in
  `@phpcsSuppress SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingAnyTypeHint`. A `phpcs:ignore` takes the
  Jumbo one.

**Settings:**

The `enable*` properties, such as `enableNeverTypeHint`, are unset by default, which turns each on from the PHP version
that added it, going by phpcs's `php_version`.

| Property               | Default | Description                                             |
| ---------------------- | ------- | ------------------------------------------------------- |
| `traversableTypeHints` | `[]`    | More classes that need a doc type saying what's in them |
