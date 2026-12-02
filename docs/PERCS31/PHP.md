# PERCS31: PHP

The sniffs for PHP's tags, keywords, built-in constants, and type names, and for the parentheses on `exit`, `die`, and
`clone`. Where the open tag goes, and the file's other tags, are on the [Files](Files.md) page.

Back to [PERCS31](Index.md).

---

## Generic.PHP.DisallowAlternativePHPTags

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-1
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which
  requires [PSR-1](https://www.php-fig.org/psr/psr-1/#21-php-tags): "PHP code MUST use the long `<?php ?>` tags or the
  short-echo `<?= ?>` tags; it MUST NOT use the other tag variations."
- **Fixable:** no

Disallows the ASP tags, `<%` and `<%=`, and `<script language="php">`. PHP 7.0 removed them, so in a current file
they're plain text, which is why they're only reported as possible tags.

**Good:**

```php
<html>
<?php echo $title; ?>
</html>
```

**Bad:**

```php
<html>
<% echo $title; %>
</html>
```

**Codes:**

- `MaybeASPOpenTagFound`: what may be a `<%` tag.
- `MaybeASPShortOpenTagFound`: what may be a `<%=` tag.
- `ScriptOpenTagFound`: a `<script language="php">` tag.

---

## Generic.PHP.DisallowShortOpenTag

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-1
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which
  requires [PSR-1](https://www.php-fig.org/psr/psr-1/#21-php-tags): "PHP code MUST use the long `<?php ?>` tags or the
  short-echo `<?= ?>` tags; it MUST NOT use the other tag variations."
- **Fixable:** yes, apart from a possible tag

Disallows the short open tag, `<?`, which only works with `short_open_tag` on. The short echo tag, `<?=`, is allowed, as
PSR-1 says, so PSR-1 turns off the `EchoFound` code.

**Good:**

```php
<html>
<?php echo $title; ?>
<?= $title ?>
</html>
```

**Bad:**

```php
<html>
<? echo $title; ?>
</html>
```

**Codes:**

- `Found`: a `<?` tag.
- `PossibleFound`: what may be a `<?` tag, in a file PHP reads with `short_open_tag` off.
- `EchoFound`: a `<?=` tag. Turned off by PSR-1.

---

## Generic.PHP.LowerCaseConstant

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-12
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP
  reserved keywords and types MUST be in lower case."
- **Fixable:** yes

Requires `true`, `false`, and `null` in lower case, wherever they're used, type declarations included.

**Good:**

```php
$found = null;
$ready = false;
```

**Bad:**

```php
$found = NULL;
$ready = False;
```

**Codes:**

- `Found`: `true`, `false`, or `null` not in lower case.

---

## Universal.PHP.LowercasePHPTag

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements),
  whose examples all write the tag `<?php`
- **Fixable:** yes

Requires the `<?php` tag in lower case.

**Good:**

```php
<?php

echo $title;
```

**Bad:**

```php
<?PHP

echo $title;
```

**Codes:**

- `Uppercase`: a `<?php` tag all in upper case.
- `Mixedcase`: a `<?php` tag in mixed case.

---

## Universal.PHP.RequireExitDieParentheses

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls),
  which says `exit` and `die` SHOULD be called with parentheses
- **Fixable:** yes

A warning for `exit` or `die` without parentheses. As of PHP 8.4 they're functions, and the spec's SHOULD makes it a
warning, set in the ruleset.

**Good:**

```php
exit();
```

**Bad:**

```php
exit;
```

**Codes:**

- `Missing`: a warning for `exit` or `die` without parentheses.

---

## PERCS31.PHP.CanonicalTypes

- **From:** PERCS31, new
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "Short form of
  type keywords MUST be used i.e. `bool` instead of `boolean`, `int` instead of `integer` etc." and "All PHP reserved
  keywords and types MUST be in lower case."
- **Fixable:** yes, apart from a long name in a declaration

