# Jumbo: Classes

The class sniffs Jumbo adds to [PERCS31's](../PERCS31/Classes.md), which all run in Jumbo too. PER Coding Style has no
rule for any of these. Jumbo's changes to PERCS31's class sniffs are listed under [PERCS31](Index.md#percs31).

As in PER, "class" here means a class, interface, trait, or enum.

Back to [Jumbo](Index.md).

---

## Generic.Classes.DuplicateClassName

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

A warning for a class name declared twice, in the same namespace, across all the files in one run. PHP only finds the
clash when both files are loaded, and the autoloader only ever loads one of them.

**Good:**

```php
namespace App;

final class Session {}
```

**Bad:**

```php
namespace App;

final class Session {}

// And in another file:
namespace App;

final class Session {}
```

**Codes:**

- `Found`: a class name already declared in the namespace.

---

## Squiz.Classes.ClassFileName

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no

Requires a file to be named after the class it declares, so the autoloader can find it. It checks the file name only,
not the directory or the namespace.

**Good:** `final class Session {}` in `Session.php`.

**Bad:** `final class Session {}` in `session.php` or `Login.php`.

**Codes:**

- `NoMatch`: a file name that doesn't match the class name.

---

## Squiz.Scope.StaticThisUsage

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no

Disallows `$this` in a static method, which PHP only rejects when the line runs.

**Good:**

```php
public static function make(): self
{
    return new self();
}
```

**Bad:**

```php
public static function make(): self
{
    return $this->copy();
}
```

**Codes:**

- `Found`: `$this` in a static method.

---

## Universal.OOStructures.AlphabeticExtendsImplements

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes, unless a comment is in the list

Requires the names in an `implements` list, or an interface's `extends` list, in alphabetical order, so a reader finds
them in the same order everywhere.

**Good:**

```php
final class Counter implements Countable, Stringable {}
```

**Bad:**

```php
final class Counter implements Stringable, Countable {}
```

**Codes:**

- `ImplementsWrongOrder` and `ExtendsWrongOrder`: a list out of order. Each has a `WithComments` version, as in
  `ImplementsWrongOrderWithComments`, for a list with a comment in it, which isn't fixed.

**Settings:**

| Property  | Default  | Description                                                                          |
| --------- | -------- | ------------------------------------------------------------------------------------ |
| `orderby` | `'name'` | `'name'` sorts by the short name, `'full'` by the name as written, namespace and all |

---

## SlevomatCodingStandard.Classes.ClassLength

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Limits a class to 1000 lines of code, not counting comments and blank lines. A longer class is usually doing several
jobs.

**Codes:**

- `ClassTooLong`: a class over the limit.

**Settings:**

| Property            | Default | Jumbo  | Description                             |
| ------------------- | ------- | ------ | --------------------------------------- |
| `maxLinesLength`    | `250`   | `1000` | The most lines of code a class may have |
| `includeComments`   | `false` |        | Count lines with only a comment         |
| `includeWhitespace` | `false` |        | Count blank lines                       |

> [!TIP]
> 1000 is a ceiling, not a target. Lower it if your classes stay small.

---

## SlevomatCodingStandard.Classes.ClassMemberSpacing

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires one blank line between two groups of members, as where the constants end and the properties begin, or the
properties end and the methods begin. The spacing inside a group is checked by the sniffs after it on this page:
`MethodSpacing`, `PropertySpacing`, `ConstantSpacing`, and `EnumCaseSpacing`.

**Good:**

```php
final class Counter
{
    public const int START = 0;

    private int $count = 0;

    public function count(): int
    {
        return $this->count;
    }
}
```

**Bad:**

```php
final class Counter
{
    public const int START = 0;
    private int $count = 0;
    public function count(): int
    {
        return $this->count;
    }
}
```

**Codes:**

- `IncorrectCountOfBlankLinesBetweenMembers`: not one blank line between two kinds of member.

**Settings:**

| Property                   | Default | Description                                  |
| -------------------------- | ------- | -------------------------------------------- |
| `linesCountBetweenMembers` | `1`     | The number of blank lines between two groups |

---

## SlevomatCodingStandard.Classes.DisallowStringExpressionPropertyFetch

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows a string in braces as a property name, as in `$this->{'count'}`, where the plain name would do.

**Good:**

```php
$total = $this->count;
```

**Bad:**

```php
$total = $this->{'count'};
```

**Codes:**

- `DisallowedStringExpressionPropertyFetch`: a string in braces as a property name.

---

## SlevomatCodingStandard.Classes.MethodSpacing

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires exactly one blank line between two methods.

**Good:**

```php
public function first(): int
{
    return 1;
}

public function second(): int
{
    return 2;
}
```

**Bad:**

```php
public function first(): int
{
    return 1;
}
public function second(): int
{
    return 2;
}
```

**Codes:**

- `IncorrectLinesCountBetweenMethods`: not one blank line between two methods.

**Settings:**

| Property        | Default | Description                                |
| --------------- | ------- | ------------------------------------------ |
| `minLinesCount` | `1`     | The fewest blank lines between two methods |
| `maxLinesCount` | `1`     | The most blank lines between two methods   |

---

## SlevomatCodingStandard.Classes.ModernClassNameReference

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `::class` instead of `__CLASS__`, `get_class()`, `get_parent_class()`, and `get_called_class()`.

**Good:**

```php
$name = $this::class;
$parent = parent::class;
```

**Bad:**

```php
$name = get_class($this);
$parent = get_parent_class();
```

**Codes:**

- `ClassNameReferencedViaFunctionCall`: one of the functions above.
- `ClassNameReferencedViaMagicConstant`: `__CLASS__`.

**Settings:**

| Property          | Default | Description                                                               |
| ----------------- | ------- | ------------------------------------------------------------------------- |
| `enableOnObjects` | `null`  | Report `get_class($object)` too. `null` turns it on for PHP 8.0 and later |

---

## SlevomatCodingStandard.Classes.ReadonlyClass

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `readonly class` when every property of a final class is readonly, and disallows `readonly` on a property of a
readonly class, where it's redundant. A class that isn't final is skipped, as a readonly class makes every subclass
readonly too.

**Good:**

```php
final readonly class Point
{
    public function __construct(private int $x, private int $y) {}
}
```

**Bad:**

```php
final class Point
{
    public function __construct(private readonly int $x, private readonly int $y) {}
}

final readonly class Size
{
    public readonly int $width;
}
```

**Codes:**

- `ClassCanBeReadonly`: a final class whose properties are all readonly.
- `PromotedPropertyCannotBeReadonlyInReadonlyClass`: `readonly` on a property of a readonly class, promoted or not.

**Settings:**

| Property               | Default | Description                        |
| ---------------------- | ------- | ---------------------------------- |
| `allowNonFinalClasses` | `false` | Check a class that isn't final too |
| `ignoreTraits`         | `false` | Skip a class that uses a trait     |

---

## SlevomatCodingStandard.Classes.RequireConstructorPropertyPromotion

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires a promoted constructor parameter where the constructor only assigns a parameter to a property of the same name
and type. A property with hooks, an attribute, or a doc comment that says more than its type is skipped.

**Good:**

```php
public function __construct(private int $x, private int $y) {}
```

**Bad:**

```php
private int $x;
private int $y;

public function __construct(int $x, int $y)
{
    $this->x = $x;
    $this->y = $y;
}
```

**Codes:**

- `RequiredConstructorPropertyPromotion`: a property that could be promoted.

---

## SlevomatCodingStandard.Classes.RequireMultiLineMethodSignature

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires a method signature longer than the line length to be split, one parameter per line. Its partner,
[`RequireSingleLineMethodSignature`](#jumboclassesrequiresinglelinemethodsignature), joins one that fits, so each
signature has one right layout.

**Good:**

```php
public function veryLongMethodName(
    string $firstArgument,
    string $secondArgument,
    string $thirdArgument,
    int $fourth,
): int {
    return 0;
}
```

**Bad:**

```php
public function veryLongMethodName(string $firstArgument, string $secondArgument, string $thirdArgument, int $fourth): int
{
    return 0;
}
```

**Codes:**

- `RequiredMultiLineSignature`: a signature on one line that's too long.

**Settings:**

| Property        | Default | Jumbo | Description                                                          |
| --------------- | ------- | ----- | -------------------------------------------------------------------- |
| `minLineLength` | `null`  | `121` | Split a signature this long or longer, one more than the line length |

> [!TIP]
> Jumbo sets this from the ruleset's line length entity, so it changes with the line length. Slevomat also has
> settings to split a signature with a set number of parameters, or with promoted or attributed parameters, and to
> include or exclude methods by name.

---

## SlevomatCodingStandard.Classes.RequireSelfReference

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `self::` instead of the class's own name, inside the class. A rename then only changes one place.

**Good:**

```php
final class Counter
{
    public const int START = 0;

    public function start(): int
    {
        return self::START;
    }
}
```

**Bad:**

```php
final class Counter
{
    public const int START = 0;

    public function start(): int
    {
        return Counter::START;
    }
}
```

**Codes:**

- `RequiredSelfReference`: the class's own name where `self` would do.

---

## SlevomatCodingStandard.Classes.TraitUseOrder

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires a class's trait `use` statements in alphabetical order.

**Good:**

```php
final class Talker
{
    use Greeter;
    use Waver;
}
```

**Bad:**

```php
final class Talker
{
    use Waver;
    use Greeter;
}
```

**Codes:**

- `IncorrectOrder`: trait `use` statements out of order.

**Settings:**

| Property        | Default | Description      |
| --------------- | ------- | ---------------- |
| `caseSensitive` | `false` | Sort by case too |

---

## Jumbo.Classes.ConstantSpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.ConstantSpacing`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires one blank line before a class constant with a docblock, when another constant comes before it. A constant
without its own docblock may follow the one before it with no blank line, so related constants can share one docblock.

The subclass skips a constant on the file's last line, which crashes the parent, and the whole `phpcs` run with it.

**Good:**

```php
/**
 * The first page.
 */
public const int START = 0;

/**
 * The error codes this sniff reports.
 */
public const string CODE_TOO_LONG = 'TooLong';
public const string CODE_TOO_SHORT = 'TooShort';
```

**Bad:**

```php
/**
 * The first page.
 */
public const int START = 0;
/**
 * The most pages.
 */
public const int LIMIT = 10;
```

**Codes:**

- `IncorrectCountOfBlankLinesAfterConstant`: the wrong number of blank lines after a constant.

**Settings:**

| Property      | Default | Description                                                                         |
| ------------- | ------- | ----------------------------------------------------------------------------------- |
| `allowGroups` | `true`  | Let a constant without its own docblock follow the one before it with no blank line |

The settings shared with [`EnumCaseSpacing`](#jumboclassesenumcasespacing) work too, at their defaults in Jumbo.
`allowGroups` off raises `minLinesCountBeforeWithoutComment` to at least `1`.

---

## Jumbo.Classes.EmptyLinesAroundClassBraces

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.EmptyLinesAroundClassBraces`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows a blank line after a class's `{`, and before its `}`.
[`PERCS31.Classes.ClassDeclaration`](../PERCS31/Classes.md#percs31classesclassdeclaration) reports both too, so at
present Jumbo reports each twice. This is being looked into.

The Slevomat sniff rejects an empty body written as `{}`, which PER recommends. The subclass skips that, and leaves
everything else to the parent.

**Good:**

```php
final class Counter
{
    private int $count = 0;
}

final class Missing extends Exception {}
```

**Bad:**

```php
final class Counter
{

    private int $count = 0;

}
```

**Codes:**

- `IncorrectEmptyLinesAfterOpeningBrace`, `NoEmptyLineAfterOpeningBrace`, and `MultipleEmptyLinesAfterOpeningBrace`:
  the wrong number of blank lines after the `{`.
- `IncorrectEmptyLinesBeforeClosingBrace`, `NoEmptyLineBeforeClosingBrace`, and
  `MultipleEmptyLinesBeforeClosingBrace`: the wrong number of blank lines before the `}`.

**Settings:**

| Property                       | Default | Jumbo | Description                          |
| ------------------------------ | ------- | ----- | ------------------------------------ |
| `linesCountAfterOpeningBrace`  | `1`     | `0`   | The number of blank lines after `{`  |
| `linesCountBeforeClosingBrace` | `1`     | `0`   | The number of blank lines before `}` |

---

## Jumbo.Classes.EnumCaseSpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.EnumCaseSpacing`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires one blank line after each enum case, when another case follows. The subclass skips a case on the file's last
line, which crashes the parent, and the whole `phpcs` run with it.

**Good:**

```php
enum Suit
{
    case Hearts;

    case Spades;
}
```

**Bad:**

```php
enum Suit
{
    case Hearts;
    case Spades;
}
```

**Codes:**

- `IncorrectCountOfBlankLinesAfterEnumCase`: not one blank line after a case.

**Settings:**

These are shared by `ConstantSpacing`, `EnumCaseSpacing`, and `PropertySpacing`. The Jumbo column is for
`EnumCaseSpacing` and `PropertySpacing`; `ConstantSpacing` keeps the defaults. Each counts the blank lines before a
member, and the right number depends on whether the member has a comment before it, or is written over several lines.

| Property                            | Default | Jumbo | Description                                            |
| ----------------------------------- | ------- | ----- | ------------------------------------------------------ |
| `minLinesCountBeforeWithComment`    | `1`     |       | The fewest blank lines before a member with a comment  |
| `maxLinesCountBeforeWithComment`    | `1`     |       | The most blank lines before a member with a comment    |
| `minLinesCountBeforeWithoutComment` | `0`     | `1`   | The fewest blank lines before a member with no comment |
| `maxLinesCountBeforeWithoutComment` | `1`     |       | The most blank lines before a member with no comment   |
| `minLinesCountBeforeMultiline`      | `null`  |       | The fewest blank lines before a multi-line member      |
| `maxLinesCountBeforeMultiline`      | `null`  |       | The most blank lines before a multi-line member        |

> [!TIP]
> To allow a group of one-line members with no blank lines between them, set `minLinesCountBeforeWithoutComment` back
> to `0`.

---

## Jumbo.Classes.MagicMethods

- **From:** Jumbo, new
- **Fixable:** `MissingStringable` only

Checks what a class's magic methods imply:

- **A class with `__toString()`** says it implements `Stringable`, which PHP adds anyway. Only a class that neither
  extends a class nor implements an interface is reported, as `Stringable` may already be inherited.
- **`__sleep()` and `__wakeup()`** get a warning, as `__serialize()` and `__unserialize()` supersede them. It isn't
  fixed, as `__sleep()` returns property names, where `__serialize()` returns the data.

A class that can be a string says so, and the newer serialization methods work with the data itself. These are
php-cs-fixer's `stringable_for_to_string` and `modern_serialization_methods`.

**Good:**

```php
final class Price implements Stringable
{
    public function __toString(): string
    {
        return '';
    }

    /**
     * The data to store when the price is serialized.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [];
    }
}
```

**Bad:**

```php
final class Price
{
    public function __toString(): string
    {
        return '';
    }

    public function __sleep(): array
    {
        return [];
    }
}
```

**Codes:**

- `MissingStringable`: a class with `__toString()` that doesn't say it implements `Stringable`.
- `SleepWakeup`: a warning for `__sleep()` or `__wakeup()`.

---

## Jumbo.Classes.MemberModifiers

- **From:** Jumbo, new
- **Fixable:** yes, apart from a trait alias of only `as final;`, as `as` needs something after it

Checks a member's modifiers against what its class allows or needs. Each says what the code already does: a member
nothing else can reach is private, a method that needs no object is static, and nothing in a final class can be
overridden.

- **`protected` becomes `private`** where nothing else can see the member: in a final class that extends no class and
  uses no trait, or an enum that uses no trait. A constant, property, method, or set-visibility, as in
  `protected(set)`, is checked.
- **A private method whose body never uses `$this` becomes `static`,** and its `$this->name()` calls in the class
  become `self::name()`. It's left alone if it calls a method of the class that isn't static, or one the sniff can't
  see, or uses `parent::`, a closure that isn't static, or `get_class()` with no argument. A method that calls one made
  static qualifies on `phpcbf`'s next pass. A magic method is never made static, and a trait's methods aren't checked.
- **`final` on a member of a final class** gets a warning, as it has no effect. That includes `final` in a trait alias.
  The `final` is removed.

The first two are php-cs-fixer's `protected_to_private` and `static_private_method`. The third replaces
`Generic.CodeAnalysis.UnnecessaryFinalModifier`, which has no fix.

**Good:**

```php
final class Price implements Stringable
{
    private int $cents = 0;

    public function __toString(): string
    {
        return self::format($this->cents);
    }

    private static function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
```

**Bad:**

```php
final class Price implements Stringable
{
    protected int $cents = 0;

    final public function __toString(): string
    {
        return $this->format($this->cents);
    }

    private function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
```

**Codes:**

- `ProtectedToPrivate`: a `protected` member that nothing else can see.
- `StaticPrivateMethod`: a private method that doesn't use `$this`, and isn't static.
- `UnnecessaryFinal`: a warning for `final` on a member of a final class.

---

## Jumbo.Classes.PropertySpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.PropertySpacing`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires one blank line after each property, when another property follows. The subclass skips a property on the
file's last line, which crashes the parent, and the whole `phpcs` run with it.

> [!WARNING]
> At present this sniff misses every property in a file that ends with a `final`, `readonly`, or `abstract` class. A
> fix is coming.

**Good:**

```php
private int $width = 0;

private int $height = 0;
```

**Bad:**

```php
private int $width = 0;
private int $height = 0;
```

**Codes:**

- `IncorrectCountOfBlankLinesAfterProperty`: not one blank line after a property.

**Settings:** as for [`EnumCaseSpacing`](#jumboclassesenumcasespacing).

---

## Jumbo.Classes.RequireSingleLineClassHeader

- **From:** Jumbo, new
- **Fixable:** yes

Requires a class, interface, or enum header that's split over lines to be joined, if it fits on one. PER allows a list
of interfaces to be split, so this is an extra rule. It gives each header one right layout, as
[`RequireSingleLineMethodSignature`](#jumboclassesrequiresinglelinemethodsignature) does for a method. The whole joined
line must fit, so the fix can't make a line that's too long.

**Good:**

```php
final class Header extends Base implements Countable {}
```

**Bad:**

```php
final class Header
    extends Base
    implements Countable
{
}
```

**Codes:**

- `ShouldBeSingleLine`: a split header that fits on one line.

**Settings:**

| Property        | Default | Jumbo | Description                          |
| --------------- | ------- | ----- | ------------------------------------ |
| `maxLineLength` | `120`   | `120` | The longest line the header may make |

---

## Jumbo.Classes.RequireSingleLineMethodSignature

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.RequireSingleLineMethodSignature`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires a method signature split over lines to be joined, if it fits on one. Its partner,
[`RequireMultiLineMethodSignature`](#slevomatcodingstandardclassesrequiremultilinemethodsignature), splits one that
doesn't.

The subclass fixes two problems in the Slevomat sniff:

- **A hook on a promoted constructor parameter,** as in `public string $name { set => trim($value); }`. The parent took
  the hook's `;` for the end of the signature, so its fix joined only part of it, and `phpcbf` couldn't finish. PER
  allows a single short hook there, so the subclass skips a method with one. See
  [`PERCS31.Classes.PropertyHooks`](../PERCS31/Classes.md#percs31classespropertyhooks).
- **A line break inside a token.** The parent's fix replaced every line break in the signature with a space, so a `//`
  comment hid the rest of the code, a heredoc or nowdoc no longer parsed, and a string over several lines changed its
  value. The subclass skips a signature with a comment, string, heredoc, or nowdoc that has a line break in it.

**Good:**

```php
public function short(int $a): int
{
    return $a;
}
```

**Bad:**

```php
public function short(
    int $a,
): int {
    return $a;
}
```

**Codes:**

- `RequiredSingleLineSignature`: a split signature that fits on one line.

**Settings:**

| Property        | Default | Jumbo | Description                             |
| --------------- | ------- | ----- | --------------------------------------- |
| `maxLineLength` | `120`   | `120` | The longest line the signature may make |

> [!TIP]
> Jumbo sets `maxLineLength` here and in `RequireSingleLineClassHeader` from the ruleset's line length entity, so they
> change with the line length. Slevomat also has settings to include or exclude methods by name.
