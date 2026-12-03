# Jumbo: Naming Conventions

The naming sniffs Jumbo adds to [PERCS31's](../PERCS31/NamingConventions.md), which all run in Jumbo too. PER Coding
Style has no rule for the case of a function, variable, or property name, or for the characters in any name, so these
are extra rules.

Jumbo also changes one of PERCS31's sniffs. `PERCS31.NamingConventions.ValidConstantName` has `checkGlobalConstants` and
`requireUpperSnakeCase` on, and its warning recommending PascalCase for an enum constant is turned off, as Jumbo prefers
UPPER_CASE for every constant.

Back to [Jumbo](Index.md).

---

## Squiz.NamingConventions.ValidFunctionName

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no

Requires a global function's name in camelCase, without a leading `__`, which is for magic methods. A method's name is
checked by [`PSR1.Methods.CamelCapsMethodName`](../PERCS31/Functions.md#psr1methodscamelcapsmethodname).

Jumbo only uses the two codes for a function, not the method codes, which require an underscore before a private
method's name. The case check only allows ASCII, so it also rejects a name with non-ASCII or invisible characters.

**Good:**

```php
function formatPrice(int $cents): string {}
```

**Bad:**

```php
function format_price(int $cents): string {}

function __format(int $cents): string {}
```

**Codes:**

- `NotCamelCaps`: a function name not in camelCase.
- `DoubleUnderscore`: a function name starting with `__`.

---

## Jumbo.NamingConventions.ValidNamespaceName

- **From:** Jumbo, new. It widens PHP-CS-Fixer's `no_homoglyph_names`.
- **Fixable:** no, as there's no safe transliteration, and renaming one use of a namespace breaks the others

Requires a namespace's name to be in ASCII. PHP accepts any byte from `\x80` in a name, so any Unicode character,
including invisible ones and look-alike letters, such as a Cyrillic `а` for a Latin `a`. Two names can look the same
and be different. An accent can also be one character, or a letter and a combining mark.

Jumbo's other naming sniffs already reject a non-ASCII class, function, method, property, constant, or variable name,
as their case patterns only allow ASCII. This one covers a namespace.

**Good:**

```php
namespace Vendor\Cafe;
```

**Bad:**

```php
namespace Vendor\Café;
```

**Codes:**

- `NonAscii`: a namespace name with a character outside ASCII.

---

## Jumbo.NamingConventions.ValidVariableName

- **From:** Jumbo, a fork of `Squiz.NamingConventions.ValidVariableName`, from PHP_CodeSniffer, with the same messages
  and codes
- **Fixable:** partly: a local variable, where it's safe

Requires variables, parameters, and properties in lowerCamelCaps, with no leading underscore on a variable or parameter.
The Squiz sniff has no fix, and strips a leading underscore inside a class before checking, because its convention
prefixes private members with one. Its `PublicHasUnderscore` and `PrivateNoUnderscore` codes are gone, as they were
Squiz's own convention.

### Which Sniff Checks Each Name

Two sniffs check variable and property names between them. "Variable or parameter" covers function and method
parameters, local variables, closure and arrow function parameters, `foreach` variables, and global variables.

| Name                                                            | camelCase | Leading underscore                                      |
| --------------------------------------------------------------- | --------- | ------------------------------------------------------- |
| Property: any visibility, static, or promoted                   | Error     | Error, by `PERCS31.NamingConventions.ValidPropertyName` |
| Variable or parameter inside a class, enum, trait, or interface | Error     | Warning                                                 |
| Variable or parameter anywhere else                             | Error     | Error                                                   |
| Superglobal, such as `$_GET`                                    | Allowed   | Allowed                                                 |

Everything but a property's leading underscore is this sniff's. A property's is
[`PERCS31.NamingConventions.ValidPropertyName`](../PERCS31/NamingConventions.md#percs31namingconventionsvalidpropertyname)'s, as PER Coding Style says property names MUST NOT start with one.
An acronym in any of these names, such as `$userID`, gets a warning from
[`PERCS31.NamingConventions.AcronymCasing`](../PERCS31/NamingConventions.md#percs31namingconventionsacronymcasing).

### The Fix

A local variable is renamed throughout its function, as all its uses are there. `$user_name` becomes `$userName`,
`$HTTP_CODE` becomes `$httpCode`, and `$_local` becomes `$local`. The rename covers the variable in strings, heredocs,
and `@var` tags. It's done only when:

- It isn't a parameter, as a caller may pass it by name, nor a closure's `use` variable, a property, a global, or a
  `static` variable, and it isn't at file scope, where other files can see it.
- The function doesn't use `compact()`, `extract()`, `get_defined_vars()`, `eval()`, a variable variable, `include`, or
  `require`, any of which can reach a variable by its name.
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
> To use `$snake_case` instead, exclude this sniff in your `phpcs.xml`. PERCS31's property underscore rule still runs.
>
> ```xml
> <rule ref="Jumbo">
>     <exclude name="Jumbo.NamingConventions.ValidVariableName"/>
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

- `NotCamelCaps`: a variable or parameter not in camel caps. Outside a class, a leading underscore counts.
- `MemberNotCamelCaps`: a property not in camel caps, ignoring a leading underscore, declared or read.
- `StringNotCamelCaps`: a variable not in camel caps, in a double-quoted string or heredoc.
- `Underscore`: a warning for a leading underscore on a variable or parameter in a class.
