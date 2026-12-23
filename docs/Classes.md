# Classes

The sniffs that check classes, interfaces, traits, and enums: their declarations, members, modifiers, and spacing, for
[Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) of PER Coding Style 3.1, and for anonymous classes and enums, [Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) and [Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations). Methods are in
[Functions and Methods](Functions.md), and constants' modifiers in [Constants](Constants.md).

As in the spec, "class" here means a class, interface, trait, or enum.

Back to [Jumbo](Index.md).

---

## PSR1.Classes.ClassDeclaration

- **From:** PHP_CodeSniffer, PSR-1 standard
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "each class is in a file by itself, and is in a namespace
  of at least one level"
- **Fixable:** no

Requires each class, interface, trait, and enum to be in a file of its own, and in a namespace.

**Good:**

```php
<?php

declare(strict_types=1);

namespace App;

final class Session {}
```

**Bad:**

```php
<?php

declare(strict_types=1);

final class Session {}

final class Cookie {}
```

**Codes:**

- `MultipleClasses`: a second class in the file.
- `MissingNamespace`: a class outside a namespace.

---

## PSR12.Classes.ClassInstantiation

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods): "When instantiating a new class, parentheses MUST always be present
  even when there are no arguments passed to the constructor"
- **Fixable:** yes

Requires `()` after the class name in `new`. `new (expression)` is checked by
[`Jumbo.Classes.ClassInstantiationParentheses`](#jumboclassesclassinstantiationparentheses), as this sniff takes the expression's parentheses for the argument list.

**Good:**

```php
$session = new Session();
```

**Bad:**

```php
$session = new Session;
```

**Codes:**

- `MissingParentheses`: no `()` after the class name.

---

## Generic.Classes.DuplicateClassName

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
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
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "Namespaces and classes MUST follow an 'autoloading'
  PSR", and so [PSR-4](https://www.php-fig.org/psr/psr-4/): "The terminating class name corresponds to a file name ending in `.php`. The file name MUST match
  the case of the terminating class name."
- **Fixable:** no

Requires a file to be named after the class, interface, trait, or enum it declares, so the autoloader can find it. It
checks the file name only. Whether the namespace matches the file's directory depends on the project's autoload roots,
which a standard doesn't know, so that part of PSR-4 isn't checked.

**Good:** `final class Session {}` in `Session.php`.

**Bad:** `final class Session {}` in `session.php` or `Login.php`.

**Codes:**

- `NoMatch`: a file name that doesn't match the class name.

---

## Squiz.Scope.StaticThisUsage

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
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

## Universal.Classes.DisallowAnonClassParentheses

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "If the anonymous class has no arguments, the `()` after `class` MUST be omitted"
- **Fixable:** yes

Disallows `()` after `class` when an anonymous class has no arguments.

**Good:**

```php
$counter = new class {
    public int $count = 0;
};
```

**Bad:**

```php
$counter = new class () {
    public int $count = 0;
};
```

**Codes:**

- `Found`: an empty `()` after `class`.

---

## SlevomatCodingStandard.Classes.ClassLength

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a longer class is usually doing several jobs. PER Coding Style 3.1 has no limit.
- **Fixable:** no

Limits a class to 1000 lines of code, not counting comments and blank lines.

**Codes:**

- `ClassTooLong`: a class over the limit.

**Settings:**

| Property            | Default                 | Description                             |
| ------------------- | ----------------------- | --------------------------------------- |
| `maxLinesLength`    | `250` (`1000` in Jumbo) | The most lines of code a class may have |
| `includeComments`   | `false`                 | Count lines with only a comment         |
| `includeWhitespace` | `false`                 | Count blank lines                       |

> [!TIP]
> 1000 is a ceiling, not a target. Lower it if your classes stay small.

---

## SlevomatCodingStandard.Classes.ClassMemberSpacing

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a blank line marks where one kind of member ends and the next begins. PER Coding Style 3.1 has no rule
  for it.
- **Fixable:** yes

Requires one blank line between two groups of members, as where the constants end and the properties begin, or the
properties end and the methods begin. The spacing inside a group is checked by the other spacing sniffs on this page:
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
- **Extra rule:** the plain name is shorter, and tools can find and rename it. PER Coding Style 3.1 doesn't cover it.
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
- **Extra rule:** methods are easier to tell apart with one blank line between them, and more only waste space. PER
  Coding Style 3.1 has no rule for it.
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

## SlevomatCodingStandard.Classes.ReadonlyClass

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** `readonly class` says once what every property would say, and no property can be left out. PER Coding
  Style 3.1 doesn't cover it.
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

| Property               | Default | Description                         |
| ---------------------- | ------- | ----------------------------------- |
| `allowNonFinalClasses` | `false` | Check a class that isn't final too  |
| `ignoreTraits`         | `false` | Check a class that uses a trait too |

---

## Jumbo.Classes.AnonClassDeclaration

- **From:** Jumbo, a subclass of `PSR12.Classes.AnonClassDeclaration`, from PHP_CodeSniffer
- **PER-CS:** [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "Anonymous Classes MUST follow the same guidelines and principles as closures", and
  "If the list of interfaces wraps, the brace MUST be placed on the line immediately following the last interface"
- **Extra rule:** a header on one line if it fits, and split if it doesn't (`ShouldBeSingleLine`, `ShouldBeMultiLine`),
  so it reads the same everywhere. PER Coding Style 3.1 allows a list of interfaces on one line or split.
- **Fixable:** yes, unless a comment is in the way

Checks an anonymous class's declaration: the space after `class`, before `extends` and `implements`, and before each
name, a split list of interfaces, and the lines its braces go on. It replaces `PSR12.Classes.AnonClassDeclaration`, and
changes these things:

- **A comment before `extends` or `implements`** is never deleted or moved. The parent's fixes for the space there did,
  so Jumbo excludes its codes for it, and this sniff reports `HeaderKeywordSpacing` instead.
- **The `{` on the declaration's line** goes after one space, as section 8's examples show.
- **The `{` on a line of its own**, which section 8 allows, lines up with the line the declaration starts on.
- **The `{` after split arguments**, with no `extends` or `implements` after them, goes on the `)`'s line. Section 7
  says that when a closure's ending list is split, "the closing parenthesis and opening brace MUST be placed together on
  their own line with one space between them".
- **Nothing goes after the `{`** on its line. A comment there isn't moved, as on the next line it would describe the
  class's first member.

See [The Opening Brace](JudgementCalls.md#the-opening-brace) and the two entries after it.

The header is on one line if it fits, and split if it doesn't, as [`Jumbo.Classes.ClassDeclaration`](#jumboclassesclassdeclaration) does for a named
class. A split header that fits is joined, counting the ` {` that goes after it, and nothing else is reported on it
until it's joined. A header on one line that's too long has its list of interfaces split, one per line, indented once,
and its `{` goes on its own line. It's a warning, as the line length is a soft limit.

Jumbo also excludes the parent's codes for commas and the argument list, which `Universal.WhiteSpace.CommaSpacing` and
`Jumbo.Functions.FunctionCallLayout` check.

**Good:**

```php
$counter = new class ($start) extends Base {
    public int $count = 0;
};

$logger = new class implements
    ConfigurableLoggerInterface,
    ContextAwareLoggerInterface,
    FormattableLoggerInterface,
    RotatingLoggerInterface
{
    // ...
};

$logger = new class (
    path: $this->config->logFilePath,
    level: $this->config->minimumLogLevel,
    dateFormat: $this->config->logDateFormat,
) {
    public int $lines = 0;
};
```

**Bad:**

```php
$counter = new class  ($start) extends  Base{
    public int $count = 0;
};

$counter = new class { public int $count = 0;
};

$counter = new class ($start)extends Base
    {
    public int $count = 0;
};

$logger = new class implements
    ConfigurableLoggerInterface,
    ContextAwareLoggerInterface,
    FormattableLoggerInterface,
    RotatingLoggerInterface {
    // ...
};

$logger = new class (
    $path,
    $level,
)
{
    public int $lines = 0;
};

$counter = new class extends Base implements
    Countable
{
    public int $count = 0;
};
```

**Codes:**

- `SpaceAfterKeyword`: not one space after `class`, before the arguments or `extends`.
- `SpaceBeforeName`: not one space before the name after `extends` or `implements`.
- `HeaderKeywordSpacing`: not one space before `extends` or `implements`, or a line break there.
- `FirstInterfaceSameLine`: the first interface of a split list on the `implements` line.
- `InterfaceSameLine`: an interface on the same line as the one before, in a split list.
- `InterfaceWrongIndent`: an interface in a split list not indented once.
- `SpaceBeforeBrace`: not one space before a `{` on the declaration's line.
- `OpenBraceSameLine`: the `{` on the last interface's line, when the list wraps.
- `OpenBraceLine`: a blank line before the `{`.
- `BraceAfterSplitArguments`: the `{` on the line after split arguments.
- `BraceIndent`: a `{` on a line of its own that doesn't line up with the declaration.
- `ContentAfterBrace`: code or a comment after the `{` on its line.
- `CloseBraceAfterBody`: the `}` on the last line of the body. A blank line before it is [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody)'s.
- `ShouldBeSingleLine`: a split header that fits on one line.
- `ShouldBeMultiLine`: a header on one line that's too long, with a list of interfaces to split.

**Settings:**

| Property        | Default | Description                                         |
| --------------- | ------- | --------------------------------------------------- |
| `indent`        | `4`     | The number of spaces in one indent level            |
| `maxLineLength` | `120`   | The longest line a header may make, joined or split |

---

## Jumbo.Classes.ClassDeclaration

- **From:** Jumbo, a subclass of `PSR2.Classes.ClassDeclaration`, from PHP_CodeSniffer
- **PER-CS:** [4.1 Extends and Implements](https://www.php-fig.org/per/coding-style/#41-extends-and-implements): "The `extends` and `implements` keywords MUST be declared on the same line as
  the class name", "The opening brace for the class MUST go on its own line", and a split list of interfaces has "only
  one interface per line"; and [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations): "there MUST NOT be a space between the enum name and colon"
- **Extra rule:** a header on one line if it fits, and split if it doesn't (`ShouldBeSingleLine`, `ShouldBeMultiLine`),
  so it reads the same everywhere. PER Coding Style 3.1 allows a list of interfaces on one line or split.
- **Fixable:** yes, unless a comment is in the way

Checks a class's declaration and braces: the spacing in its header, a split list of interfaces, and the lines its braces
go on. It replaces `PSR2.Classes.ClassDeclaration`, and changes these things:

- **An empty body written as `{}`** on the declaration's line is allowed, as [section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) recommends it. The checks on
  `extends` and `implements` still run. [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody) checks the `{}`.
- **A blank line between two interfaces** in a split list is allowed, as section 2.3 allows blank lines "except where
  explicitly forbidden". The parent's `InterfaceSameLine` reported it, with the same message as for two interfaces on a
  line. So Jumbo excludes that code, and this sniff reports `InterfaceNotOnOwnLine` instead.
- **A blank line after the `{` or before the `}`**, which section 4.1 forbids, is left to [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody),
  as for every block. The parent's `CloseBraceAfterBody` then reports only a `}` on the last line of the body.

- **A comment in the header or after the `{`** is never deleted or moved. The parent deleted one beside `extends`, and
  moved one after the `{` onto the class's first member. So Jumbo excludes the parent's codes for these, and this sniff
  reports `HeaderKeywordSpacing` and `ContentAfterOpenBrace` instead.
- **A space before a backed enum's `:`** is reported.

A class, interface, or enum header is on one line if it fits, and split if it doesn't, as
[`Jumbo.Functions.FunctionDeclaration`](Functions.md#jumbofunctionsfunctiondeclaration) does for a signature, and [`Jumbo.Classes.AnonClassDeclaration`](#jumboclassesanonclassdeclaration) for an anonymous
class:

- **A split header that fits** is joined. The whole joined line must fit, with the ` {}` of an empty body, so the fix
  can't make a line that's too long. Nothing else is reported on the header until it's joined.
- **A header on one line that's too long** has its list of interfaces split, one per line, indented once: a class's or
  enum's `implements` list, or an interface's `extends` list. A header with no list, such as `class Name extends Base`,
  isn't split, as PER has no layout for it, and `Jumbo.Files.LineLength` reports it. It's a warning, as the line length
  is a soft limit.

The space before `class`, after a modifier, is left to `Jumbo.WhiteSpace.ScopeKeywordSpacing`, which checks the space
after every modifier, and the spaces around a comma to `Universal.WhiteSpace.CommaSpacing`. Jumbo excludes the parent's
codes for them.

**Good:**

```php
final class Session extends AbstractPersistentSession implements
    Countable,
    IteratorAggregate,
    JsonSerializable,
    SessionHandlerInterface
{
    public int $count = 0;
}

final class Missing extends Exception {}

final class Header extends Base implements Countable {}
```

**Bad:**

```php
final class  Session  extends  Base implements Countable, Stringable {

    public int $count = 0;

}

final class Missing
    extends Exception
{
}

final class Header
    extends Base
    implements Countable
{
}
```

**Codes:**

- `SpaceAfterKeyword` and `SpaceBeforeName`: not one space after `class`, or before a name after `extends` or
  `implements`, or an enum's type.
- `HeaderKeywordSpacing`: not one space before `extends` or `implements`, or a line break there.
- `SpaceBeforeEnumColon`: a space before a backed enum's `:`.
- `FirstInterfaceSameLine` and `FirstExtendsInterfaceSameLine`: the first interface of a split list on the `implements`
  or `extends` line.
- `InterfaceNotOnOwnLine`: an interface on the same line as the one before, in a split list.
- `InterfaceWrongIndent`: an interface in a split list not indented once.
- `OpenBraceNewLine`, `OpenBraceWrongLine`, and `SpaceBeforeBrace`: the `{` not on the line after the header, lined up
  with it.
- `ContentAfterOpenBrace`: code or a comment after the `{` on its line.
- `CloseBraceAfterBody`: the `}` on the last line of the body. A blank line before it is [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody)'s.
- `ShouldBeSingleLine`: a split header that fits on one line.
- `ShouldBeMultiLine`: a header on one line that's too long, with a list of interfaces to split.

**Settings:**

| Property        | Default | Description                                         |
| --------------- | ------- | --------------------------------------------------- |
| `indent`        | `4`     | The number of spaces in one indent level            |
| `maxLineLength` | `120`   | The longest line a header may make, joined or split |

---

## Jumbo.Classes.ClassInstantiationParentheses

- **From:** Jumbo, new
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods): "When accessing a class member immediately after instantiating a new
  class, the instantiation SHOULD NOT be wrapped in parentheses", and "parentheses MUST always be present"
- **Fixable:** yes, unless a comment is in the way

Checks two things about a class instantiation's parentheses.

**No parentheses around one that's used straight away,** with `->`, `?->`, or `::`, as in `(new Foo())->bar()`. PHP 8.4
allows `new Foo()->bar()`. As it's a SHOULD, it's a warning. Only parentheses that group an expression, and hold exactly
one `new` expression, are reported, so `make(new Foo())->bar()` and `($cached ?: new Foo())->bar()` pass.

- **A keyword before the parentheses** doesn't make them a call's, so `echo (new Foo())->bar()` and
  `include (new Foo())->path()` are reported, as `echo`, `include`, and `require` aren't functions.
- **`new` with no argument list,** as in `(new Foo)->bar()`, is left until `PSR12.Classes.ClassInstantiation` has added
  the `()`, as PHP needs them.
- **`clone(new Foo())->bar`** is a clone of `bar`, so its parentheses group `new Foo()` too. They're
  [`Jumbo.PHP.RequireCloneParentheses`](PHP.md#jumbophprequirecloneparentheses)'s, whose fix keeps a pair for `clone`, giving `clone(new Foo()->bar)`.

**An argument list after `new (expression)`,** as in `new (className())()`. `PSR12.Classes.ClassInstantiation` takes the
expression's parentheses for the argument list, so it misses this. It still checks every other form.

**Good:**

```php
$total = new Calculator()->add(1, 2);

$fallback = ($cached ?: new Calculator())->add(1, 2);

$handler = new ($this->handlerClass($request))();
```

**Bad:**

```php
$total = (new Calculator())->add(1, 2);

$handler = new ($this->handlerClass($request));
```

**Codes:**

- `NewWithUnnecessaryParentheses`: a warning for parentheses around a `new` expression that's used straight away.
- `MissingParentheses`: no argument list after `new (expression)`.

---

## Jumbo.Classes.ClassKeywordOrder

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.ClassKeywordOrder`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "When present, they MUST be in the following order", with the inheritance modifier,
  `abstract` or `final`, before the mutation modifier, `readonly`
- **Fixable:** yes, unless a comment is among the keywords, as the fix would move it

Requires `abstract` or `final` before `readonly` on a class.

**Good:**

```php
final readonly class Point {}
```

**Bad:**

```php
readonly final class Point {}
```

**Codes:**

- `WrongClassKeywordOrder`: a class's modifiers out of order.

---

## Jumbo.Classes.ConstantDeclaration

- **From:** Jumbo, new
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "There MUST NOT be more than one property or constant declared per
  statement", and [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "All keywords MUST be on a single line, and MUST be separated by a single
  space"
- **Extra rule:** the same for a global `const`, one constant per statement and one space after `const`
  (`checkGlobalConstants`), so the two are laid out alike. Section 4 is only about classes.
- **Fixable:** yes, unless a comment is in the way

Requires one constant per constant statement, a single space after `const` and between a constant's type and its name,
and a single space after an enum case's `case`. A line break counts as more than a single space. A global `const` is
checked too, for one constant and the space after `const`, as it can't have a type. A `define()` call can only declare
one constant.

Neither 4.3 nor 4.6 names a constant's type, but a constant is declared like a property, so the same spacing applies.
Section 9's example writes `case Hearts = 'H';`, so the same goes for `case`. See [Spacing in a Constant Declaration](JudgementCalls.md#spacing-in-a-constant-declaration) and
[The Space After an Enum's `case`](JudgementCalls.md#the-space-after-an-enums-case).

Each new statement gets a copy of the docblock, attributes, modifiers, and type, as they belong to every constant in the
statement. A comment at the end of a comma's line stays there. With a comment anywhere else among them, the statement is
reported without a fix.

**Good:**

```php
final class Config
{
    public const int LIMIT = 10;
    public const int RETRIES = 3;
}

enum Suit
{
    case Hearts;
}
```

**Bad:**

```php
final class Config
{
    public const  int  LIMIT = 10, RETRIES = 3;
}

enum Suit
{
    case  Hearts;
}
```

**Codes:**

- `DisallowedMultiConstantDefinition`: several constants in one statement.
- `SpaceAfterConst`: not one space after `const`.
- `SpaceAfterType`: not one space between a constant's type and its name.
- `SpaceAfterCase`: not one space after `case`.

**Settings:**

| Property               | Default | Description                                                              |
| ---------------------- | ------- | ------------------------------------------------------------------------ |
| `checkGlobalConstants` | `true`  | Check a global `const` too, for one constant and one space after `const` |

---

## Jumbo.Classes.ConstantSpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.ConstantSpacing`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a blank line makes each constant easy to pick out, and keeps a docblock with its own constant. PER
  Coding Style 3.1 has no rule for it.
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

The settings shared with [`EnumCaseSpacing`](#jumboclassesenumcasespacing) work too, at their defaults in Jumbo. `allowGroups` off raises
`minLinesCountBeforeWithoutComment` to at least `1`.

---

## Jumbo.Classes.DisallowMultiPropertyDefinition

- **From:** Jumbo, new. It replaces `SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition`.
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "There MUST NOT be more than one property or constant declared per
  statement"
- **Fixable:** yes, unless a comment is in the way

Disallows several properties in one statement. The same for constants is checked by [`Jumbo.Classes.ConstantDeclaration`](#jumboclassesconstantdeclaration).

Each new statement gets a copy of the docblock, attributes, modifiers, and type, as they belong to every property in the
statement. A comment at the end of a comma's line stays there. With a comment anywhere else among them, the statement is
reported without a fix.

Slevomat's sniff leaves the attributes on the first property only, and its fix deletes a comment after a comma.

**Good:**

```php
#[Sensitive]
private string $password = '';

#[Sensitive]
private string $token = '';
```

**Bad:**

```php
#[Sensitive]
private string $password = '', $token = '';
```

**Codes:**

- `DisallowedMultiPropertyDefinition`: several properties in one statement.

---

## Jumbo.Classes.EnumCaseSpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.EnumCaseSpacing`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a blank line makes each case easy to pick out, and keeps a docblock with its own case. PER Coding
  Style 3.1 has no rule for it.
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

These are shared by `ConstantSpacing`, `EnumCaseSpacing`, and `PropertySpacing`. Each counts the blank lines before a
member, and the right number depends on whether the member has a comment before it, or is written over several lines.

| Property                            | Default                    | Description                                            |
| ----------------------------------- | -------------------------- | ------------------------------------------------------ |
| `minLinesCountBeforeWithComment`    | `1`                        | The fewest blank lines before a member with a comment  |
| `maxLinesCountBeforeWithComment`    | `1`                        | The most blank lines before a member with a comment    |
| `minLinesCountBeforeWithoutComment` | `1`, or `0` for a constant | The fewest blank lines before a member with no comment |
| `maxLinesCountBeforeWithoutComment` | `1`                        | The most blank lines before a member with no comment   |
| `minLinesCountBeforeMultiline`      | `null`                     | The fewest blank lines before a multi-line member      |
| `maxLinesCountBeforeMultiline`      | `null`                     | The most blank lines before a multi-line member        |

> [!TIP]
> To allow a group of one-line members with no blank lines between them, set `minLinesCountBeforeWithoutComment` to `0`.

---

## Jumbo.Classes.InterfaceOrder

- **From:** Jumbo, new. It replaces `Universal.OOStructures.AlphabeticExtendsImplements`.
- **Extra rule:** a reader finds the names in the same order everywhere, and a diff shows only real changes. PER Coding
  Style 3.1 has no rule for it.
- **Fixable:** yes, unless a comment is in the list

Requires the names in an `implements` list, or an interface's `extends` list, in alphabetical order. The fix keeps the
list's layout, where the Universal sniff's fix joins a split list into one line.

**Good:**

```php
final class Counter implements Countable, Stringable {}
```

**Bad:**

```php
final class Counter implements Stringable, Countable {}
```

**Codes:**

- `WrongOrder`: a list out of order.

**Settings:**

| Property  | Default  | Description                                                                          |
| --------- | -------- | ------------------------------------------------------------------------------------ |
| `orderby` | `'name'` | `'name'` sorts by the short name, `'full'` by the name as written, namespace and all |

---

## Jumbo.Classes.MagicMethods

- **From:** Jumbo, new
- **Extra rule:** PHP 8.5 discourages `__sleep()` and `__wakeup()`, in favour of `__serialize()` and `__unserialize()`,
  and a class that can be a string should say so. PER Coding Style 3.1 covers neither.
- **Fixable:** `MissingStringable` only

Checks what a class's magic methods imply:

- **A class with `__toString()`** says it implements `Stringable`, which PHP adds anyway. Only a class that neither
  extends a class nor implements an interface is reported, as `Stringable` may already be inherited.
- **`__sleep()` and `__wakeup()`** get a warning, as `__serialize()` and `__unserialize()` supersede them. In a class
  that has the newer one too, the message says that PHP never calls the old one. PHP 8.5 [soft-deprecates them](https://wiki.php.net/rfc/soft-deprecate-sleep-wakeup), so its
  manual advises against them, but PHP gives no notice. It isn't fixed, as `__sleep()` returns property names, where
  `__serialize()` returns the data.

These are php-cs-fixer's `stringable_for_to_string` and `modern_serialization_methods`.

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
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "Visibility MUST be declared on all properties", "on all constants", and
  "The `var` keyword MUST NOT be used", [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "Visibility MUST be declared on all methods", and
  [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations): "Non-public methods and constants MUST use `private` instead of `protected`"
  (`MissingMethodVisibility`, `MissingPropertyVisibility`, `MissingConstantVisibility`, `VarUsed`, and `EnumProtected`)
- **Extra rule:** a member's modifiers say what the code already does, so a reader doesn't have to work it out
  (`ProtectedToPrivate`, `StaticPrivateMethod`, and `UnnecessaryFinal`). PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, apart from a property with no modifier at all, which PHP rejects anyway, and a trait alias of only
  `as final;`, as `as` needs something after it

Checks a member's modifiers: a visibility on every member, and the other modifiers its class allows or needs.

**Visibility.** Every method, property, and constant has one, there's no `var`, and an enum uses `private`, not
`protected`. A member of a class, interface, trait, enum, or anonymous class is checked. An enum case and a global
constant can't have a visibility.

A set-visibility alone, as in `private(set) int $a`, counts, as section 4.3 lets the public get-visibility be left out.

The fix adds `public`, which is PHP's default, after `final` or `abstract`, as section 4.6 orders them. `var` becomes
`public`. In an enum, `protected` becomes `private`, which changes nothing, as nothing can extend an enum, and `final`
is removed, as PHP rejects a final private constant.

It replaces `Squiz.Scope.MethodScope`, `PSR12.Properties.ConstantVisibility`, and `PSR2.Classes.PropertyDeclaration`'s
`ScopeMissing` and `VarUsed`, which have no fix.

**The other modifiers** each say what the code already does: a member nothing else can reach is private, a method that
needs no object is static, and nothing in a final class can be overridden.

- **`protected` becomes `private`** where nothing else can see the member: in a final class that extends no class and
  uses no trait. A constant, property, method, or set-visibility, as in `protected(set)`, is checked. In an enum, it's
  the PER rule above, `EnumProtected`.
- **A private method whose body never uses `$this` becomes `static`,** and its `$this->name()` calls in the class become
  `self::name()`. It's left alone if it calls a method of the class that isn't static, or one the sniff can't see, such
  as `Base::id()` in a class with a parent, or uses `parent::`, a closure that isn't static, `get_class()` with no
  argument, or `include`, `require`, or `eval()`, whose code can use `$this`. A method that calls one made static
  qualifies on `phpcbf`'s next pass. A magic method is never made static. A trait's methods aren't checked, nor are
  those of a class that uses a trait, as the trait may need the method as it is.
- **`final` on a member of a final class** gets a warning, as it has no effect. That includes `final` in a trait alias.
  The `final` is removed, or becomes `public` if it's a property's only modifier, as a property needs one.

The first two are php-cs-fixer's `protected_to_private` and `static_private_method`. The third replaces
`Generic.CodeAnalysis.UnnecessaryFinalModifier`, which has no fix.

**Good:**

```php
enum Suit
{
    case Hearts;

    private const string Red = 'red';

    public static function first(): self
    {
        return self::Hearts;
    }
}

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
enum Suit
{
    case Hearts;

    protected const string Red = 'red';

    static function first(): self
    {
        return self::Hearts;
    }
}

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

- `MissingMethodVisibility`: a method with no visibility.
- `MissingPropertyVisibility`: a property, or promoted constructor parameter, with no visibility.
- `MissingConstantVisibility`: a constant with no visibility.
- `VarUsed`: a property declared with `var`.
- `EnumProtected`: a `protected` method or constant in an enum.
- `ProtectedToPrivate`: a `protected` member that nothing else can see.
- `StaticPrivateMethod`: a private method that doesn't use `$this`, and isn't static.
- `UnnecessaryFinal`: a warning for `final` on a member of a final class.

---

## Jumbo.Classes.ModernClassNameReference

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.ModernClassNameReference`
- **Extra rule:** `::class` is the same everywhere, and needs no function call. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires `::class` instead of `__CLASS__`, `get_class()`, `get_parent_class()`, and `get_called_class()`.

Two cases are left alone, where the Slevomat sniff's fix is a fatal error:

- `get_parent_class()` in a trait, or a class with no `extends`, as `parent` means nothing there.
- `__CLASS__` outside a class, as `self` means nothing there.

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

| Property          | Default | Description                                                      |
| ----------------- | ------- | ---------------------------------------------------------------- |
| `enableOnObjects` | `null`  | Report `get_class($object)` too. `null` means yes, as of PHP 8.0 |

---

## Jumbo.Classes.PropertyDeclaration

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.PropertyDeclaration`
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "When present, they MUST be in the following order", and
  [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "There MUST be a space between type declaration and property name"
- **Fixable:** yes, unless a comment comes between two modifiers out of order

Requires a property's modifiers in the order section 4.6 gives: `abstract` or `final`, then the visibility, the
set-visibility, `static`, and `readonly`, and one space between its type and its name. A promoted constructor parameter
is checked too, so the space after its type is also reported by [`Squiz.Functions.FunctionDeclarationArgumentSpacing`](Functions.md#squizfunctionsfunctiondeclarationargumentspacing),
with the same fix. Jumbo excludes its codes for the space after a modifier, as [`Jumbo.WhiteSpace.ScopeKeywordSpacing`](WhiteSpace.md#jumbowhitespacescopekeywordspacing)
checks it after any modifier, and for the space after a nullable type's `?`, as
[`Jumbo.Functions.NullableTypeDeclaration`](Functions.md#jumbofunctionsnullabletypedeclaration) does.

The Slevomat sniff's fix for the order deletes a comment between two modifiers, so this one reports it without a fix.

**Good:**

```php
public static int $total = 0;

final public private(set) string $name;
```

**Bad:**

```php
static public int  $total = 0;

public final private(set) string$name;
```

**Codes:**

- `IncorrectOrderOfModifiers`: a property's modifiers out of order.
- `NoSpaceBetweenTypeHintAndProperty` and `MultipleSpacesBetweenTypeHintAndProperty`: not one space between a property's
  type and its name.

**Settings:**

| Property         | Default                   | Description                                                                       |
| ---------------- | ------------------------- | --------------------------------------------------------------------------------- |
| `checkPromoted`  | `false` (`true` in Jumbo) | Check a promoted constructor parameter too                                        |
| `modifiersOrder` | `[]`                      | A different order, as a list of modifier groups. Any but section 4.6's breaks PER |

---

## Jumbo.Classes.PropertyHooks

- **From:** Jumbo, new
- **PER-CS:** [4.9 Property Hooks](https://www.php-fig.org/per/coding-style/#49-property-hooks): "The opening brace MUST be on the same line as the property", and
  [4.10 Interface and Abstract Properties](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties): "The `get` operation MUST be listed before the `set` operation"
- **Fixable:** yes, except `TooComplex`, or with a comment in the way

Checks a property's hooks: the layout of the hook list, its braces and a short hook's `=>`, `get` before `set`, and
which hooks a promoted constructor parameter may have. No inherited sniff knows about property hooks.

Indentation is checked by [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), and a blank line just inside the braces of a hook list or a
hook's body by [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody), as for every other block.

### The Hook List

- The `{` is on the property's line, after a single space.
- In the long form, the `}` is on its own line.
- In a list over several lines, each hook starts on its own line, and there's at most one blank line between hooks, as
  section 4.9 allows one "to aid readability".
- A list with no bodies, as on an interface or abstract property, is written on one line, as `{ get; set; }`, as section
  4.10 says.
- A list of several hooks with a body in any of them is written over several lines, as section 4.9 only allows a single
  hook inline.
- `get` comes before `set`. Section 4.10 requires it for an abstract or interface property, and every example in 4.9 has
  `get` first, so every hook list is checked.

### A Hook With a Body

- Exactly one space before the hook's own `{`, as in `get {`, and the body on the line after it. The `}` is first on its
  line.
- A `set` hook's parameter list is spaced like a method's: no space after `set`, and none just inside the parentheses.

Section 4.9's text doesn't say these, but its examples show them.

### A Short Hook

- A single space each side of the `=>`, with the body starting on the same line.
- A single short hook whose expression doesn't wrap may be inline, as in `{ get => 'a'; }`, with a single space after
  the `{` and before the `}`.
- A bodiless hook in a list with bodies has no space before its `;`.

### A Promoted Constructor Parameter

Section 4.9 says its hooks "MUST be only a single hook, with a short-syntax body, defined on a single line". Anything
else is reported as `TooComplex`. It isn't fixed, as moving the property and its hooks into the class body is too big a
rewrite for a fixer.

### Examples and Codes

**Good:**

```php
class User
{
    public string $name {
        get => ucfirst($this->name);
        set => trim($value);
    }

    public string $email { get => strtolower($this->email); }

    public string $zip {
        get {
            return $this->zip;
        }
        set(string $value) {
            $this->zip = $value;
        }
    }

    public function __construct(
        public string $nickname { set => trim($value); },
    ) {}
}

interface Named
{
    public string $name { get; set; }
}
```

**Bad:**

```php
class User
{
    public string $name
    {
        get  =>  ucfirst($this->name);
        set =>
            trim($value); }

    public string $email {get => strtolower($this->email);}

    public string $zip {
        set (string $value) {
            $this->zip = $value;
        }
        get{ return $this->zip; }
    }

    public function __construct(
        public string $nickname {
            get => ucfirst($this->nickname);
            set => trim($value);
        },
    ) {}
}

interface Named
{
    public string $name { set; get; }
}
```

**Codes:**

- `OpenerNotOnSameLine` and `SpaceBeforeOpener`: the list's `{` not on the property's line, after a single space.
- `CloserNotOnOwnLine`: the list's `}` not on its own line.
- `HookNotOnOwnLine`: a hook that doesn't start a line, in a list over several lines.
- `TooManyBlankLinesBetweenHooks`: more than one blank line between hooks.
- `BodilessLayout`: a list with no bodies not written as `{ get; set; }`.
- `HookOrder`: `set` before `get`.
- `SpaceBeforeHookBrace`: not one space before a hook's own `{`.
- `HookBodyNotOnNewLine` and `HookCloserNotOnOwnLine`: a hook's body not on the line after its `{`, or its `}` not first
  on its line.
- `SpaceBeforeHookParameters` and `SpaceInsideHookParameters`: a space after `set`, or inside its parentheses.
- `ArrowSpacing`: not a single space each side of a short hook's `=>`.
- `BodyNotOnSameLine`: a short hook's body not on the line with its `=>`.
- `InlineSpacing`: not a single space inside the braces of an inline short hook.
- `SpaceBeforeSemicolon`: a space before a bodiless hook's `;`.
- `TooComplex`: hooks on a promoted constructor parameter that aren't a single short hook on one line.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Classes.PropertySpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.PropertySpacing`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a blank line makes each property easy to pick out, and keeps a docblock with its own property. PER
  Coding Style 3.1 has no rule for it.
- **Fixable:** yes

Requires one blank line after each property, when another property follows. The subclass skips a property on the file's
last line, which crashes the parent, and the whole `phpcs` run with it.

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

## Jumbo.Classes.RequireConstructorPropertyPromotion

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Classes.RequireConstructorPropertyPromotion`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** each property is named once, not four times, so there's less to keep in step. PER Coding Style 3.1
  doesn't require it.
- **Fixable:** yes, unless it would lose something

Requires a promoted constructor parameter where the constructor only assigns a parameter to a property of the same name
and type. A property with hooks, an attribute, or a doc comment that says more than its type is skipped.

The subclass has its own fix, as Slevomat's can declare the property twice, or delete a comment. It doesn't give the
parameter the property's default value, as the constructor always sets the property. A property is reported without a
fix where:

- A comment is in, beside, or straight above its declaration or its assignment.
- Its `@var` type says more than its native type, as in `list<int>` for an `array`, and the constructor's `@param`
  doesn't have the same type.
- Something else is on the same line as its declaration or its assignment.
- The constructor has a `return` before the assignment.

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

## Jumbo.Classes.RequireSelfReference

- **From:** Jumbo, replacing `SlevomatCodingStandard.Classes.RequireSelfReference`
- **Extra rule:** renaming the class can't miss a reference. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires `self::` instead of the class's own name, inside the class.

A name in an attribute is left alone, where the Slevomat sniff changes it. An attribute class may be used on its own
members, and `#[self]` is an attribute called `self`, which doesn't exist.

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

## Jumbo.Classes.TraitUseLayout

- **From:** Jumbo, new
- **PER-CS:** [4.2 Using Traits](https://www.php-fig.org/per/coding-style/#42-using-traits): the `use` keyword "MUST be declared on the next line after the opening brace", "each
  inclusion MUST have its own `use` import statement", "it MUST have a blank line after the `use` import statement", and
  `insteadof` and `as` "MUST be used as follows taking note of indentation, spacing, and new lines"
- **Extra rule:** no blank line in a conflict block, and none between two trait `use` statements (`BlankLine` and
  `BlankLineBetweenUses`), so the traits read as one list.
- **Fixable:** yes, unless a comment is in the way. `UseAfterBrace` is only fixable for a blank line, `MultipleTraits`
  only without a conflict block, and `NotGrouped` never.

Checks a class's trait `use` statements: where they go, one trait in each, the blank lines around them, and the conflict
block, the `{ ... }` after `use`.

**Where they go.** The first trait `use` goes straight after the class's `{`, and the others straight after it. A
comment may come before one. See [A Comment Before the First `use`](JudgementCalls.md#a-comment-before-the-first-use).

**The conflict block.** The `{` goes on the `use` line, and each statement on a line of its own between the braces, as
section 4.2's example shows. There's one space each side of `as` and `insteadof`, and one after a visibility or `final`,
as in `sayBye as private myBye;`.

**After the last `use`.** Section 4.2 says the last trait `use` MUST have a blank line after it when more follows, and
otherwise the class's `}` goes on the next line. A comment at the end of the `use` line belongs to it, so
`use A; // Why.` followed by the `}` passes.

A blank line in the conflict block, and one between two trait `use` statements, are reported too, with their own codes.
Section 2.3 allows blank lines where nothing forbids them, and section 4.2 only shows a conflict block with none, and
only requires a blank line after the last `use`. With no blank line between the `use` statements, there's exactly one
after the last, as `Jumbo.WhiteSpace.EmptyLines` allows no more than one. See [Blank Lines Around `use`](JudgementCalls.md#blank-lines-around-use).

It replaces `PSR12.Traits.UseDeclaration` and `SlevomatCodingStandard.Classes.TraitUseDeclaration`, which take a
closure's `use` in a property hook for a trait's.

**Good:**

```php
class Talker
{
    use Greeter;
    use Speaker {
        Speaker::hello insteadof Greeter;
        sayHi as protected;
        sayBye as private myBye;
    }

    public int $volume = 0;
}
```

**Bad:**

```php
class Talker
{
    use Greeter, Waver;
    use Speaker
    { Speaker::hello  insteadof Greeter;
        sayBye as private  myBye; }
    public int $volume = 0;

    use Nodder;
}
```

**Codes:**

- `UseAfterBrace`: the first trait `use` after other members, or after a comment and a blank line.
- `NotGrouped`: a trait `use` after other members, apart from the first.
- `MultipleTraits`: several traits in one `use` statement.
- `SpaceBeforeOpenBrace`: the conflict block's `{` not on the `use` line, after one space.
- `SpaceBeforeAs` and `SpaceAfterAs`, `SpaceBeforeInsteadof` and `SpaceAfterInsteadof`: not one space each side of `as`
  or `insteadof`.
- `SpaceAfterModifier`: not one space after a visibility or `final` in an `as` clause.
- `StatementOnOpenBraceLine`: a statement on the conflict block's `{` line.
- `CloseBraceNotOnOwnLine`: the conflict block's `}` on a statement's line.
- `NoBlankLineAfterUse`: no blank line after the last trait `use`, when more follows.
- `BlankLine`: a blank line in a conflict block.
- `BlankLineBetweenUses`: a blank line between two trait `use` statements.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Classes.TraitUseOrder

- **From:** Jumbo, new. It replaces `SlevomatCodingStandard.Classes.TraitUseOrder`.
- **Extra rule:** a reader finds the traits in the same order everywhere, and a diff shows only real changes. PER Coding
  Style 3.1 has no rule for it.
- **Fixable:** yes, unless a comment is among the names of one statement

Requires a class's trait `use` statements in alphabetical order, and the names in each statement.

The fix moves each statement with its comments: those on the lines straight above it, and one at the end of its last
line. A comment with a blank line after it, or a `#region` marker, stays where it is.

Slevomat's sniff takes a closure's `use` in a property hook for a trait's, so `phpcbf` stops, or breaks the code. Its
fix also leaves a comment at the end of a statement's line on the wrong trait.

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

- `IncorrectOrder`: trait `use` statements, or the names in one, out of order.

**Settings:**

| Property        | Default | Description                                   |
| --------------- | ------- | --------------------------------------------- |
| `caseSensitive` | `false` | Put upper-case letters before lower-case ones |
