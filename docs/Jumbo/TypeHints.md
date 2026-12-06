# Jumbo: Type Hints

The type hint sniffs Jumbo adds to [PERCS31's](../PERCS31/TypeHints.md), which all run in Jumbo too. PER Coding Style
has no rule for any of these. Together they require a native type wherever PHP allows one, and a doc type only where
it says more than the native one.

Jumbo also turns on `Jumbo.TypeHints.CompoundType`'s sorting, joining, and redundant type checks, and makes its `?T`
warning an error. Those settings are on the [PERCS31 page](../PERCS31/TypeHints.md#jumbotypehintscompoundtype).

Strict types in every file are required by `Jumbo.Files.DeclareStatement`'s `requireStrictTypes` setting, on the
[PERCS31 Files page](../PERCS31/Files.md#strict_types).

Back to [Jumbo](Index.md).

---

## SlevomatCodingStandard.TypeHints.ClassConstantTypeHint

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, apart from a constant whose type can't be told from its value

Requires a native type on a class constant, which PHP 8.3 added, and removes a `@var` that only repeats it, with no
description.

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

## SlevomatCodingStandard.TypeHints.DisallowArrayTypeHintSyntax

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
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

## SlevomatCodingStandard.TypeHints.PropertyTypeHint

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** partly: a native type that a `@var` gives, and a useless annotation

Requires a native type on a property, a doc type for what's in an array or other iterable, and removes a `@var` that
only repeats the native type, with no description.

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
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported.

**Settings:**

The `enable*` properties, such as `enableUnionTypeHint`, are unset by default, which turns each on from the PHP version
that added it, going by phpcs's `php_version`.

| Property               | Default | Description                                             |
| ---------------------- | ------- | ------------------------------------------------------- |
| `traversableTypeHints` | `[]`    | More classes that need a doc type saying what's in them |

---

## SlevomatCodingStandard.TypeHints.ReturnTypeHintSpacing

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires no space before a return type's `:`, one after it, and none after a nullable type's `?`. PERCS31's
[`PSR12.Functions.ReturnTypeDeclaration`](../PERCS31/Functions.md#psr12functionsreturntypedeclaration) checks the same
`:`, so this mostly adds the `?`.

**Good:**

```php
function find(): ?int {}
```

**Bad:**

```php
function find(): ? int {}
```

**Codes:**

- `WhitespaceBeforeColon` and `IncorrectWhitespaceBeforeColon`: space before the `:`.
- `NoSpaceBetweenColonAndTypeHint` and `MultipleSpacesBetweenColonAndTypeHint`: not one space after the `:`.
- `NoSpaceBetweenColonAndNullabilitySymbol` and `MultipleSpacesBetweenColonAndNullabilitySymbol`: not one space between
  the `:` and a `?`.
- `WhitespaceAfterNullabilitySymbol`: space after a `?`.

**Settings:**

| Property                 | Default | Description               |
| ------------------------ | ------- | ------------------------- |
| `spacesCountBeforeColon` | `0`     | The spaces before the `:` |

---

## Jumbo.TypeHints.ParameterTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.ParameterTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** partly, as the parent

Requires a native type on each parameter, a doc type for what's in an array or other iterable, and removes a `@param`
that only repeats the native type, with no description.

The subclass fixes two problems in the parent:

- **A hook on a promoted constructor parameter:** the parent treats every variable between a function's parentheses as
  a parameter, so `$value` or `$this` in the hook is reported as a parameter with no type. The other parameters of that
  function aren't checked either. [Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) allows a
  single short hook there, so the subclass skips a function with one. See
  [`Jumbo.Classes.PropertyHooks`](../PERCS31/Classes.md#jumboclassespropertyhooks).
- **Line breaks in the fix:** the parent's fix replaces every line break in the signature with a space, even one inside
  a token. A `//` comment then hides the rest of the code, a heredoc or nowdoc no longer parses, and a string written
  over several lines changes its value. So the subclass skips a signature with a comment, string, heredoc, or nowdoc
  that has a line break in it.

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
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported.

---

## Jumbo.TypeHints.ReturnTypeHint

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.TypeHints.ReturnTypeHint`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** partly: a native type that a `@return` gives, a less specific one, and a useless annotation

Requires a native return type on a function or method, a doc type for what's in a returned array or other iterable,
and removes a `@return` that only repeats the native type, with no description.

The parent knows that `__construct`, `__destruct`, and `__clone` take no `void` return type, but it compares the name
as it's written. PHP's method names aren't case-sensitive, so `__Construct()` is a constructor too. The parent's fix
gives it `: void`, which is a fatal error. The subclass skips such a method.
[`Jumbo.PHP.BuiltInNameCase`](PHP.md#jumbophpbuiltinnamecase) fixes the name, and on phpcbf's next pass the parent
reads it correctly. Everything else is left to the parent, and the subclass can go once Slevomat compares the name in
lower case.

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
- `LessSpecificNativeTypeHint`: a native type less specific than the doc type, as `object` for a class.
- `MissingTraversableTypeHintSpecification`: an iterable return type with no doc type saying what's in it.
- `UselessAnnotation`: a `@return` that only repeats the native type.
- `UselessSuppress`: a `@phpcsSuppress` for a code that isn't reported.

**Settings:**

The `enable*` properties, such as `enableNeverTypeHint`, are unset by default, which turns each on from the PHP version
that added it, going by phpcs's `php_version`.

| Property               | Default | Description                                             |
| ---------------------- | ------- | ------------------------------------------------------- |
| `traversableTypeHints` | `[]`    | More classes that need a doc type saying what's in them |
