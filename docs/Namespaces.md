# Namespaces

The sniffs for `namespace` and `use` import statements. PER Coding Style sets the case and spacing of an import's
keywords, forbids a leading backslash, and shows a compound namespace's layout. The extra rules keep a file to one
namespace, with one sorted import per statement, every name imported, and no import left unused.

Where an import goes in the file header, and the blank lines around the block of imports, are checked by
[`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader). A trait's `use` statement, inside a class, is on the
[Classes](Classes.md) page.

Back to [Jumbo](Index.md).

---

## PSR12.Namespaces.CompoundNamespaceDepth

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "When using compound namespaces, there MUST NOT
  be more than two sub-namespaces within the group."
- **Fixable:** no

Limits the names inside a compound namespace's braces to two levels, as in `SubnamespaceOne\ClassB`. The depth counts
the name's own segment, so `ClassZ` is one level.

Jumbo also disallows every compound namespace, with
[`Jumbo.Namespaces.OneImportPerStatement`](#jumbonamespacesoneimportperstatement), which splits it unless a comment is
in the way.

**Good:**

```php
use Vendor\Package\SomeNamespace\{
    SubnamespaceOne\ClassA,
    SubnamespaceOne\ClassB,
    ClassZ,
};
```

**Bad:**

```php
use Vendor\Package\SomeNamespace\{
    SubnamespaceOne\AnotherNamespace\ClassA,
    ClassZ,
};
```

**Codes:**

- `TooDeep`: a name in a compound namespace more than `maxDepth` levels deep.

**Settings:**

| Property   | Default | Description                                   |
| ---------- | ------- | --------------------------------------------- |
| `maxDepth` | `2`     | The most levels a name in the braces may have |

---

## Universal.UseStatements.KeywordSpacing

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements), whose examples all have one space after each
  keyword
- **Fixable:** yes

Requires one space after `function` and `const`, and each side of `as`, in an import. The space after `use` is checked
by [`Jumbo.WhiteSpace.LanguageConstructSpacing`](WhiteSpace.md#jumbowhitespacelanguageconstructspacing).

**Good:**

```php
use Vendor\Package\ClassA as Alpha;

use function Vendor\Package\helper;
```

**Bad:**

```php
use Vendor\Package\ClassA  as  Alpha;

use function  Vendor\Package\helper;
```

**Codes:**

- `SpaceAfterFunction` and `SpaceAfterConst`: not one space after the keyword.
- `SpaceAfterUse`: turned off, as `Jumbo.WhiteSpace.LanguageConstructSpacing` reports the same space.
- `SpaceBeforeAs` and `SpaceAfterAs`: not one space each side of `as`.

---

## Universal.UseStatements.LowercaseFunctionConst

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP reserved keywords and types MUST be in lower case."
- **Fixable:** yes

Requires `function` and `const` in lower case in a `use` statement.

**Good:**

```php
use function Vendor\Package\helper;

use const Vendor\Package\LIMIT;
```

**Bad:**

```php
use Function Vendor\Package\helper;

use CONST Vendor\Package\LIMIT;
```

**Codes:**

- `NotLowercase`: `function` or `const` not in lower case.

---

## Universal.UseStatements.NoLeadingBackslash

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "Import statements MUST never begin with a
  leading backslash, as imported names are always resolved from the namespace root."
- **Fixable:** yes

Disallows a `\` at the start of any name in an import, including each name after a comma, wherever the statement is in
the file. A trait's `use` and a closure's `use` aren't checked.

**Good:**

```php
use Vendor\Package\ClassA;
use Vendor\Package\ClassB;

use function Vendor\Package\helper;
```

**Bad:**

```php
use \Vendor\Package\ClassA, \Vendor\Package\ClassB;

use function \Vendor\Package\helper;
```

**Codes:**

- `LeadingBackslashFound`: a `\` at the start of a name in an import.

---

## SlevomatCodingStandard.Namespaces.RequireOneNamespaceInFile

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** no

Disallows more than one `namespace` statement in a file. An autoloader expects one class, in one namespace, per file.

**Good:**

```php
namespace App\Models;

const LIMIT = 10;
```

**Bad:**

```php
namespace App\Models;

const LIMIT = 10;

namespace App\Support;

const LIMIT = 20;
```

**Codes:**

- `MoreNamespacesInFile`: a second namespace in the file.

---

## SlevomatCodingStandard.Namespaces.UselessAlias

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows an alias that's the same as the imported name's last segment, as in `use App\Models\Order as Order;`.

**Good:**

```php
use App\Models\Order as BaseOrder;
```

**Bad:**

```php
use App\Models\Order as Order;
```

**Codes:**

- `UselessAlias`: an alias the same as the name.

---

## Jumbo.Namespaces.AlphabeticallySortedUses

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless a comment or code is in the way

Requires `use` statements in alphabetical order, ignoring case, with the class imports first, then the functions, then
the constants, as PER Coding Style orders the blocks.

The Slevomat sniff's fix writes the imports again, with only the comment on the lines just before each. A comment at the
end of an import's line moved to the next import, and one inside an import was deleted. The subclass reports the order
without a fix where there's one of those, a comment with a blank line after it, or code between two imports.

**Good:**

```php
use App\Models\Order;
use App\Models\User;

use function App\Support\format;

echo format(new Order(), new User());
```

**Bad:**

```php
use App\Models\User;
use function App\Support\format;
use App\Models\Order;

echo format(new Order(), new User());
```

**Codes:**

- `IncorrectlyOrderedUses`: imports out of order.

**Settings:**

| Property          | Default | Description                             |
| ----------------- | ------- | --------------------------------------- |
| `psr12Compatible` | `true`  | Classes, then functions, then constants |
| `caseSensitive`   | `false` | Sort upper case before lower case       |

---

## Jumbo.Namespaces.CompoundNamespaceLayout

- **From:** Jumbo, new
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements), which shows a compound namespace on one line, and
  one split with a name on each line
- **Fixable:** yes, unless a comment is in the way

Requires a compound namespace split over lines to have one name per line, indented once past the `use` line, with the
first on the line after the `{`, the `}` on a line of its own, and no blank line in it. In a compound namespace on one
line, it disallows a space after the `{` or before the `}`. In both, the `{` comes straight after the `\`.

Jumbo also disallows every compound namespace, with
[`Jumbo.Namespaces.OneImportPerStatement`](#jumbonamespacesoneimportperstatement), which splits it unless a comment is
in the way.

The spec's text sets no layout, so its two examples are read as the two allowed forms, as for a single-line and a
multi-line array. See [PER-CS 3.1 Judgement Calls](JudgementCalls.md#a-compound-namespace-split-over-lines). No inherited sniff checks which line a name is on, its indent, or the
space inside the braces.

- **No blank line:** section 3 says a block of the file header MUST NOT contain a blank line, and a compound namespace
  is part of the block of imports.
- **No space inside the braces:** every single-line example, in section 3 and in the overview, is written
  `{ClassA as A, ClassB}`. That's read as setting the spacing, as it's how the spec writes every list in brackets.
- **Left to other sniffs:** [`Jumbo.Formatting.TrailingComma`](Formatting.md#jumboformattingtrailingcomma) checks the comma after the last name,
  `Universal.WhiteSpace.CommaSpacing` the space around each comma, and [`Universal.UseStatements.KeywordSpacing`](#universalusestatementskeywordspacing) the
  space around `as`.

**Good:**

```php
use Vendor\Package\{ClassA, ClassB};
use Vendor\Other\{
    ClassC,
    ClassD,
};
```

**Bad:**

```php
use Vendor\Package\{ ClassA, ClassB };
use Vendor\Other\{ClassC,
    ClassD, };
```

**Codes:**

- `SpaceBeforeOpenBrace`: a space or line break before the `{`.
- `FirstNameLine`: the first name on the `{` line, in a compound namespace over several lines.
- `NameNotOnOwnLine`: two names on one line, in a compound namespace over several lines.
- `NameIndent`: a name not indented once past the `use` line.
- `CloserLine`: the `}` not on a line of its own.
- `BlankLine`: a blank line in a compound namespace.
- `SpaceAfterOpenBrace` and `SpaceBeforeCloseBrace`: a space inside the braces, in a compound namespace on one line.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Namespaces.NamespaceDeclaration

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.NamespaceDeclaration`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless a comment or a global block is in the way

Requires nothing between a namespace's name and the `;`, and the `;` form, not the bracketed one. The space after
`namespace` is checked by [`Jumbo.WhiteSpace.LanguageConstructSpacing`](WhiteSpace.md#jumbowhitespacelanguageconstructspacing).

The Slevomat sniff's fix deleted a comment between the name and the `;`, and turned a global `namespace { ... }` block
into `namespace ;`, a parse error. The subclass reports both without a fix. PHP doesn't allow both forms in one file, so
it doesn't fix any bracketed namespace in a file with a global block.

**Good:**

```php
namespace App\Models;
```

**Bad:**

```php
namespace App\Models ;
```

**Codes:**

- `DisallowedContentBetweenNamespaceNameAndSemicolon`: anything between the name and the `;`.
- `DisallowedBracketedSyntax`: `namespace App { ... }`, fixed by making it `namespace App;`.
- `InvalidWhitespaceAfterNamespace`: turned off, as `Jumbo.WhiteSpace.LanguageConstructSpacing` reports the same space.

---

## Jumbo.Namespaces.OneImportPerStatement

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless a comment is in the statement

Requires one import per `use` statement, and splits a statement with several. PER Coding Style allows a compound
namespace, and doesn't say how many imports a statement can have. One import per line is
easier to scan, and gives a clean diff when one is added or removed. Slevomat's namespace sniffs also skip a compound
namespace, so it would hide unused and unsorted imports.

It replaces `SlevomatCodingStandard.Namespaces.DisallowGroupUse` and `MultipleUsesPerLine`, which have no fix. With it,
the compound namespace sniffs, [`PSR12.Namespaces.CompoundNamespaceDepth`](#psr12namespacescompoundnamespacedepth) and
[`Jumbo.Namespaces.CompoundNamespaceLayout`](#jumbonamespacescompoundnamespacelayout), have nothing to check once
phpcbf has split every compound namespace.

- **A `function` or `const`** inside the braces of a compound namespace moves to its own statement, as in
  `use function App\Support\format;`.
- **An alias** is kept.
- **The new statements** are in the order the imports were, by kind: classes, then functions, then constants.
  [`Jumbo.Namespaces.AlphabeticallySortedUses`](#jumbonamespacesalphabeticallysorteduses)
  then sorts them.

**Good:**

```php
use App\Models\Order;
use App\Models\User;

use function App\Support\format;

echo format(new Order(), new User());
```

**Bad:**

```php
use App\Models\{Order, User, function format};
use Countable, Stringable;
```

**Codes:**

- `CompoundNamespace`: a compound namespace, as in `use App\Models\{Order, User};`.
- `MultipleImports`: a list of imports, as in `use Countable, Stringable;`.

---

## Jumbo.Namespaces.ReferenceUsedNamesOnly

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, apart from a partial use, and a function or constant that shadows a global one

Requires a class to be imported and referred to by its short name, not its fully qualified one. In Jumbo,
`searchAnnotations` is on, so that includes a class name in a docblock, as in `@param Collection $items` and
`@throws NotFound`. A global function or constant can still be called without a `\`, which PHP falls back to.

The subclass stops four of the Slevomat sniff's fixes that change what the code does:

- **A compound namespace:** it reads `Http\Request` in `use Vendor\Package\{Http\Request, Response};` as a reference,
  and shortens it, so the import is of `Vendor\Package\Request`. The subclass skips the file while it has a compound
  namespace, which [`Jumbo.Namespaces.OneImportPerStatement`](#jumbonamespacesoneimportperstatement) splits, and checks
  it on phpcbf's next pass.
- **An attribute in a file with no namespace:** it fixes `#[\Override]` by dropping the first character of the `#[`,
  which is a parse error. The subclass fixes it to `#[Override]` itself.
- **A function or constant that shadows a global one:** it imports `\Safe\file_get_contents()` though the file also
  calls PHP's `file_get_contents()`, which then calls Safe's. The subclass reports such a name without a fix, and any
  other name written in full on the same line too.
- **A name relative to the namespace:** it imports `namespace\Base` as it's written, with `use namespace\Base;`, which
  is a parse error. The subclass doesn't report it.

**Good:**

```php
namespace App\Http;

use App\Models\Order;

$order = new Order();
```

**Bad:**

```php
namespace App\Http;

$order = new \App\Models\Order();
```

**Codes:**

- `ReferenceViaFullyQualifiedName`: a fully qualified name.
- `ReferenceViaFullyQualifiedNameWithoutNamespace`: a fully qualified name in a file with no namespace.
- `ReferenceViaFallbackGlobalName`: a global function or constant called without a `\`, with
  `allowFallbackGlobalFunctions` or `allowFallbackGlobalConstants` off.
- `PartialUse`: a name referred to through a partly imported namespace, with `allowPartialUses` off.

**Settings:**

The sniff has many settings. These are the ones most likely to be changed:

| Property                             | Default                   | Description                                             |
| ------------------------------------ | ------------------------- | ------------------------------------------------------- |
| `searchAnnotations`                  | `false` (`true` in Jumbo) | Check class names in docblocks too                      |
| `allowFullyQualifiedGlobalClasses`   | `false`                   | Allow `\DateTime` in place of an import                 |
| `allowFullyQualifiedGlobalFunctions` | `false`                   | Allow `\strlen()`                                       |
| `allowFallbackGlobalFunctions`       | `true`                    | Allow `strlen()` with no import                         |
| `allowFullyQualifiedExceptions`      | `false`                   | Allow a fully qualified exception class                 |
| `allowWhenNoNamespace`               | `true`                    | Allow fully qualified names in a file with no namespace |
| `allowPartialUses`                   | `true`                    | Allow `Models\Order` after `use App\Models;`            |
| `ignoredNames`                       | `[]`                      | Names that may always be fully qualified                |

---

## Jumbo.Namespaces.UnusedUses

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.UnusedUses`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless the import has a comment in it

Disallows an unused `use` statement. In Jumbo, `searchAnnotations` is on, so a class named only in a docblock counts as
used.

The Slevomat sniff reads the type of a `use` statement with a case-sensitive check, so `use Function Vendor\helper;` is
treated as a class import. It then reports the import as unused, and phpcbf deletes it, which can break the code. This
subclass skips the whole file while a `function` or `const` keyword after `use` isn't in lower case.
[`Universal.UseStatements.LowercaseFunctionConst`](#universalusestatementslowercasefunctionconst)
fixes that, and on phpcbf's next pass the import is read correctly.

The Slevomat sniff also loses track of an import after a second `<?php` tag, unless a `namespace` comes first. It
reports every such import as unused, and phpcbf deletes them. That's where a file with markup has its imports, as
[PER-CS section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements)
says the `strict_types` declaration "MUST be on the first line of the file and include an opening PHP tag, the strict
types declaration, and closing tag." This subclass skips the whole file when it has such an import, so an unused
import isn't reported there:

```php
<?php declare(strict_types=1) ?>
<?php

use App\Models\Order;

?>
<p><?= Order::COUNT ?></p>
```

Everything else is left to the parent, and the subclass can go once Slevomat fixes these and the problems below.

PHP_CodeSniffer reads a `set` hook's parameter list as an expression, so the Slevomat sniff takes a class named before
a `|` there, as in `set(Stringable|string $value)`, for a constant, and reports its import as unused. phpcbf then
deleted it, and the name meant a class in the current namespace. This subclass counts a name in a hook's parameter type
as a use.

The Slevomat sniff also only looks for class names in a string, so it reports an imported constant or function used
only in a string's embedded expression, as in `"{$row[COLUMN_NAME]}"`, and phpcbf deleted it. This subclass counts a
name in such an expression as a use.

It only reads a docblock's block tags, too, so a class named only in an inline `{@see Order::total()}` or
`{@link Order}` had its import deleted. This subclass counts that as a use.

Its fix also deletes whatever comes straight after the import's `;`, so `use Vendor\A;use Vendor\B;` lost its second
`use`. This subclass deletes only the import, and the whitespace after it. It reports an import with a comment in it
without a fix, as the fix would delete the comment.

**Good:**

```php
use App\Models\Order;

$order = new Order();
```

**Bad:**

```php
use App\Models\Order;
use App\Models\User;

$order = new Order();
```

**Codes:**

- `UnusedUse`: an import that isn't used.

**Settings:**

| Property                 | Default                   | Description                               |
| ------------------------ | ------------------------- | ----------------------------------------- |
| `searchAnnotations`      | `false` (`true` in Jumbo) | Count a class named in a docblock as used |
| `ignoredAnnotationNames` | `[]`                      | Docblock tags whose text isn't searched   |
| `ignoredAnnotations`     | `[]`                      | Docblock tags that are ignored altogether |

---

## Jumbo.Namespaces.UseFromSameNamespace

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.UseFromSameNamespace`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes, unless the import has a comment in it

Disallows importing a class from the file's own namespace, where it's already visible by its short name. The fix removes
the import.

The Slevomat sniff reads only the first name of a `use` statement, without a compound namespace's prefix, so in a file
with no namespace, `use Vendor\Package\{Request, Response};` was read as an import of the global `Request`, and the
whole statement deleted, comments and all. A list such as `use ArrayObject, Vendor\Package\Response;` went the same
way. The subclass skips a statement with several names, which
[`Jumbo.Namespaces.OneImportPerStatement`](#jumbonamespacesoneimportperstatement) splits, so each import is checked on
its own. It also reports an import with a comment in it without a fix, as the fix would delete the comment.

**Good:**

```php
namespace App\Models;

$order = new Order();
```

**Bad:**

```php
namespace App\Models;

use App\Models\Order;

$order = new Order();
```

**Codes:**

- `UseFromSameNamespace`: an import from the file's own namespace.
