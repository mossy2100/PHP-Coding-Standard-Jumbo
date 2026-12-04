# Jumbo: Naming Conventions

The naming sniffs Jumbo adds to [PERCS31's](../PERCS31/NamingConventions.md), which all run in Jumbo too. PER Coding
Style has no rule for the case of a variable or property name, or for the characters in any name, so these are extra
rules.

Jumbo also changes two of PERCS31's sniffs:

- `PERCS31.NamingConventions.ValidConstantName` has `checkGlobalConstants` on, and its warning recommending
  PascalCase for an enum constant is turned off, as Jumbo prefers UPPER_CASE for every constant.
- [`PERCS31.NamingConventions.ValidFunctionName`](../PERCS31/NamingConventions.md#percs31namingconventionsvalidfunctionname)
  has `checkGlobalFunctions` on, so a function's name must be in camelCase, as a method's must.

Back to [Jumbo](Index.md).

---

## Jumbo.NamingConventions.RequireAsciiNames

- **From:** Jumbo, new. It widens PHP-CS-Fixer's `no_homoglyph_names`.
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
- **Fixable:** partly: a local variable, where it's safe

Requires variables, parameters, and properties in camelCase, with no leading underscore on a variable or parameter. A
camelCase name starts with a lower-case letter, then has only letters and digits, so `$count` passes, and `$HTTPCode`
doesn't. The Squiz sniff allows a name that starts with an acronym, has no fix, and strips a leading underscore inside a
class before checking, because its convention prefixes private members with one. Its `PublicHasUnderscore` and
`PrivateNoUnderscore` codes are gone, as they were Squiz's own convention.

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

A local variable is renamed throughout its function, as all its uses are there. The new name is made from its words,
each in lower case, and each after the first with a capital: `$user_name` becomes `$userName`, `$HTTP_CODE` and
`$HTTPCode` become `$httpCode`, `$equinox_TT` becomes `$equinoxTt`, and `$_local` becomes `$local`. The rename covers
the variable in strings, heredocs, and `@var` tags. It's done only when:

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

- `NotCamelCase`: a variable or parameter not in camelCase. Outside a class, a leading underscore counts.
- `PropertyNotCamelCase`: a property not in camelCase, ignoring a leading underscore, declared or read.
- `StringNotCamelCase`: a variable not in camelCase, in a double-quoted string or heredoc.
- `Underscore`: a warning for a leading underscore on a variable or parameter in a class.
