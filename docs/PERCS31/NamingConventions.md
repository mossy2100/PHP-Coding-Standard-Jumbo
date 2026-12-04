# PERCS31: Naming Conventions

The sniffs for the names of classes, constants, enum cases, methods, and properties, and for acronyms in any name. PER
Coding Style has no rule for the case of a variable, function, or property name, so PERCS31 doesn't check one.

PascalCase, on this page, is as the [Judgement Calls](JudgementCalls.md#pascalcase-psr-1) define it: a
capital first letter, only letters and digits, and at least one lower-case letter. So a name with no lower-case letter,
such as `HTTP`, is UPPER_CASE, not PascalCase.

Back to [PERCS31](Index.md).

---

## PERCS31.NamingConventions.AcronymCasing

- **From:** PERCS31, new
- **PER-CS:** [2.7 Naming](https://www.php-fig.org/per/coding-style/#27-naming), quoting the php-src coding standards:
  "Abbreviations, acronyms, and initialisms SHOULD be treated like regular words, thus they SHOULD be written with an
  uppercase first character, followed by lowercase characters."
- **Fixable:** no, as references to the name elsewhere wouldn't change

A warning for an acronym in capitals in a name: a class, interface, trait, enum, enum case, enum constant, namespace,
function, method, property, parameter, variable, global constant, import alias, or trait alias. See
[Acronyms](JudgementCalls.md#acronyms) for why only this part of section 2.7 is checked.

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
- **A constant with no lower-case letter,** such as `HTTP_OK` or `ID`. That's UPPER_CASE, which is how a constant is
  written, not an acronym in a name. It covers a global constant, from `const` or `define()`, and a class, interface,
  trait, or enum constant. Every other name in capitals is reported, such as `$ID`, `ID()`, and `class HTTP`.
- **A class constant outside an enum,** as UPPER_CASE is required.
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
> is optional. Each part of a namespace counts as a name of its own, so `PERCS31` allows `PERCS31\Sniffs`, but not
> `PERCS31\HTTP`.
>
> ```xml
> <rule ref="PERCS31.NamingConventions.AcronymCasing">
>     <properties>
>         <property name="excludedNames" value="PERCS31,legacyID"/>
>     </properties>
> </rule>
> ```
>
> For a name declared once, a `// phpcs:ignore` comment on its line does the same job.

---

## PERCS31.NamingConventions.ValidClassName

- **From:** PERCS31, replacing `Squiz.Classes.ValidClassName`, from PHP_CodeSniffer
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard): "The term
  "StudlyCaps" in PSR-1 MUST be interpreted as PascalCase where the first letter of each word is capitalized including
  the very first letter."
- **Fixable:** no, as renaming a class would break references to it in other files

Requires class, interface, trait, and enum names in PascalCase. PSR-1 says class names MUST be in `StudlyCaps`, and
[section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says "class" covers classes,
interfaces, traits, and enums. The Squiz sniff allows a name with no lower-case letter, and this one reports it.

- **Passes:** `Client`, `HttpClient`, `HTTPClient`, `Http2`, `ClassA`, `Vector3D`, `X509Certificate`, and `IAnimal`.
- **Fails:** `FOO`, `HTTP`, `A`, `C2`, `B2B`, `HTTP2`, `client`, and `Foo_Bar`.

An acronym, as in `HTTPClient`, passes here, and gets a warning from
[`PERCS31.NamingConventions.AcronymCasing`](#percs31namingconventionsacronymcasing).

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

PER has no rule for an alias, so an import's alias, as in `use Foo\Bar as Baz;`, is only checked with
`checkImportAlias` on. An import doesn't say whether it names a class or a namespace, and both are PascalCase.

**Codes:**

- `NotPascalCase`: a name not in PascalCase.
- `ImportAliasNotPascalCase`: an import's alias not in PascalCase, with `checkImportAlias` on.

**Settings:**

| Property           | Default | Description                                                    |
| ------------------ | ------- | -------------------------------------------------------------- |
| `checkImportAlias` | `false` | Check an import's alias too, including in a compound namespace |

---

## PERCS31.NamingConventions.ValidConstantName

- **From:** PERCS31, replacing `Generic.NamingConventions.UpperCaseConstantName`, from PHP_CodeSniffer
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which
  requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "Class constants MUST be declared in all upper case with
  underscore separators", and
  [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants): "Property or
  constant names MUST NOT be prefixed with a single underscore to indicate protected or private visibility."
  [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations) says constants in an enum MAY use either
  PascalCase or UPPER_CASE, and recommends PascalCase.
- **Fixable:** no, as renaming a constant is a refactor, not a fix

Checks constant names: class constants in UPPER_CASE, except in an enum, where PascalCase is also allowed, and
recommended. No constant name may have a leading, trailing, or doubled underscore.

### The Case

PSR-1, which PER Coding Style builds on, requires class constants in UPPER_CASE, and the Generic sniff applies that to
every constant. For an enum constant:

- PascalCase passes.
- UPPER_CASE gets a warning. A name with no lower-case letter, such as `OK` or `A`, is UPPER_CASE.
- Anything else, such as camelCase or `Default_Colour`, gets an error.

Other class, interface, and trait constants are left to the parent.

### The Underscores

PSR-1's "underscore separators" means an underscore only between two words, so one that separates nothing is
reported, in a name of any case. See [UPPER_SNAKE_CASE](JudgementCalls.md#upper_snake_case-psr-1).

- **At the start:** `_HIDDEN` and `__HIDDEN` get `LeadingUnderscore`. That also covers section 4.3's rule.
- **Between words:** `TWO__WORDS` gets `DoubleUnderscore`, once however many there are.
- **At the end:** `TRAILING_` and `TRAILING__` get `TrailingUnderscore`.

So `_A__B_` gets all three, and `max__size` gets `ClassConstantNotUpperCase` and `DoubleUnderscore`. A name that's
only wrong in its underscores gets no case error, so `__HIDDEN`, `_2A`, and `_` only get `LeadingUnderscore`. Only ASCII
letters count as capitals, so `IS_CAFé` gets the case error.

### Global Constants

A global constant isn't checked by default, as neither PSR-1 nor PER has a rule for it, and the underscore rule is about
showing visibility, which only a class constant has. See
[Global Constants](JudgementCalls.md#global-constants-psr-1).

With `checkGlobalConstants` on, a constant from `const` or `define()`, and an alias of a constant, as in
`use const Foo\BAR as BAZ;`, must be in UPPER_CASE, as `GlobalConstantNotUpperCase`, and gets the underscore checks.
A `define()` name with a namespace, as in `define('App\\MAX_SIZE', 1)`, defines the constant in that namespace, so only
the part after the last `\` is checked.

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
- `EnumConstantNotPascalCase`: a warning for an enum constant in UPPER_CASE.
- `EnumConstantInvalidCase`: an enum constant in neither PascalCase nor UPPER_CASE.
- `LeadingUnderscore`: a constant name that starts with one or more underscores.
- `DoubleUnderscore`: a constant name with two or more underscores in a row between words.
- `TrailingUnderscore`: a constant name that ends with one or more underscores.
- `GlobalConstantNotUpperCase`: a global constant not in UPPER_CASE, with `checkGlobalConstants` on.

**Settings:**

| Property               | Default | Description                                              |
| ---------------------- | ------- | -------------------------------------------------------- |
| `checkGlobalConstants` | `false` | Check a global constant, and an alias of a constant, too |

---

## PERCS31.NamingConventions.ValidEnumCaseName

- **From:** PERCS31, new
- **PER-CS:** [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations): "Enum case declarations MUST
  use PascalCase capitalization."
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

## PERCS31.NamingConventions.ValidFunctionName

- **From:** PERCS31, new
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which
  requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "Method names MUST be declared in `camelCase`", and
  [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "Method names MUST NOT
  be prefixed with a single underscore"
- **Fixable:** no, as renaming a method breaks the code that calls it

Requires method names in camelCase: a lower-case first letter, then only letters and digits. A name of one word, such as
`count`, is camelCase too. Having no underscores, it also covers section 4.4's rule, and a double or triple underscore.
See [camelCase (PSR-1)](JudgementCalls.md#camelcase-psr-1).

- **Passes:** `getName`, `count`, `x`, `get2fa`, and `getHTTP`, whose acronym gets a warning from
  [`AcronymCasing`](#percs31namingconventionsacronymcasing).
- **Fails:** `get_name`, `GetName`, `getName_`, `HTTPGet`, `FOO`, `_get`, `__get2`, and `___get`.

A magic method, such as `__construct()`, and one of the `SoapClient` methods a subclass may override, such as
`__doRequest()`, is skipped, in any case. PER has no rule for a function's name, so it's only checked with
`checkGlobalFunctions` on. A function declared inside another function or a method counts as a function.

Nor has it one for an alias. A function import's alias, as in `use function Foo\run as runNow;`, is checked with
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

| Property               | Default | Description                         |
| ---------------------- | ------- | ----------------------------------- |
| `checkMethods`         | `true`  | Check method names                  |
| `checkGlobalFunctions` | `false` | Check function names too            |
| `checkFunctionAlias`   | `false` | Check a function import's alias too |
| `checkTraitAlias`      | `false` | Check a trait method's alias too    |

---

## PERCS31.NamingConventions.ValidPropertyName

- **From:** PERCS31, new. It replaces `PSR2.Classes.PropertyDeclaration`.
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "Property or constant names MUST NOT be prefixed with a single underscore to indicate protected or private visibility.
  That is, an underscore prefix explicitly has no meaning."
- **Fixable:** no, as renaming a property breaks the code that uses it.

Disallows a leading underscore, one or more, on a property's name, so `$__a` fails too. See
[A Leading Underscore](JudgementCalls.md#a-leading-underscore). Every property in a statement that declares several is
checked, and a promoted constructor parameter.

The PSR-2 sniff read variables in a property hook's body, such as `$value` and `$this`, as property declarations, and
reported them. It also read a hook list as a second property, and only warned about a leading underscore, which is a
MUST. This sniff skips hook bodies, reports an error, and checks a promoted constructor parameter too. The PSR-2 sniff's
other checks are made elsewhere: visibility and `var` by [`MemberVisibility`](Classes.md#percs31classesmembervisibility),
and modifier order, the space after the type, and several properties in a statement by Slevomat sniffs.

PER has no case rule for a property's name, so camelCase is only checked with `checkCamelCase` on. Leading underscores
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

| Property         | Default | Description                       |
| ---------------- | ------- | --------------------------------- |
| `checkCamelCase` | `false` | Check that a name is in camelCase |
