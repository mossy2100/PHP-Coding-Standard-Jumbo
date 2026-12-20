# Commenting

The comment and docblock sniffs. All are extra rules, as PER Coding Style 3.1 has no rule for comments or docblocks.
Several of the Jumbo sniffs are their own sniff, so a project that doesn't want them, such as
`Jumbo.Commenting.RequireDocBlock` or `Jumbo.Commenting.Region`, can turn them off without losing the rest.

Back to [Jumbo](Index.md).

---

## Generic.Commenting.DocComment

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Checks the blank lines in a docblock: one between the summary and the description, and none before the `*/`. Jumbo
includes two of its codes, each by name, so codes added upstream stay out.

The rest are left out, or replaced:

- **`SpacingBeforeTags`** is replaced by [`Jumbo.Commenting.DocBlock`](#jumbocommentingdocblock)'s, which leaves an
  `@see` or `@link` straight after the description for `Jumbo.Commenting.PhpDocTags` to make inline.
- **`SpacingAfterTagGroup`** is replaced by its `SpacingBetweenTags`, which leaves a fenced code block alone.
- **`ParamNotFirst`, `ParamGroup`, and `TagsNotGrouped`** are replaced by
  [`Jumbo.Commenting.PhpDocTagOrder`](#jumbocommentingphpdoctagorder), which only orders a function's `@template`,
  `@param`, `@return`, and `@throws` tags.
- **`ShortNotCapital` and `LongNotCapital`:** the case of the first letter of the summary or the description isn't
  checked here.
- **`MissingShort`:** a doc comment needn't start with a summary, as an inline `@var` doesn't.
- **`Empty`:** an empty doc comment is
  [`Jumbo.Commenting.EmptyComment`](#jumbocommentingemptycomment)'s.

A one-line doc comment isn't checked.

**Good:**

```php
/**
 * Formats the label.
 *
 * Any HTML in the label is escaped.
 *
 * @param string $label The label.
 */
function format(string $label): string {}
```

**Bad:**

```php
/**
 * Formats the label.
 *
 *
 * Any HTML in the label is escaped.
 *
 * @param string $label The label.
 *
 */
function format(string $label): string {}
```

**Codes:**

- `SpacingBetween`: not exactly one blank line between the summary and the description.
- `SpacingAfter`: a blank line before the `*/`.

---

## Squiz.Commenting.EmptyCatchComment

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** an ignored exception should say why. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Requires a comment in an empty `catch` block, saying why the exception is ignored. It takes the place of
[`Generic.CodeAnalysis.EmptyStatement`](CodeAnalysis.md#genericcodeanalysisemptystatement)'s `DetectedCatch`, which
reports every empty `catch`.

**Good:**

```php
try {
    unlink($path);
} catch (FileNotFoundException) {
    // Already gone, which is what we wanted.
}
```

**Bad:**

```php
try {
    unlink($path);
} catch (FileNotFoundException) {
}
```

**Codes:**

- `Missing`: an empty `catch` with no comment.

---

## Squiz.Commenting.FunctionCommentThrowTag

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** documents what a caller must handle. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Requires an `@throws` tag for each exception a function throws itself, with `throw new` in its own body, or by
rethrowing what it catches. A throw in a closure or anonymous class inside the function isn't counted. Only the
`Missing` code is used: `WrongNumber` also wants no more `@throws` tags than exceptions thrown, but an exception passed
up from a function it calls should be documented too.

**Good:**

```php
/**
 * Read a positive count.
 *
 * @param int $count The count.
 * @return int The count.
 * @throws DomainException If the count is negative.
 */
function readCount(int $count): int
{
    if ($count < 0) {
        throw new DomainException("Invalid count: {$count}.");
    }

    return $count;
}
```

**Bad:**

```php
/**
 * Read a positive count.
 *
 * @param int $count The count.
 * @return int The count.
 */
function readCount(int $count): int
{
    if ($count < 0) {
        throw new DomainException("Invalid count: {$count}.");
    }

    return $count;
}
```

**Codes:**

- `Missing`: a function that throws an exception with no `@throws` tag for it.

> [!NOTE]
> A throw in an arrow function inside the function is counted, unlike one in a closure, so it may need a
> `phpcs:ignore`.

---

## PhpCollective.Commenting.DocBlockReturnSelf

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires `@return $this`, not `@return self` or the class's name, where every `return` in the method is
`return $this;`. `$this` tells the reader the method returns the same object, not a new one.

Jumbo uses `SelfVsThis` and `ClassVsThis` only, not `InvalidChainable`, which can't tell when a called method returns
`$this`.

**Good:**

```php
final class User
{
    private string $name = '';

    /**
     * Sets the name.
     *
     * @return $this
     */
    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}
```

**Bad:**

```php
final class User
{
    private string $name = '';

    /**
     * Sets the name.
     *
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}
```

**Codes:**

- `SelfVsThis`: `@return self` where every return is `return $this;`.
- `ClassVsThis`: `@return` and the class's name, likewise.
- `InvalidChainable`: excluded in Jumbo.

---

## PhpCollective.Commenting.DocBlockTagIterable

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires one space after each comma in a generic doc type, and none inside the brackets, as in `array<string, int>`.

**Good:**

```php
function total(): int
{
    /** @var array<string, int> $counts */
    $counts = [];

    return array_sum($counts);
}
```

**Bad:**

```php
function total(): int
{
    /** @var array< string,int > $counts */
    $counts = [];

    return array_sum($counts);
}
```

**Codes:**

- `Definition`: the wrong spacing in a generic type.

---

## Jumbo.Commenting.BlockComment

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Checks the layout of a block comment, `/* ... */`. A docblock, `/** ... */`, isn't checked.

`Squiz.Commenting.BlockComment` wants the text indented four spaces past the `/*`, which isn't this layout.

### A Comment Over Several Lines

- Each line after the first is indented at least as far as the line the `/*` is on. A blank line is allowed. The fix
  moves every line by the same number of columns, so the text keeps its own layout.
- A `*/` on a line by itself lines up with the `/*`.
- Text may share a line with the `/*` or the `*/`.
- In a comment with a `*` starting each line, the stars and the `*/` line up under the `*` of the `/*`, as in a
  docblock. Where one star is two or more columns further in than another, they're the bullets of a list, so they're
  checked as any other text.

Where the `/*` itself goes is checked by
[`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), as for a statement.

### A Comment on One Line

- One space after `/*`, and one before `*/`, as in `/* Text */`.
- At least one space before a comment at the end of a line of code, as for a `//` comment.
- The space between a comment and code after it on its line isn't checked.

**Good:**

```php
if ($ready) {
    /*
    Start the engine.
    Then wait.
    */
    $speed = /* metres per second */ $engine->start();
}
```

**Bad:**

```php
if ($ready) {
    /*
  Start the engine.
        */
    $speed = /*metres per second*/ $engine->start();
}
```

**Codes:**

- `ContentIndent`: a line indented less than the `/*`'s line.
- `CloserNotAligned`: a `*/` on its own line that doesn't line up with the `/*`.
- `NoSpaceBefore`: no space between code and a comment on one line at the end of it.
- `StarNotAligned`: a star that doesn't line up with the `/*`'s.
- `SpacingInside`: not one space inside the markers of a comment on one line.

---

## Jumbo.Commenting.DisallowHashComments

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires `//` for a single-line comment, not `#`, apart from `#region` and `#endregion`, which editors fold code on.
`//` is the usual marker, and one marker is easier to read and search for. The Squiz and PEAR sniffs for this report
every `#` comment, `#region` included.

`# Text` is fixed to `// Text`, and `#Text` to `// Text`, adding the space
[`Jumbo.Commenting.LineComment`](#jumbocommentinglinecomment) requires. Only the marker changes, never the comment's
text.

- **An exception** is a whole word after the `#` and any spaces, then a space or the end of the line. Matching ignores
  case, so `#region Constants`, `#endregion`, `#Region`, and `# region` are allowed, and
  [`Jumbo.Commenting.Region`](#jumbocommentingregion) fixes their form. `#regional` isn't an exception.
- **Not comments:** an attribute (`#[...]`), a shebang line before `<?php`, and a `#` in a string or block comment
  aren't checked.

**Good:**

```php
#region Setup

// Seconds in a day.
$day = 86400;

#endregion
```

**Bad:**

```php
# Seconds in a day.
$day = 86400;
```

**Codes:**

- `HashComment`: a `#` comment that isn't an exception.

**Settings:**

| Property     | Default            | Description                                                 |
| ------------ | ------------------ | ----------------------------------------------------------- |
| `exceptions` | `region,endregion` | The words a `#` comment may start with, separated by commas |

> [!TIP]
> Set `exceptions` to an empty string to report every `#` comment.

---

## Jumbo.Commenting.DocBlock

- **From:** Jumbo, new. The comment and summary checks are adapted from PHP-CS-Fixer's `phpdoc_to_comment`,
  `comment_to_phpdoc`, and `phpdoc_summary`.
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** mostly: all but `ContentAfterClose`, `MissingSummary`, and `UntaggedFence`, and a `Multiple`,
  `SummaryFormat`, or `VarBeforeSummary` whose fix isn't clear

Checks a docblock's layout and text, apart from its tags. A declaration is a class, interface, trait, enum, function,
method, property, constant, or enum case.

It replaces `SlevomatCodingStandard.Commenting.RequireOneLineDocComment`, which also put a declaration's docblock on one
line, and `RequireOneDocComment`, which had no fix and reported a file docblock followed by a class's. It also replaces
`Generic.Commenting.DocComment.SpacingBeforeTags` and its `SpacingAfterTagGroup`, which reported cases these rules allow,
`Squiz.Commenting.DocCommentAlignment`, which skipped a docblock before an attribute, a trait, or a global constant, and
`PhpCollective.Commenting.DocBlockStructure`, which made a heading in a box of stars a docblock.

Each pass fixes one problem in a docblock, as the fixes rewrite its lines. phpcbf fixes the rest in the passes after.

### One Line or Several

A declaration's docblock, and the file docblock, are over several lines, even when they'd fit on one. A docblock holding
only one tag, before any other statement, is on one line if it fits in `maxLineLength`. A one-line `/** @var type */`
before a promoted constructor property is left alone.

### Markers

A docblock starts with `/**` and ends with `*/`, with no more stars. In one over several lines, the text starts on the
line after the `/**`, with a star before it, and the `*/` is on a line of its own.

PHP takes a comment that starts with `/***` for a block comment, not a docblock, so a heading in a box of stars is left
alone. One with text in it, on the line before a declaration with no docblock, is likely to be a docblock with a star too
many, so it's reported and fixed.

### Stars

- The stars of a docblock over several lines, and its `*/`, line up under the first `*` of the `/**`.
- A tag's line, and the first line of the summary and of the description, have exactly one space after the `*`. Other
  lines with text have at least one, as do lines in a `{ ... }` block or a fenced code block.

### Comments in the Wrong Place

- **A docblock with no tag in a function's body** documents nothing, so it becomes a block comment. That includes a
  closure's or property hook's body. One in an anonymous class's body documents a member, so it stays.
- **A comment before a declaration** is ignored by tools. A run of `//` lines becomes one docblock, with an empty `//`
  line as a blank line. One that contains `*/`, such as a cron time, isn't fixed, as it would end the docblock. Left
  alone: commented-out code (a line ending with `;`, `{`, or `}`, or a comment starting with `#[`), an annotation (a
  comment starting with `@` or `phpcs:`), one that PhpStorm reads (starting with `language=`, `noinspection`, `region`,
  `endregion`, or an `<editor-fold>` tag), a comment after a blank line, and a `//` comment between a declaration and
  its docblock.
- **Two docblocks on a declaration:** the second's text goes after the first's, and its tags after the first's tags. The
  file docblock, followed by a class's, is fine.

### The Summary

- **A summary** doesn't start with a lower-case letter, ends with a full stop, in any script, and is followed by a blank
  line or the end of the docblock. So no line before its last ends with a full stop, where phpDocumentor would end it.
  It holds no inline tag, outside backticks.
- **The fix** only splits the text after the first line ending with a full stop, where phpDocumentor ends the summary,
  with a blank line after that line. Anything else isn't fixed, as a summary that breaks this is often one that was
  never written.
- **A missing summary** isn't fixed either, as it needs writing. A docblock with an `@inheritDoc` tag inherits its
  summary.
- **A property's or constant's docblock that starts with `@var`:** the tag's description becomes the summary, and the
  tag stays only if its type says more than the native type, as `list<int>` does for `array`.
- **The blank line before the tags:** an `@see` or `@link` straight after the description is left to
  `Jumbo.Commenting.PhpDocTags`, which makes it inline.

### Code Examples

Code between `<code>` and `</code>` lines, or `@code` and `@endcode` lines, is fenced where it is. An `@example`
followed by code, on its line or the next, becomes `Example:` and its title, if it has one, then the fenced code,
without the indent its lines share.

- Indented code runs until the indented lines stop, blank lines included, and other code to the first blank line.
- One in the description, or before any other tag, stays where it is. One after another tag moves to the end of the
  description.
- The fence is tagged `json`, `xml`, or `html` when the code is certainly that, and `php` otherwise.
- Code marked only by its indent isn't checked.

A line in a fenced code block that starts with `@`, such as `@foreach` or `@unlink($path);`, isn't a tag, so no sniff
checks or changes it.

### Long Lines and Refilling

- **A docblock on one line too long for `maxLineLength`** goes over three lines: `/**`, the text, and `*/`. A
  declaration's already is, and one with no tag in a function's body becomes a block comment instead.
- **A tag's description too long for its line** is wrapped onto the next lines, not indented further, breaking at the
  last space that fits. The tag, its type and variable, and the description's first word stay on the tag's line.
- **Text broken before its line is full** is refilled: where a line ends in a lower-case letter or `,`, and the next is
  `*`, one space, and a letter, in either case, as many words move up as fit, and a line left empty is removed. This
  applies to the summary, the description, and a tag's description. A line ending in anything else, such as `.`, `:`,
  or `-`, which may split a hyphenated word, or a next line starting with anything else, such as `@`, a digit, or a
  second space, isn't joined.
- **Left as they are:** lines in a fenced code block or a `{ ... }` block, a backtick span (one word, however many
  spaces it holds), and the summary and description when too long, which `Jumbo.Files.LineLength` reports.

Only tags whose layout is known are wrapped and refilled:

| Tag                                                                | The description starts after           |
| ------------------------------------------------------------------ | -------------------------------------- |
| `@param`, `@var`, `@property`, `@property-read`, `@property-write` | The type and the variable, if any      |
| `@return`, `@throws`                                               | The type                               |
| `@see`, `@link`, `@uses`, `@used-by`                               | The first word                         |
| `@since`, `@deprecated`, `@version`                                | The version, if it starts with a digit |
| `@todo`, `@fixme`, `@internal`                                     | The tag                                |

The `phpstan-` and `psalm-` forms of the first row and of `@return` count too. Any other tag, such as `@method`,
`@template`, or `@phpstan-type`, is left whole, as a break could make it invalid.

**Good,** with `maxLineLength` set to 40:

```php
/**
 * Reads the counts from the cache, or
 * loads them.
 *
 * @param int $limit The most counts to
 * read.
 * @return list<int> The counts.
 */
function readCounts(int $limit): array
{
    /**
     * @var array<string, int> $map The
     * map of names.
     */
    $map = [];

    return [];
}
```

**Bad:**

```php
/**
 * Reads the counts
 * from the cache, or loads them.
 *
 * @param int $limit The most counts to read.
 * @return list<int> The counts.
 */
function readCounts(int $limit): array
{
    /** @var array<string, int> $map The map of names. */
    $map = [];

    return [];
}
```

**Good:**

```php
final class Indenter
{
    /**
     * The default number of spaces to indent each level.
     */
    public const int DEFAULT_INDENT = 4;

    /**
     * Formats the value.
     */
    public function format(): string
    {
        /** @var list<int> $ids */
        $ids = $this->loadIds();

        return implode(',', $ids);
    }
}
```

**Bad:**

```php
final class Indenter
{
    /** The default number of spaces to indent each level. */
    public const int DEFAULT_INDENT = 4;

    // Formats the value.
    public function format(): string
    {
        /**
         * @var list<int> $ids
         */
        $ids = $this->loadIds();

        return implode(',', $ids);
    }
}
```

**Codes:**

- `MultiLine`: a declaration's docblock, or the file docblock, on one line.
- `OneLine`: a docblock holding only one tag, before a statement, over several lines when it fits on one.
- `InvalidOpening`: `/***`, or more stars.
- `InvalidClosing`: `**/`, or more stars.
- `ContentAfterOpen`: text on the `/**` line of a docblock over several lines, or on the next line with no star.
- `OneLineStars`: a docblock on one line with a `*` besides those in its markers.
- `ContentBeforeClose`: text before the `*/` of a docblock over several lines.
- `ContentAfterClose`: code after the `*/` of a docblock over several lines. Not fixed.
- `BlankLineAtStart`: a blank line straight after the `/**`.
- `StarAlignment`: a star, or the `*/`, that doesn't line up under the first `*` of the `/**`.
- `StarSpacing`: not exactly one space after the `*` on a tag's line, or the summary's or description's first, or none
  on any other line with text.
- `TextOnlyInBody`: a docblock with no tag inside a function's body.
- `CommentBeforeDeclaration`: a block or `//` comment straight before a declaration. Not fixed if it contains `*/`.
- `Multiple`: a declaration with two docblocks. Not fixed with a comment between them.
- `SpacingBeforeTags`: not exactly one blank line between the summary or description and the tags.
- `SpacingBetweenTags`: more than one blank line between two tags.
- `MissingSummary`: a declaration's docblock, or the file docblock, with no summary. Not fixed.
- `SummaryFormat`: a summary's capital, full stop, blank line after, or inline tag is wrong.
- `VarBeforeSummary`: a property's or constant's docblock that starts with `@var`. Fixed if it has a description.
- `CodeBlock`: a code example that isn't a fenced block.
- `UntaggedFence`: a fenced code block with no language. Not fixed.
- `TooLongForOneLine`: a warning for a docblock on one line too long for `maxLineLength`, other than a declaration's.
- `TagLineTooLong`: a warning for a tag's description too long for its line.
- `Refill`: text broken before its line is full.

**Settings:**

| Property        | Default | Description                               |
| --------------- | ------- | ----------------------------------------- |
| `maxLineLength` | `120`   | The line length a docblock's lines fit in |

---

## Jumbo.Commenting.EmptyComment

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Commenting.EmptyComment`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows an empty comment, of any kind. An empty `//` line between two paragraphs of `//` lines is allowed.

The subclass stops two of the Slevomat sniff's fixes that lose something:

- **A line of stars,** as above and below a heading, isn't an empty comment, so it's left alone. `/** */` still is one.
- **A comment between two words,** as in `return/**/9`, is replaced with a space, so the words aren't joined.

**Good:**

```php
/*****************/
/* Opening times */
/*****************/

// Seconds in a day.
//
// Leap seconds aren't counted.
$day = 86400;
```

**Bad:**

```php
/** */
$day = 86400;
```

**Codes:**

- `EmptyComment`: an empty comment.

---

## Jumbo.Commenting.LineComment

- **From:** Jumbo, replacing `Squiz.Commenting.InlineComment`
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires a space on each side of a comment's `//`, as in `$a = 1; // Text`.

- **Before it,** where it comes after code on the same line. This applies to a `#` comment too. After a comma, the space
  is [`Universal.WhiteSpace.CommaSpacing`](WhiteSpace.md#universalwhitespacecommaspacing)'s.
- **After it,** before the text. `///Text` becomes `// /Text`, so no slash is lost. A line of only slashes, which divides
  one part of a file from the next, is left alone. So is a `#` comment, as
  [`Jumbo.Commenting.DisallowHashComments`](#jumbocommentingdisallowhashcomments) makes it a `//` one.

More than one space is allowed on each side, to line comments up in a column, or for an indented list. A tab after `//`
is reported by [`Jumbo.PHP.DisallowInvisibleCharacters`](PHP.md#jumbophpdisallowinvisiblecharacters), as a tab anywhere
is. Where a comment on a line of its own goes is checked by
[`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent).

The Squiz sniff's fix deletes every slash from a line of them, and it skips a comment after a `}`.

**Good:**

```php
////////////////////
// Opening times
////////////////////

$opens = 9;   // On weekdays.
$closes = 17; // Every day.
```

**Bad:**

```php
//Opening times
$opens = 9;// On weekdays.
```

**Codes:**

- `NoSpaceBefore`: no space between code and a comment after it.
- `NoSpaceAfter`: no space between `//` and the comment's text.

---

## Jumbo.Commenting.PhpDocTagOrder

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** mostly: everything but `StrayText`

Checks the order of a function's `@template`, `@param`, `@return`, and `@throws` tags, which together make up its block
of tags. It's a sniff of its own, as coding standards disagree on the order of tags, so a project can turn it off.

The `@param`, `@return`, and `@throws` order follows the Symfony and Laravel coding standards, and `@template` first
follows PHPStan and Psalm. `Generic.Commenting.DocComment`'s `ParamNotFirst`, `ParamGroup`, and `TagsNotGrouped` put the
`@param` tags first and every tag with the others of its name, and `PhpCollective.Commenting.DocBlockTagOrder` orders
every tag.

- **The block:** the `@template` tags, with their variants and `phpstan-` and `psalm-` forms, then the `@param` group,
  then the `@return` tag and its static analysis forms, then the `@throws` tags, with no other tag between them. A
  blank line may separate two groups.
- **The `@param` group:** the tags about a parameter: `@param`, `@param-out`, `@param-closure-this`,
  `@param-immediately-invoked-callable`, and `@param-later-invoked-callable`, with their `phpstan-` and `psalm-` forms.
  Each parameter's tags are together, in the order of the parameters, with its `@param` first, if it has one, and the
  others in any order. So when a redundant `@param` is removed, the parameter's other tags keep their place. A tag
  that names no parameter, such as `@param-out int`, goes last.
- **A name that matches no parameter** is reported by `Jumbo.Commenting.PhpDocTags` as `UnknownParam`. While a
  docblock has one, its tags aren't moved, as where the tag belongs depends on the name it should have.
- **Other tags** may go before or after the block, in any order. A fix moves the block's tags to where its first tag
  is, with any other tag inside it moved after it, each with the lines that continue it.
- **Stray text** is checked in every docblock. Lines in a `{ ... }` block, such as WordPress's hash notation, and in a
  fenced code block are continuations. While a docblock has a stray line, its tags aren't moved.
- **A function** includes a closure and an arrow function with the docblock straight before it.

**Good:**

```php
/**
 * Returns the matching items.
 *
 * @see Basket::items()
 *
 * @template T of Item
 * @param list<T> $items The items to search.
 * @return list<T> The matching items.
 * @throws DomainException If the name is empty.
 *
 * @since 2.1.0
 */
function matching(array $items): array {}
```

**Bad:**

```php
/**
 * Returns the matching items.
 * @param list<T> $items The items to search.
 * @template T of Item
 * @throws DomainException If the name is empty.
 * @since 2.1.0
 * @return list<T> The matching items.
 */
function matching(array $items): array {}
```

**Codes:**

- `TemplateNotFirst`: the `@template` tags aren't together, at the start of the block.
- `ParamOrder`: a parameter's tags aren't together, in the order of the parameters, or a tag that names no parameter
  isn't last.
- `ParamTagOrder`: a `@param` after another tag about its parameter.
- `ParamsNotTogether`: another tag between the `@param` tags.
- `ReturnNotAfterParams`: a `@return` or `@throws` before a `@param`.
- `ReturnNotTogether`: another tag between the `@return` tag and its static analysis tags.
- `ThrowsNotAfterReturn`: a `@throws` before the `@return`.
- `ThrowsNotTogether`: another tag between the `@throws` tags.
- `BlockNotTogether`: another tag inside the block, between two of its groups.
- `BlankLineInGroup`: a blank line inside a group.
- `BlankLineAroundBlock`: no blank line before the block, or after it when it doesn't end the docblock.
- `StrayText`: a line among the tags that isn't blank, a tag, or the continuation of one. Not fixed.

---

## Jumbo.Commenting.PhpDocTags

- **From:** Jumbo, new. The tag names are from `SlevomatCodingStandard.Commenting.AnnotationName`, the aliases from
  PHP-CS-Fixer's `phpdoc_no_alias_tag` and `general_phpdoc_tag_rename`, and the inline format, spacing, and
  self-reference checks are adapted from its `phpdoc_inline_tag_normalizer`, `phpdoc_single_line_var_spacing`, and
  `phpdoc_return_self_reference`.
- **Extra rule:** catches documentation that doesn't match the code. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** partly: the names, inline tags, `{@inheritDoc}` alone, spacing, self-references, missing types, identical
  repeats, `@deprecated`, and the `@see` and `@link` codes but an unclear target

Checks the tags in a docblock: their names, the format of inline tags, a function's `@param` and `@return` tags, every
`@var` tag, and `@see` and `@link`. A type that doesn't match the code is a bug in the documentation.

It replaces `SlevomatCodingStandard.Commenting.AnnotationName`, whose block tag check skips every tag in a file with a
`namespace` statement, so it hardly ever ran. It also replaces `PhpCollective.Commenting.InlineDocBlock`,
`PhpCollective.Commenting.DocBlockParamNotJustNull`'s `EmptyType`, and `PhpCollective.Commenting.DocBlockReturnTag`,
which has no fix. The order of the tags is checked by [`Jumbo.Commenting.PhpDocTagOrder`](#jumbocommentingphpdoctagorder).

### Names

- **The known names** are the ones `SlevomatCodingStandard.Commenting.AnnotationName` knows: phpDocumentor's tags,
  PHPUnit's, and the static analysis tags, with their `phpstan-` and `psalm-` forms. So `@inheritDoc` is in camel case.
- **Block and inline tags** are both checked, so `{@inheritdoc}` is fixed to `{@inheritDoc}`.

These aliases are replaced, in any case:

| Alias          | Replaced by   |
| -------------- | ------------- |
| `@inheritDocs` | `@inheritDoc` |
| `@returns`     | `@return`     |
| `@type`        | `@var`        |
| `@const`       | `@var`        |
| `@deprec`      | `@deprecated` |
| `@exception`   | `@throws`     |
| `@throw`       | `@throws`     |
| `@licence`     | `@license`    |
| `@examples`    | `@example`    |

Left alone:

- a block tag that a `use` statement imports, such as a Doctrine or JMS annotation
- a name followed by `(` or `\`, as in `@Type("string")` or `@ORM\Column`
- an unknown tag, such as `@static`
- `@property-read` and `@property-write`, which aren't really aliases: PHPStan reports a write to a `@property-read`
- text that only looks like a tag, in the middle of a sentence
- an inline tag split over two lines
- the lines of a `{ ... }` block in a tag's description, such as WordPress's hash notation for an array's keys, where
  `@type` is meant, and tags may be lined up

### Inline Tags

- **The format** is checked for `example`, `id`, `inheritDoc`, `internal`, `link`, `see`, `source`, `toc`, and
  `tutorial`, the tags that can be inline. The `@` goes inside a single brace at each end, with no space after the
  opening brace or before the closing one. The description may have braces in pairs, as in `{@example {"a": 1}}`.
- **`{@inheritDoc}`:** the inline form inherits only the parent's description, at that point, and the tag inherits its
  summary, description, and tags. Alone in a docblock, it's made the tag. Among the tags, it inherits nothing.

### `@param` and `@return`

Checked in the docblock of a function or method, each by its main name, so `@returns` is checked as `@return` before
it's renamed.

- **A type matches** if each of its members is the native type or a more specific form of it, going by
  [PHPStan's types](https://phpstan.org/writing-php-code/phpdoc-types): `list<int>` or `array<string, int>` for `array`,
  `positive-int` for `int`, `true` for `bool`, `int|null` for `?int`, and `$this` for `self` or `static`. A class, a
  template type, or a type alias can't be compared without loading code, so a type with one isn't reported, and nor is
  a variadic parameter's.
- **A missing type:** the native type is added, or `mixed` when there's none, as in `@param int $x The value.` A
  `@return` whose first word is followed by more and isn't a type, as in `@return The total.`, has no type. A word
  counts as a type if it's in the native type, one of PHPStan's, imported, a class in the file or a file in its
  directory, a built-in class, or a template type or type alias declared in the file. But `True`, `False`, `Null`, or
  `Array` with a capital, followed by a lower-case word, starts a sentence, as in
  `@return True on success, false on failure.`, so the fix gives `@return bool True on success, false on failure.` Any
  other word with a capital may be a class that can't be found, so it's only fixed where the native type has no class,
  or it's a word such as `The`. A `@param` with no name isn't fixed.
- **A repeated `@param`** identical to the first, on one line, is removed. Another is reported, as either may be the
  right one.
- **An unknown `@param`** isn't fixed, as its description may be worth keeping, or the parameter may be what's missing.
- **A `@return` variable** is removed when the rest of the description is empty or starts with a capital, so reads as
  a sentence.
- **A tag isn't required,** and one that only repeats the native type is removed by the `UselessAnnotation` codes of
  `Jumbo.TypeHints.ParameterTypeHint` and `Jumbo.TypeHints.ReturnTypeHint`.

### `@var`

On a property, a constant, or an inline variable.

- A property's or typed constant's type is matched as above. A missing type is reported, not fixed.
- A one-line doc comment needs one space after its `/**` and before its `*/`: `/**@var int*/` becomes `/** @var int */`.
- The variable name in a property's or constant's `@var` is removed, as it's redundant and can drift. An inline `@var`
  keeps its name.
- An inline `@var` with its name first is reordered, and one in a `/* */` comment becomes a doc comment. The type is
  moved whole, as in `@var $map array<int, string>`, and isn't moved if it can't be read. A word after the name that
  isn't a type, as in `@var $count The number of users.`, starts the description, so the type is reported as missing.
- An inline `@var` on an assignment becomes an `assert()`, by `SlevomatCodingStandard.PHP.RequireExplicitAssertion`,
  where it can be.

### Spacing

Exactly one space after the tag, for every tag. Also:

- in a `@param`, `@return`, or `@var`, between its type, its variable, and its description
- in a `@throws`, `@see`, `@link`, `@uses`, or `@used-by`, between its first part and its description
- in a `@since`, `@deprecated`, or `@version` that starts with a version, the same

The description itself isn't touched.

### Where Tags Belong

The `*Misplaced` codes report a tag in the docblock of something it can't describe. A docblock before any other
statement, or the file docblock, isn't checked.

`MissingDeprecated`: phpDocumentor reads only the tag, not the `#[\Deprecated]` attribute. The tag is added at the end
of the tags, built from the attribute's `since` and message where each is a plain string, as in
`@deprecated 2.0.0 Use format() instead.` An element with no docblock isn't reported here.

### `@see`, `@link`, and `@example`

An `@see` points to an element, a file, a quoted hook name, or a `doc://` page, and an `@link` to a web page by its
`http://` or `https://` URL. The same rules apply to `{@see ...}` and `{@link ...}`.

- **A qualified name:** a class is shortened as the file's code would refer to it, importing it if needed, as in
  `@see \App\Models\Basket::total()` to `@see Basket::total()`. A global function loses its backslash. A name that
  can't be imported without a clash, or a namespaced function, is reported. A clash is an import or a class declared
  with the same short name, or the short name used in the code or a doc type for a class in the file's own namespace,
  as `new Logger()` would then make the imported one. A file with no namespace isn't checked. Every other name in a
  docblock is shortened by `Jumbo.Namespaces.ReferenceUsedNamesOnly`, which doesn't read `@see`.
- **A member of the same class:** a bare name that only a method, property, constant, or enum case of the class matches
  gets `self::`, as in `@see self::total()`. The class's parent and traits count when they're in the same file. A name
  that a function or global constant also matches is reported, as either may be meant.
- **Parentheses:** a member starting with a lower-case letter, as in `Basket::total`, is a method, and a bare name PHP
  or the file knows as a function, or one starting `hook_`, gets `()` too.
- **After the description:** each `@see` or `@link` in a run straight after the description is wrapped in braces where
  it is, as phpDocumentor reads it as part of the description. One straight after the summary also gets a blank line
  before it. One over several lines isn't fixed.
- **`@example`** points to a file or URL. One followed by code, on its line or the next, is left to
  [`Jumbo.Commenting.DocBlock`](#jumbocommentingdocblock), which makes the code a fenced block.

**Good:**

```php
final class Basket
{
    /**
     * Returns the total.
     *
     * {@inheritDoc}
     *
     * @param positive-int $count The number of items.
     * @return int The total.
     *
     * @see Order::total()
     */
    public function total(int $count): int {}
}
```

**Bad:**

```php
final class Basket
{
    /**
     * Returns the total.
     *
     * { @inheritdoc }
     *
     * @Param string  $count The number of items.
     * @returns int The total.
     *
     * @link Order::total()
     */
    public function total(int $count): int {}
}
```

**Codes:**

- `Casing`: a known tag name in the wrong case, such as `@Return` or `@inheritdoc`.
- `Alias`: a tag that's an alias, in any case.
- `InlineFormat`: an inline tag not written `{@name description}`, such as `@{see Foo}`.
- `InheritDocAlone`: a docblock holding only `{@inheritDoc}`, which becomes the `@inheritDoc` tag.
- `InheritDocInTags`: an inline `{@inheritDoc}` among the tags. Not fixed.
- `UnknownParam`: a tag about a parameter, such as `@param` or `@param-out`, whose name matches no parameter. Not
  fixed.
- `DuplicateParam`: a `@param` that repeats one before it. Removed if it's identical.
- `ParamTypeMismatch`: a `@param` type that doesn't match the parameter's native type. Not fixed.
- `ReturnTypeMismatch`: a `@return` type that doesn't match the native return type. Not fixed.
- `MissingType`: a `@param`, `@return`, or `@var` with no type, as in `@param $x The value.`
- `Spacing`: a tag without exactly one space between its parts.
- `SelfReference`: a `@return` with `this` or `@this` for `$this`, or `$self` or `@self` for `self`.
- `ReturnVariable`: a `@return` description that starts with a variable, as in `@return int $count The count.`
- `VarTypeMismatch`: a property's or constant's `@var` type that doesn't match its native type. Not fixed.
- `VarName`: a property's or constant's `@var` that names the variable.
- `VarNameOrder`: an inline `@var` with the name before the type, as in `@var $a int`.
- `VarInBlockComment`: an inline `@var` in a `/* */` comment, which tools ignore.
- `VarMisplaced`: a `@var` in a function's or structure's docblock. Not fixed.
- `ParamMisplaced`: a `@param` or `@return` in a structure's, property's, or constant's docblock. Not fixed.
- `ThrowsMisplaced`: a `@throws` in a structure's or constant's docblock. Not fixed.
- `ClassTagMisplaced`: a `@method`, `@property`, or `@mixin` in a function's, property's, or constant's docblock. Not
  fixed.
- `MissingDeprecated`: an element with a `#[\Deprecated]` attribute and no `@deprecated` tag.
- `ExampleTarget`: a warning for an `@example` that points to neither a file nor a URL, and isn't code.
- `SeeUrl`: an `@see` holding a web page's URL, which is an `@link`.
- `LinkNotUrl`: an `@link` holding anything but a URL. Fixed to `@see` where its target is clear.
- `SeeQualifiedName`: an `@see` that names an element by its fully qualified name.
- `SeeSelf`: an `@see` that names a member of the same class without `self::`.
- `SeeParentheses`: an `@see` that names a method, function, or Drupal hook without `()`.
- `SeeAfterDescription`: an `@see` or `@link` straight after the description, which makes it inline.

---

## Jumbo.Commenting.Region

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** mostly: the form and the blank lines

Checks `#region` and `#endregion` comments, which mark code that editors can fold. It's a sniff of its own, so a project
that doesn't use regions can turn it off. No inherited sniff checks regions: the Squiz, PEAR, and Drupal comment sniffs
report every `#region` as a `#` comment.

A marker is a comment on a line of its own. After `#`, with or without spaces, it's `region` or `endregion` in any case,
then a space or the end of the line. After `//`, it's the same words in lower case only, and only where it has a match,
so `// Region lookups`, `// regional prices`, and `// region names are in the settings.` are ordinary comments.

- **The form:** `// region Static methods`, `#Region Static methods`, and `# region Static methods` become
  `#region Static methods`, and `//endregion` becomes `#endregion`. The description is kept.
- **Pairs:** regions may nest, and each `#endregion` closes the last `#region` still open. An unmatched marker isn't
  fixed.
- **Placement:** a marker inside a function, method, closure, property hook, anonymous class, or array, at any depth, or
  an `#endregion` in a different block from its `#region`, is reported. So is one before a trait's `use`, as PER says
  that the first "MUST be declared on the next line after the opening brace". Not fixed.
- **Blank lines:** none comes between a marker and an opening brace straight before it or a closing brace straight after
  it, and none after a marker that ends the file. They aren't checked around a marker in the wrong place.
- **The indent** of a marker is checked by
  [`Jumbo.WhiteSpace.ConsistentIndent`](WhiteSpace.md#jumbowhitespaceconsistentindent), with
  `checkComments` on in Jumbo.

**Good:**

```php
final class Basket
{
    #region Static methods

    public static function empty(): self
    {
        return new self();
    }

    #endregion
}
```

**Bad:**

```php
final class Basket
{
    // region Static methods
    public static function empty(): self
    {
        #region Body
        return new self();
    }
    //endregion
}
```

**Codes:**

- `Marker`: a marker not written `#region`, a space, and a description, or `#endregion`.
- `Unmatched`: a `#region` with no `#endregion` after it, or an `#endregion` with no `#region` before it.
- `Placement`: a marker not directly in the file, a namespace, or a named class, interface, trait, or enum, one before a
  trait's `use`, or a split pair.
- `BlankLines`: not exactly one blank line before and after a marker.

---

## Jumbo.Commenting.RequireDocBlock

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** partly: an override's `@inheritDoc`

Requires a docblock on every class, interface, trait, enum, property, constant, method, and function. Constants include
global ones. It's a sniff of its own, as many projects don't want a docblock on everything.

`Squiz.Commenting.ClassComment`, `FunctionComment`, and `VariableComment` require docblocks with none of these
exemptions, and `PhpCollective.Commenting.DocBlock` only asks for one where types are missing.

- **An override:** a method that overrides a parent's or implements an interface's, and a property that redeclares a
  parent's, gets a docblock holding `@inheritDoc`, which phpDocumentor fills in from the parent's. It counts as an
  override when the parent class, interface, or trait is in the same file, and the member isn't private, or the member
  has an `#[Override]` attribute. The docblock goes before the member's attributes, and any comments and phpcs
  annotations above it, so an annotation still applies to the member.
- **Anything else** needs a summary written, which says something its name and type don't, so it's reported, not
  fixed.
- **Not required:**
  - an enum case, whose name usually says it all
  - a promoted constructor property, which the constructor's `@param` documents
  - a constant after the first in a run with no blank line between them, which may share its docblock
  - a closure, an arrow function, an anonymous class and its members, and a property hook
- A `//` comment or a phpcs annotation may come between a docblock and its declaration.

**Good:**

```php
/**
 * A child class.
 */
final class Child extends Base
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function describe(): string
    {
        return 'child';
    }
}
```

**Bad:**

```php
final class Child extends Base
{
    #[Override]
    public function describe(): string
    {
        return 'child';
    }
}
```

**Codes:**

- `Missing`: a declaration with no docblock.

---

## Jumbo.Commenting.Todo

- **From:** Jumbo, new
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** mostly: the form, and a marker in the summary or description where the note's end is clear

Requires a note of work still to do to be written `@todo`, and a note of something broken `@fixme`, in lower case, then
one space and the note. It checks `//`, `#`, and block comments, and docblocks. It's a sniff of its own, so a project
with another convention can turn it off.

One form is easy to search for, and PhpStorm's TODO window finds both. `Generic.Commenting.Todo` and `Fixme` only give a
warning for each note, with no fix.

- **A marker** starts the comment's text, or a line of it. It's `TODO` or `FIXME` in upper case, either word in any case
  followed by a colon, as in `Todo:`, or the `@` form in any case, as in `@TODO` or `@FixMe`. So
  `// Clear the todo list.` and `// Todo items are cleared here.` aren't markers.
- **The form:** the marker becomes `@todo` or `@fixme`, and any spaces, colon, or hyphen before the note become one
  space. The note is kept as written.
- **In a docblock's summary or description,** a tag line would end it, so the marker moves, with its note, to the start
  of the tags. That's the smallest move. It's only moved when the line after it is blank, a tag, or the end of the
  docblock, so where the note ends is clear. Otherwise it's reported, and the form isn't fixed either.
- **The note** may be as short as an issue number. A missing one isn't fixed.
- A line in a fenced code block in a docblock isn't read, nor is one in an indented code block, as in Markdown: after a
  blank line, with four or more spaces after the star.

**Good:**

```php
// @todo Add support for right-to-left text.
/* @fixme Breaks on an empty string. */

/**
 * Formats the label.
 *
 * @todo Add support for right-to-left text.
 *
 * @param string $label The label.
 */
function format(string $label): string {}
```

**Bad:**

```php
// TODO: Add support for right-to-left text.
/* FIXME - Breaks on an empty string. */

/**
 * Formats the label.
 *
 * Todo: add support for right-to-left text.
 *
 * @param string $label The label.
 */
function format(string $label): string {}
```

**Codes:**

- `Format`: a marker not written `@todo` or `@fixme`, then one space and the note.
- `NotInTags`: a marker in a docblock's summary or description.
- `MissingNote`: a marker with no note after it.
