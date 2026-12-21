# PHP

The sniffs for PHP's tags, keywords, built-in constants, and type names, and for the parentheses on `exit`, `die`, and
`clone`, which PER Coding Style sets. The rest are extra rules about which language feature or function to use: the
safer, clearer, or more current form, fixed where the fix is certain to keep what the code does.

Where the open tag goes, and the file's other tags, are on the [Files](Files.md) page.

Back to [Jumbo](Index.md).

---

## Generic.PHP.DeprecatedFunctions

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** PHP deprecates them. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a call to a native function that PHP marks deprecated, such as `strftime()`. The list comes from the PHP that
runs phpcs, so it grows with each PHP version.

> [!TIP]
> Run phpcs on the newest PHP the project supports, to catch every deprecation it will meet.

**Good:**

```php
$text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
```

**Bad:**

```php
$text = utf8_encode($text);
```

**Codes:**

- `Deprecated`: a call to a deprecated function.

---

## Generic.PHP.DisallowAlternativePHPTags

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-1
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/#21-php-tags): "PHP code MUST use the long `<?php ?>` tags or the
  short-echo `<?= ?>` tags; it MUST NOT use the other tag variations."
- **Fixable:** no

Disallows the ASP tags, `<%` and `<%=`, and `<script language="php">`. PHP 7.0 removed them, so in a current file
they're plain text, which is why they're only reported as possible tags.

**Good:**

```php
<?php declare(strict_types=1) ?>
<html>
<?= $title ?>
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

## Generic.PHP.DisallowRequestSuperglobal

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows `$_REQUEST`. Which of `$_GET`, `$_POST`, and `$_COOKIE` it holds, and which wins, depends on the
`request_order` and `variables_order` ini settings.

**Good:**

```php
$id = $_GET['id'];
```

**Bad:**

```php
$id = $_REQUEST['id'];
```

**Codes:**

- `Found`: `$_REQUEST`.

---

## Generic.PHP.DisallowShortOpenTag

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-1
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/#21-php-tags): "PHP code MUST use the long `<?php ?>` tags or the
  short-echo `<?= ?>` tags; it MUST NOT use the other tag variations."
- **Fixable:** yes, apart from a possible tag

Disallows the short open tag, `<?`, which only works with `short_open_tag` on. The short echo tag, `<?=`, is allowed, as
PSR-1 says, so PSR-1 turns off the `EchoFound` code.

**Good:**

```php
<?php declare(strict_types=1) ?>
<html>
<?php $title = 'Home'; ?>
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

## Generic.PHP.DiscourageGoto

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** readability, as `goto` makes the flow hard to follow. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for `goto`, and for its labels.

**Good:**

```php
while (!$queue->isEmpty()) {
    $queue->process();
}
```

**Bad:**

```php
next:
$queue->process();
if (!$queue->isEmpty()) {
    goto next;
}
```

**Codes:**

- `Found`: a warning for `goto` or a label.

---

## Generic.PHP.ForbiddenFunctions

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** readability, as `extract()` hides where variables come from. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows `extract()`, which creates variables from an array's keys, so a reader can't tell where they come from. Jumbo
replaces the sniff's default list, `sizeof()` and `delete()`, as [`Jumbo.PHP.FunctionCalls`](#jumbophpfunctioncalls) fixes an alias.

**Good:**

```php
$name = $row['name'];
```

**Bad:**

```php
extract($row);
```

**Codes:**

- `Found`: a call to a forbidden function, with no alternative given.
- `FoundWithAlternative`: a call to a forbidden function, with an alternative given.

**Settings:**

| Property             | Default                                                             | Description                                            |
| -------------------- | ------------------------------------------------------------------- | ------------------------------------------------------ |
| `forbiddenFunctions` | `sizeof` => `count`, `delete` => `unset` (`extract` alone in Jumbo) | Each function, with the one to call instead, or `null` |
| `error`              | `true`                                                              | Report an error; `false` gives a warning               |

> [!TIP]
> To forbid more functions, list them all, as the setting replaces the list:
>
> ```xml
> <rule ref="Generic.PHP.ForbiddenFunctions">
>     <properties>
>         <property name="forbiddenFunctions" type="array">
>             <element key="extract" value="null"/>
>             <element key="var_dump" value="null"/>
>         </property>
>     </properties>
> </rule>
> ```

---

## Generic.PHP.LowerCaseConstant

- **From:** PHP_CodeSniffer, Generic standard, by way of PSR-12
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP reserved keywords and types MUST be in lower case."
- **Fixable:** yes

