# Files

The sniffs that check a file as a whole: its encoding, line endings, line length, PHP tags, and header, for [Section 2](https://www.php-fig.org/per/coding-style/#2-general)
and [Section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements) of PER Coding Style 3.1, and, as extra rules, its permissions, merge conflict markers, and functions
declared beside a class.

To change the line length, which several sniffs use, see [Changing the Line Length](../README.md#changing-the-line-length).

Back to [Jumbo](Index.md).

---

## PSR12.Files.OpenTag

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "When the opening `<?php` tag is on the first
  line of the file, it MUST be on its own line with no other statements unless it is a file containing markup outside of
  PHP opening and closing tags."
- **Fixable:** yes

Requires a PHP-only file's opening `<?php` to be alone on its line, with no code or comment after it. A file with markup
may have code after it, as section 3 allows.

**Good:**

```php
<?php

declare(strict_types=1);

echo 'Hello';
```

**Bad:**

```php
<?php echo 'Hello';
```

**Codes:**

- `NotAlone`: anything after the opening tag on the first line, even a comment.

---

## Generic.Files.ByteOrderMark

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "PHP code MUST use only UTF-8 without BOM"
- **Fixable:** no

Disallows a byte order mark at the start of a file. PHP outputs it, as it comes before the `<?php`, so it can break
headers. [`Jumbo.Files.Encoding`](#jumbofilesencoding) checks the rest of the encoding.

No examples, as a byte order mark is invisible.

**Codes:**

- `Found`: a UTF-8 byte order mark.

---

## Generic.Files.ExecutableFile

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches a permission left over from a copy or a checkout, as a PHP file that isn't a script is never
  run on its own. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a PHP file with its executable permission set. A class or template file is never run on its own, so the
permission is usually left over from a copy or a checkout.

**Codes:**

- `Executable`: a file with its executable permission set.

> [!TIP]
> A script that's meant to be run, as in `bin/`, can be excluded in your `phpcs.xml`:
>
> ```xml
> <rule ref="Generic.Files.ExecutableFile">
>     <exclude-pattern>bin/*</exclude-pattern>
> </rule>
> ```

---

## Generic.VersionControl.GitMergeConflict

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** catches a merge left unfinished. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a merge conflict marker left in a file. In code, a marker is a parse error, but in a comment, heredoc, nowdoc,
or inline HTML, PHP accepts it, so it could go unnoticed.

**Bad:**

```php
/*
<<<<<<< HEAD
The old summary.
=======
The new summary.
>>>>>>> main
 */
```

**Codes:**

- `OpenerFound`: a `<<<<<<<` marker.
- `DelimiterFound`: a `=======` marker.
- `CloserFound`: a `>>>>>>>` marker.

---

## Universal.Files.SeparateFunctionsFromOO

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** catches a likely bug, a function that isn't loaded when it's called. PER Coding Style 3.1 doesn't
  cover it.
- **Fixable:** no

Disallows functions declared in the same file as a class, interface, trait, or enum. A class's file is loaded by the
autoloader, but only when the class is first used, so a function beside it may not exist when it's called. A file of
functions can be loaded by Composer's `files` autoloading instead.

**Good:** `final class Thing {}` in `Thing.php`, and `function helper(): void {}` in `functions.php`.

**Bad:**

```php
// Thing.php
function helper(): void {}

final class Thing {}
```

**Codes:**

- `Mixed`: a file with both functions and an OO structure.

---

## Jumbo.Files.ClosingTag

- **From:** Jumbo, new. It replaces `PSR2.Files.ClosingTag`, which only checks a file's last closing tag.
- **PER-CS:** [2.2 Files](https://www.php-fig.org/per/coding-style/#22-files): "The closing `?>` tag MUST be omitted from files containing only PHP"
- **Extra rule:** no `?>` at the end of a file with markup either, which PER allows (`checkFilesWithMarkup`), so a file
  never ends with output that's easy to miss, such as a blank line after the last `?>`.
- **Fixable:** yes. Blank lines after a `?>` that ends a file with markup are removed first, by
  [`Jumbo.Files.EndFileNewline`](#jumbofilesendfilenewline), as PHP outputs them, and wouldn't with the `?>` gone.

Disallows every `?>` in a file containing only PHP. Anything after a `?>`, even a line break, is output, which can break
headers or a download.

A file contains only PHP when nothing is outside its PHP tags, apart from a shebang line. White space outside the tags
is markup, as PHP outputs it: before the first opening tag, between two blocks, or after the last `?>`. So a file with
any is one with markup, and may keep its closing tags. A byte order mark before the first opening tag isn't counted, as
[`Generic.Files.ByteOrderMark`](#genericfilesbyteordermark) reports it. The line break straight after a `?>` is part of the tag, so a file that ends
with `?>` and a line break contains only PHP.

With `checkFilesWithMarkup`, a file with markup may not end with a `?>` either. A file that ends in markup has no `?>`
at its end, so it passes.

A `?>` straight before another opening tag is reported too, as in a file that's only `<?= $a ?>` lines. PHP reads `?>`
as a `;`, and takes one line break after it as part of the tag, so nothing is output between the two blocks. The fix
joins them:

- The `?>` becomes a line break, with a `;` after the code before it where one is needed.
- The opening tag after it goes, and `<?=` becomes `echo`.
- A `<?=` that opens the file's first block becomes `<?php echo`.

**Good:**

```php
<?php

declare(strict_types=1);

echo $title;
echo $body;
```

**Bad:**

```php
<?= $title ?>
<?php echo $body ?>
```

**Codes:**

- `NotAllowed`: a `?>` in a file containing only PHP.
- `EndsFileWithMarkup`: a `?>` at the end of a file with markup. Only with `checkFilesWithMarkup`.

**Settings:**

| Property               | Default | Description                                     |
| ---------------------- | ------- | ----------------------------------------------- |
| `checkFilesWithMarkup` | `true`  | Also report a `?>` that ends a file with markup |

---

## Jumbo.Files.DeclareStatement

- **From:** Jumbo, a fork of `PSR12.Files.DeclareStatement`, from PHP_CodeSniffer 4.0.4. A subclass wouldn't work, as
  the original's checks are in one method that assumes one directive.
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "Declare statements MUST NOT contain any spaces
  inside the parentheses", and "Block declare statements are allowed and MUST be formatted as below"
- **Extra rule:** `declare(strict_types=1)` in every file, with `requireStrictTypes`, which is off by default, so PHP
  doesn't silently coerce scalar types. PER Coding Style 3.1 doesn't require it.
- **Fixable:** yes, apart from a file that starts with a byte order mark

Checks the format of a declare statement: no spaces inside the parentheses or before the `;`, a lower-case directive,
and a block declare's braces. It keeps the PSR-12 sniff's codes and messages. It also checks that a file declares
`strict_types` once at most.

- **Each directive is checked in turn,** with any value, as in `declare(encoding='UTF-8',ticks=1);`.
- **A directive's name in upper or mixed case**, as in `declare(STRICT_TYPES=1);`, is reported, and fixed. PHP accepts
  any case, but the spec writes what PHP defines in lower case. See [The Case of a Directive](JudgementCalls.md#the-case-of-a-directive).
- **A block declare's `}`** is checked by [`Jumbo.WhiteSpace.ScopeClosingBrace`](WhiteSpace.md#jumbowhitespacescopeclosingbrace), which puts it on a new line, and
  [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), which lines it up.
- **The alternative syntax**, as in `declare(ticks=1):`, is reported by
  [`Universal.ControlStructures.DisallowAlternativeSyntax`](ControlStructures.md#universalcontrolstructuresdisallowalternativesyntax).

### `strict_types`

The `strict_types` directive is checked in the declare statements that start a file, in any case:

- **A file has one declaration at most.** PHP accepts more, and turns strict types on if any of them sets 1. See
  [A Repeated `strict_types` Declaration](JudgementCalls.md#a-repeated-strict_types-declaration).
  - One with the first's value is reported as `DuplicateStrictTypes`, and removed.
  - One with a different value is reported as `ConflictingStrictTypes`, and removed, and the first is set to 1, which
    keeps the file strict.
  - Only the directive is removed from a statement with others, so a second `declare(strict_types=1,ticks=1);` becomes
    `declare(ticks=1);`. A PHP block left empty is removed too.
  - One with a comment inside its parentheses isn't fixed.
- **`requireStrictTypes`**, off by default, makes `declare(strict_types=1)` required in every file, and fixes it. PER
  doesn't require it. It's off by default, as strict types stop PHP coercing scalars in calls and returns, so code that
  ran before can throw a `TypeError`, as `strlen(12345)` does. Turn it on once a project is ready for them, then run its
  tests.
  - `strict_types=0` is reported as `DisabledStrictTypes`, and fixed to `strict_types=1`.
  - No declaration is reported as `MissingStrictTypes`. The fix adds `declare(strict_types=1);`, a statement of its own,
    before any other declare statements, as adding the directive to a block declare is a fatal error. With none, it goes
    after the file docblock, or the opening tag.
  - In a file with markup, or one that starts with `<?=`, the message says the declaration goes on the first line, and
    the fix adds `<?php declare(strict_types=1) ?>` there, or after a shebang line, which PHP skips. In a file of only
    PHP, [`Jumbo.Files.ClosingTag`](#jumbofilesclosingtag) then joins the blocks into the usual header.
  - A file that starts with a byte order mark isn't fixed, as PHP outputs the mark, so a declaration after it is a fatal
    error.

Where the declaration goes is checked by [`Jumbo.Files.FileHeader`](#jumbofilesfileheader). The setting replaces
`SlevomatCodingStandard.TypeHints.DeclareStrictTypes`, which only reads the first declare statement.

### Examples and Codes

**Good:**

```php
<?php

declare(ticks=1,strict_types=1);
```

**Bad:**

```php
<?php

declare( ticks=1, STRICT_TYPES=1 ) ;
```

```php
<?php

declare(strict_types=1);
declare(strict_types=1,ticks=1);
```

**Codes:**

- `SpaceFoundAfterDeclare`: a space between `declare` and `(`.
- `SpaceFoundBeforeDirective` and `SpaceFoundAfterDirective`: a space each side of a directive's name, after the `(` or
  a comma, or before the `=`.
- `SpaceFoundBeforeDirectiveValue` and `SpaceFoundAfterDirectiveValue`: a space each side of a directive's value.
- `SpaceFoundBeforeSemicolon`: a space between the `)` and the `;`.
- `BodyNotInBraces`: a block declare's body with no braces, as in `declare(ticks=1) run();`. Not fixed.
- `DirectiveNotLowercase`: a directive's name not in lower case.
- `ExtraSpaceFoundAfterBracket`: not one space between a block declare's `)` and `{`.
- `CodeFoundAfterCurlyBracket`: code after a block declare's `{` on its line.
- `CloseTagOnNewLine`: a `?>` that ends a declare statement on a line of its own.
- `CloseBracketNotAligned`: a block declare's `}` not level with `declare`. Excluded in Jumbo.
- `DuplicateStrictTypes`: a `strict_types` declaration after the file's first, with the same value.
- `ConflictingStrictTypes`: one after the file's first, with a different value.
- `MissingStrictTypes`: no `strict_types` declaration, with `requireStrictTypes`.
- `DisabledStrictTypes`: `strict_types=0`, with `requireStrictTypes`.

**Settings:**

| Property             | Default | Description                                         |
| -------------------- | ------- | --------------------------------------------------- |
| `requireStrictTypes` | `false` | Require and fix `declare(strict_types=1)` in a file |

> [!TIP]
> To require strict types, turn `requireStrictTypes` on in your ruleset, run phpcbf, then run your tests:
>
> ```xml
> <rule ref="Jumbo.Files.DeclareStatement">
>     <properties>
>         <property name="requireStrictTypes" value="true"/>
>     </properties>
> </rule>
> ```

---

## Jumbo.Files.Encoding

- **From:** Jumbo, new
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/#22-character-encoding): "PHP code MUST use only UTF-8 without BOM"
- **Fixable:** no, as the file's real encoding can't be known

Requires a file to be encoded in UTF-8. The file is reported once, at the first line with bytes that aren't valid UTF-8.
Convert it with a tool such as `iconv -f ISO-8859-1 -t UTF-8`.

[`Generic.Files.ByteOrderMark`](#genericfilesbyteordermark) reports a byte order mark.

No examples, as this page can't show bytes that aren't UTF-8.

**Codes:**

- `NotUtf8`: bytes that aren't valid UTF-8.

---

## Jumbo.Files.EndFileNewline

- **From:** Jumbo, new. It replaces `PSR2.Files.EndFileNewline`, which skips any file with markup.
- **PER-CS:** [2.2 Files](https://www.php-fig.org/per/coding-style/#22-files): "All PHP files MUST end with a non-blank line, terminated with a single LF"
- **Fixable:** yes

Requires a file to end with exactly one line break, after its last line, with no blank lines after it.

In a file that ends in markup, PHP outputs that white space, so the fix changes the output. It's fixed all the same, as
output that needs a blank line at its end, or no line break, is an edge case. See [White Space Outside the PHP Tags](JudgementCalls.md#white-space-outside-the-php-tags).

A file with `__halt_compiler()` isn't checked, as it ends with data, not code or markup. See
[The End of a File With `__halt_compiler()`](JudgementCalls.md#the-end-of-a-file-with-__halt_compiler).

No examples, as the line breaks at the end of a file don't show in one.

**Codes:**

- `NoneFound`: no line break after the last line.
- `TooMany`: blank lines at the end of the file.

---

## Jumbo.Files.FileHeader

- **From:** Jumbo, a subclass of `PSR12.Files.FileHeader`, from PHP_CodeSniffer
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "The header of a PHP file may consist of a number
  of different blocks. If present, each of the blocks below MUST be separated by a single blank line, and MUST NOT
  contain a blank line. Each block MUST be in the order listed below"
- **Fixable:** yes, apart from `ImportAfterCode`, as moving an import can change what a name resolves to

Checks the blocks of a file's header, their order, and the blank lines between them. The blocks, in order, are the
opening tag, the file docblock, the declare statements, the namespace, the class imports, the function imports, and the
constant imports.

The PSR-12 sniff makes these checks. The subclass reads a header as described below.

### A File With Markup

- **`<?php declare(strict_types=1) ?>` on the first line** is allowed, as section 3 requires there. The `;` before the
  `?>` may be left out, and a comment may be on the line.
- **A `strict_types` declaration anywhere else** in a file with markup is reported, as `StrictTypesNotOnFirstLine`,
  whether it's in the first PHP block, or in one after blocks that hold only comments. The fix moves it to the first
  line, between its own tags. PHP skips a shebang line, so after one, the second line counts as the first.
- **Only the directive moves.** Another directive in its statement stays where it is, so
  `declare(ticks=1,strict_types=1);` leaves `declare(ticks=1);`. A statement or PHP block left empty is removed. One
  with a comment inside its parentheses isn't fixed. See [Moving `strict_types` to the First Line](JudgementCalls.md#moving-strict_types-to-the-first-line).
- **The rest of the header is in the next PHP block,** when the file starts with the first-line declaration and no
  markup or `<?=` block comes before that block. Its order and blank lines are checked as a PHP file's are, with the
  first line left out. A block with only code has no header, and a tag that shares its line needs no blank line after
  it. See [The Header in a File With Markup](JudgementCalls.md#the-header-in-a-file-with-markup).
- **Markup before the first `<?php`,** as in a template, means the file has no header, so its blocks and blank lines
  aren't checked.
- **Code after the first tag on its line,** as in `<?php require 'header.php'; ?>`, is allowed in a file with markup, as
  section 3 says.

### Imports

- **Several names in one statement,** as in `use A, B;`, are one import, with no blank line between them. Section 3
  doesn't forbid it.
- **An import after the rest of the code** is reported, as `ImportAfterCode`. Section 3 puts the imports first, and says
  that in a file with markup they MUST be at the top. A file with more than one namespace is skipped, as each namespace
  has its own imports.

### Docblocks and Comments

- **A comment at the end of a block's last line,** as in `use A; // Why.`, belongs to that line.
- **A docblock before `const` or a variable** belongs to that code, not the file. A docblock with only a tool's
  annotations, such as PHPStan's, goes with the line after it, so it's never the file docblock.
- **A blank line inside the file docblock** is reported, as `SpacingInsideDocblockBlock`, as a header block MUST NOT
  contain one. It's fixed to a `*` line, lined up with the other stars. See [Blank Lines in the Header](JudgementCalls.md#blank-lines-in-the-header).

### Declare Statements

Section 3 lists "One or more declare statements" as one block. A block declare counts as one, so no blank line is needed
between it and a declare statement before it.

### Code After the Tag

Code after the opening tag on the first line, as in `<?php echo 1;`, is reported by [`PSR12.Files.OpenTag`](#psr12filesopentag), not here.

### Examples and Codes

**Good:**

```php
<?php

/**
 * The order service.
 */

declare(strict_types=1);

namespace App;

use App\Models\Customer;
use App\Models\Product;

use function App\Formatting\formatPrice;

final class Order
{
    public function describe(Customer $customer, Product $product): string
    {
        return "{$customer->name}: {$product->name}, " . formatPrice($product->price);
    }
}
```

```php
<?php declare(strict_types=1) ?>
<html>
<body>
    <?= $title ?>
</body>
</html>
```

**Bad:**

```php
<?php
declare(strict_types=1);
namespace App;
/**
 * The order service.

 */
use Vendor\Package\Thing;
use function strlen;
use Vendor\Package\Other;

final class Order {}

use Vendor\Package\Late;
```

**Codes:**

- `SpacingAfterTagBlock`, `SpacingAfterDocblockBlock`, `SpacingAfterDeclareBlock`, `SpacingAfterNamespaceBlock`,
  `SpacingAfterUseBlock`, `SpacingAfterUseFunctionBlock`, and `SpacingAfterUseConstBlock`: not one blank line after a
  block.
- `SpacingInsideDocblockBlock`, `SpacingInsideDeclareBlock`, `SpacingInsideUseBlock`, and so on, for each block: a blank
  line inside a block.
- `IncorrectOrder`: blocks out of order.
- `IncorrectGrouping`: an import apart from the others of its kind.
- `HeaderPosition`: a header that doesn't start the file.
- `ImportAfterCode`: an import after the rest of the code.
- `StrictTypesNotOnFirstLine`: a `strict_types` declaration in a file with markup, not on the first line.

---

## Jumbo.Files.LineEndings

- **From:** Jumbo, new. It replaces `Generic.Files.LineEndings`.
- **PER-CS:** [2.2 Files](https://www.php-fig.org/per/coding-style/#22-files): "All PHP files MUST use the Unix LF (linefeed) line ending only"
- **Fixable:** yes, except in markup

Requires every line of a file to end in LF.

It has no `eolChar` setting, as LF is the only line ending PER allows, so setting one in a ruleset is an error.

**A file whose line endings are all CR, or all CRLF,** was saved that way by an editor or a checkout. It's reported
once, on line 1, and every line ending is converted, strings included.

**A file with a mix** has each CR reported, wherever it is:

- **Code or a comment:** a CRLF loses its CR, and a CR alone becomes an LF, so the lines don't join.
- **A string's value:** the CR may be meant, so it becomes a `\r` escape, which keeps the value. A single-quoted string
  becomes double-quoted, and a nowdoc a heredoc, re-escaped as needed.
- **Markup outside the PHP tags:** reported only. The output may need CRLF, as CSV, iCalendar, or an email does.

Jumbo turns off PHP_CodeSniffer's `Internal.LineEndings.Mixed`, as each CR is reported instead. A CRLF after code or a
comment also gets `Squiz.WhiteSpace.SuperfluousWhitespace.EndLine`, as that sniff sees the CR as trailing white space.

**Good:**

```php
$header = "Name,Total\r\n";
```

**Bad**, in a file whose other lines end in LF, with a CRLF line break inside the string:

```php
$header = "Name,Total
";
```

**Codes:**

- `InvalidEOLChar`: a line ending other than LF.

---

## Jumbo.Files.LineLength

- **From:** Jumbo, a subclass of `Generic.Files.LineLength`, from PHP_CodeSniffer
- **PER-CS:** [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "There MUST NOT be a hard limit on line length", "The soft limit on line length MUST be 120
  characters", and "Lines SHOULD NOT be longer than 80 characters"
- **Fixable:** no, as only a person can choose where to split a line

A warning for a line over 120 characters, and, at a severity of 4, for one over 80.

The Generic sniff calls the line length `absoluteLineLimit`. This one calls it `maxLineLength`, as every other sniff
that checks or wraps long lines does, so one setting changes them all. The subclass also checks a line that's only a
comment, below.

**Over 120.** A line over the limit gets a warning, `MaxExceeded`, not an error, as PER's limit is soft. Jumbo's message
says so too: "Line exceeds the soft limit of 120 characters". `phpcs` still exits with a non-zero code on a warning,
unless your project sets `ignore_warnings_on_exit`.

**Over 80.** A line over 80, but within the limit, gets a `TooLong` warning with a severity of 4. `phpcs` only shows
warnings with a severity of at least 5 by default, so it's hidden, and doesn't affect the exit code. PER's 80-character
SHOULD is rarely followed, so Jumbo keeps it out of sight unless you ask for it. See [Line Length](JudgementCalls.md#line-length). To see these lines:

```bash
vendor/bin/phpcs --warning-severity=4
```

The sniff has one warning limit and one error limit, so 80 is its `lineLimit`, and 120 its `maxLineLength`, and Jumbo
turns that limit's error into a warning.

**Comments.** A comment line is checked like code. That includes a line holding only a comment whose last word wouldn't
fit on a line of its own, such as a long URL, which the Generic sniff skips. A `phpcs:` annotation on a line of its own
is still skipped. For a line that can't be shortened, add a `phpcs:ignore`.

**Good:**

```php
$message = 'A line of 80 characters or fewer.';
```

**Bad:** any line over 120 characters, which gets `MaxExceeded`.

**Codes:**

- `MaxExceeded`: a warning for a line over `maxLineLength`.
- `TooLong`: a severity 4 warning for a line over `lineLimit`.

**Settings:**

| Property         | Default | Description                          |
| ---------------- | ------- | ------------------------------------ |
| `maxLineLength`  | `120`   | The line length, for `MaxExceeded`   |
| `lineLimit`      | `80`    | The recommended limit, for `TooLong` |
| `ignoreComments` | `false` | Skip a line that ends in a comment   |

The Generic sniff's `absoluteLineLimit` is set from `maxLineLength`, so setting it does nothing.

> [!TIP]
> PER requires 120. For another line length, set `maxLineLength` on the whole standard, in your `phpcs.xml`.
> PHP_CodeSniffer passes it to every sniff in the standard that checks or wraps long lines:
>
> ```xml
> <rule ref="Jumbo">
>     <properties>
>         <property name="maxLineLength" value="100"/>
>     </properties>
> </rule>
> ```
>
> To turn off the 80-character check, exclude `Jumbo.Files.LineLength.TooLong`.

---

## Jumbo.Files.SideEffects

- **From:** Jumbo, a subclass of `PSR1.Files.SideEffects`, from PHP_CodeSniffer, which doesn't count a `const` as a
  declaration
- **PER-CS:** [2.1 Basic Coding Standard](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard), which requires [PSR-1](https://www.php-fig.org/psr/psr-1/): "A file SHOULD declare new symbols ... or it SHOULD
  execute logic with side effects, but SHOULD NOT do both"
- **Fixable:** no

A warning for a file that both declares something, such as a class, function, or constant, and does something when it's
loaded, such as output, `ini_set()`, or a `require`. A file that's only included for its declarations then can't change
anything by being loaded.

**Good:**

```php
<?php

declare(strict_types=1);

namespace App;

function greet(): string
{
    return 'Hello';
}
```

**Bad:**

```php
<?php

declare(strict_types=1);

namespace App;

ini_set('display_errors', '1');

function greet(): string
{
    return 'Hello';
}
```

**Codes:**

- `FoundWithSymbols`: a warning for a file with both declarations and side effects.
