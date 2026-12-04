# PERCS31: Namespaces

The sniffs for `namespace` and `use` import statements. Where an import goes in the file header, and the blank lines
around the block of imports, are checked by [`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader). A trait's `use` statement, inside a class, is on
the [Classes](Classes.md) page.

Back to [PERCS31](Index.md).

---

## PSR12.Namespaces.CompoundNamespaceDepth

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements): "When using compound namespaces, there MUST NOT
  be more than two sub-namespaces within the group."
- **Fixable:** no

Limits the names inside a compound namespace's braces to two levels, as in `SubnamespaceOne\ClassB`. The depth counts
the name's own segment, so `ClassZ` is one level.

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

Requires one space after `use`, `function`, and `const`, and each side of `as`, in an import.

**Good:**

```php
use Vendor\Package\{ClassA as A, ClassB};

use function Vendor\Package\helper;
```

**Bad:**

```php
use Vendor\Package\{ClassA  as  A, ClassB};

use function  Vendor\Package\helper;
```

**Codes:**

- `SpaceAfterUse`, `SpaceAfterFunction`, and `SpaceAfterConst`: not one space after the keyword.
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
use Vendor\Package\ClassA, Vendor\Package\ClassB;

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

## Jumbo.Namespaces.CompoundNamespaceLayout

- **From:** Jumbo, new
- **PER-CS:** [3. Declare Statements, Namespace, and Import Statements](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements), which shows a compound namespace on one line, and
  one split with a name on each line
- **Fixable:** yes, unless a comment is in the way

Requires a compound namespace split over lines to have one name per line, indented once past the `use` line, with the
first on the line after the `{`, the `}` on a line of its own, and no blank line in it. In a compound namespace on one
line, it disallows a space after the `{` or before the `}`.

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