Requires `true`, `false`, and `null` in lower case, wherever they're used as values. One in a type, as in `int|NULL`, is
reported by [`Jumbo.PHP.CanonicalTypes`](#jumbophpcanonicaltypes).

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

## Squiz.PHP.Eval

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** security and readability. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for `eval()`, which runs a string as code. It's hard to read and test, and a security risk if any of the
string comes from outside.

**Good:**

```php
$total = $price * $quantity;
```

**Bad:**

```php
$total = eval('return $price * $quantity;');
```

**Codes:**

- `Discouraged`: a warning for `eval()`.

---

## Squiz.PHP.GlobalKeyword

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** readability, as a global is state a reader can't see. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows the `global` statement. A function that reads a global depends on state a reader can't see from its signature.
Pass the value in instead.

**Good:**

```php
function connect(Config $config): void {}
```

**Bad:**

```php
function connect(): void
{
    global $config;
}
```

**Codes:**

- `NotAllowed`: a `global` statement.

---

## Squiz.PHP.InnerFunctions

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a named function declared inside a function. It becomes global when the outer one runs, so a second call fails
with "cannot redeclare". A closure is fine.

**Good:**

```php
function outer(): void
{
    $inner = static fn(): int => 1;
}
```

**Bad:**

```php
function outer(): void
{
    function inner(): int
    {
        return 1;
    }
}
```

**Codes:**

- `NotAllowed`: a named function inside a function.

---

## Squiz.PHP.LowercasePHPFunctions

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** PHP's manual writes every native function in lower case, so one search finds every call. PER Coding
  Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires a native function's name in lower case, in calls and `use function` imports, as in `strlen()`, not `StrLen()`.
A built-in class's or magic method's name is [`Jumbo.PHP.BuiltInNameCase`](#jumbophpbuiltinnamecase)'s.

**Good:**

```php
$length = strlen($name);
```

**Bad:**

```php
$length = StrLen($name);
```

**Codes:**

- `CallUppercase`: a call to a native function not in lower case.
- `UseStatementUppercase`: a `use function` import of a native function not in lower case.

---

## Universal.PHP.LowercasePHPTag

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements), whose examples all write the tag `<?php`
- **Fixable:** yes

Requires the `<?php` tag in lower case.

**Good:**

```php
<?php

declare(strict_types=1);

echo $title;
```

**Bad:**

```php
<?PHP

declare(strict_types=1);

echo $title;
```

**Codes:**

- `Uppercase`: a `<?php` tag all in upper case.
- `Mixedcase`: a `<?php` tag in mixed case.

---

## Universal.PHP.NoFQNTrueFalseNull

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** they're keywords, so the backslash does nothing. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Disallows a leading backslash on `true`, `false`, and `null`.

**Good:**

```php
$found = null;
```

**Bad:**

```php
$found = \null;
```

**Codes:**

- `Found`: `\true`, `\false`, or `\null`.

---

## Universal.PHP.OneStatementInShortEchoTag

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** `<?=` reads as one value, so a tag that does more is clearer as `<?php`. PER Coding Style 3.1 doesn't
  cover it.
- **Fixable:** yes

Requires one statement in a short echo tag. A tag with more becomes `<?php echo`.

**Good:**

```php
<?php declare(strict_types=1) ?>
<html>
<?= $title ?>
</html>
```

**Bad:**

```php
<html>
<?= $title; echo $subtitle ?>
</html>
```

**Codes:**

- `MultipleFound`: more than one statement in a short echo tag.

---

## Universal.PHP.RequireExitDieParentheses

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls), which says `exit` and `die` "SHOULD always be called with parentheses"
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

## SlevomatCodingStandard.PHP.ShortList

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** one syntax for arrays and destructuring, as PER's arrays are `[]`. PER Coding Style 3.1 doesn't cover
  it.
- **Fixable:** yes

Requires the short list syntax, `[]`, in place of `list()`.

**Good:**

```php
[$first, $second] = $pair;
```

**Bad:**

```php
list($first, $second) = $pair;
```

**Codes:**

- `LongListUsed`: `list()`.

---

## SlevomatCodingStandard.PHP.UselessSemicolon

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a semicolon that ends nothing is noise. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Disallows a semicolon that ends nothing, such as a second one after a statement, or one after a block's `}`.

**Good:**

```php
$total = 0;
```

**Bad:**

```php
$total = 0;;
```

**Codes:**

- `UselessSemicolon`: a semicolon that ends nothing.

---

## PhpCollective.PHP.Exit

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** one name for one thing, and `exit` says what it does. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires `exit`, not its alias `die`. Only this code is on, as the sniff's other one, `Invalid`, wants an argument in
every `exit()`.

**Good:**

```php
exit('Stopped');
```

**Bad:**

```php
die('Stopped');
```

**Codes:**

- `Alias`: `die`. Fixed to `exit`.

---

## PhpCollective.PHP.NotEqual

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** `!=` is the common form, in PHP and in other languages. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires `!=` in place of `<>`.

**Good:**

```php
$changed = $old != $new;
```

**Bad:**

```php
$changed = $old <> $new;
```

**Codes:**

- `NotEqualInvalid`: `<>`.

---

## Jumbo.PHP.AssignmentPlacement

- **From:** Jumbo, new
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly: `InCondition`, `InStatement`, and `InExpression`, where it's safe

