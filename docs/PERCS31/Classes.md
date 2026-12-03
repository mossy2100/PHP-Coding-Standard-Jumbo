# PERCS31: Classes

The sniffs that check classes, interfaces, traits, and enums, for
[Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) of PER Coding Style 3.1, and
for anonymous classes and enums, [Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) and
[Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations). Methods are in
[Functions and Methods](Functions.md), and constants' modifiers in [Constants](Constants.md).
[Jumbo](../Jumbo/Classes.md) adds more.

As in the spec, "class" here means a class, interface, trait, or enum.

Back to [PERCS31](Index.md).

---

## PSR1.Classes.ClassDeclaration

- **From:** PHP_CodeSniffer, PSR-1 standard
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which
  requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "each class is in a file by itself, and is in a namespace of at
  least one level"
- **Fixable:** no

Requires each class, interface, trait, and enum to be in a file of its own, and in a namespace.

**Good:**

```php
<?php

namespace App;

final class Session {}
```

**Bad:**

```php
<?php

final class Session {}

final class Cookie {}
```

**Codes:**

- `MultipleClasses`: a second class in the file.
- `MissingNamespace`: a class outside a namespace.

---

## PSR12.Classes.AnonClassDeclaration

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "If the list of
  interfaces wraps, the brace MUST be placed on the line immediately following the last interface"
- **Fixable:** yes

Checks the spacing around an anonymous class's `class`, `extends`, and `implements`, and where its `{` goes after a
wrapped list of interfaces. PERCS31 excludes its codes for commas and the argument list, which
`Universal.WhiteSpace.CommaSpacing` and `PERCS31.Functions.FunctionCallLayout` check.

**Good:**

```php
$counter = new class ($start) extends Base {
    public int $count = 0;
};

$logger = new class implements
    LoggerInterface,
    Countable
{
    // ...
};
```

**Bad:**

```php
$counter = new class ($start)  extends  Base {
    public int $count = 0;
};

$logger = new class implements
    LoggerInterface,
    Countable {
    // ...
};
```

**Codes:**

- `SpaceAfterKeyword`: not one space after `class`, before the arguments or `extends`.
- `SpaceBeforeExtends` and `SpaceBeforeImplements`: not one space before `extends` or `implements`.
- `SpaceBeforeName`: not one space before the name after `extends` or `implements`.
- `OpenBraceSameLine`: the `{` on the last interface's line, when the list wraps.

---

## PSR12.Classes.ClassInstantiation

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods):
  "When instantiating a new class, parentheses MUST always be present even when there are no arguments passed to the
  constructor"
- **Fixable:** yes

