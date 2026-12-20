# Naming Conventions

The sniffs for names: the case of class, constant, enum case, function, method, property, and variable names, acronyms
in any name, and the characters a name may use. PER Coding Style has no rule for the case of a variable, function, or
property name, or for the characters in any name, so those checks are extra rules.

PascalCase, on this page, is as the [Judgement Calls](JudgementCalls.md#pascalcase-psr-1) define it: a capital first letter, only letters and digits, and at
least one lower-case letter. So a name with no lower-case letter, such as `HTTP`, is UPPER_CASE, not PascalCase.

Back to [Jumbo](Index.md).

---

## Jumbo.NamingConventions.AcronymCasing

- **From:** Jumbo, new
- **PER-CS:** [2.7 Naming](https://www.php-fig.org/per/coding-style/#27-naming), quoting the php-src coding standards: "Abbreviations, acronyms, and initialisms SHOULD be
  treated like regular words, thus they SHOULD be written with an uppercase first character, followed by lowercase
  characters."
- **Fixable:** no, as references to the name elsewhere wouldn't change

A warning for an acronym in capitals in a name: a class, interface, trait, enum, enum case, enum constant, namespace,
function, method, property, parameter, variable, import alias, or trait alias. See [Acronyms](JudgementCalls.md#acronyms) for why
only this part of section 2.7 is checked.

### Finding the Words

The sniff splits a name into words, working back from its last character:

- Underscores separate parts, and each part is split on its own.
- Digits belong to the word before them. At the start of a part, they belong to the word after.
- If the last letter is lower-case, the word goes back to the first capital, which is included, or to a digit, which
  isn't.
- If it's upper-case, the word goes back to the first character that's neither a capital nor a digit.

So `HTTP2Supported` is `HTTP2` and `Supported`, `B2B` is one word, and `utf8Encode` is `utf8` and `Encode`.

An acronym is a word with no lower-case letter and at least two capitals. So `HTTPClient`, `HTTP2Client`, `parseURL`,
`getID`, `getURLs`, `IHeartAI`, `isB2B`, and `parseW3CDate` are all reported.

### What Isn't Reported

- **A single capital,** with or without digits, which is an initial, not an acronym, as in `ClassA`, `EDayOfWeek`,
  `getX`, `getTType`, `sizeA1`, or `useV8Engine`. So `getIDs` passes, as it's `get`, `I`, and `Ds`.
- **A constant, or the alias of one,** as
  [`Jumbo.NamingConventions.ValidConstantName`](#jumbonamingconventionsvalidconstantname) requires UPPER_CASE, so
  `const maxID` is reported once, for its case.
- **An enum's constant with no lower-case letter,** such as `HTTP_OK` or `ID`. An enum's constant can be in PascalCase,
  so `HTTPStatus` is reported. Every other name in capitals is reported too, such as `$ID`, `ID()`, and `class HTTP`.
- **PHP's reserved variables,** such as `$_SERVER`.
- **A property where it's used,** such as `$this->userID` or `self::$userID`, as it may belong to a class you don't
  control. It's reported where it's declared.
- **A class where it's used,** such as `new HTTPClient()`, for the same reason.

A name you can't change, such as a method overriding a parent's, is reported too. A variable is reported at each use.

**Good:**

```php
class HttpClient
{
    private int $userId = 0;

    public function getId(): int {}
}
```

**Bad:**

```php
class HTTPClient
{
    private int $userID = 0;

    public function getID(): int {}
}
```

**Codes:**

- `AcronymNotLikeWord`: a warning for an acronym in capitals.

**Settings:**

| Property        | Default | Description                               |
| --------------- | ------- | ----------------------------------------- |
| `excludedNames` | `''`    | Whole names to allow, separated by commas |

> [!TIP]
> `excludedNames` suits a name used in many files, such as a namespace. Matching is case-sensitive, and a variable's `$`
> is optional. Each part of a namespace counts as a name of its own, so `PHPUnit` allows `PHPUnit\Framework`, but not
> `PHPUnit\HTTP`.
>
> ```xml
> <rule ref="Jumbo.NamingConventions.AcronymCasing">
>     <properties>
>         <property name="excludedNames" value="PHPUnit,legacyID"/>
>     </properties>
> </rule>
> ```
>
> For a name declared once, a `// phpcs:ignore` comment on its line does the same job.

---

## Jumbo.NamingConventions.ValidClassName

- **From:** Jumbo, replacing `Squiz.Classes.ValidClassName`, from PHP_CodeSniffer
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard): "The term "StudlyCaps" in PSR-1 MUST be interpreted as PascalCase where the
  first letter of each word is capitalized including the very first letter."
- **Extra rule:** an import's alias in PascalCase or all capitals (`checkImportAlias` set to `true`), as it's used like
  a class name or a namespace. PER Coding Style 3.1 has no rule for it.
- **Fixable:** no, as renaming a class would break references to it in other files

Requires class, interface, trait, and enum names in PascalCase. PSR-1 says class names MUST be in `StudlyCaps`, and
[section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says "class" covers classes, interfaces, traits, and enums. The Squiz sniff allows a name with no lower-case
letter, and this one reports it.

- **Passes:** `Client`, `HttpClient`, `HTTPClient`, `Http2`, `ClassA`, `Vector3D`, `X509Certificate`, and `IAnimal`.
- **Fails:** `FOO`, `HTTP`, `A`, `C2`, `B2B`, `HTTP2`, `client`, and `Foo_Bar`.

An acronym, as in `HTTPClient`, passes here, and gets a warning from [`Jumbo.NamingConventions.AcronymCasing`](#jumbonamingconventionsacronymcasing).

With `checkImportAlias` on, an import's alias, as in `use Foo\Bar as Baz;`, must be in PascalCase or all capitals. All
capitals is allowed as an alias may be for a namespace, as in Doctrine's `use Doctrine\ORM\Mapping as ORM;`. It gets the
acronym warning too. An alias with an underscore, such as `FOO_ORM`, is reported.

**Good:**

```php
class HttpClient {}

interface JsonParser {}
```

**Bad:**

```php
class http_client {}

interface JSON {}
```

**Codes:**

- `NotPascalCase`: a name not in PascalCase.
- `ImportAliasNotPascalCase`: an import's alias in neither PascalCase nor all capitals, with `checkImportAlias` on.

**Settings:**

| Property           | Default                   | Description                                                    |
| ------------------ | ------------------------- | -------------------------------------------------------------- |
| `checkImportAlias` | `false` (`true` in Jumbo) | Check an import's alias too, including in a compound namespace |

---

## Jumbo.NamingConventions.ValidConstantName

- **From:** Jumbo, replacing `Generic.NamingConventions.UpperCaseConstantName`, from PHP_CodeSniffer
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "Class constants MUST be declared in all upper case with
  underscore separators", and [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "Property or constant names MUST NOT be prefixed with a
  single underscore to indicate protected or private visibility." [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations) says constants in an enum MAY use
  either PascalCase or UPPER_CASE, and recommends PascalCase.
- **Extra rule:** a global constant, and an alias of a constant, in UPPER_CASE with no stray underscores
  (`checkGlobalConstants` set to `true`); a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** no, as renaming a constant is a refactor, not a fix

Checks constant names: class constants in UPPER_CASE, except in an enum, where PascalCase is also allowed. No constant
name may have a leading, trailing, or doubled underscore.

### The Case

PSR-1, which PER Coding Style builds on, requires class constants in UPPER_CASE, and the Generic sniff applies that to
every constant. For an enum constant:

- PascalCase passes.
- UPPER_CASE gets a warning, as PER recommends PascalCase. A name with no lower-case letter, such as `OK` or `A`, is
  UPPER_CASE. Jumbo gives the warning a severity of 4, so it's hidden by default, as Jumbo prefers UPPER_CASE for
  every constant. Run `phpcs --warning-severity=4` to see it.
- Anything else, such as camelCase or `Default_Colour`, gets an error.

Other class, interface, and trait constants are left to the parent.

### The Underscores

PSR-1's "underscore separators" means an underscore only between two words, so one that separates nothing is reported,
in a name of any case. See [UPPER_SNAKE_CASE](JudgementCalls.md#upper_snake_case-psr-1).

- **At the start:** `_HIDDEN` and `__HIDDEN` get `LeadingUnderscore`. That also covers section 4.3's rule.
- **Between words:** `TWO__WORDS` gets `DoubleUnderscore`, once however many there are.
- **At the end:** `TRAILING_` and `TRAILING__` get `TrailingUnderscore`.

So `_A__B_` gets all three, and `max__size` gets `ClassConstantNotUpperCase` and `DoubleUnderscore`. A name that's only
wrong in its underscores gets no case error, so `__HIDDEN`, `_2A`, and `_` only get `LeadingUnderscore`. Only ASCII
letters count as capitals, so `IS_CAFé` gets the case error.

### Global Constants

A global constant isn't checked by default, as neither PSR-1 nor PER has a rule for it, and the underscore rule is about
showing visibility, which only a class constant has. See [Global Constants](JudgementCalls.md#global-constants-psr-1).

Jumbo checks one anyway, with `checkGlobalConstants` on: a constant from `const` or `define()`, and an alias of a
constant, as in `use const Foo\BAR as BAZ;`, must be in UPPER_CASE, as `GlobalConstantNotUpperCase`, and gets the
underscore checks. A `define()` name with a namespace, as in `define('App\\MAX_SIZE', 1)`, defines the constant in that
namespace, so only the part after the last `\` is checked.

**Good:**

```php
const MAX_RETRIES = 3;

enum Suit: string
{
    case Hearts = 'h';

    public const string DefaultColour = 'red';
}
```

**Bad:**

```php
class Retry
{
    public const int maxRetries = 3;
    public const int _LIMIT = 10;
    public const int TWO__WORDS = 2;
}

enum Suit: string
{
    case Hearts = 'h';

    public const string defaultColour = 'red';
}
```

**Codes:**

- `ClassConstantNotUpperCase`: a class, interface, or trait constant not in UPPER_CASE.
- `EnumConstantNotPascalCase`: a warning for an enum constant in UPPER_CASE, with a severity of 4 in Jumbo.
- `EnumConstantInvalidCase`: an enum constant in neither PascalCase nor UPPER_CASE.
- `LeadingUnderscore`: a constant name that starts with one or more underscores.
- `DoubleUnderscore`: a constant name with two or more underscores in a row between words.
- `TrailingUnderscore`: a constant name that ends with one or more underscores.
- `GlobalConstantNotUpperCase`: a global constant not in UPPER_CASE, with `checkGlobalConstants` on.

**Settings:**

| Property               | Default                   | Description                                              |
| ---------------------- | ------------------------- | -------------------------------------------------------- |
| `checkGlobalConstants` | `false` (`true` in Jumbo) | Check a global constant, and an alias of a constant, too |

---

## Jumbo.NamingConventions.ValidEnumCaseName

- **From:** Jumbo, new
- **PER-CS:** [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations): "Enum case declarations MUST use PascalCase capitalization."
- **Fixable:** no, as renaming a case would break references to it in other files

Requires enum case names in PascalCase. It replaces `PhpCollective.Classes.EnumCaseCasing`, which skips a name with no
capitals, such as `hearts`, and allows a single capital, such as `A`.

- **Passes:** `Hearts`, `BigJoker`, `Http2`, `ClassA`, `Vector3D`, and `HTTPStatus`.
- **Fails:** `FOO`, `OK`, `A`, `C2`, `B2B`, `hearts`, `bigJoker`, and `Foo_Bar`.

**Good:**

```php
enum Suit
{
    case Hearts;
    case BigJoker;
}
```

**Bad:**

```php
enum Suit
{
    case hearts;
    case BIG_JOKER;
}
```

**Codes:**

- `NotPascalCase`: a case name not in PascalCase.

---

## Jumbo.NamingConventions.ValidFunctionName

- **From:** Jumbo, new
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "Method names MUST be declared in `camelCase`", and
  [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "Method names MUST NOT be prefixed with a single underscore"
- **Extra rule:** a function's name in camelCase too, and a function import's or trait method's alias
  (`checkGlobalFunctions`, `checkFunctionAlias`, and `checkTraitAlias` set to `true`); a personal preference, not
  required by PER Coding Style 3.1.
- **Fixable:** no, as renaming a method breaks the code that calls it

Requires method names in camelCase: a lower-case first letter, then only letters and digits. A name of one word, such as
`count`, is camelCase too. Having no underscores, it also covers section 4.4's rule, and a double or triple underscore.
See [camelCase (PSR-1)](JudgementCalls.md#camelcase-psr-1).

- **Passes:** `getName`, `count`, `x`, `get2fa`, and `getHTTP`, whose acronym gets a warning from [`AcronymCasing`](#jumbonamingconventionsacronymcasing).
- **Fails:** `get_name`, `GetName`, `getName_`, `HTTPGet`, `FOO`, `_get`, `__get2`, and `___get`.

A magic method, such as `__construct()`, and one of the `SoapClient` methods a subclass may override, such as
`__doRequest()`, is skipped, in any case. PER has no rule for a function's name, but Jumbo checks it, with
`checkGlobalFunctions` on. A function declared inside another function or a method counts as a function.

Nor has PER one for an alias. A function import's alias, as in `use function Foo\run as runNow;`, is checked with
`checkFunctionAlias` on, and a trait method's alias, as in `go as goNow;` or `go as protected goNow;`, with
`checkTraitAlias` on. A trait alias that's a magic method's name is skipped, and `go as protected;` gives no alias.

It replaces `PSR1.Methods.CamelCapsMethodName` and `PSR2.Methods.MethodDeclaration`'s `Underscore`. Both strip leading
underscores before checking camelCase, then check for exactly one or two, so `___get()` passed.

**Good:**

```php
class User
{
    public function __construct() {}

    public function getName(): string {}

    public function count(): int {}
}
```

**Bad:**

```php
class User
{
    public function get_name(): string {}

    public function GetName(): string {}

    private function _count(): int {}
}
```

**Codes:**

- `MethodNotCamelCase`: a method name not in camelCase.
- `FunctionNotCamelCase`: a function name not in camelCase, with `checkGlobalFunctions` on.
- `FunctionAliasNotCamelCase`: a function import's alias not in camelCase, with `checkFunctionAlias` on.
- `TraitAliasNotCamelCase`: a trait method's alias not in camelCase, with `checkTraitAlias` on.

**Settings:**

| Property               | Default                   | Description                         |
| ---------------------- | ------------------------- | ----------------------------------- |
| `checkMethods`         | `true`                    | Check method names                  |
| `checkGlobalFunctions` | `false` (`true` in Jumbo) | Check function names too            |
| `checkFunctionAlias`   | `false` (`true` in Jumbo) | Check a function import's alias too |
| `checkTraitAlias`      | `false` (`true` in Jumbo) | Check a trait method's alias too    |

---

## Jumbo.NamingConventions.ValidPropertyName

- **From:** Jumbo, new. It replaces `PSR2.Classes.PropertyDeclaration`.
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "Property or constant names MUST NOT be prefixed with a single underscore to
  indicate protected or private visibility. That is, an underscore prefix explicitly has no meaning."
- **Extra rule:** a property's name in camelCase where it's declared (`checkCamelCase` set to `true`); a personal
  preference, not required by PER Coding Style 3.1.
- **Fixable:** no, as renaming a property breaks the code that uses it.

Disallows a leading underscore, one or more, on a property's name, so `$__a` fails too. See [A Leading Underscore](JudgementCalls.md#a-leading-underscore). Every
property in a statement that declares several is checked, and a promoted constructor parameter.

The PSR-2 sniff read variables in a property hook's body, such as `$value` and `$this`, as property declarations, and
reported them. It also read a hook list as a second property, and only warned about a leading underscore, which is a
MUST. This sniff skips hook bodies, reports an error, and checks a promoted constructor parameter too. The PSR-2 sniff's
other checks are made elsewhere: visibility and `var` by [`MemberVisibility`](Classes.md#jumboclassesmembervisibility), and modifier order, the space after the
type, and several properties in a statement by Slevomat sniffs.

PER has no case rule for a property's name, but Jumbo checks camelCase, with `checkCamelCase` on. Leading underscores
are left out of that check, so `$_a` gets only `LeadingUnderscore`, and `$_snake_case` gets both. Only a declaration is
checked, as a property that's only used, such as a vendor's or a key decoded from JSON, can't be renamed here.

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

- `LeadingUnderscore`: a property name that starts with one or more underscores.
- `NotCamelCase`: a property name not in camelCase, apart from leading underscores, with `checkCamelCase` on.

**Settings:**

| Property         | Default                   | Description                       |
| ---------------- | ------------------------- | --------------------------------- |
| `checkCamelCase` | `false` (`true` in Jumbo) | Check that a name is in camelCase |

---

## Jumbo.NamingConventions.RequireAsciiNames

- **From:** Jumbo, new. It widens PHP-CS-Fixer's `no_homoglyph_names`.
- **Extra rule:** look-alike and invisible characters can make two different names look the same. PER Coding Style 3.1
  doesn't cover it.
- **Fixable:** no, as there's no safe transliteration, and renaming a name breaks the code that uses it

Requires every declared name to be in ASCII. PHP accepts any byte from `\x80` in a name, so any Unicode character,
including invisible ones and look-alike letters, such as a Cyrillic `а` for a Latin `a`. Two names can look the same and
be different. An accent can also be one character, or a letter and a combining mark.

It checks a namespace, class, interface, trait, enum, enum case, function, method, property, parameter, variable,
constant, `define()` name, import alias, trait method alias, and goto label, where it's declared. A name that's only
used, such as a vendor's function, isn't checked, as it can't be renamed here. A variable is reported once in its
scope, at its first use: its function, method, or closure, or the file. An arrow function shares its parent's scope.

A name that a case check also reports, such as `$prixCafé`, gets both.

**Good:**

```php
namespace Vendor\Cafe;

function prixCafe(int $total): int
{
    return $total;
}
```

**Bad:**

```php
namespace Vendor\Café;

function prixCafé(int $totalÉ): int
{
    return $totalÉ;
}
```

**Codes:**

- `NonAscii`: a declared name with a character outside ASCII, as in `Function name "prixCafé" must be in ASCII`.

---

## Jumbo.NamingConventions.ValidVariableName

- **From:** Jumbo, a fork of `Squiz.NamingConventions.ValidVariableName`, from PHP_CodeSniffer
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** partly: a local variable, where it's safe

Requires variables and parameters in camelCase, with no leading underscore. A camelCase name starts with a lower-case
letter, then has only letters and digits, so `$count` passes, and `$HTTPCode` doesn't. The Squiz sniff allows a name
that starts with an acronym, has no fix, and strips a leading underscore inside a class before checking, because its
convention prefixes private members with one. Its `PublicHasUnderscore` and `PrivateNoUnderscore` codes are gone, as
they were Squiz's own convention.

### Which Sniff Checks Each Name

Two sniffs check variable and property names between them. "Variable or parameter" covers function and method
parameters, local variables, closure and arrow function parameters, a property hook's parameter and local variables,
`foreach` variables, and global variables.

| Name                                                            | camelCase | Leading underscore |
| --------------------------------------------------------------- | --------- | ------------------ |
| Property: any visibility, static, or promoted, where declared   | Error     | Error              |
| Variable or parameter inside a class, enum, trait, or interface | Error     | Warning            |
| Variable or parameter anywhere else                             | Error     | Error              |
| Superglobal, such as `$_GET`                                    | Allowed   | Allowed            |

A property's name is [`Jumbo.NamingConventions.ValidPropertyName`](#jumbonamingconventionsvalidpropertyname)'s, with
`checkCamelCase` on, and the rest are this sniff's. A property that's only used, as in `$this->count` or `self::$count`,
isn't checked. An acronym in any of these names, such as `$userID`, gets a warning from [`Jumbo.NamingConventions.AcronymCasing`](#jumbonamingconventionsacronymcasing).

### The Fix

A local variable is renamed throughout its function, as all its uses are there. The new name is made from its words,
each in lower case, and each after the first with a capital: `$user_name` becomes `$userName`, `$HTTP_CODE` and
`$HTTPCode` become `$httpCode`, `$equinox_TT` becomes `$equinoxTt`, and `$_local` becomes `$local`. The rename covers
the variable in strings, heredocs, and `@var` tags. It's done only when:

- It isn't a parameter, as a caller may pass it by name, nor a closure's `use` variable, a property, a global, or a
  `static` variable, and it isn't at file scope, where other files can see it.
- The function doesn't use `compact()`, `extract()`, `get_defined_vars()`, `eval()`, a variable variable, `include`, or
  `require`, any of which can reach a variable by its name. A call counts however it's written, as in `\compact()`.
- No closure, arrow function, function, or class inside the function uses the name.
- The new name isn't already used in the function.

### Why camelCase

PSR-1, PSR-12, and PER Coding Style 3.1 don't set a naming convention for variables or properties.
[PSR-1, Section 4.2](https://www.php-fig.org/psr/psr-1/#42-properties) only asks for consistency:

> This guide intentionally avoids any recommendation regarding the use of \$StudlyCaps, \$camelCase, or \$under_score
> property names. Whatever naming convention is used SHOULD be applied consistently within a reasonable scope. That
> scope may be vendor-level, package-level, class-level, or method-level.

`$camelCase` is now the common choice in object-oriented PHP, and matches most major conventions:

- [Symfony](https://symfony.com/doc/current/contributing/code/standards.html#naming-conventions) requires `$camelCase`.
- [Spatie's Laravel guidelines](https://spatie.be/guidelines/laravel-php#content-general-php-rules) require
  `$camelCase`. Laravel itself has no official rule.
- [Drupal](https://project.pages.drupalcode.org/coding_standards/php/coding/#functions-and-variables) allows `$camelCase`
  or `$snake_case` for variables, if consistent.
  [Drupal properties](https://project.pages.drupalcode.org/coding_standards/php/coding/#classes-methods-and-properties)
  use `$camelCase`, with no underscore prefix.
- WordPress is the exception. It requires `$snake_case` for variables, and either style for properties.

> [!TIP]
> To use `$snake_case` instead, exclude this sniff and turn off the property check in your `phpcs.xml`. The leading
> underscore check on a property, which PER requires, still runs.
>
> ```xml
> <rule ref="Jumbo">
>     <exclude name="Jumbo.NamingConventions.ValidVariableName"/>
> </rule>
> <rule ref="Jumbo.NamingConventions.ValidPropertyName">
>     <properties>
>         <property name="checkCamelCase" value="false"/>
>     </properties>
> </rule>
> ```

**Good:**

```php
final class Order
{
    /**
     * Adds up the items.
     *
     * @param list<int> $items The items.
     */
    public function total(array $items): int
    {
        $sum = 0;
        foreach ($items as $item) {
            $sum += $item;
        }

        return $sum;
    }
}
```

**Bad:**

```php
final class Order
{
    public function total(array $_items): int
    {
        $_sum = 0;
        foreach ($_items as $_item) {
            $_sum += $_item;
        }

        return $_sum;
    }
}
```

**Codes:**

- `NotCamelCase`: a variable or parameter not in camelCase. Outside a class, a leading underscore counts.
- `StringNotCamelCase`: a variable not in camelCase, in a double-quoted string or heredoc.
- `Underscore`: a warning for a leading underscore on a variable or parameter in a class.