Checks where an assignment is: one in a condition, which may be a typo for a comparison, and one inside a statement or a
larger expression, which is easy to miss. `if ($a = 1)` is usually a typo for `if ($a == 1)`, the problem Yoda
conditions were meant to solve, without dictating operand order. See [Yoda-style Comparisons](../README.md#yoda-style-comparisons).

Each place has its own code, and a property to turn its check off. All are on by default. An assignment in a `for`
loop's first or last part, a default value, a property's declaration, or after a ternary's `?` or `:` is allowed. A
chain in a `for` loop's first part, as in `for ($i = $j = 0; ...)`, is reported. A closure's or anonymous class's body
inside a condition is checked as any other code, not as part of the condition.

`InStatement` and `InExpression` are for a plain `=` only, as a compound assignment isn't a typo, and
`return $this->user ??= $this->find();` is a common idiom. A compound assignment in a condition is reported.

It replaces:

- `Generic.CodeAnalysis.AssignmentInCondition`, whose `Found` and `FoundInWhileCondition` codes are `InCondition` and
  `InWhileCondition`. It has no fix.
- `Squiz.PHP.DisallowMultipleAssignments`, whose `Found` code is split into `InStatement` and `InExpression`, and whose
  `FoundInControlStructure` code is `InCondition`'s. It has no fix, and reported an assignment in an `if` condition as
  Generic's sniff did.

### The Fixes

- **`InCondition`:** the assignment moves to a statement before the structure, leaving its variable in the condition.
  That's only done where it always runs, and runs first:
  - in an `if`, `switch`, or `match`, not a `while`, `for`, `elseif`, or `case`
  - in an `if` or `switch` that starts its statement, so not `else if`, or a `match` that starts it or follows `return`
    or `$variable =`
  - when it's the whole condition, or its leftmost operand, so not after `&&`, `||`, or `??`, which may skip it
  - to a plain variable, which takes its place, as reading anything else again could have a side effect
  - with no `and`, `or`, or `xor` after its value, as they bind more loosely than `=`
  - with no comment in what's moved or replaced
  - where nothing later in the condition writes to the variable, as in `($a = next($b)) === ($a = next($b))`
- **`InStatement`:** the assignment moves to a statement before, leaving its variable in its place, so
  `return $total = 5;` becomes `$total = 5;`, then `return $total;`. That's only done where:
  - the keyword starts a statement of its own line, ending with `;`, so not `$x = yield $v = 1;` or a `match` arm's
    `throw`
  - the target is a plain variable, so reading it again gives the value assigned
  - the value ends at the `;`, or at a comma in `echo`, not at `and`, `or`, or `xor`, or at a `yield`'s `=>`
  - it's a plain `=`, not `= &`, and there's no comment in it
- **`InExpression`:** a chain is split from the innermost out, so `$a = $b = foo();` becomes `$b = foo();`, then
  `$a = $b;`. That's only done for a chain that's a whole statement, on lines of its own, where:
  - every target but the first is a plain variable, so reading it again gives the value assigned, as a property can go
    through a hook or `__set()`
  - the first target is a variable, or a property read through names only, so nothing in it runs before the value where
    it ran after
  - there's no comment between the targets, and no `and`, `or`, or `xor` after the value
- **`InWhileCondition`** isn't fixed. It has its own code, as `while ($line = fgets($handle))` is an idiom some projects
  allow.

**Good:**

```php
$user = $repository->find($id);
if ($user !== null && $user->isActive()) {
    $total = count($user->orders());
    $this->total = $total;
}
```

**Bad:**

```php
if (($user = $repository->find($id)) !== null && $user->isActive()) {
    $this->total = $total = count($user->orders());
}
```

**Codes:**

- `InCondition`: a warning for an assignment in an `if`, `elseif`, `switch`, `match`, or `case` condition, or a `for`
  loop's middle part.
- `InWhileCondition`: a warning for an assignment in a `while` or `do ... while` condition.
- `InStatement`: an assignment after `return`, `echo`, `print`, `throw`, `yield`, or `yield from`.
- `InExpression`: an assignment inside any other expression, as in `$a = $b = 1`, `foo($a = 1)`, or `[$b = 1]`.

**Settings:**

| Property                | Default | Description               |
| ----------------------- | ------- | ------------------------- |
| `checkInCondition`      | `true`  | Report `InCondition`      |
| `checkInWhileCondition` | `true`  | Report `InWhileCondition` |
| `checkInStatement`      | `true`  | Report `InStatement`      |
| `checkInExpression`     | `true`  | Report `InExpression`     |

---

## Jumbo.PHP.BacktickOperator

- **From:** Jumbo, a subclass of `Generic.PHP.BacktickOperator`, from PHP_CodeSniffer
- **Extra rule:** PHP 8.5 deprecates it. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows the backtick operator, as in `` `ls -la` ``, which PHP 8.5 deprecates. Call `shell_exec()` instead.

The Generic sniff reports both backticks of a command, and its message doesn't say what to use. This one reports the
opening backtick only, and names `shell_exec()`.

**Good:**

```php
$files = shell_exec('ls -la');
```

**Bad:**

```php
$files = `ls -la`;
```

**Codes:**

- `Found`: a backtick operator.

---

## Jumbo.PHP.BuiltInNameCase

- **From:** Jumbo, new. These are PHP-CS-Fixer's `class_reference_name_casing` and Laravel Pint's `magic_method_casing`.
- **Extra rule:** a reader and a search don't ignore case, as PHP does, and the documented case is what everyone knows.
  PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Requires the names PHP defines for classes and magic methods to be written in their own case. A function's name is
[`Squiz.PHP.LowercasePHPFunctions`](#squizphplowercasephpfunctions)'s.

- **A built-in class, interface, or enum** is checked wherever it's referenced or imported: `new \datetime()` becomes
  `new \DateTime()`, and `use random\randomizer;` becomes `use Random\Randomizer;`.
- **A magic method** is checked where it's declared and where it's called with `->`, `?->`, or `::`: `__tostring()`
  becomes `__toString()`, and `__CONSTRUCT()` becomes `__construct()`.

Each class name is resolved as PHP resolves it, through `use` statements and the current namespace, and matched against
the classes built into the PHP running phpcs, so a project class is never touched. A class from an extension that isn't
loaded there is missed. An alias, as in `use DateTime as Moment`, is left alone.

**Good:**

```php
$date = new DateTime();
$text = $this->__toString();
```

**Bad:**

```php
$date = new datetime();
$text = $this->__tostring();
```

**Codes:**

- `ClassNameCase`: a built-in class not in its own case.
- `MagicMethodCase`: a magic method not in its own case.

---

## Jumbo.PHP.CanonicalTypes

- **From:** Jumbo, new
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "Short form of type keywords MUST be used i.e. `bool` instead of `boolean`, `int`
  instead of `integer` etc." and "All PHP reserved keywords and types MUST be in lower case."
- **Fixable:** yes, apart from a long name in a declaration

Requires the canonical spelling of a type, wherever it's written. Neither rule in section 2.5 is limited to native
types, so doc types are checked too. See [Compound Types in Doc Comments](JudgementCalls.md#compound-types-in-doc-comments). PHP 8.5 deprecates all four long names as
casts.

It replaces `Generic.PHP.LowerCaseType`, `PSR12.Keywords.ShortFormTypeKeywords`, and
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
- **A class's name in a doc comment:** PHP lets a class be named `Resource`, `Scalar`, `Integer`, and so on. One that's
  imported, matched in any case, is left alone, as in a declaration. So is `Resource` or `Scalar` in PascalCase, as the
  class may be in the same namespace, which needs no import.
- **A `@return` with no type:** where [`Jumbo.Commenting.PhpDocTags`](Commenting.md#jumbocommentingphpdoctags) reads the first word as the start of the
  description, as in `@return True on success, false on failure.`, the word is left for it to report.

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
[`Jumbo.PHP.LowerCaseKeyword`](#jumbophplowercasekeyword). A binary string's prefix, as in `b'abc'`, isn't a cast.

**Good:**

```php
final class Tally
{
    private float $total = 0;

    /**
     * Counts the flags.
     *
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
     * Counts the flags.
     *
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

## Jumbo.PHP.DisallowDirectMagicInvokeCall

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.PHP.DisallowDirectMagicInvokeCall`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** an invokable object is meant to be called like a function. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, apart from after `?->`, or with a comment before `__invoke`

Disallows calling `__invoke()` by name. An invokable object is called like a function.

The fix puts the object in parentheses where it ends with a property, a constant, or a property named by an expression,
so `$this->handler->__invoke(1)` becomes `($this->handler)(1)`, as `$this->handler(1)` is a method call. After `?->`,
the parentheses would end the short-circuit, so it's reported but not fixed.

**Good:**

```php
$result = $handler($request);
```

**Bad:**

```php
$result = $handler->__invoke($request);
```

**Codes:**

- `DisallowDirectMagicInvokeCall`: a direct `__invoke()` call.

---

## Jumbo.PHP.DisallowInvisibleCharacters

- **From:** Jumbo, new
- **PER-CS:** [2.4 Indenting](https://www.php-fig.org/per/coding-style/#24-indenting): "Code MUST use an indent of 4 spaces for each indent level, and MUST NOT use tabs for
  indenting."
- **Extra rule:** no tab anywhere, nor any other invisible character, for security, as one can hide what code does. PER
  Coding Style 3.1 only rules out a tab that indents.
- **Fixable:** mostly: not in a name or inline HTML

Disallows any invisible or non-printable character but a space, a line feed, and a carriage return. A bidirectional
control can make code read differently from how it runs ("Trojan Source"), and a no-break or zero-width space looks like
a space, or like nothing, in an editor and a diff. A tab is never a space, so it's reported anywhere, which covers the
tab indent PER rules out. See [A Tab Outside the Indent](JudgementCalls.md#a-tab-outside-the-indent).

By Unicode category, it reports:

- **Control characters** (`Cc`) but a line feed and a carriage return: a tab, form feed, NUL, and the rest.
- **Format characters** (`Cf`): a zero-width space, a soft hyphen, a byte order mark inside the file, and the
  bidirectional controls. A joiner, a non-joiner, or a tag character (U+E0020 to U+E007F) is only reported in a name.
  Many emoji and flags need them, and words in languages such as Persian and Hindi, so they're allowed in a comment, a
  string, and markup.
- **Separators** (`Zs`, `Zl`, `Zp`) but a space: a no-break, thin, or em space, and the line and paragraph separators.

A byte order mark at the very start of the file is left to [`Generic.Files.ByteOrderMark`](Files.md#genericfilesbyteordermark), and a carriage return to
[`Jumbo.Files.LineEndings`](Files.md#jumbofileslineendings).

### The Fix

- **A string's value:** an escape, such as `\t`, `\0`, `\x1F`, or `\u{00A0}`, which keeps the value. A single-quoted
  string can't hold an escape, so it becomes double-quoted, and a nowdoc becomes a heredoc, with each `\`, `$`, and `"`
  escaped as needed.
- **Code or a comment:** a space, or nothing for a character with no width. A tab becomes spaces to the next tab stop,
  every `indent` columns, or every `tab-width` columns if PHP_CodeSniffer's tab width is set, so the code keeps its
  layout. A string has code too: a heredoc's or nowdoc's indent, which PHP strips from each line of its value, and the
  whitespace in an interpolated expression, as in `"{$a[ 0]}"`.
- **A name, inline HTML, or a shell command in backticks:** reported only, as a fix would change the name, or the
  output. That includes a name in a string, as PHP reads a character such as a no-break space straight after `"$name` as
  part of the name.
- **A string with interpolation inside an interpolated expression,** as in `"{$a["$b"]}"`: reported only, as the string
  can't be read.
- **Straight after a heredoc's marker, at the start of a line of its text:** reported only, as an escape there would
  leave the marker to end the heredoc.

[`Jumbo.Files.LineEndings`](Files.md#jumbofileslineendings) escapes a carriage return in a string's value the same way.

**Good:**

```php
$label = "Total:\u{00A0}{$total}";
```

**Bad:**

```php
// The space after the colon is a no-break space, which this page shows as a space.
$label = "Total: {$total}";
```

**Codes:**

- `InvisibleCharacter`: an invisible or non-printable character.

**Settings:**

| Property    | Default | Description                                                                              |
| ----------- | ------- | ---------------------------------------------------------------------------------------- |
| `allowTabs` | `false` | Allow a tab outside a string's value, markup included. One in a value is still reported. |
| `indent`    | `4`     | The number of spaces in one indent level, and the distance between tab stops            |

> [!WARNING]
> `allowTabs` also turns off the PER check of a tab indent (2.4), as no other sniff in Jumbo reports one.

---

## Jumbo.PHP.EmbeddedPhp

- **From:** Jumbo, a fork of `Squiz.PHP.EmbeddedPhp`, from PHP_CodeSniffer
- **Extra rule:** gives a PHP block in a file with markup one layout, as PER Coding Style 3.1 sets none, and removes
  syntax with no effect: an empty block, and the semicolon at the end of a short echo tag, as in `<?= $i; ?>`.
- **Fixable:** yes, apart from a short echo tag over several lines, as the right rewrite is a judgement call

Sets the layout of a PHP block over several lines in a file with markup. A file containing only PHP isn't checked, as
[`Jumbo.Files.ClosingTag`](Files.md#jumbofilesclosingtag) removes its closing tags. PER doesn't set this layout, so without this sniff the code may be
level with the tags, or one level past them. The Squiz sniff skips a file's first tag, so a file with one block wouldn't
be checked, and it requires a semicolon that PER's own `<?php declare(strict_types=1) ?>` doesn't have. Its fix also
splits markup from the tags, which changes the HTML's whitespace.

### A Block Over Several Lines

- Nothing comes after `<?php` on its line, and nothing comes before `?>` on its line, except an indent.
- With nothing but an indent before `<?php`, the code directly inside is level with the tag.
- With markup before `<?php`, the code is indented one level past that line.
- The code is always at a whole number of levels, so after a tag, or a line of markup, indented by 1 to 3 spaces, it's
  indented by 4. [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent) wants the same. The markup's own indent isn't checked.
- A `<?php` with nothing but an indent before it is at most one level past the line before it. The fix changes the white
  space before the tag, which is part of the page's output.
- `?>` is level with the line `<?php` is on. Markup may follow it.
- A statement directly in the block is level with its first line. One that starts with a keyword that has a body, its
  closing brace, or a declaration's modifier, is left to [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent).
- A blank line just inside the tags is allowed.

### Tags on One Line

- A tag on one line is exempt, such as `<?php foo(); ?>` or `<?php declare(strict_types=1) ?>`, unless it's empty, as in
  `<?php ?>`, or only echoes.
- A last block with no `?>` is checked as one over several lines is, apart from its closing tag, even on one line.
- An empty block is removed, whether it's on one line or several.
- A short echo tag must be on one line, with no semicolon before its `?>`, which is redundant there: `<?= $x; ?>`
  becomes `<?= $x ?>`. A semicolon before a `?>` that ends the file is allowed, as [`Jumbo.Files.ClosingTag`](Files.md#jumbofilesclosingtag) removes that
  `?>`. A tag with several statements keeps its semicolons, as [`Universal.PHP.OneStatementInShortEchoTag`](#universalphponestatementinshortechotag) makes it a
  `<?php` block.
- A tag on one line that holds only an `echo` becomes a short echo tag: `<?php echo $x; ?>` becomes `<?= $x ?>`, as
  PHP-CS-Fixer's `echo_tag_syntax` does with `format: short`. A tag with more stays `<?php`, as
  [`Universal.PHP.OneStatementInShortEchoTag`](#universalphponestatementinshortechotag) requires. `<?=` is always available, since PHP 5.4.

**Good:**

```php
<?php declare(strict_types=1) ?>
<div>
    <?php
    if ($a) {
        foo();
    }
    ?>
    <p><?= $b ?></p>
    <p>Aged <span><?php
        $age = compute($user);
        echo $age;
    ?></span></p>
</div>
```

**Bad:**

```php
<div>
    <?php if ($a) {
        foo();
    } ?>
    <?php
        bar();
    ?>
    <p><?= foo(
        $b,
    ) ?></p>
</div>
```

**Codes:**

- `ContentAfterOpen`: something after `<?php` on its line.
- `ContentBeforeEnd`: something before `?>` on its line.
- `Indent`: the code directly inside a block not at the right level.
- `StatementIndent`: a statement in a block not at the right level.
- `OpenTagIndent` and `CloseTagIndent`: a tag not at the right level.
- `Empty`: an empty block.
- `MultiLineEcho`: a short echo tag over several lines. Not fixed.
- `ShortEchoSemicolon`: a semicolon before a short echo tag's `?>`.
- `ShortEchoTag`: a tag on one line that only echoes, not written as a short echo tag.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.PHP.FunctionCalls

- **From:** Jumbo, new. It replaces PhpCollective's `PreferCastOverFunction` and `RemoveFunctionAlias`, and does what
  PHP-CS-Fixer's `set_type_to_cast`, `no_alias_language_construct_call`, `modernize_strpos`, `string_length_to_empty`,
  `array_push`, `implode_call`, `no_useless_sprintf`, `no_useless_printf`, `pow_to_exponentiation`,
  `regular_callable_call`, and `fopen_flags` do, in one sniff, so a call goes straight to its final form.
- **Extra rule:** the clearer or more current form of a call, as each code below shows. PER Coding Style 3.1 doesn't
  cover it.
- **Fixable:** mostly: `FopenTextMode` and a cookie's `ini_set()` never are, and the others only where the fix is
  certain to keep what the code does

Reports calls to PHP's functions that have a better form.

Only calls to PHP's global functions are checked. An unqualified name that a `use function` statement imports from
elsewhere, or that the file declares a function by, is left alone. So is a first-class callable, as in `strlen(...)`, or
a partial function application, as in `intval(?)` (PHP 8.6), as neither has argument values. Language constructs, such
as `die` and `print`, are checked by [`Jumbo.PHP.LanguageConstructs`](#jumbophplanguageconstructs).

A fix writes a function's name with a leading `\` if the file declares or imports another function by that name. A call
inside a function of the new name is left alone, as in a `str_contains()` polyfill that calls `strpos()`, as the
function would call itself.

A comment inside an argument is kept. A call with a comment anywhere else that the fix would lose is reported without a
fix.

### The Details

- **Casts:** a call with a base, as in `intval($a, 16)`, is left alone. An argument that isn't simple gets parentheses:
  `(string) ($a + 1)`. So does the cast, if what follows it binds more tightly: `strval($a)[0]` becomes
  `((string) $a)[0]`.
- **Aliases:** from [PHP's list of function aliases](https://www.php.net/manual/en/aliases.php).
- **`ini_set()`:** for `max_execution_time` (`set_time_limit()`), `error_reporting`, `date.timezone`
  (`date_default_timezone_set()`), `include_path` (`set_include_path()`), `bcmath.scale` (`bcscale()`),
  `ignore_user_abort`, `mbstring.language`, `.substitute_character`, and `.regex_encoding`, and `session.name`,
  `.save_path`, `.cache_limiter`, and `.cookie_*`. It's only fixed as a statement, with a literal value converted to the
  function's type. `ini_set()` returns the old value as a string, where the functions return other things, and takes a
  string, where `set_time_limit('30')` is a `TypeError` under strict types. A cookie setting is reported only.
- **Modern string functions:** only patterns whose fix keeps the behaviour: strict comparisons only, and
  `str_ends_with()` only for a non-empty literal needle, as `substr($h, -strlen(''))` is all of `$h`. A comparison
  inside a tighter operator, as in `1 + strpos($h, $n) !== false`, isn't touched. These functions need PHP 8.0, so
  nothing is reported if phpcs's `php_version` is set to an older one.
- **`strlen()`:** only fixed where the argument is certain to be a string: a string literal, a `(string)` cast, a
  concatenation, a call to one of PHP's functions that always returns a string, such as `trim()`, or a parameter typed
  `string` that the function doesn't change. Any other may be `null` or `false`, whose `strlen()` is 0, but which isn't
  `=== ''`.
- **`array_first()` and `array_last()`** need PHP 8.5, so they're only checked when [`php_version`](../README.md#setting-the-php-version) is 8.5 or later. Only
  an element that's read is reported, not one that's assigned to, unset, checked with `isset()` or `empty()`, or taken
  by reference. As an argument of a method or of a function that isn't PHP's, it's reported without a fix, as the
  parameter may be by reference.
- **`pow()`:** an operand that isn't simple gets parentheses, as `**` binds tighter than nearly everything: `pow(-2, 2)`
  becomes `(-2) ** 2`. `pow($a, $b) ** $c` keeps its order, as `($a ** $b) ** $c`.
- **`call_user_func()`:** a string callable becomes a call to that function, fully qualified in a namespace, an array of
  `$this` and a method name becomes `$this->method()`, and a variable becomes `$callable()`. An array of any other
  variable is called as it is, as in `[$class, 'method']()`, as the variable may hold a class's name.
  `call_user_func_array()` unpacks its array. A call where an argument assigns to the callable's variable is left alone.
- **`fopen()`:** `t` is Windows-only text mode, which translates line endings there. Removing it changes what the code
  does on Windows, so it isn't fixed. `b` is PHP's default everywhere, so it isn't checked.

**Good:**

```php
$parts = [];
$count = (int) $input;
if (str_contains($name, ' ')) {
    $parts[] = $name;
}
```

**Bad:**

```php
$parts = [];
$count = intval($input);
if (strpos($name, ' ') !== false) {
    array_push($parts, $name);
}
```

**Codes:**

- `CastFunction`: `strval()`, `intval()`, `floatval()`, or `boolval()`. Fixed to a cast, as in `(int) $a`.
- `SetType`: `settype($a, 'int');`, as a statement, with a literal type. Fixed to `$a = (int) $a;`.
- `FunctionAlias`: an alias, such as `sizeof()`, `join()`, or `is_integer()`. Fixed to the main name.
- `DedicatedIniFunction`: `ini_set()` for a setting with its own function. Fixed to the function.
- `ModernStringFunction`: `strpos($h, $n) !== false`, `=== 0`, and the like. Fixed to `str_contains()`,
  `str_starts_with()`, or `str_ends_with()`.
- `ArrayFirstLast`: `$a[array_key_first($a)]`, with `php_version` 8.5 or later. Fixed to `array_first($a)`.
- `StringLength`: `strlen($a) === 0`, `!== 0`, or `> 0`. Fixed to `$a === ''` or `$a !== ''` for a certain string.
- `ArrayPush`: `array_push($a, $b);` with one value, as a statement. Fixed to `$a[] = $b;`.
- `ImplodeSeparator`: `implode($pieces)`. Fixed to `implode('', $pieces)`.
- `UnnecessarySprintf`: `sprintf('text')`, with no `%`. Fixed to `'text'`.
- `UnnecessaryPrintf`: `printf('text');`, with no `%`, as a statement. Fixed to `echo 'text';`.
- `Pow`: `pow($a, $b)`. Fixed to `$a ** $b`.
- `CallUserFunc`: `call_user_func()` or `call_user_func_array()`. Fixed to a direct call, as in `$callback($a)`.
- `FopenTextMode`: a warning for `t` in a literal `fopen()` mode. Not fixed.

---

## Jumbo.PHP.IntegerLiteral

- **From:** Jumbo, new. These are PHP-CS-Fixer's `integer_literal_case` and `octal_notation`.
- **Extra rule:** a lower-case `b`, `o`, or `x` stands out from the leading `0` and the digits, as in `0xDEADBEEF`, and
  `0o755` can't be mistaken for a decimal number. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Checks how an integer literal is written. Both fixes keep the value.

- **The case:** the prefix in lower case and hex digits in upper case: `0XFF` and `0xff` become `0xFF`, `0B101` becomes
  `0b101`, and `0O17` becomes `0o17`.
- **The octal prefix:** a legacy octal literal, `0755`, becomes `0o755`, the explicit prefix PHP 8.1 added. It isn't
  reported if a project sets [`php_version`](../README.md#setting-the-php-version) to an older one.

**Good:**

```php
$mask = 0xFF;
$mode = 0o755;
```

**Bad:**

```php
$mask = 0xff;
$mode = 0755;
```

**Codes:**

- `LiteralCase`: a prefix not in lower case, or hex digits not in upper case.
- `OctalPrefix`: a legacy octal literal, unless `php_version` is set to one before 8.1.

---

## Jumbo.PHP.LanguageConstructs

- **From:** Jumbo, new. These are PHP-CS-Fixer's `no_mixed_echo_print`, `combine_consecutive_issets`, and
  `combine_consecutive_unsets`.
- **Extra rule:** `echo` is the statement that `print` imitates, and one `isset()` or `unset()` says it once. PER Coding
  Style 3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in the code the fix would remove

Reports language constructs that have a better form, and fixes them.

- **`print`:** only as a statement. One whose value is used, as in `$a = print 'x';` or `print $a or exit();`, is left
  alone.
- **`isset()`:** only calls that are whole operands of `&&`, so `!isset($a) && isset($b)` and
  `isset($a) && isset($b) === $c` are left alone.
- **`unset()`:** only statements with nothing between them, not even a comment.

**Good:**

```php
echo 'Done';

if (isset($a, $b)) {
    unset($a, $b);
}
```

**Bad:**

```php
print 'Done';

if (isset($a) && isset($b)) {
    unset($a);
    unset($b);
}
```

**Codes:**

- `PrintStatement`: `print 'x';`, as a statement. Fixed to `echo 'x';`.
- `ConsecutiveIssets`: `isset($a) && isset($b)`. Fixed to `isset($a, $b)`.
- `ConsecutiveUnsets`: `unset($a);` then `unset($b);`. Fixed to `unset($a, $b);`.

---

## Jumbo.PHP.LowerCaseKeyword

- **From:** Jumbo, a subclass of `Generic.PHP.LowerCaseKeyword`, from PHP_CodeSniffer
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP reserved keywords and types MUST be in lower case."
- **Fixable:** yes

Requires PHP's keywords in lower case, including a property hook's name. A hook's `get` and `set` aren't on PHP's list
of reserved keywords, as they're only keywords in a hook list, but [section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) calls one "the hook keyword", and every
example writes it in lower case.

It also checks two more keywords that the Generic sniff misses: `__halt_compiler()`, and the `namespace` that starts a
name, as in `namespace\helper()`.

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

## Jumbo.PHP.NoIsNull

- **From:** Jumbo, a subclass of `PhpCollective.PHP.NoIsNull`, from [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** `=== null` reads the same as every other comparison, and needs no call. PER Coding Style 3.1 doesn't
  cover it.
- **Fixable:** yes, apart from after `!!`, or with an assignment, a named argument, a spread, a trailing comma, or a
  comment in the call, or with `!` before it and `**` or `instanceof` after

Requires `$x === null` in place of `is_null($x)`, and `$x !== null` in place of `!is_null($x)`.

The fix puts an argument with an operator that binds as loosely as `===` or more, such as `??`, a ternary, `&&`, or
`and`, in parentheses: `($a ?? $b) === null`. Without them, only `$b` would be compared with `null`.

The comparison goes in parentheses too where the code beside it binds as tightly as `===` or more, as with a cast, a `.`
or a `<`: `'x' . is_null($a)` becomes `'x' . ($a === null)`. A first-class callable, `is_null(...)`, is left alone.

**Good:**

```php
$missing = $user === null;
$isMissing = ($row['name'] ?? $default) === null;
```

**Bad:**

```php
$missing = is_null($user);
$isMissing = is_null($row['name'] ?? $default);
```

**Codes:**

- `NoIsNull`: `is_null()`.
- `DoubleNot`: `!!is_null()`. Not fixed.
- `NoInlineAssignment`: `is_null()` with an assignment in its argument. Not fixed.

---

## Jumbo.PHP.RemoveUnnecessaryCode

- **From:** Jumbo, new. The first four are PHP-CS-Fixer's `no_useless_nullsafe_operator`, and Laravel Pint's
  `no_binary_string`, `no_unneeded_braces`, and `no_useless_return`. The parentheses check replaces
  `SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses`.
- **Extra rule:** the code does nothing, so it's noise. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in the code the fix would remove

Requires code that does nothing to be removed. `$this` is never null, the `b` prefix has done nothing since PHP 6 was
dropped, braces don't make a scope in PHP, a function returns at its end anyway, `echo`, `print`, and `<?=` convert
their arguments to strings, and parentheses around a whole value group nothing.

- **Braces:** a block that isn't a control structure's, function's, or class's, including one inside a `case` body,
  followed by more of it. Braces that wrap a whole `case` body are [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration)'s. A
  block with a function or class declared in it is left alone, as the braces make the declaration conditional. The fix
  leaves the block's code indented as it was, for [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent) to fix.
- **`return;`:** only the last statement of a function or closure. One that ends a branch early is left alone.
- **A string conversion:** a `(string)` cast or `->__toString()` call around a whole argument of `echo`, `print`, or
  `<?=`, as in `echo (string) $total;`. One in a concatenation is left to [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat), which
  drops it as part of rewriting the string.
- **Parentheses:** grouping parentheses that hold a whole value, as in `$x = ($a + $b);`, `return ($a);`, or
  `foo(($a + 1))`. See [Parentheses Around a Whole Value](#parentheses-around-a-whole-value).

### Parentheses Around a Whole Value

The check goes by where the parentheses are, never by precedence. They're reported when a value starts straight before
them and ends straight after them:

| Before the `(`                                              | Example                          |
| ----------------------------------------------------------- | -------------------------------- |
| An assignment operator: `=`, `+=`, `.=`, `??=`, and so on   | `$x = ($a + $b);`                |
| `=>` of an array, a `match` arm, an arrow function, `yield` | `'k' => ($a + 1),`               |
| `return`, `echo`, `print`, `yield`, `yield from`, `throw`   | `return ($a);`                   |
| `include`, `include_once`, `require`, `require_once`        | `require_once('a.php');`         |
| `break`, `continue`                                         | `break (2);`                     |
| `<?=`                                                       | `<?= ($a) ?>`                    |
| `,`                                                         | `foo($a, ($b + 1));`             |
| `(` of a call, a control structure, or another group        | `if (($a > $b)) {`, `(($a))`     |
| `[` of an array or an index                                 | `$list[($i + 1)]`                |
| A named argument's name                                     | `foo(name: ($a + 1));`           |
| `;` in a `for` header                                       | `for ($i = 0; ($i < 9); $i++) {` |
| `case`, with the parentheses on one line                    | `case ($a + 1):`                 |

The value ends at `;`, `,`, `)`, `]`, or `?>`, at a `case`'s `:`, or at the `}` after a `match` arm.

An array key, a `match` arm's condition, and a `foreach` subject are whole values too:

```php
$sizes = [($small) => 1];
$label = match (true) {
    ($size > 1) => 'many',
    default => 'one',
};
foreach (($items) as $item) {
    run($item);
}
```

These are left alone:

- **Beside any other operator,** as in `($a + $b) * $c`, `!($a)`, or a ternary's parts, and before `->`, `::`, `(`, or
  `[`, where they hold part of a value.
- **Starting with an attribute block.** [`Jumbo.Attributes.AttributeLayout`](Attributes.md#jumboattributesattributelayout) adds them to give a closure's attribute a
  line of its own.
- **With `and`, `or`, or `xor` straight inside.** They bind more loosely than `=`, so `$x = ($a and $b);` isn't
  `$x = $a and $b;`. The same goes for a `yield` with a key, as in `$x = (yield $k => $v);`.
- **A `case` condition split over lines,** which [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration) requires.
- **`exit()` and `die()`,** which PER says SHOULD have them, as [`Universal.PHP.RequireExitDieParentheses`](#universalphprequireexitdieparentheses) checks. The
  same goes for `clone()`.
- **A key or a `match` arm's condition with a `yield` or an arrow function straight inside,** which would take the `=>`
  after it as its own: `[(yield $a) => 1]` isn't `[yield $a => 1]`.
- **A statement that's only `(...)`.**

The fix removes both parentheses and the white space just inside them, line breaks included, and adds a space after a
keyword, so `echo('x')` becomes `echo 'x'`. A comment just inside stays where it is. A value still split over lines is
then laid out by [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat).

**Good:**

```php
$total = $price + $tax;
$area = ($width + $margin) * $height;
echo $total;
```

**Bad:**

```php
$total = ($price + $tax);
$next = $items[($index + 1)];
echo($total);
```

**Codes:**

- `NullsafeThis`: `$this?->`. Fixed to `$this->`.
- `BinaryString`: a `b` prefix on a string, as in `b'abc'`.
- `UnnecessaryBraces`: braces around a block on its own.
- `UnnecessaryReturn`: `return;` at the end of a function.
- `UnnecessaryStringConversion`: a `(string)` or `->__toString()` around an argument of `echo`, `print`, or `<?=`.
- `UnnecessaryParentheses`: grouping parentheses that hold a whole value.

---

## Jumbo.PHP.RequireCloneParentheses

- **From:** Jumbo, new
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls), which says `clone()` SHOULD always be called with parentheses, as it's a
  function as of PHP 8.5
- **Fixable:** yes, when the operand is a variable, variable variable, name, `new` expression, `match`, or another
  `clone`, followed by any `->`, `?->`, `::`, `[]`, or call, unless a comment is between `clone` and what it clones

A warning for `clone` without parentheses, such as `clone $a`, or with parentheses that hold only part of what's cloned,
such as `clone($a)->b`. As it's a SHOULD, it's a warning. No inherited sniff checks it.

- **Part of the operand:** PHP reads `clone($a)->b` as a clone of `$a->b`, so those parentheses only group `$a`, and
  `clone` has none of its own. The fix makes the parentheses hold everything that's cloned: `clone($a->b)`. When what's
  inside isn't a simple expression, it keeps its parentheses, so `clone($a + $b)->c` becomes `clone(($a + $b)->c)`. A
  member's name may be in braces, as in `->{$name}`.
- **A space before the parentheses,** as in `clone ($a)`, is reported by [`Jumbo.Functions.FunctionCallLayout`](Functions.md#jumbofunctionsfunctioncalllayout), as for
  any other call.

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

---

## Jumbo.PHP.RequireExplicitAssertion

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.PHP.RequireExplicitAssertion`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** an `assert()` is checked, where a `@var` is only a claim. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, unless the `@var` has a description

Requires an `assert()` after an assignment, in place of an inline `@var` before it. An `assert()` is checked whenever
assertions are on, where a `@var` is only a claim. A type that `assert()` can't express, such as `list<int>`, keeps its
`@var`.

The Slevomat sniff's fix deletes a description, as in `/** @var User $user The signed-in user. */`. The subclass reports
that one without a fix. Any other text in the docblock stays.

**Good:**

```php
$user = $repository->find($id);
assert($user instanceof User);
```

**Bad:**

```php
/** @var User $user */
$user = $repository->find($id);
```

**Codes:**

- `RequiredExplicitAssertion`: an inline `@var` that could be an `assert()`.

**Settings:**

| Property                    | Default | Description                                      |
| --------------------------- | ------- | ------------------------------------------------ |
| `enableIntegerRanges`       | `false` | Assert an integer range, such as `positive-int`  |
| `enableAdvancedStringTypes` | `false` | Assert a string type, such as `non-empty-string` |