Requires `()` after the class name in `new`. `new (expression)` is checked by
[`PERCS31.Classes.ClassInstantiationParentheses`](#percs31classesclassinstantiationparentheses), as this sniff takes
the expression's parentheses for the argument list.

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

## PSR12.Traits.UseDeclaration

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [4.2 Using Traits](https://www.php-fig.org/per/coding-style/#42-using-traits): "The `use` keyword used
  inside the classes to implement traits MUST be declared on the next line after the opening brace", and `insteadof`
  and `as` "MUST be used as follows taking note of indentation, spacing, and new lines"
- **Fixable:** yes, mostly

Checks a class's trait `use` statements: where they go, and the spacing in them. Several traits in one statement are
reported by [`SlevomatCodingStandard.Classes.TraitUseDeclaration`](#slevomatcodingstandardclassestraitusedeclaration),
the conflict block's lines and the blank line after the last `use` by
[`PERCS31.Classes.TraitUseLayout`](#percs31classestraituselayout), and the space after `use` by
[`PERCS31.WhiteSpace.LanguageConstructSpacing`](WhiteSpace.md#percs31whitespacelanguageconstructspacing).

**Good:**

```php
class Talker
{
    use Greeter;
    use Speaker {
        Speaker::hello insteadof Greeter;
        sayBye as myBye;
    }

    public int $volume = 0;
}
```

**Bad:**

```php
class Talker
{
    public int $volume = 0;

    use  Greeter;
    use Speaker
    {
        Speaker::hello  insteadof Greeter;
        sayBye  as  myBye;
    }
}
```

**Codes:**

- `UseAfterBrace`: the first `use` not on the line after the class's `{`, apart from comments.
- `NotGrouped`: a `use` after other members, apart from the first group.
- `SpacingBeforeImport`: code before a `use` on its line.
- `SpaceBeforeAs` and `SpaceAfterAs`, `SpaceBeforeInsteadof` and `SpaceAfterInsteadof`: not one space each side of
  `as` or `insteadof`.
- `SpaceBeforeComma` and `SpaceAfterComma`: the spacing around a comma, as in `insteadof A, B`.
- `OpenBraceNewLine` and `SpaceBeforeOpeningBrace`: the `{` of a conflict block not on the `use` line, after one space.
- `SpaceBeforeSemicolon`: a space before a `;` in a conflict block.

---

## Universal.Classes.DisallowAnonClassParentheses

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "If the anonymous
  class has no arguments, the `()` after `class` MUST be omitted"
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

## SlevomatCodingStandard.Classes.BackedEnumTypeSpacing

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations): "there MUST NOT be a space
  between the enum name and colon"
- **Fixable:** yes

Disallows a space before a backed enum's `:`. The one space after it is checked by
[`PERCS31.Classes.ClassDeclaration`](#percs31classesclassdeclaration), so PERCS31 excludes this sniff's own code for
it.

**Good:**

```php
enum Suit: string
{
    case Hearts = 'H';
}
```

**Bad:**

```php
enum Suit : string
{
    case Hearts = 'H';
}
```

**Codes:**

- `IncorrectSpacesBeforeColon`: a space before the `:`.

**Settings:**

| Property                 | Default | Description                     |
| ------------------------ | ------- | ------------------------------- |
| `spacesCountBeforeColon` | `0`     | The number of spaces before `:` |

---

## SlevomatCodingStandard.Classes.ClassKeywordOrder

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): the inheritance
  modifier, `abstract` or `final`, comes before the mutation modifier, `readonly`
- **Fixable:** yes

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

## SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "There MUST NOT be more than one property or constant declared per statement"
- **Fixable:** yes

Disallows several properties in one statement. The same for constants is checked by
[`PERCS31.Classes.ConstantDeclaration`](#percs31classesconstantdeclaration).

**Good:**

```php
public int $width = 0;
public int $height = 0;
```

**Bad:**

```php
public int $width = 0, $height = 0;
```

**Codes:**

- `DisallowedMultiPropertyDefinition`: several properties in one statement.

---

## SlevomatCodingStandard.Classes.PropertyDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "When present,
  they MUST be in the following order", and [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "There MUST be a space between type declaration and property name"
- **Fixable:** yes

Requires a property's modifiers in the order section 4.6 gives: `abstract` or `final`, then the visibility, the
set-visibility, `static`, and `readonly`, and one space between its type and its name. A promoted constructor parameter
is checked too, so the space after its type is also reported by
[`Squiz.Functions.FunctionDeclarationArgumentSpacing`](Functions.md#squizfunctionsfunctiondeclarationargumentspacing),
with the same fix. PERCS31 excludes its codes for the space after a modifier, as
[`Squiz.WhiteSpace.ScopeKeywordSpacing`](WhiteSpace.md#squizwhitespacescopekeywordspacing) checks it after any modifier,
and for the space after a nullable type's `?`, as
[`PERCS31.Functions.NullableTypeDeclaration`](Functions.md#percs31functionsnullabletypedeclaration) does.

**Good:**

```php
public static int $total = 0;
final protected private(set) string $name;
```

**Bad:**

```php
static public int  $total = 0;
protected final private(set) string$name;
```

**Codes:**

- `IncorrectOrderOfModifiers`: a property's modifiers out of order.
- `NoSpaceBetweenTypeHintAndProperty` and `MultipleSpacesBetweenTypeHintAndProperty`: not one space between a
  property's type and its name.

**Settings:**

| Property         | Default | PERCS31 | Description                                     |
| ---------------- | ------- | ------- | ----------------------------------------------- |
| `checkPromoted`  | `false` | `true`  | Check a promoted constructor parameter too      |
| `modifiersOrder` | `[]`    |         | A different order, as a list of modifier groups |

---

## SlevomatCodingStandard.Classes.TraitUseDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.2 Using Traits](https://www.php-fig.org/per/coding-style/#42-using-traits): "each inclusion MUST have
  its own `use` import statement"
- **Fixable:** yes, unless the statement has a `{ }` block

Disallows several traits in one `use` statement. It replaces `PSR12.Traits.UseDeclaration`'s `MultipleImport`, which
misses a statement with a `{ }` block, as in `use A, B {`.

**Good:**

```php
class Talker
{
    use Greeter;
    use Waver;
}
```

**Bad:**

```php
class Talker
{
    use Greeter, Waver;
}
```

**Codes:**

- `MultipleTraitsPerDeclaration`: several traits in one `use` statement.

---

## PERCS31.Classes.AnonClassLayout

- **From:** PERCS31, a subclass of `Generic.Classes.OpeningBraceSameLine`, from PHP_CodeSniffer
- **PER-CS:** [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "Anonymous
  Classes MUST follow the same guidelines and principles as closures"
- **Fixable:** yes

Checks the spacing of an anonymous class's declaration: one space before its `{` when it's on the declaration's line,
nothing after the `{` on its line, and one space between its arguments and `extends` or `implements`.

The Generic sniff makes the first two checks, but only for a class, interface, trait, or enum, with no setting to add
an anonymous class. So the subclass registers one instead. Section 8's examples show the space before the `{`, and
the body on the next line, as for a closure. The parent also requires the `{` on the declaration's line, which section
8 doesn't, so PERCS31 excludes that code.

Section 8's example also writes `new class ($a) extends \Foo`. `PSR12.Classes.AnonClassDeclaration` reports more than
one space after the arguments, but not none, so this sniff reports that. See
[After the Arguments](JudgementCalls.md#after-the-arguments).

**Good:**

```php
$counter = new class ($start) extends Base {
    public int $count = 0;
};
```

**Bad:**

```php
$counter = new class extends Base{
    public int $count = 0;
};

$counter = new class { public int $count = 0;
};

$counter = new class ($start)extends Base {
    public int $count = 0;
};
```

**Codes:**

- `SpaceBeforeBrace`: not one space before the `{`.
- `ContentAfterBrace`: code or a comment after the `{` on its line.
- `SpaceAfterArguments`: no space between the arguments and `extends` or `implements`.

---

## PERCS31.Classes.ClassDeclaration

- **From:** PERCS31, a subclass of `PSR2.Classes.ClassDeclaration`, from PHP_CodeSniffer
- **PER-CS:** [4.1 Extends and Implements](https://www.php-fig.org/per/coding-style/#41-extends-and-implements): "The
  `extends` and `implements` keywords MUST be declared on the same line as the class name", "The opening brace for the
  class MUST go on its own line", and a split list of interfaces has "only one interface per line"
- **Fixable:** yes

Checks a class's declaration and braces: the spacing in its header, a split list of interfaces, and the lines its
braces go on. It replaces `PSR2.Classes.ClassDeclaration`, and changes three things:

- **An empty body written as `{}`** on the declaration's line is allowed, as
  [section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) recommends it. The checks on
  `extends` and `implements` still run. [`PERCS31.Formatting.EmptyBody`](Formatting.md#percs31formattingemptybody)
  checks the `{}`.
- **A blank line between two interfaces** in a split list is allowed, as section 2.3 allows blank lines "except where
  explicitly forbidden". The parent's `InterfaceSameLine` reported it, with the same message as for two interfaces on a
  line. So PERCS31 excludes that code, and this sniff reports `InterfaceNotOnOwnLine` instead.
- **A blank line after the `{`** is reported, as section 4.1 forbids it. That replaces
  `PSR12.Classes.OpeningBraceSpace`, which also reported an anonymous class, whose closure rules allow one. See
  [Blank Lines in an Anonymous Class's Body](JudgementCalls.md#blank-lines-in-an-anonymous-classs-body).

The space before `class`, after a modifier, is left to `Squiz.WhiteSpace.ScopeKeywordSpacing`, which checks the space
after every modifier, so PERCS31 excludes the parent's codes for it.

**Good:**

```php
final class Session extends Base implements
    Countable,
    Stringable
{
    public int $count = 0;
}

final class Missing extends Exception {}
```

**Bad:**

```php
final class  Session  extends  Base implements Countable,
    Stringable {

    public int $count = 0;

}

final class Missing
    extends Exception
{
}
```

**Codes:**

- `SpaceAfterKeyword`, `SpaceAfterName`, `SpaceBeforeExtends`, `SpaceBeforeImplements`, `SpaceBeforeName`, and
  `NoSpaceBeforeName`: not one space between the parts of the header.
- `SpaceBeforeComma`: a space before a comma in the list of interfaces.
- `ExtendsLine` and `ImplementsLine`: `extends` or `implements` not on the class name's line.
- `FirstInterfaceSameLine` and `FirstExtendsInterfaceSameLine`: the first interface of a split list on the
  `implements` or `extends` line.
- `InterfaceNotOnOwnLine`: an interface on the same line as the one before, in a split list.
- `InterfaceWrongIndent`: an interface in a split list not indented once.
- `OpenBraceNewLine`, `OpenBraceWrongLine`, `OpenBraceNotAlone`, and `SpaceBeforeBrace`: the `{` not on a line of its
  own, straight after the header.
- `BlankLineAfterOpenBrace`: a blank line after the `{`.
- `CloseBraceAfterBody` and `CloseBraceSameLine`: the `}` not on its own line, straight after the body.

---

## PERCS31.Classes.ClassInstantiationParentheses

- **From:** PERCS31, new
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods):
  "When accessing a class member immediately after instantiating a new class, the instantiation SHOULD NOT be wrapped
  in parentheses", and "parentheses MUST always be present"
- **Fixable:** yes, unless a comment is in the way

Checks two things about a class instantiation's parentheses.

**No parentheses around one that's used straight away,** with `->`, `?->`, or `::`, as in `(new Foo())->bar()`. PHP
8.4 allows `new Foo()->bar()`. As it's a SHOULD, it's a warning. Only parentheses that group an expression, and hold
exactly one `new` expression, are reported, so `make(new Foo())->bar()` and `($cached ?: new Foo())->bar()` pass.

- **A keyword before the parentheses** doesn't make them a call's, so `echo (new Foo())->bar()` and
  `include (new Foo())->path()` are reported, as `echo`, `include`, and `require` aren't functions.
- **`new` with no argument list,** as in `(new Foo)->bar()`, is left until `PSR12.Classes.ClassInstantiation` has
  added the `()`, as PHP needs them.
- **`clone(new Foo())->bar`** is a clone of `bar`, so its parentheses group `new Foo()` too. They're
  [`PERCS31.PHP.RequireCloneParentheses`](PHP.md#percs31phprequirecloneparentheses)'s, whose fix keeps a pair for
  `clone`, giving `clone(new Foo()->bar)`.

`SlevomatCodingStandard.PHP.UselessParentheses` has a similar check, but it misses `::`, and its fix removes the
parentheses from `(new Foo() ?: new Bar())->baz()`, which changes what it does.

**An argument list after `new (expression)`,** as in `new (className())()`. `PSR12.Classes.ClassInstantiation` takes
the expression's parentheses for the argument list, so it misses this. Slevomat's `NewWithParentheses` catches it, but
its fix turns `new Foo instanceof Bar` into `new Foo instanceof Bar()`, which PHP rejects. This check only looks at a
`new` followed by `(`, so the PSR-12 sniff still checks every other form.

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

## PERCS31.Classes.ConstantDeclaration

- **From:** PERCS31, new. It calls `SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition` for one check.
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "There MUST NOT be more than one property or constant declared per statement", and
  [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "All keywords MUST be on a
  single line, and MUST be separated by a single space"
- **Fixable:** yes, unless a comment is in the way

Requires one constant per class constant statement, a single space after `const` and between a constant's type and its
name, and a single space after an enum case's `case`. A line break counts as more than a single space.

Neither 4.3 nor 4.6 names a constant's type, but a constant is declared like a property, so the same spacing applies.
Section 9's example writes `case Hearts = 'H';`, so the same goes for `case`. See
[Spacing in a Constant Declaration](JudgementCalls.md#spacing-in-a-constant-declaration) and
[The Space After `case`](JudgementCalls.md#the-space-after-case).

No inherited sniff checks a constant's spacing alone. Slevomat's `DisallowMultiConstantDefinition` checks one constant
per statement, but has no setting to skip a global `const`, which section 4 doesn't cover. So this sniff calls it for a
class's constants only, and keeps its fix, which splits the statement and keeps the modifiers and type.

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
| `checkGlobalConstants` | `false` | Check a global `const` too, for one constant and one space after `const` |

---

## PERCS31.Classes.MemberVisibility

- **From:** PERCS31, new
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "Visibility MUST be declared on all properties", "on all constants", and "The `var` keyword MUST NOT be used",
  [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "Visibility MUST be
  declared on all methods", and [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations):
  "Non-public methods and constants MUST use `private` instead of `protected`"
- **Fixable:** yes, apart from a property with no modifier at all, which PHP rejects anyway

Checks a member's visibility: one on every method, property, and constant, no `var`, and `private`, not `protected`,
in an enum. A member of a class, interface, trait, enum, or anonymous class is checked. An enum case and a global
constant can't have a visibility.

A set-visibility alone, as in `private(set) int $a`, counts, as section 4.3 lets the public get-visibility be left out.

The fix adds `public`, which is PHP's default, after `final` or `abstract`, as section 4.6 orders them. `var` becomes
`public`. In an enum, `protected` becomes `private`, which changes nothing, as nothing can extend an enum, and `final`
is removed, as PHP rejects a final private constant.

It replaces four inherited checks, none of which can be fixed: `Squiz.Scope.MethodScope`,
`PSR12.Properties.ConstantVisibility`, which was only a warning, and `PSR2.Classes.PropertyDeclaration`'s `ScopeMissing`
and `VarUsed`, which missed a promoted constructor parameter. `SlevomatCodingStandard.Classes.ClassConstantVisibility`
reports a constant the same way, with the same fix, but the check is kept here so one sniff covers every member's
visibility.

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
```

**Codes:**

- `MethodMissing`: a method with no visibility.
- `PropertyMissing`: a property, or promoted constructor parameter, with no visibility.
- `ConstantMissing`: a constant with no visibility.
- `VarUsed`: a property declared with `var`.
- `EnumProtected`: a `protected` method or constant in an enum.

---

## PERCS31.Classes.PropertyDeclaration

- **From:** PERCS31, new. It replaces `PSR2.Classes.PropertyDeclaration`.
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "Property or constant names MUST NOT be prefixed with a single underscore"
- **Fixable:** no, as renaming a property breaks the code that uses it.

Disallows a leading underscore on a property's name. Every property in a statement that declares several is checked.

The PSR-2 sniff read variables in a property hook's body, such as `$value` and `$this`, as property declarations, and
reported them. It also read a hook list as a second property, and only warned about a leading underscore, which is a
MUST. This sniff skips hook bodies, reports an error, and checks a promoted constructor parameter too.

Section 4.3 says "a single underscore", so a double one, as in `$__a`, passes, as it does on a method. The PSR-2
sniff's other checks are made elsewhere: visibility and `var` by
[`MemberVisibility`](#percs31classesmembervisibility), and modifier order, the space after the type, and several
properties in a statement by Slevomat sniffs.

**Good:**

```php
class User
{
    private string $secret = '';

    public function __construct(private int $id) {}
}
```

**Bad:**

```php
class User
{
    private string $_secret = '';

    public function __construct(private int $_id) {}
}
```

**Codes:**

- `LeadingUnderscore`: a property name that starts with a single `_`.

---

## PERCS31.Classes.PropertyHooks

- **From:** PERCS31, new
- **PER-CS:** [4.9 Property Hooks](https://www.php-fig.org/per/coding-style/#49-property-hooks) and
  [4.10 Interface and Abstract Properties](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties)
- **Fixable:** yes, except `TooComplex`, or with a comment in the way

Checks a property's hooks: the layout of the hook list, its braces and a short hook's `=>`, `get` before `set`, and
which hooks a promoted constructor parameter may have. No inherited sniff knows about property hooks. Indentation is
checked by [`PERCS31.WhiteSpace.ScopeIndent`](WhiteSpace.md#percs31whitespacescopeindent).

### The Hook List

- The `{` is on the property's line, after a single space.
- In the long form, the `}` is on its own line.
- In a list over several lines, each hook starts on its own line, and there's at most one blank line between hooks,
  as section 4.9 allows one "to aid readability".
- A list with no bodies, as on an interface or abstract property, is written on one line, as `{ get; set; }`, as
  section 4.10 says.
- `get` comes before `set`. Section 4.10 requires it for an abstract or interface property, and every example in 4.9
  has `get` first, so every hook list is checked.

### A Hook With a Body

- Exactly one space before the hook's own `{`, as in `get {`, and the body on the line after it. The `}` is first on
  its line.
- A `set` hook's parameter list is spaced like a method's: no space after `set`, and none just inside the
  parentheses.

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
- `HookBodyNotOnNewLine` and `HookCloserNotOnOwnLine`: a hook's body not on the line after its `{`, or its `}` not
  first on its line.
- `SpaceBeforeHookParameters` and `SpaceInsideHookParameters`: a space after `set`, or inside its parentheses.
- `ArrowSpacing`: not a single space each side of a short hook's `=>`.
- `BodyNotOnSameLine`: a short hook's body not on the line with its `=>`.
- `InlineSpacing`: not a single space inside the braces of an inline short hook.
- `SpaceBeforeSemicolon`: a space before a bodiless hook's `;`.
- `TooComplex`: hooks on a promoted constructor parameter that aren't a single short hook on one line.

---

## PERCS31.Classes.TraitUseLayout

- **From:** PERCS31, new
- **PER-CS:** [4.2 Using Traits](https://www.php-fig.org/per/coding-style/#42-using-traits): "it MUST have a blank line
  after the `use` import statement", and `insteadof` and `as` "MUST be used as follows taking note of indentation,
  spacing, and new lines"
- **Fixable:** yes, unless a comment is in the way

Checks a trait's conflict block, the `{ ... }` after `use`, and the blank line after a class's last trait `use`.

**The conflict block.** Each statement goes on a line of its own between the braces, as section 4.2's example shows. A
visibility or `final` after `as` is followed by a single space, as in `sayBye as private myBye;`.
`PSR12.Traits.UseDeclaration` checks the space each side of `as`, but not after the modifier.
`Squiz.WhiteSpace.ScopeKeywordSpacing` checks the space after a visibility everywhere else, but skips one after `as`,
with no setting to change that.

**After the last `use`.** Section 4.2 says the last trait `use` MUST have a blank line after it when more follows,
and otherwise the class's `}` goes on the next line. A comment at the end of the `use` line belongs to it, so
`use A; // Why.` followed by the `}` passes. This replaces `PSR12.Traits.UseDeclaration`'s `NoBlankLineAfterUse`,
which took that comment for something after the `use`, and asked for a blank line that
[`ClassDeclaration`](#percs31classesclassdeclaration) then removed, until `phpcbf` gave up.

A blank line in the conflict block, and between two trait `use` statements, each have their own code. PERCS31 excludes
both, as section 2.3 allows blank lines where nothing forbids them. [Jumbo](../Jumbo/Index.md#percs31) turns them on.

**Good:**

```php
class Talker
{
    use Greeter {
        sayHello as protected;
        sayBye as private myBye;
    }

    public int $volume = 0;
}
```

**Bad:**

```php
class Talker
{
    use Greeter { sayHello as protected;
        sayBye as private  myBye; }
    public int $volume = 0;
}
```

**Codes:**

- `SpaceAfterModifier`: not one space after a visibility or `final` in an `as` clause.
- `StatementOnOpenBraceLine`: a statement on the conflict block's `{` line.
- `CloseBraceNotOnOwnLine`: the conflict block's `}` on a statement's line.
- `NoBlankLineAfterUse`: no blank line after the last trait `use`, when more follows.
- `BlankLine`: a blank line in a conflict block. Excluded in PERCS31.
- `BlankLineBetweenUses`: a blank line between two trait `use` statements. Excluded in PERCS31.