Requires the canonical spelling of a type, wherever it's written. Neither rule in section 2.5 is limited to native
types, so doc types are checked too. See
[Compound Types in Doc Comments](PER-CS_3.1_Judgement_Calls.md#compound-types-in-doc-comments). PHP 8.5 deprecates all
four long names as casts.

It replaces `Generic.PHP.LowerCaseType` and `PSR12.Keywords.ShortFormTypeKeywords`, and, in Jumbo,
`SlevomatCodingStandard.TypeHints.LongTypeHints`. Each covers only part:

- The Generic sniff doesn't see a `set` hook's parameter or an enum's type.
- The PSR-12 sniff only knows `(boolean)` and `(integer)`.
- Slevomat's `TypeCast` deletes a `(binary)` cast, which is an alias of `(string)`, and its `LongTypeHints` only knows
  `integer` and `boolean` in doc comments.

### What's Checked

- **The short name:** `boolean`, `integer`, `double`, and `binary` are fixed to `bool`, `int`, `float`, and `string`,
  except in a declaration (see below).
- **Lower case:** PHP's own types, such as `INT`, `Bool`, or `NULL`, are lowered. A class name is left alone. In a doc
  comment, `resource` and `scalar` count too, as in PHP-CS-Fixer's `phpdoc_types`.

Both are checked in a cast, every native type declaration (a parameter, a `set` hook's included, a return type, a
property, a typed constant, and a backed enum's type), and every type in a doc comment (`@param`, `@return`, `@var`,
`@property`, `@method`, and the rest), including inside generics. A doc comment's types are all fixed at once, and only
the types change.

### A Long Name in a Declaration

In a type declaration, `integer $x` names a class called `integer`, so fixing it to `int` would change the code.

- An imported name, matched in any case, and a qualified one, such as `\integer`, show the class is meant, as PHP's own
  warning says, so they aren't reported.
- Any other long name in a declaration is reported, but not fixed, as the class may be in another file of the same
  namespace, which needs no import.
- An enum's backing type can only be `int` or `string`, so a long name there is fixed.

A type that PHP_CodeSniffer reads as a keyword, such as `SELF`, `STATIC`, or `CALLABLE`, is left to
[`PERCS31.PHP.LowerCaseKeyword`](#percs31phplowercasekeyword). A binary string's prefix, as in `b'abc'`, isn't a cast.

**Good:**

```php
final class Tally
{
    private float $total = 0;

    /**
     * @param array<string, bool>|null $flags The flags.
     */
    public function count(?array $flags): int
    {
        return (int) $this->total;
    }
}
```

**Bad:**

```php
final class Tally
{
    private float $total = 0;

    /**
     * @param array<string, boolean>|NULL $flags The flags.
     */
    public function count(?ARRAY $flags): integer
    {
        return (double) $this->total;
    }
}
```

**Codes:**

- `LongName`: `boolean`, `integer`, `double`, or `binary`.
- `NotLowerCase`: one of PHP's types not in lower case.

---

## PERCS31.PHP.LowerCaseKeyword

- **From:** PERCS31, a subclass of `Generic.PHP.LowerCaseKeyword`, from PHP_CodeSniffer
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP
  reserved keywords and types MUST be in lower case."
- **Fixable:** yes

Requires PHP's keywords in lower case, including a property hook's name. The Generic sniff checks the keywords, but not
a hook's `get` or `set`, as in `GET => 1;`. They aren't on PHP's list of reserved keywords, as they're only keywords in
a hook list, and PHP_CodeSniffer reads them as plain names.
[Section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) calls one "the hook
keyword", and every example writes it in lower case, so this subclass checks it too.

A method named `get`, or a call to a function named `set`, isn't a hook, so it isn't checked.

**Good:**

```php
class Counter
{
    public int $count {
        get => $this->count;
        set(int $value) => max(0, $value);
    }
}
```

**Bad:**

```php
class Counter
{
    public int $count {
        GET => $this->count;
        Set(int $value) => max(0, $value);
    }
}
```

**Codes:**

- `Found`: a keyword not in lower case.

---

## PERCS31.PHP.RequireCloneParentheses

- **From:** PERCS31, new
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls),
  which says `clone()` SHOULD always be called with parentheses, as it's a function as of PHP 8.5
- **Fixable:** yes, when the operand is a variable, variable variable, name, or `new` expression, followed by any `->`,
  `?->`, `::`, `[]`, or call, unless a comment is between `clone` and what it clones

A warning for `clone` without parentheses, such as `clone $a`, or with parentheses that hold only part of what's cloned,
such as `clone($a)->b`. As it's a SHOULD, it's a warning. No inherited sniff checks it.

- **Part of the operand:** PHP reads `clone($a)->b` as a clone of `$a->b`, so those parentheses only group `$a`, and
  `clone` has none of its own. The fix makes the parentheses hold everything that's cloned: `clone($a->b)`. When what's
  inside isn't a simple expression, it keeps its parentheses, so `clone($a + $b)->c` becomes `clone(($a + $b)->c)`.
  A member's name may be in braces, as in `->{$name}`.
- **A space before the parentheses,** as in `clone ($a)`, is reported by
  [`PERCS31.Functions.FunctionCallLayout`](Functions.md#percs31functionsfunctioncalllayout), as for any other call.

**Good:**

```php
$copy = clone($original);
$name = clone($user->name);
```

**Bad:**

```php
$copy = clone $original;
$name = clone($user)->name;
```

**Codes:**

- `Missing`: a warning for `clone` without parentheses.
- `PartOfOperand`: a warning for parentheses that hold only part of what's cloned.
