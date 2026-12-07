# Jumbo: PHP

The PHP sniffs Jumbo adds to [PERCS31's](../PERCS31/PHP.md), which all run in Jumbo too. PER Coding Style has no rule
for any of these. Most are about which language feature or function to use: the safer, clearer, or more current form,
fixed where the fix is certain to keep what the code does.

Back to [Jumbo](Index.md).

---

## Generic.PHP.BacktickOperator

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows the backtick operator, as in `` `ls -la` ``, which PHP 8.5 deprecates. Call `shell_exec()` instead.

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

## Generic.PHP.DeprecatedFunctions

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows a call to a native function that PHP marks deprecated, such as `strftime()`. The list comes from the PHP that
runs phpcs, so it grows with each PHP version.

> [!TIP]
> Run phpcs on the newest PHP the project supports, to catch every deprecation it will meet.

**Codes:**

- `Deprecated`: a call to a deprecated function.

---

## Generic.PHP.DisallowRequestSuperglobal

- **From:** PHP_CodeSniffer, Generic standard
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

## Generic.PHP.DiscourageGoto

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

A warning for `goto`, and for its labels.

**Codes:**

- `Found`: a warning for `goto` or a label.

---

## Generic.PHP.ForbiddenFunctions

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows `extract()`, which creates variables from an array's keys, so a reader can't tell where they come from. Jumbo
replaces the sniff's default list, `sizeof()` and `delete()`, as [`Jumbo.PHP.FunctionCalls`](#jumbophpfunctioncalls)
fixes an alias.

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

| Property             | Default                                  | Jumbo           | Description                                            |
| -------------------- | ---------------------------------------- | --------------- | ------------------------------------------------------ |
| `forbiddenFunctions` | `sizeof` => `count`, `delete` => `unset` | `extract` alone | Each function, with the one to call instead, or `null` |
| `error`              | `true`                                   |                 | Report an error; `false` gives a warning               |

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

## Squiz.PHP.Eval

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no

A warning for `eval()`, which runs a string as code. It's hard to read and test, and a security risk if any of the
string comes from outside.

**Codes:**

- `Discouraged`: a warning for `eval()`.

---

## Squiz.PHP.GlobalKeyword

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** no

Disallows the `global` statement. A function that reads a global depends on state a reader can't see from its
signature. Pass the value in instead.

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

## Universal.PHP.NoFQNTrueFalseNull

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes

Disallows a leading backslash on `true`, `false`, and `null`. They're keywords, so the backslash does nothing.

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
- **Fixable:** yes

Requires one statement in a short echo tag. A tag with more becomes `<?php echo`.

**Good:**

```php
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

## SlevomatCodingStandard.PHP.DisallowDirectMagicInvokeCall

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows calling `__invoke()` by name. An invokable object is called like a function.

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

## SlevomatCodingStandard.PHP.RequireExplicitAssertion

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires an `assert()` after an assignment, in place of an inline `@var` before it. An `assert()` is checked whenever
assertions are on, where a `@var` is only a claim. A type that `assert()` can't express, such as `list<int>`, keeps its
`@var`.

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

---

## SlevomatCodingStandard.PHP.ShortList

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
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

## PhpCollective.PHP.NoIsNull

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Fixable:** yes, apart from after `!!`, or with an assignment in the argument

Requires `$x === null` in place of `is_null($x)`, and `$x !== null` in place of `!is_null($x)`.

**Good:**

```php
$missing = $user === null;
```

**Bad:**

```php
$missing = is_null($user);
```

**Codes:**

- `NoIsNull`: `is_null()`.
- `DoubleNot`: `!!is_null()`. Not fixed.
- `NoInlineAssignment`: `is_null()` with an assignment in its argument. Not fixed.

---

## PhpCollective.PHP.NotEqual

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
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
- **Fixable:** partly: `InCondition`, `InStatement`, and `InExpression`, where it's safe

Checks where an assignment is: one in a condition, which may be a typo for a comparison, and one inside a statement or a
larger expression, which is easy to miss. `if ($a = 1)` is usually a typo for `if ($a == 1)`, the problem Yoda
conditions were meant to solve, without dictating operand order. See
[Yoda-style Comparisons](../../README.md#yoda-style-comparisons).

Each place has its own code, and a property to turn its check off. All are on by default. An assignment in a `for`
loop's first or last part, a default value, a property's declaration, or after a ternary's `?` or `:` is allowed.

It replaces:

- `Generic.CodeAnalysis.AssignmentInCondition`, whose `Found` and `FoundInWhileCondition` codes are `InCondition` and
  `InWhileCondition`. It has no fix.
- `Squiz.PHP.DisallowMultipleAssignments`, whose `Found` code is split into `InStatement` and `InExpression`, and whose
  `FoundInControlStructure` code is `InCondition`'s. It has no fix, and reported an assignment in an `if` condition as
  Generic's sniff did.
- `Jumbo.ControlStructures.AssignmentInCondition` and `Jumbo.PHP.DisallowMultipleAssignments`, which replaced those two
  for a while, merged here.

### The Fixes

- **`InCondition`:** the assignment moves to a statement before the structure, leaving its variable in the condition.
  That's only done where it always runs, and runs first:
  - in an `if`, `switch`, or `match`, not a `while`, `for`, `elseif`, or `case`
  - in an `if` or `switch` that starts its statement, so not `else if`, or a `match` that starts it or follows
    `return` or `$variable =`
  - when it's the whole condition, or its leftmost operand, so not after `&&`, `||`, or `??`, which may skip it
  - to a plain variable, which takes its place, as reading anything else again could have a side effect
  - with no comment in its value
- **`InStatement`:** the assignment moves to a statement before, leaving its variable in its place, so
  `return $total = 5;` becomes `$total = 5;`, then `return $total;`. That's only done where:
  - the keyword starts a statement of its own line, ending with `;`, so not `$x = yield $v = 1;` or a `match` arm's
    `throw`
  - the target is a plain variable, so reading it again gives the value assigned
  - the value ends at the `;`, or at a comma in `echo`, not at `and`, `or`, or `xor`
  - it's a plain `=`, not `= &`, and there's no comment in it
- **`InExpression`:** a chain is split from the innermost out, so `$a = $b = foo();` becomes `$b = foo();`, then
  `$a = $b;`. That's only done for a chain that's a whole statement, on lines of its own, where:
  - every target but the first is a plain variable, so reading it again gives the value assigned, as a property can go
    through a hook or `__set()`
  - the first target is a variable, or a property read through names only, so nothing in it runs before the value where
    it ran after
  - there's no comment between the targets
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

## Jumbo.PHP.BuiltInNameCase

- **From:** Jumbo, new. These are PHP-CS-Fixer's `class_reference_name_casing` and Laravel Pint's
  `magic_method_casing`.
- **Fixable:** yes

Requires the names PHP defines for classes and magic methods to be written in their own case. PHP ignores the case of
class and method names, but a reader and a search don't, and the documented case is what everyone knows. A function's
name is [`Squiz.PHP.LowercasePHPFunctions`](#squizphplowercasephpfunctions)'s.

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

## Jumbo.PHP.DisallowInvisibleCharacters

- **From:** Jumbo, new
- **Fixable:** mostly: not in a name or inline HTML, or where a string can't hold an escape

Disallows any invisible or non-printable character but a space, a line feed, and a carriage return. An invisible
character can hide what code does. A bidirectional control can make code read differently from how it runs ("Trojan
Source"), and a no-break or zero-width space looks like a space, or like nothing, in an editor and a diff. No inherited
sniff covers them all: `Generic.WhiteSpace.DisallowTabIndent` only checks indents, and the line endings sniff only line
ends.

By Unicode category, it reports:

- **Control characters** (`Cc`) but a line feed and a carriage return: a tab, form feed, NUL, and the rest.
- **Format characters** (`Cf`): a zero-width space, joiner, or non-joiner, a soft hyphen, a byte order mark inside the
  file, and the bidirectional controls.
- **Separators** (`Zs`, `Zl`, `Zp`) but a space: a no-break, thin, or em space, and the line and paragraph separators.

A byte order mark at the very start of the file is left to
[`Generic.Files.ByteOrderMark`](../PERCS31/Files.md#genericfilesbyteordermark), and a carriage return to
[`Jumbo.Files.LineEndings`](../PERCS31/Files.md#jumbofileslineendings).

### The Fix

- **A double-quoted string or a heredoc:** an escape, such as `\t`, `\0`, `\x1F`, or `\u{00A0}`, which keeps the value.
  One inside or straight after an interpolated variable is reported only.
- **A single-quoted string or a nowdoc:** these can't hold an escape, so the string becomes double-quoted, or the nowdoc
  a heredoc, if it has no `$` or `\` that would then mean something. Otherwise it's reported only, as is a single-quoted
  string over several lines.
- **Code or a comment:** a space, or nothing for a character with no width. A tab becomes spaces to the next tab stop,
  so the fix agrees with `Generic.WhiteSpace.DisallowTabIndent`, which reports some of the same tabs.
- **A name or inline HTML:** reported only, as a fix would change the name, or the output.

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

| Property    | Default | Description                                                                |
| ----------- | ------- | -------------------------------------------------------------------------- |
| `allowTabs` | `false` | Allow a tab outside a string, to indent with tabs. A tab in a string isn't |

---

## Jumbo.PHP.EmbeddedPhp

- **From:** Jumbo, a fork of `Squiz.PHP.EmbeddedPhp`, from PHP_CodeSniffer
- **Fixable:** yes, apart from a short echo tag over several lines, as the right rewrite is a judgement call

Sets the layout of a PHP block over several lines in a file with markup. A file containing only PHP isn't checked, as
[`Jumbo.Files.ClosingTag`](../PERCS31/Files.md#jumbofilesclosingtag) removes its closing tags. PER doesn't set this layout, and PERCS31 allows the code level with
the tags, or one level past them. The Squiz sniff skips a file's first tag, so a file with one block wouldn't be
checked, and it requires a semicolon that PER's own `<?php declare(strict_types=1) ?>` doesn't have. Its fix also splits
markup from the tags, which changes the HTML's whitespace.

### A Block Over Several Lines

- Nothing comes after `<?php` on its line, and nothing comes before `?>` on its line, except an indent.
- With nothing but an indent before `<?php`, the code directly inside is level with the tag.
- With markup before `<?php`, the code is indented one level past that line.
- The code is always at a whole number of levels, so after a tag, or a line of markup, indented by 1 to 3 spaces, it's
  indented by 4. [`Jumbo.WhiteSpace.ScopeIndent`](../PERCS31/WhiteSpace.md#jumbowhitespacescopeindent) wants the same.
  The markup's own indent isn't checked.
- `?>` is level with the line `<?php` is on. Markup may follow it.
- A blank line just inside the tags is allowed.

### Tags on One Line

- A tag on one line is exempt, such as `<?php foo(); ?>` or `<?php declare(strict_types=1) ?>`, unless it's empty, as
  in `<?php ?>`, or only echoes. A last block with no `?>` is exempt too.
- An empty block is removed, whether it's on one line or several.
- A short echo tag must be on one line, with no semicolon before its `?>`, which is redundant there: `<?= $x; ?>`
  becomes `<?= $x ?>`.
- A tag on one line that holds only an `echo` becomes a short echo tag: `<?php echo $x; ?>` becomes `<?= $x ?>`, as
  PHP-CS-Fixer's `echo_tag_syntax` does with `format: short`. A tag with more stays `<?php`, as
  [`Universal.PHP.OneStatementInShortEchoTag`](#universalphponestatementinshortechotag) requires. `<?=` is always
  available, since PHP 5.4.

**Good:**

```php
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
- **Fixable:** mostly: all but `FopenTextMode` and a cookie's `ini_set()`

Reports calls to PHP's functions that have a better form, and fixes them where the fix is certain to keep what the code
does.

Only calls to PHP's global functions are checked. An unqualified name that a `use function` statement imports from
elsewhere, or that the file declares a function by, is left alone. So is a first-class callable, as in `strlen(...)`,
or a partial function application, as in `intval(?)` (PHP 8.6), as neither has argument values. Language constructs,
such as `die` and `print`, are [`Jumbo.PHP.LanguageConstructs`](#jumbophplanguageconstructs)'.

### The Details

- **Casts:** a call with a base, as in `intval($a, 16)`, is left alone. An argument that isn't simple gets parentheses:
  `(string) ($a + 1)`.
- **Aliases:** from [PHP's list of function aliases](https://www.php.net/manual/en/aliases.php).
- **`ini_set()`:** for `max_execution_time` (`set_time_limit()`), `error_reporting`, `date.timezone`
  (`date_default_timezone_set()`), `include_path` (`set_include_path()`), `bcmath.scale` (`bcscale()`),
  `ignore_user_abort`, `mbstring.language`, `.substitute_character`, and `.regex_encoding`, and `session.name`,
  `.save_path`, `.cache_limiter`, and `.cookie_*`. It's only fixed as a statement, with a literal value converted to the
  function's type. `ini_set()` returns the old value as a string, where the functions return other things, and takes a
  string, where `set_time_limit('30')` is a `TypeError` under strict types. A cookie setting is reported only.
- **Modern string functions:** only patterns whose fix keeps the behaviour: strict comparisons only, and
  `str_ends_with()` only for a non-empty literal needle, as `substr($h, -strlen(''))` is all of `$h`. A comparison
  inside a tighter operator, as in `1 + strpos($h, $n) !== false`, isn't touched.
- **`array_first()` and `array_last()`** need PHP 8.5, so phpcs's `php_version` must be set, as in
  `<config name="php_version" value="80500"/>`.
- **`pow()`:** an operand that isn't simple gets parentheses, as `**` binds tighter than nearly everything: `pow(-2, 2)`
  becomes `(-2) ** 2`. `pow($a, $b) ** $c` keeps its order, as `($a ** $b) ** $c`.
- **`call_user_func()`:** a string callable becomes a call to that function, fully qualified in a namespace, an array of
  a variable and a method name becomes `$object->method()`, and a variable becomes `$callable()`.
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
- `StringLength`: `strlen($a) === 0`, `!== 0`, or `> 0`. Fixed to `$a === ''` or `$a !== ''`.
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
- **Fixable:** yes

Checks how an integer literal is written. A lower-case `b`, `o`, or `x` stands out from both the leading `0` and the
digits, as in `0xDEADBEEF`, and `0o755` can't be mistaken for a decimal number. Both fixes keep the value.

- **The case:** the prefix in lower case and hex digits in upper case: `0XFF` and `0xff` become `0xFF`, `0B101` becomes
  `0b101`, and `0O17` becomes `0o17`.
- **The octal prefix:** a legacy octal literal, `0755`, becomes `0o755`, the explicit prefix PHP 8.1 added. That's only
  done when phpcs's `php_version` is 8.1 or later, as in `<config name="php_version" value="80100"/>`, as the project
  may support an older PHP.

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
- `OctalPrefix`: a legacy octal literal, with `php_version` 8.1 or later.

---

## Jumbo.PHP.LanguageConstructs

- **From:** Jumbo, new. These are PHP-CS-Fixer's `no_alias_language_construct_call`, `no_mixed_echo_print`,
  `combine_consecutive_issets`, and `combine_consecutive_unsets`.
- **Fixable:** yes, unless a comment is in the code the fix would remove

Reports language constructs that have a better form, and fixes them. `exit` is the main name and `die` its alias, `echo`
is the statement `print` imitates, and one `isset()` or `unset()` says it once.

- **`print`:** only as a statement. One whose value is used, as in `$a = print 'x';`, is left alone.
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

- `DieAlias`: `die`. Fixed to `exit`.
- `PrintStatement`: `print 'x';`, as a statement. Fixed to `echo 'x';`.
- `ConsecutiveIssets`: `isset($a) && isset($b)`. Fixed to `isset($a, $b)`.
- `ConsecutiveUnsets`: `unset($a);` then `unset($b);`. Fixed to `unset($a, $b);`.

---

## Jumbo.PHP.RemoveUnnecessaryCode

- **From:** Jumbo, new. The first four are PHP-CS-Fixer's `no_useless_nullsafe_operator`, and Laravel Pint's
  `no_binary_string`, `no_unneeded_braces`, and `no_useless_return`. The parentheses check replaces
  `SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses`.
- **Fixable:** mostly: all but `MaskedCatch`, unless a comment is in the code the fix would remove

Requires code that does nothing to be removed. `$this` is never null, the `b` prefix has done nothing since PHP 6 was
dropped, braces don't make a scope in PHP, a function returns at its end anyway, an earlier `catch` takes a masked type
first, `echo`, `print`, and `<?=` convert their arguments to strings, and parentheses around a whole value group
nothing.

- **Braces:** a block that isn't a control structure's, function's, or class's, including one inside a `case` body,
  followed by more of it. Braces that wrap a whole `case` body are
  [`Jumbo.ControlStructures.SwitchDeclaration`](../PERCS31/ControlStructures.md#jumbocontrolstructuresswitchdeclaration)'s.
  A block with a function or class declared in it is left alone, as the braces make the declaration conditional. The
  fix leaves the block's code indented as it was, for the indent sniff to fix.
- **`return;`:** only the last statement of a function or closure. One that ends a branch early is left alone.
- **A masked catch:** a type in a `catch` that an earlier `catch` in the same `try` already catches: `Throwable`, the
  same class, or a parent class or interface of it, alone or in a union. When every type in a `catch` is masked, the
  `catch` can never run. Only PHP's own classes have a parent that can be known, as a sniff can't load the code that
  declares the rest. It isn't fixed, as its code was usually meant to run, with the catches in the wrong order, so a
  person decides whether to reorder or remove them. It replaces `SlevomatCodingStandard.Exceptions.DeadCatch`, which
  only finds a `catch` after one for `Throwable`.
- **A string conversion:** a `(string)` cast or `->__toString()` call around a whole argument of `echo`, `print`, or
  `<?=`, as in `echo (string) $total;`. One in a concatenation is left to
  [`Jumbo.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#jumboformattingexpressionformat), which drops it as
  part of rewriting the string.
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
- **Starting with an attribute block.** [`Jumbo.Attributes.AttributeLayout`](../PERCS31/Attributes.md#jumboattributesattributelayout) adds them to give a closure's attribute a
  line of its own.
- **With `and`, `or`, or `xor` straight inside.** They bind more loosely than `=`, so `$x = ($a and $b);` isn't
  `$x = $a and $b;`. The same goes for a `yield` with a key, as in `$x = (yield $k => $v);`.
- **A `case` condition split over lines,** which [`Jumbo.ControlStructures.SwitchDeclaration`](../PERCS31/ControlStructures.md#jumbocontrolstructuresswitchdeclaration) requires.
- **`exit()` and `die()`,** which PER says SHOULD have them, as
  [`Universal.PHP.RequireExitDieParentheses`](../PERCS31/PHP.md#universalphprequireexitdieparentheses) checks. The same goes for `clone()`.
- **A key or a `match` arm's condition with a `yield` or an arrow function straight inside,** which would take the
  `=>` after it as its own: `[(yield $a) => 1]` isn't `[yield $a => 1]`.
- **A statement that's only `(...)`.**

The fix removes both parentheses and the white space just inside them, line breaks included, and adds a space after a
keyword, so `echo('x')` becomes `echo 'x'`. A comment just inside stays where it is. A value still split over lines is
then laid out by [`Jumbo.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#jumboformattingexpressionformat).

**Good:**

```php
try {
    $this->load();
} catch (JsonException $e) {
    $this->log($e);
} catch (Exception $e) {
    $this->fail($e);
}

$total = $price + $tax;
$area = ($width + $margin) * $height;
echo $total;
```

**Bad:**

```php
try {
    $this->load();
} catch (Exception $e) {
    $this->fail($e);
} catch (JsonException $e) {
    $this->log($e);
}

$total = ($price + $tax);
$next = $items[($index + 1)];
echo($total);
```

**Codes:**

- `NullsafeThis`: `$this?->`. Fixed to `$this->`.
- `BinaryString`: a `b` prefix on a string, as in `b'abc'`.
- `UnnecessaryBraces`: braces around a block on its own.
- `UnnecessaryReturn`: `return;` at the end of a function.
- `MaskedCatch`: a type in a `catch` that an earlier `catch` already catches. Not fixed.
- `UnnecessaryStringConversion`: a `(string)` or `->__toString()` around an argument of `echo`, `print`, or `<?=`.
- `UnnecessaryParentheses`: grouping parentheses that hold a whole value.
