# Jumbo: Namespaces

The namespace and import sniffs Jumbo adds to [PERCS31's](../PERCS31/Namespaces.md), which all run in Jumbo too. PER
Coding Style has no rule for any of these. Together they keep a file to one namespace, with one sorted import per
statement, every name imported, and no import left unused.

Back to [Jumbo](Index.md).

---

## SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `use` statements in alphabetical order, ignoring case, with the class imports first, then the functions, then
the constants, as PER Coding Style orders the blocks.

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

## SlevomatCodingStandard.Namespaces.NamespaceDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** partly: all but the bracketed syntax

Requires one space after `namespace`, nothing between the name and the `;`, and the `;` form, not the bracketed one.

**Good:**

```php
namespace App\Models;
```

**Bad:**

```php
namespace  App\Models ;
```

**Codes:**

- `InvalidWhitespaceAfterNamespace`: not one space after `namespace`.
- `DisallowedContentBetweenNamespaceNameAndSemicolon`: anything between the name and the `;`.
- `DisallowedBracketedSyntax`: `namespace App { ... }`. Not fixed.

---

## SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, apart from a partial use

Requires a class to be imported and referred to by its short name, not its fully qualified one. In Jumbo,
`searchAnnotations` is on, so that includes a class name in a docblock, as in `@param Collection $items` and
`@throws NotFound`. A global function or constant can still be called without a `\`, which PHP falls back to.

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

| Property                             | Default | Jumbo  | Description                                             |
| ------------------------------------ | ------- | ------ | ------------------------------------------------------- |
| `searchAnnotations`                  | `false` | `true` | Check class names in docblocks too                      |
| `allowFullyQualifiedGlobalClasses`   | `false` |        | Allow `\DateTime` in place of an import                 |
| `allowFullyQualifiedGlobalFunctions` | `false` |        | Allow `\strlen()`                                       |
| `allowFallbackGlobalFunctions`       | `true`  |        | Allow `strlen()` with no import                         |
| `allowFullyQualifiedExceptions`      | `false` |        | Allow a fully qualified exception class                 |
| `allowWhenNoNamespace`               | `true`  |        | Allow fully qualified names in a file with no namespace |
| `allowPartialUses`                   | `true`  |        | Allow `Models\Order` after `use App\Models;`            |
| `ignoredNames`                       | `[]`    |        | Names that may always be fully qualified                |

---

## SlevomatCodingStandard.Namespaces.RequireOneNamespaceInFile

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Disallows more than one `namespace` statement in a file. An autoloader expects one class, in one namespace, per file.

**Codes:**

- `MoreNamespacesInFile`: a second namespace in the file.

---

## SlevomatCodingStandard.Namespaces.UseFromSameNamespace

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows importing a class from the file's own namespace, where it's already visible by its short name. The fix removes
the import.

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

---

## SlevomatCodingStandard.Namespaces.UselessAlias

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows an alias that's the same as the imported name's last segment, as in `use App\Models\Order as Order;`.

**Codes:**

- `UselessAlias`: an alias the same as the name.

---

## Jumbo.Namespaces.OneImportPerStatement

- **From:** Jumbo, new
- **Fixable:** yes, unless a comment is in the statement

Requires one import per `use` statement, and splits a statement with several. PER Coding Style allows a compound
namespace, and doesn't say how many imports a statement can have, so this is an extra rule. One import per line is
easier to scan, and gives a clean diff when one is added or removed. Slevomat's namespace sniffs also skip a compound
namespace, so it would hide unused and unsorted imports.

It replaces `SlevomatCodingStandard.Namespaces.DisallowGroupUse` and `MultipleUsesPerLine`, which have no fix. With it,
PERCS31's compound namespace sniffs have nothing to check in Jumbo.

- **A `function` or `const`** inside the braces of a compound namespace moves to its own statement, as in
  `use function App\Support\format;`.
- **An alias** is kept.
- **The new statements** are in the order the imports were, by kind: classes, then functions, then constants.
  [`SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses`](#slevomatcodingstandardnamespacesalphabeticallysorteduses)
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

## Jumbo.Namespaces.UnusedUses

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Namespaces.UnusedUses`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows an unused `use` statement. In Jumbo, `searchAnnotations` is on, so a class named only in a docblock counts as
used.

The Slevomat sniff reads the type of a `use` statement with a case-sensitive check, so `use Function Vendor\helper;` is
treated as a class import. It then reports the import as unused, and phpcbf deletes it, which can break the code. This
subclass skips the whole file while a `function` or `const` keyword after `use` isn't in lower case.
[`Universal.UseStatements.LowercaseFunctionConst`](../PERCS31/Namespaces.md#universalusestatementslowercasefunctionconst)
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

Everything else is left to the parent, and the subclass can go once Slevomat fixes both.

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

| Property                 | Default | Jumbo  | Description                               |
| ------------------------ | ------- | ------ | ----------------------------------------- |
| `searchAnnotations`      | `false` | `true` | Count a class named in a docblock as used |
| `ignoredAnnotationNames` | `[]`    |        | Docblock tags whose text isn't searched   |
| `ignoredAnnotations`     | `[]`    |        | Docblock tags that are ignored altogether |
