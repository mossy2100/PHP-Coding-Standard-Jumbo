# PERCS31: Naming Conventions

The sniffs for the names of classes, constants, enum cases, and properties, and for acronyms in any name. A method's
name is checked by [`PSR1.Methods.CamelCapsMethodName`](Functions.md#psr1methodscamelcapsmethodname). PER Coding Style
has no rule for the case of a variable, function, or property name, so PERCS31 doesn't check one.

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
- If the last letter is lower-case, the word goes back to the first capital, which is included.
- If it's upper-case, the word goes back to the first character that isn't a capital, which isn't included.
- A run of digits is a word of its own. So `HTTP2Supported` is `HTTP`, `2`, and `Supported`, and `B2B` is `B`, `2`, and
  `B`.

An acronym is a word of two or more capitals. So `HTTPClient`, `HTTP2Client`, `parseURL`, `getID`, `getURLs`, and
`IHeartAI` are all reported.

### What Isn't Reported

- **A single capital,** which is an initial, not an acronym, as in `ClassA`, `EDayOfWeek`, `getX`, or `getTType`. So
  `getIDs` passes, as it's `get`, `I`, and `Ds`.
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

- **From:** PERCS31, a subclass of `Squiz.Classes.ValidClassName`, from PHP_CodeSniffer
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard): "The term
  "StudlyCaps" in PSR-1 MUST be interpreted as PascalCase where the first letter of each word is capitalized including
  the very first letter."
- **Fixable:** no, as renaming a class would break references to it in other files

Requires class, interface, trait, and enum names in PascalCase. PSR-1 says class names MUST be in `StudlyCaps`, and
[section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says "class" covers classes,
interfaces, traits, and enums. The Squiz sniff allows a name with no lower-case letter, and this subclass reports one.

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

**Codes:**

- `NotPascalCase`: a name not in PascalCase.

---

## PERCS31.NamingConventions.ValidConstantName

- **From:** PERCS31, a subclass of `Generic.NamingConventions.UpperCaseConstantName`, from PHP_CodeSniffer
- **PER-CS:** [4.3 Properties and Constants](https://www.php-fig.org/per/coding-style/#43-properties-and-constants):
  "Property or constant names MUST NOT be prefixed with a single underscore to indicate protected or private
  visibility." [9. Enumerations](https://www.php-fig.org/per/coding-style/#9-enumerations) says constants in an enum MAY
  use either PascalCase or UPPER_CASE, and recommends PascalCase.
- **Fixable:** no, as renaming a constant is a refactor, not a fix

Checks constant names: class constants in UPPER_CASE, except in an enum, where PascalCase is also allowed, and
recommended. No constant name may have a single leading underscore.

### The Case

PSR-1, which PER Coding Style builds on, requires class constants in UPPER_CASE, and the Generic sniff applies that to
every constant. For an enum constant:

- PascalCase passes.
- UPPER_CASE gets a warning. A name with no lower-case letter, such as `OK` or `A`, is UPPER_CASE.
- Anything else, such as camelCase or `Default_Colour`, gets an error.

Other class, interface, and trait constants are left to the parent.

### The Underscore

A double underscore, as in `__A`, passes, as section 4.3 says "a single underscore", and it passes on a method. See
[A Double Underscore Prefix](JudgementCalls.md#a-double-underscore-prefix).

### Global Constants

A global constant isn't checked by default, as neither PSR-1 nor PER has a rule for it, and the underscore rule is about
showing visibility, which only a class constant has. See
[Global Constants](JudgementCalls.md#global-constants-psr-1).

With `checkGlobalConstants` on, a constant from `const` or `define()`, and an alias of a constant, as in
`use const Foo\BAR as BAZ;`, must be in UPPER_CASE, and one from `const` mustn't have a leading underscore.

### UPPER_SNAKE_CASE

With `requireUpperSnakeCase` on, every constant in upper case that the sniff checks must be in strict UPPER_SNAKE_CASE:
words of capitals and digits, separated by single underscores. So `__HIDDEN`, `TWO__WORDS`, and `TRAILING_` are
reported. A single leading underscore on a `const` is only reported as `Underscore`.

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
- `Underscore`: a constant with a single leading underscore.
- `ConstantNotUpperCase`: a global constant not in UPPER_CASE, with `checkGlobalConstants` on.
- `ConstantNotUpperSnakeCase`: a constant not in strict UPPER_SNAKE_CASE, with `requireUpperSnakeCase` on.

**Settings:**

| Property                | Default | Description                                                 |
| ----------------------- | ------- | ----------------------------------------------------------- |
| `checkGlobalConstants`  | `false` | Check a global constant, and an alias of a constant, too    |
| `requireUpperSnakeCase` | `false` | Require strict UPPER_SNAKE_CASE of a constant in upper case |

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

## PERCS31.NamingConventions.ValidPropertyName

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
[`MemberVisibility`](Classes.md#percs31classesmembervisibility), and modifier order, the space after the type, and several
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
