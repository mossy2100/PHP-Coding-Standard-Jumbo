# Jumbo Custom Sniffs

The sniffs written for the [Jumbo](Jumbo.md) standard. Each one fills a gap in the [inherited sniffs](Jumbo_Inherited_Sniffs.md), or replaces an inherited sniff
that misreads modern PHP. Each section gives the reason. The custom sniffs for PER Coding Style itself are in
[PERCS31 Custom Sniffs](PERCS31_Custom_Sniffs.md).

| Sniff                                                      | Checks                                                          | Fixable |
| ---------------------------------------------------------- | --------------------------------------------------------------- | ------- |
| `Jumbo.Arrays.ElementComma`                                | A multi-line array element's comma on the element's last line   | Yes     |
| `Jumbo.Classes.ConstantSpacing`                            | Blank lines after a constant, safe on the last line             | Yes     |
| `Jumbo.Classes.EmptyLinesAroundClassBraces`                | No blank lines inside class braces, allowing `{}`               | Yes     |
| `Jumbo.Classes.EnumCaseSpacing`                            | Blank lines after an enum case, safe on the last line           | Yes     |
| `Jumbo.Classes.MagicMethods`                               | `implements \Stringable` with `__toString()`; no `__sleep()`    | Mostly  |
| `Jumbo.Classes.MemberModifiers`                            | `private`, `static` and `final` as the class needs              | Yes     |
| `Jumbo.Classes.PropertySpacing`                            | Blank lines after a property, safe on the last line             | Yes     |
| `Jumbo.Classes.RequireSingleLineClassHeader`               | A split class, interface or enum header fits on a line          | Yes     |
| `Jumbo.Classes.RequireSingleLineMethodSignature`           | A short signature on one line, skipping hooks and line breaks   | Yes     |
| `Jumbo.Commenting.BlockComment`                            | A block comment's indents, and the spaces around one on a line  | Yes     |
| `Jumbo.Commenting.DocBlock`                                | A docblock's layout and text, apart from its tags               | Mostly  |
| `Jumbo.Commenting.DisallowHashComments`                    | `//` for a comment, not `#`, except for a region marker         | Yes     |
| `Jumbo.Commenting.PhpDocTagOrder`                          | Order of `@template`, `@param`, `@return` and `@throws`         | Mostly  |
| `Jumbo.Commenting.PhpDocTags`                              | Docblock tags: names, types, spacing and where they go          | Yes     |
| `Jumbo.Commenting.Region`                                  | `#region` and `#endregion`: form, pairs, place, blank lines     | Mostly  |
| `Jumbo.Commenting.RequireDocBlock`                         | A docblock on every declaration, `@inheritDoc` on an override   | Partly  |
| `Jumbo.Commenting.Todo`                                    | `@todo` and `@fixme`, with a note, at the start of the tags     | Mostly  |
| `Jumbo.Commenting.TrailingComment`                         | A space between code and a `//` comment after it                | Yes     |
| `Jumbo.ControlStructures.HeaderLayout`                     | A header on one line if it fits, else split with its condition  | Yes     |
| `Jumbo.ControlStructures.LanguageConstructWithParentheses` | No `echo('x')`, allowing `exit()` and `die()`                   | Yes     |
| `Jumbo.ControlStructures.MatchArmWrapIndent`               | One line if it fits, else a wrapped `match` arm indented once   | Yes     |
| `Jumbo.ControlStructures.RequireNullSafeObjectOperator`    | `$a?->b()`, skipping a call that makes a closure                | Yes     |
| `Jumbo.ControlStructures.RequireShortTernaryOperator`      | `$a ?: $b`, skipping a `?` that isn't a ternary's               | Yes     |
| `Jumbo.ControlStructures.SimplifyForLoop`                  | `while ($a)`, not `for (; $a;)`, and `while (true)`             | Yes     |
| `Jumbo.Formatting.RequireSingleLineStatement`              | A split statement or `case` label fits on a line                | Yes     |
| `Jumbo.Functions.RequireArrowFunction`                     | An arrow function for a closure that only returns, if it's safe | Yes     |
| `Jumbo.Functions.RequireSingleLineSignature`               | A split function or closure signature fits on a line            | Yes     |
| `Jumbo.Namespaces.OneImportPerStatement`                   | One import per `use` statement                                  | Yes     |
| `Jumbo.Namespaces.UnusedUses`                              | No unused `use` statements, safe with a miscased `use Function` | Yes     |
| `Jumbo.NamingConventions.ValidNamespaceName`               | A namespace's name in ASCII                                     | No      |
| `Jumbo.NamingConventions.ValidVariableName`                | `$camelCase` names, with no leading underscore                  | Partly  |
| `Jumbo.Operators.BooleanOperatorPrecedence`                | Parentheses where `&&` and `\|\|` are mixed                     | Partly  |
| `Jumbo.Operators.IncrementStyle`                           | `$i++;` alone, not `++$i;` or `$i += 1;`                        | Mostly  |
| `Jumbo.PHP.AssignmentPlacement`                            | No assignment in a condition, a statement or an expression      | Partly  |
| `Jumbo.PHP.BuiltInNameCase`                                | Built-in classes and magic methods in their own case            | Yes     |
| `Jumbo.PHP.DisallowInvisibleCharacters`                    | No invisible characters, such as a tab or zero-width space      | Mostly  |
| `Jumbo.PHP.EmbeddedPhp`                                    | A block's tags on their own lines, level with its code          | Mostly  |
| `Jumbo.PHP.FunctionCalls`                                  | Calls with a better form, such as a cast for `intval()`         | Mostly  |
| `Jumbo.PHP.IntegerLiteral`                                 | `0xFF` and `0o755`, not `0XFF`, `0xff` or `0755`                | Yes     |
| `Jumbo.PHP.LanguageConstructs`                             | `exit`, not `die`, and one `isset()` for several                | Yes     |
| `Jumbo.PHP.RemoveUselessCode`                              | No code that does nothing, such as `$this?->`                   | Mostly  |
| `Jumbo.PhpUnit.RequireDedicatedAssertions`                 | PHPUnit's dedicated assertions, such as `assertIsInt($a)`       | Yes     |
| `Jumbo.PhpUnit.TestClass`                                  | No PHPUnit annotations, and the `setUp()` hooks `protected`     | Yes     |
| `Jumbo.Strings.InterpolatedVariables`                      | Braces around variables in strings, no quotes around a lone one | Yes     |
| `Jumbo.TypeHints.DeclareStrictTypes`                       | `strict_types=1` required, allowing `<?php declare(...) ?>`     | Yes     |
| `Jumbo.TypeHints.ParameterTypeHint`                        | Parameter type hints, skipping a promoted hook                  | Yes     |
| `Jumbo.TypeHints.ParameterTypeHintSpacing`                 | Parameter type hint spacing, skipping a promoted hook           | Yes     |
| `Jumbo.WhiteSpace.BlockBlankLines`                         | No blank line at either end of a block `declare` or a hook      | Yes     |
| `Jumbo.WhiteSpace.DocBlockSpacing`                         | No blank line after a doc comment, before any declaration       | Yes     |
| `Jumbo.WhiteSpace.DuplicateSpaces`                         | No run of spaces, allowing lined-up comments after code         | Yes     |
| `Jumbo.WhiteSpace.LanguageConstructSpacing`                | One space after `return`, `echo` and others, with no line break | Yes     |

## Jumbo.Arrays.ElementComma

Requires the comma after an element of a multi-line array or destructuring list to be on the element's last line, not
the next one.

**Why:** PER Coding Style says nothing about where an array element's comma goes. Squiz `ArrayDeclaration`'s `NoComma`
check covers it, but only for a keyed element, and it expects the comma on the line after a heredoc's closing marker, as
before PHP 7.3. So it reports `EOT,`, and its fix puts the comma on a line of its own. PERCS31 excludes it, and this
sniff replaces it in Jumbo, for keyed and unkeyed elements, in arrays and in destructuring lists such as
`[$a, $b] = $pair;`. A heredoc's or nowdoc's closing marker counts as the element's last line.

**Auto-fixable:** yes, unless a comment is between the element and its comma.

**Good:**

```php
$messages = [
    'greeting' => <<<EOT
        Hello, {$name}.
        EOT,
    'farewell' => 'Goodbye.',
];
```

**Bad:**

```php
$messages = [
    'greeting' => 'Hello.'
    , 'farewell' => 'Goodbye.',
];
```

---

## Jumbo.Classes.ConstantSpacing, EnumCaseSpacing and PropertySpacing

Enforce the blank lines after a class constant, enum case or property. These replace
`SlevomatCodingStandard.Classes.ConstantSpacing`, `EnumCaseSpacing` and `PropertySpacing`, and skip a member on the last
line of a file.

**Why:** the parents assume there's a line after every member, so `public int $a = 1; }` on a file's last line is a PHP
fatal error. That ends the whole run, and loses the report for every other file. PERCS31 reports the closing brace
anyway. Each sniff only adds that one check, and can go once Slevomat fixes it.

**Auto-fixable:** yes, as the parents.

---

## Jumbo.Classes.EmptyLinesAroundClassBraces

Disallows blank lines after a class's opening brace and before its closing brace. This replaces
`SlevomatCodingStandard.Classes.EmptyLinesAroundClassBraces`.

**Why:** `SlevomatCodingStandard.Classes.EmptyLinesAroundClassBraces` rejects an empty body written as `{}` on one line,
which [PER Coding Style 3.1, Sections 4 and 4.4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) recommends. This sniff skips that case, and leaves everything else to the
parent. See [PERCS31.Formatting.EmptyBody](PERCS31_Custom_Sniffs.md#percs31formattingemptybody).

**Auto-fixable:** yes, as the parent.

---

## Jumbo.Classes.MagicMethods

Checks what a class's magic methods imply:

- **`MissingStringable`:** a class with `__toString()` that neither extends a class nor implements an interface gets
  `implements \Stringable`, which PHP adds anyway. With another interface, `Stringable` may already be inherited.
- **`SleepWakeup`,** a warning: `__sleep()` and `__wakeup()` are superseded by `__serialize()` and
  `__unserialize()`. Not fixed, as `__sleep()` returns property names where `__serialize()` returns the data.

**Why:** PER Coding Style 3.1 has no rules for these, so this is an extra rule. A class that can be a string says so,
and the newer serialization methods work with the data itself. These are php-cs-fixer's `stringable_for_to_string` and
`modern_serialization_methods`.

**Auto-fixable:** `MissingStringable` only.

---

## Jumbo.Classes.MemberModifiers

Checks a member's modifiers against what its class allows or needs:

- **`ProtectedToPrivate`:** a `protected` constant, property, method or set visibility, as in `protected(set)`, becomes
  `private` where nothing else can see it: in a final class that extends no class and uses no trait, or an enum that
  uses no trait.
- **`StaticPrivateMethod`:** a private method whose body never uses `$this` becomes `static`, and its `$this->name()`
  calls in the class become `self::name()`. It's left alone if it calls a method of the class that isn't static, or
  one the sniff can't see, or uses `parent::`, a closure that isn't static, or `get_class()` with no argument. A method
  that calls one made static qualifies on phpcbf's next pass. A magic method is never made static, and a trait's
  methods aren't checked.
- **`UnnecessaryFinal`:** a warning for `final` on a method, constant or property of a final class, or in one of its
  trait aliases, where it has no effect. The `final` is removed. It replaces
  `Generic.CodeAnalysis.UnnecessaryFinalModifier`, which has no fix.

**Why:** PER Coding Style 3.1 has no rules for these, so this is an extra rule. Each says what the code already does:
a member nothing else can reach is private, a method that needs no object is static, and nothing in a final class can
be overridden. The first two are php-cs-fixer's `protected_to_private` and `static_private_method`.

**Auto-fixable:** yes, apart from a trait alias of only `as final;`, as `as` needs something after it.

**Good:**

```php
final class Price
{
    private int $cents;

    public function __toString(): string
    {
        return self::format($this->cents);
    }

    private static function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
```

**Bad:**

```php
final class Price
{
    protected int $cents;

    final public function __toString(): string
    {
        return $this->format($this->cents);
    }

    private function format(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
```

---

## Jumbo.Classes.RequireSingleLineMethodSignature

Requires a method signature that fits within the line length to be written on one line, skipping one with a hook on a
promoted constructor parameter, or a token with a line break in it. This replaces
`SlevomatCodingStandard.Classes.RequireSingleLineMethodSignature`.

**Why:** the parent takes the `;` in a hook on a promoted constructor parameter, e.g.
`public string $name { set => trim($value); }`, as the end of the signature, so its fix joins only part of it, and
`phpcbf` can't finish. [PER Coding Style 3.1, Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) allows a single short hook there, so this sniff skips a
function with one, and leaves everything else to the parent. See [`PERCS31.Classes.PropertyHooks`](PERCS31_Custom_Sniffs.md#percs31classespropertyhooks).

The parent's fix also replaces every line break in the signature with a space, even one inside a token: a `//` comment
then hides the rest of the code, a heredoc or nowdoc no longer parses, and a string written over several lines changes
its value. So this sniff skips a signature with a comment, string, heredoc or nowdoc that has a line break in it.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.Commenting.BlockComment

Checks the layout of a block comment, `/* ... */`. A docblock, `/** ... */`, isn't checked.

**A comment over several lines:**

- Each line after the first is indented at least as far as the line the `/*` is on. A blank line is allowed.
- A `*/` on a line by itself lines up with the `/*`.
- Text may share a line with the `/*` or the `*/`.
- A comment with a `*` starting each line is allowed, and its `*/` may be one column to the right, under the stars.

Where the `/*` itself goes is checked by [`PERCS31.WhiteSpace.ScopeIndent`](PERCS31_Custom_Sniffs.md#percs31whitespacescopeindent), as for a statement.

**A comment on one line:**

- One space after `/*`, and one before `*/`, as in `/* Text */`.
- With code before it on the line, one space before it. With code after it, one space after it.
- The space between a comment and a bracket, comma or operator beside it, or a semicolon after it, isn't checked here,
  as the sniffs for those report it. So `foo(/* none */ $a)` has no space after the `(`.

**Why:** PER Coding Style 3.1 has no rule for comments, so this is an extra rule. `Squiz.Commenting.BlockComment` wants
the text indented four spaces past the `/*`, which isn't this layout.

**Auto-fixable:** yes.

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
    $speed =   /*metres per second*/   $engine->start();
}
```

---

## Jumbo.Commenting.DocBlock

Checks a docblock's layout and text, apart from its tags. A declaration is a class, interface, trait, enum, function,
method, property, constant or enum case.

| Code                       | Reported when                                                                                |
| -------------------------- | -------------------------------------------------------------------------------------------- |
| `MultiLine`                | A declaration's docblock, or the file docblock, is on one line                               |
| `OneLine`                  | A docblock holding only one tag, before a statement, is over several lines and fits on one   |
| `OneLineStars`             | A docblock on one line has a `*` besides those in its markers                                |
| `ContentBeforeClose`       | Text comes before the `*/` of a docblock over several lines                                  |
| `ContentAfterClose`        | Code comes after the `*/` of a docblock over several lines. Not fixed                        |
| `BlankLineAtStart`         | A blank line comes straight after the `/**`                                                  |
| `StarSpacing`              | Not exactly one space after the `*` on a tag's line, or the summary's or description's first |
| `TextOnlyInBody`           | A docblock with no tag is inside a function's body                                           |
| `CommentBeforeDeclaration` | A block or `//` comment is straight before a declaration                                     |
| `Multiple`                 | A declaration has two docblocks. Not fixed with a comment between them                       |
| `SpacingBeforeTags`        | Not exactly one blank line between the summary or description and the tags                   |
| `MissingSummary`           | A declaration's docblock, or the file docblock, has no summary. Not fixed                    |
| `SummaryFormat`            | A summary's capital, full stop, blank line after, or inline tag is wrong                     |
| `VarBeforeSummary`         | A property's or constant's docblock starts with `@var`. Fixed if it has a description        |
| `CodeBlock`                | A code example isn't a fenced block                                                          |
| `UntaggedFence`            | A fenced code block has no language. Not fixed                                               |

- **One line or several:** a declaration's docblock, and the file docblock, are over several lines, even when they'd
  fit on one. A docblock holding only one tag, before any other statement, is on one line if it fits in `lineLength`
  (120 in Jumbo). A one-line `/** @var type */` before a promoted constructor property is left alone.
- **`StarSpacing`:** a tag's line, and the first line of the summary and of the description, have exactly one space
  after the `*`. Other lines have at least one, as `Squiz.Commenting.DocCommentAlignment` requires. Lines in a
  `{ ... }` block or a fenced code block aren't checked.
- **`TextOnlyInBody`:** a docblock in a function's, closure's or property hook's body documents nothing, so it becomes
  a block comment. One in an anonymous class's body documents a member, so it stays.
- **`CommentBeforeDeclaration`:** tools ignore other comments. A run of `//` lines becomes one docblock, with an empty
  `//` line as a blank line. Left alone: commented-out code (a line ending with `;`, `{` or `}`), an annotation (a
  comment starting with `@` or `phpcs:`), a comment after a blank line, and a `//` comment between a declaration and
  its docblock.
- **`Multiple`:** the second docblock's text goes after the first's, and its tags after the first's tags. The file
  docblock, followed by a class's, is fine.
- **`SpacingBeforeTags`:** an `@see` or `@link` straight after the description is left to `Jumbo.Commenting.PhpDocTags`,
  which makes it inline.
- **`MissingSummary`:** a docblock with an `@inheritDoc` tag inherits its summary. A summary needs writing, so it isn't
  fixed.
- **`SummaryFormat`:** a summary starts with a capital letter, ends with a full stop, and is followed by a blank line or
  the end of the docblock, so no line before its last ends with a full stop, where phpDocumentor would end it. It holds
  no inline tag, outside backticks. Only text after the first line ending with a full stop, where phpDocumentor ends
  the summary, is fixed, with a blank line after that line. Anything else isn't, as a summary that breaks this is often
  one that was never written.
- **`VarBeforeSummary`:** the tag's description becomes the summary, and the tag stays only if its type says more than
  the native type, as `list<int>` does for `array`.
- **`CodeBlock`:** code between `<code>` and `</code>` lines, or `@code` and `@endcode` lines, is fenced where it is.
  An `@example` followed by code, on its line or the next, becomes `Example:` and its title, if it has one, then the
  fenced code, without the indent its lines share. Indented code runs until the indented lines stop, blank lines
  included, and other code to the first blank line. One in the description, or before any other tag, stays where it
  is. One after another tag moves to the end of the description. The fence is tagged `json`, `xml` or `html` when the code is certainly that,
  and `php` otherwise. Code marked only by its indent isn't checked.

Each pass fixes one problem in a docblock, as the fixes rewrite its lines. phpcbf fixes the rest in the passes after.

**Why:** PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. It replaces
`SlevomatCodingStandard.Commenting.RequireOneLineDocComment`, which also put a declaration's docblock on one line, and
`RequireOneDocComment`, which had no fix and reported a file docblock followed by a class's. It also replaces
`Generic.Commenting.DocComment.SpacingBeforeTags` and `Squiz.Commenting.DocCommentAlignment.SpaceAfterStar`, which
reported cases these rules allow. The comment and summary checks are adapted from PHP-CS-Fixer's `phpdoc_to_comment`,
`comment_to_phpdoc` and `phpdoc_summary`, which adds the full stop instead.

**Auto-fixable:** mostly: all but `ContentAfterClose`, `MissingSummary` and `UntaggedFence`, and a `Multiple`,
`SummaryFormat` or `VarBeforeSummary` whose fix isn't clear.

**Good:**

```php
/**
 * The default number of spaces to indent each level.
 */
public const int DEFAULT_INDENT = 4;

/** @var list<int> $ids */
$ids = $this->loadIds();
```

**Bad:**

```php
/** The default number of spaces to indent each level. */
public const int DEFAULT_INDENT = 4;

// Formats the value.
public function format(): string

/**
 * @var list<int> $ids
 */
$ids = $this->loadIds();
```

---

## Jumbo.Commenting.DisallowHashComments

Requires `//` for a single-line comment, not `#`, except for the words in its `exceptions` property, `region` and
`endregion` by default. `# Text` is fixed to `// Text`, and `#Text` to `// Text`, adding the space
`Squiz.Commenting.InlineComment` requires. Only the marker changes, never the comment's text.

- An exception is a whole word after the `#` and any spaces, then a space or the end of the line. Matching ignores
  case, so `#region Constants`, `#endregion`, `#Region` and `# region` are allowed, and
  [`Jumbo.Commenting.Region`](#jumbocommentingregion) fixes their form. `#regional` isn't an exception.
- An attribute (`#[...]`), a shebang line before `<?php`, and a `#` in a string or block comment aren't comments, so
  they aren't checked.
- Set `exceptions` to a comma-separated list of words, or to an empty string to report every `#` comment.

**Why:** PER Coding Style 3.1 has no rule for comments, so this is an extra rule. `//` is the usual marker, and one
marker is easier to read and search for. The vendor sniffs for this (Squiz and PEAR) report every `#` comment,
including `#region`, which editors fold code on.

**Auto-fixable:** yes.

**Good:**

```php
#region Constants

// Seconds in a day.
const DAY = 86400;

#endregion
```

**Bad:**

```php
# Seconds in a day.
const DAY = 86400;
```

---

## Jumbo.Commenting.PhpDocTagOrder

Checks the order of a function's `@template`, `@param`, `@return` and `@throws` tags, which together make up its block
of tags. It's a sniff of its own, as coding standards disagree on the order of tags, so a project can turn it off.

| Code                   | Reported when                                                                               |
| ---------------------- | ------------------------------------------------------------------------------------------- |
| `TemplateNotFirst`     | The `@template` tags aren't together, at the start of the block                             |
| `ParamOrder`           | The `@param` tags aren't in the order of the parameters, each with its static analysis tags |
| `ParamsNotTogether`    | Another tag is between the `@param` tags                                                    |
| `ReturnNotAfterParams` | A `@return` or `@throws` comes before a `@param`                                            |
| `ReturnNotTogether`    | Another tag is between the `@return` tag and its static analysis tags                       |
| `ThrowsNotAfterReturn` | A `@throws` comes before the `@return`                                                      |
| `ThrowsNotTogether`    | Another tag is between the `@throws` tags                                                   |
| `BlockNotTogether`     | Another tag is inside the block, between two of its groups                                  |
| `BlankLineInGroup`     | A blank line is inside a group                                                              |
| `BlankLineAroundBlock` | No blank line comes before the block, or after it when it doesn't end the docblock          |
| `StrayText`            | A line among the tags isn't blank, a tag, or the continuation of one. Not fixed             |

- **The block:** the `@template` tags, with their variants and `phpstan-` and `psalm-` forms, then the `@param` tags,
  then the `@return` tag and its static analysis forms, then the `@throws` tags, with no other tag between them. A
  blank line may separate two groups.
- **`ParamOrder`:** each `@param` in the order of the parameters, followed by its `@phpstan-param` or `@psalm-param`
  and its `@param-out`. One with no `@param` goes after the group's last tag.
- **Other tags** may go before or after the block, in any order. A fix moves the block's tags to where its first tag
  is, with any other tag inside it moved after it, each with the lines that continue it.
- **`StrayText`:** checked in every docblock. Lines in a `{ ... }` block, such as WordPress's hash notation, are
  continuations. While a docblock has a stray line, its tags aren't moved.
- **A function** includes a closure and an arrow function with the docblock straight before it.

**Why:** PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. The `@param`, `@return` and
`@throws` order follows the Symfony and Laravel coding standards, and `@template` first follows PHPStan and Psalm.
`Generic.Commenting.DocComment`'s `ParamNotFirst`, `ParamGroup` and `TagsNotGrouped` put the `@param` tags first and
every tag with the others of its name, and `PhpCollective.Commenting.DocBlockTagOrder` orders every tag.

**Auto-fixable:** mostly: everything but `StrayText`.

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
```

---

## Jumbo.Commenting.PhpDocTags

Checks the tags in a docblock: their names, the format of inline tags, a function's `@param` and `@return` tags, and
every `@var` tag.

| Code                   | Reported when                                                                                         |
| ---------------------- | ----------------------------------------------------------------------------------------------------- |
| `Casing`               | A known tag name is in the wrong case, such as `@Return` or `@inheritdoc`                             |
| `Alias`                | A tag is an alias, in any case: see the table below                                                   |
| `InlineFormat`         | An inline tag isn't written `{@name description}`, such as `@{see Foo}`                               |
| `InheritDocAlone`      | A docblock holds only `{@inheritDoc}`, which becomes the `@inheritDoc` tag                            |
| `InheritDocInTags`     | An inline `{@inheritDoc}` is among the tags. Not fixed                                                |
| `UnknownParam`         | A `@param`'s name matches no parameter. Not fixed                                                     |
| `DuplicateParam`       | A `@param` repeats one before it. Removed if it's identical                                           |
| `ParamTypeMismatch`    | A `@param`'s type doesn't match the parameter's native type. Not fixed                                |
| `ReturnTypeMismatch`   | A `@return`'s type doesn't match the native return type. Not fixed                                    |
| `MissingType`          | A `@param`, `@return` or `@var` has no type, as in `@param $x The value.`                             |
| `Spacing`              | A tag hasn't exactly one space between its parts                                                      |
| `SelfReference`        | A `@return` has `this` or `@this` for `$this`, or `$self` or `@self` for `self`                       |
| `ReturnVariable`       | A `@return` description starts with a variable, as in `@return int $count The count.`                 |
| `VarTypeMismatch`      | A property's or constant's `@var` type doesn't match its native type. Not fixed                       |
| `VarName`              | A property's or constant's `@var` names the variable, which is redundant                              |
| `VarNameOrder`         | An inline `@var` has the name before the type, as in `@var $a int`                                    |
| `VarInBlockComment`    | An inline `@var` is in a `/* */` comment, which tools ignore                                          |
| `VarMisplaced`         | A `@var` is in a function's or structure's docblock. Not fixed                                        |
| `ParamMisplaced`       | A `@param` or `@return` is in a structure's, property's or constant's docblock. Not fixed             |
| `ThrowsMisplaced`      | A `@throws` is in a structure's or constant's docblock. Not fixed                                     |
| `ClassTagMisplaced`    | A `@method`, `@property` or `@mixin` is in a function's, property's or constant's docblock. Not fixed |
| `MissingDeprecated`    | An element with a `#[\Deprecated]` attribute has no `@deprecated` tag                                 |
| `ExampleTarget`        | A warning for an `@example` that points to neither a file nor a URL, and isn't code                   |
| `SeeUrl`               | An `@see` holds a web page's URL, which is an `@link`                                                 |
| `LinkNotUrl`           | An `@link` holds anything but a URL. Fixed to `@see` where its target is clear                        |
| `SeeQualifiedName`     | An `@see` names an element by its fully qualified name                                                |
| `SeeSelf`              | An `@see` names a member of the same class without `self::`                                           |
| `SeeParentheses`       | An `@see` names a method, function or Drupal hook without `()`                                        |
| `SeeAfterDescription`  | An `@see` or `@link` is straight after the description, which makes it inline                         |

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

- **Casing:** the known names are the ones `SlevomatCodingStandard.Commenting.AnnotationName` knows: phpDocumentor's
  tags, PHPUnit's, and the static analysis tags, with their `phpstan-` and `psalm-` forms. So `@inheritDoc` is in camel
  case.
- **Inline format:** checked for `example`, `id`, `inheritDoc`, `internal`, `link`, `see`, `source`, `toc` and
  `tutorial`, the tags that can be inline. The `@` goes inside a single brace at each end, with no space after the
  opening brace or before the closing one.
- **Block and inline tags:** both are checked, so `{@inheritdoc}` is fixed to `{@inheritDoc}`.
- **`{@inheritDoc}`:** the inline form inherits only the parent's description, at that point, and the tag inherits its
  summary, description and tags. Alone in a docblock, it's made the tag. Among the tags, it inherits nothing.
- **Left alone:**
  - a block tag that a `use` statement imports, such as a Doctrine or JMS annotation
  - a name followed by `(` or `\`, as in `@Type("string")` or `@ORM\Column`
  - an unknown tag, such as `@static`
  - `@property-read` and `@property-write`, which aren't really aliases: PHPStan reports a write to a `@property-read`
  - text that only looks like a tag, in the middle of a sentence
  - an inline tag split over two lines
  - the lines of a `{ ... }` block in a tag's description, such as WordPress's hash notation for an array's keys, where
    `@type` is meant, and tags may be lined up
- **`@param` and `@return`:** checked in the docblock of a function or method, each by its main name, so `@returns`
  is checked as `@return` before it's renamed.
  - A type matches if each of its members is the native type or a more specific form of it, going by
    [PHPStan's types](https://phpstan.org/writing-php-code/phpdoc-types): `list<int>` or `array<string, int>` for
    `array`, `positive-int` for `int`, `true` for `bool`, `int|null` for `?int`, and `$this` for `self` or `static`.
    A class, a template type or a type alias can't be compared without loading code, so a type with one isn't
    reported, and nor is a variadic parameter's.
  - **`MissingType`:** the native type is added, or `mixed` when there's none, as in `@param int $x The value.` A
    `@return` whose first word is followed by more and isn't a type, as in `@return The total.`, has no type. A word
    counts as a type if it's one of PHPStan's, imported, a class in the file or a file in its directory, a built-in
    class, or a template type or type alias declared in the file. A `@param` with no name isn't fixed.
  - **`DuplicateParam`:** a repeat identical to the first, on one line, is removed. Another is reported, as either may
    be the right one.
  - An unknown `@param` isn't fixed, as its description may be worth keeping, or the parameter may be what's missing.
  - A tag isn't required, and one that only repeats the native type is removed by the `UselessAnnotation` codes of
    `Jumbo.TypeHints.ParameterTypeHint` and `SlevomatCodingStandard.TypeHints.ReturnTypeHint`.
- **`@var`:** on a property, a constant or an inline variable. A property's or typed constant's type is matched as
  above. `MissingType` applies, not fixed, and a one-line doc comment needs one space after its `/**` and before its
  `*/`: `/**@var int*/` becomes `/** @var int */`. The variable name in a property's or constant's `@var` is removed,
  as it's redundant and can drift; an inline `@var` keeps its name. An inline `@var` with its name first is reordered,
  and one in a `/* */` comment becomes a doc comment. In Jumbo, this replaces `PhpCollective.Commenting.InlineDocBlock`.
  An inline `@var` on an assignment becomes an `assert()`, by `SlevomatCodingStandard.PHP.RequireExplicitAssertion`,
  where it can be.
- **`Spacing`:** exactly one space after the tag, for every tag. In a `@param`, `@return` or `@var`, also between its
  type, its variable and its description. In a `@throws`, `@see`, `@link`, `@uses` or `@used-by`, also between its
  first part and its description, and the same in a `@since`, `@deprecated` or `@version` that starts with a version.
  The description itself isn't touched.
- **Where tags belong:** the `*Misplaced` codes report a tag in the docblock of something it can't describe. A
  docblock before any other statement, or the file docblock, isn't checked.
- **`MissingDeprecated`:** phpDocumentor reads only the tag. The tag is added at the end of the tags, built from the
  attribute's `since` and message where each is a plain string, as in `@deprecated 2.0.0 Use format() instead.` An
  element with no docblock isn't reported here.
- **`@see` and `@link`:** an `@see` points to an element, a file, a quoted hook name or a `doc://` page, and an
  `@link` to a web page by its `http://` or `https://` URL. The same rules apply to `{@see ...}` and `{@link ...}`.
  - **`SeeQualifiedName`:** a class is shortened as the file's code would refer to it, importing it if needed, as in
    `@see \App\Models\Basket::total()` to `@see Basket::total()`. A global function loses its backslash. A name that
    can't be imported without a clash, or a namespaced function, is reported. A file with no namespace isn't checked.
    Every other name in a docblock is shortened by `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly`, which
    doesn't read `@see`.
  - **`SeeSelf`:** a bare name that only a method, property, constant or enum case of the class matches gets
    `self::`, as in `@see self::total()`. The class's parent and traits count when they're in the same file. A name
    that a function or global constant also matches is reported, as either may be meant.
  - **`SeeParentheses`:** a member starting with a lower-case letter, as in `Basket::total`, is a method, and a bare
    name PHP or the file knows as a function, or one starting `hook_`, gets `()` too.
  - **`SeeAfterDescription`:** each `@see` or `@link` in a run straight after the description is wrapped in braces
    where it is, as phpDocumentor reads it as part of the description. One straight after the summary also gets a
    blank line before it.
- **`ExampleTarget`:** an `@example` points to a file or URL. One followed by code, on its line or the next, is left
  to `Jumbo.Commenting.DocBlock`, which makes the code a fenced block.

- **The order of the tags** is checked by [`Jumbo.Commenting.PhpDocTagOrder`](#jumbocommentingphpdoctagorder).

**Why:** PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. It replaces
`SlevomatCodingStandard.Commenting.AnnotationName`, whose block tag check skips every tag in a file with a `namespace`
statement, so it hardly ever ran. The tag names are from that sniff, the aliases from PHP-CS-Fixer's
`phpdoc_no_alias_tag` and `general_phpdoc_tag_rename`, and the inline format check is adapted from its
`phpdoc_inline_tag_normalizer`. The spacing and self-reference checks are from its `phpdoc_single_line_var_spacing`
(widened to `@param` and `@return`) and `phpdoc_return_self_reference`. A type that doesn't match is a bug in the
documentation, and these replace `PhpCollective.Commenting.DocBlockParamNotJustNull`'s `EmptyType`.

**Auto-fixable:** partly: the names, inline tags, `{@inheritDoc}` alone, spacing, self-references, missing types,
identical repeats, `@deprecated`, and the `@see` and `@link` codes but an unclear target. A `@return` variable is
removed when the rest of the description is empty or starts with a capital, so reads as a sentence. `ReturnVariable`
replaces `PhpCollective.Commenting.DocBlockReturnTag`, which has no fix.

**Good:**

```php
/**
 * {@inheritDoc}
 *
 * @param positive-int $count The number of items.
 * @return int The total.
 * @see Basket::total()
 */
public function total(int $count): int
```

**Bad:**

```php
/**
 * { @inheritdoc }
 *
 * @Param string  $count The number of items.
 * @returns int The total.
 * @link Basket::total()
 */
public function total(int $count): int
```

---

## Jumbo.Commenting.Region

Checks `#region` and `#endregion` comments, which mark code that editors can fold. It's a sniff of its own, so a
project that doesn't use regions can turn it off.

A marker is a comment on a line of its own. After `#`, with or without spaces, it's `region` or `endregion` in any
case, then a space or the end of the line. After `//`, it's the same words in lower case only, so `// Region lookups`
and `// regional prices` are ordinary comments.

| Code         | Reported when                                                                             |
| ------------ | ----------------------------------------------------------------------------------------- |
| `Marker`     | A marker isn't written `#region`, a space and a description, or `#endregion`              |
| `Unmatched`  | A `#region` with no `#endregion` after it, or an `#endregion` with no `#region` before it |
| `Placement`  | A marker not directly in the file, a namespace or a named structure, or a split pair      |
| `BlankLines` | Not exactly one blank line before and after a marker                                      |

- **`Marker`:** `// region Static methods`, `#Region Static methods` and `# region Static methods` become
  `#region Static methods`, and `//endregion` becomes `#endregion`. The description is kept.
- **`Unmatched`:** regions may nest, and each `#endregion` closes the last `#region` still open. Not fixed.
- **`Placement`:** a marker inside a function, method, closure, property hook, anonymous class or array, at any
  depth, or an `#endregion` in a different block from its `#region`. A named structure is a class, interface, trait
  or enum. Not fixed.
- **`BlankLines`:** none comes between a marker and an opening brace straight before it or a closing brace straight
  after it, and none after a marker that ends the file.
- A marker's indent is checked by `PERCS31.WhiteSpace.ConsistentIndent`, with `checkComments` on in Jumbo.

**Why:** PER Coding Style 3.1 has no rule for comments, so this is an extra rule. No inherited sniff checks regions:
the Squiz, PEAR and Drupal comment sniffs report every `#region` as a `#` comment.

**Auto-fixable:** mostly: the form and the blank lines.

**Good:**

```php
class Basket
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
class Basket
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

---

## Jumbo.Commenting.Todo

Requires a note of work still to do to be written `@todo`, and a note of something broken `@fixme`, in lower case,
then one space and the note. It checks `//`, `#` and block comments, and docblocks. It's a sniff of its own, so a
project with another convention can turn it off.

| Code          | Reported when                                                           |
| ------------- | ----------------------------------------------------------------------- |
| `Format`      | A marker isn't written `@todo` or `@fixme`, then one space and the note |
| `NotInTags`   | A marker is in a docblock's summary or description                      |
| `MissingNote` | A marker has no note after it                                           |

- **A marker** starts the comment's text, or a line of it. It's `TODO` or `FIXME` in upper case, either word in any
  case followed by a colon, as in `Todo:`, or the `@` form in any case, as in `@TODO` or `@FixMe`. So
  `// Clear the todo list.` and `// Todo items are cleared here.` aren't markers.
- **`Format`:** the marker becomes `@todo` or `@fixme`, and any spaces, colon or hyphen before the note become one
  space. The note is kept as written.
- **`NotInTags`:** a tag line in a docblock's summary or description would end it, so the marker moves, with its note,
  to the start of the tags. That's the smallest move. It's only moved when the line after it is blank, a tag, or the
  end of the docblock, so where the note ends is clear. Otherwise it's reported, and neither code is fixed.
- **`MissingNote`:** even an issue number will do. Not fixed.
- A line in a fenced code block in a docblock isn't read.

**Why:** PER Coding Style 3.1 has no rule for comments, so this is an extra rule. One form is easy to search for, and
PhpStorm's TODO window finds both. `Generic.Commenting.Todo` and `Fixme` only give a warning for each note, with no
fix.

**Auto-fixable:** mostly: `Format`, and `NotInTags` where the note's end is clear.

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
```

---

## Jumbo.Commenting.RequireDocBlock

Requires a docblock on every class, interface, trait, enum, property, constant, method and function, reported as
`Missing`. Constants include global ones. It's a sniff of its own, as many projects don't want a docblock on
everything.

- **An override:** a method that overrides a parent's or implements an interface's, and a property that redeclares a
  parent's, gets a docblock holding `@inheritDoc`, which phpDocumentor fills in from the parent's. It counts as an
  override when the parent class, interface or trait is in the same file, or the method or property has an
  `#[Override]` attribute.
- **Anything else** needs a summary written, which says something its name and type don't, so it's reported, not
  fixed.
- **Not required:** an enum case, whose name usually says it all, a promoted constructor property, which the
  constructor's `@param` documents, a constant after the first in a run with no blank line between them, which may
  share its docblock, a closure, an arrow function, an anonymous class and its members, and a property hook.
- A `//` comment or a phpcs annotation may come between a docblock and its declaration.

**Why:** PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. `Squiz.Commenting.ClassComment`,
`FunctionComment` and `VariableComment` require docblocks with none of these exemptions, and
`PhpCollective.Commenting.DocBlock` only asks for one where types are missing.

**Auto-fixable:** partly: an override's `@inheritDoc`.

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
    public function describe(): string
    {
        return 'child';
    }
}
```

---

## Jumbo.Commenting.TrailingComment

Requires a space between code and a `//` or `#` comment after it on the same line, reported as `NoSpaceBefore`. More
than one space is allowed, so comments after lines of different lengths can be lined up in a column.
[`Jumbo.WhiteSpace.DuplicateSpaces`](#jumbowhitespaceduplicatespaces) leaves those spaces alone in Jumbo.

A comment on a line of its own isn't checked here, nor is a block comment, or a comment after a PHP open tag.

**Why:** PER Coding Style 3.1 has no rule for comments, so this is an extra rule. No inherited sniff checks it: the
Squiz and Slevomat sniffs for a comment after code disallow it altogether.

**Auto-fixable:** yes.

**Good:**

```php
$speed = 0; // Not moving.
$count = 10;    // Lined up.
$total = 120;   // Lined up.
```

**Bad:**

```php
$speed = 0;// Not moving.
```

---

## Jumbo.ControlStructures.HeaderLayout

Requires a control structure's header on one line if it fits, and split over lines if it doesn't. It covers `if`,
`elseif`, `while`, including a `do`-`while`'s, `foreach`, `for`, `switch`, `match` and `catch`.

**Why:** PER allows either layout for a header that fits on one line, so joining one is an extra rule, in Jumbo only.
For one that doesn't fit, PER shows the layout but no sniff produces it. A header split over lines is also often left
over after `PERCS31.Formatting.ExpressionFormat` joins the array inside it.

- **A header split over lines** is joined if the whole resulting line, up to and including ` {`, fits within
  `maxLineLength`. A header with a comment, heredoc, multi-line string or brace body is left alone. A multi-catch's
  types are joined with no space around the `|`. Reported as `ShouldBeSingleLine`.
- **A header on one line that's too long** is split. Its condition goes on its own line after the `(`, indented once,
  and `) {` goes on the next line, level with the keyword's line. A `for` header's expressions go on a line each, and a
  multi-catch's types do too, each after the first starting with its `|`, and the variable on the last type's line.
  Reported as `ShouldBeMultiLine`.

The condition itself isn't changed. If it's still too long on its own line,
[`ExpressionFormat`](PERCS31_Custom_Sniffs.md#percs31formattingexpressionformat) splits it, and `PERCS31.ControlStructures.ControlStructureSpacing`
puts a `foreach`'s `as` on its own line.

**Auto-fixable:** yes.

**Good:**

```php
foreach ([$m->inv(), $m->pow(-1)] as $inverse) {
    // ...
}

if (
    is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)
) {
    return true;
}

try {
    // ...
} catch (
    InvalidArgumentException
    |UnexpectedValueException
    |Vendor\Package\Exceptions\VeryLongExceptionNameThatPushesTheLinePastTheLimit $e
) {
    // ...
}
```

**Bad:**

```php
foreach (
    [$m->inv(), $m->pow(-1)] as $inverse
) {
    // ...
}

try {
    // ...
} catch (
    \RuntimeException $e
) {
    // ...
}

if (is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)) {
    return true;
}
```

**Configuration:**

| Property        | Type | Default | Description          |
| --------------- | ---- | ------- | -------------------- |
| `maxLineLength` | int  | 120     | Maximum line length. |

To use a different limit, set every line-length property, as described in [Line Length](LineLength.md).

---

## Jumbo.ControlStructures.LanguageConstructWithParentheses

Disallows parentheses around the argument of a language construct, such as `echo('x')`, except `exit` and `die`. This
replaces `SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses`.

**Why:** the Slevomat sniff reports `die()` and fixes it to `die`. [PER Coding Style 3.1, Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says `exit()` and
`die()` SHOULD have parentheses, which `Universal.PHP.RequireExitDieParentheses` checks, so the two sniffs would undo
each other's fixes. This sniff skips `exit` and `die`, and leaves everything else to the parent.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.ControlStructures.MatchArmWrapIndent

Requires a `match` arm's conditions, its `=>` and the first line of its value to be on one line, if they fit. Otherwise,
it sets where the `=>` goes and how the arm's lines are indented. Set `indent` to change the number of spaces, which is
4 by default.

Jumbo uses only its indent codes, `Indent` and `ConditionIndent`. Where an arm's lines break is
[`PERCS31.Formatting.ExpressionFormat`](PERCS31_Custom_Sniffs.md#percs31formattingexpressionformat)'s, so Jumbo
excludes `ShouldBeSingleLine` and `ArrowNotOnOwnLine`.

An arm that doesn't fit is wrapped in one of two ways:

- **The conditions stay on one line.** A line starting with the `=>`, or with the value after it, is indented one level
  past the arm's first line.
- **The conditions are split,** one per line with a trailing comma, as PERCS31 requires. Each is level with the first,
  and the `=>` starts the next line, indented once.

**Why:** PER Coding Style 3.1 doesn't say how a wrapped arm is laid out, so this is an extra rule, matching how Jumbo
treats calls and arrays that fit, and keeping each arm distinct. Putting the `=>` on its own line after split conditions
is what makes their trailing comma useful: adding a condition then changes one line. PERCS31 allows the `=>` on the
last condition's line too. `PERCS31.Operators.OperatorPlacement` checks a line starting with an operator. A comment
among the arm's parts is left to a person.

**Auto-fixable:** yes.

**Good:**

```php
$label = match ($code) {
    200, 201 => 'OK',
    $thisIsALongCondition, $andThisIsAnotherOne, $andAThirdCondition, $andAFourthCondition, $andAFifthCondition
        => $this->describe($code),
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
    $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne,
        => 'Long',
    default => 'Error',
};
```

**Bad:**

```php
$label = match ($code) {
    200,
    201, => 'OK',
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
        $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne, => 'Long',
    default => 'Error',
};
```

**Configuration:**

| Property        | Type | Default | Description                                  |
| --------------- | ---- | ------- | -------------------------------------------- |
| `indent`        | int  | 4       | The number of spaces in one indent level.    |
| `maxLineLength` | int  | 120     | Maximum line length for an arm's first line. |

---

## Jumbo.ControlStructures.RequireNullSafeObjectOperator

Requires `$a?->b()` instead of `$a !== null ? $a->b() : null`. This replaces
`SlevomatCodingStandard.ControlStructures.RequireNullSafeObjectOperator`.

**Why:** PHP doesn't allow a nullsafe call that makes a closure: a first-class callable, as in `$a?->b(...)`, or a
partial function application, as in `$a?->b(?)` (PHP 8.6). The Slevomat sniff fixes `$a !== null ? $a->b(...) : null`
to `$a?->b(...)` anyway, which PHP rejects. This sniff skips a comparison whose statement has a method call like that,
and leaves everything else to the parent.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.ControlStructures.RequireShortTernaryOperator

Requires `$a ?: $b` instead of `$a ? $a : $b`. This replaces
`SlevomatCodingStandard.ControlStructures.RequireShortTernaryOperator`.

**Why:** PHP_CodeSniffer reads two other `?`s as a ternary's: the one in `set(?int $value)`, as it doesn't know about
hooks, and a partial function application's placeholder, as in `foo(1, ?)` (PHP 8.6). The Slevomat sniff then looks for
a `:` that isn't there, and the error stops the file being checked. This sniff skips those `?`s, and leaves everything
else to the parent.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.ControlStructures.SimplifyForLoop

Requires a `while` loop where a `for` loop has only a condition, or none:

| Code          | Bad                | Good              |
| ------------- | ------------------ | ----------------- |
| `CanSimplify` | `for (; $i < 10;)` | `while ($i < 10)` |
| `Infinite`    | `for (;;)`         | `while (true)`    |

A condition of several expressions, as in `for (; $a, $b;)`, can't be a `while` loop's, so it's left alone.

**Why:** PER Coding Style 3.1 has no rule for this, so this is an extra rule. A `for` loop with nothing to set up or
step is a `while` loop, written less plainly. This replaces `Generic.CodeAnalysis.ForLoopShouldBeWhileLoop`, which only
warned, and adds php-cs-fixer's `empty_loop_condition`.

**Auto-fixable:** yes, unless a comment is in a part the fix would remove.

---

## Jumbo.Formatting.RequireSingleLineStatement, and the signature and class header sniffs

Require code split across lines to be written on one line, if the whole resulting line fits within `maxLineLength`.

| Sniff                                         | Covers                                                 |
| --------------------------------------------- | ------------------------------------------------------ |
| `Jumbo.Classes.RequireSingleLineClassHeader`  | A class, interface or enum's `extends`, `implements`   |
| `Jumbo.Formatting.RequireSingleLineStatement` | A statement or `case` label, outside its calls, arrays |
| `Jumbo.Functions.RequireSingleLineSignature`  | A function or closure's signature, and a `use` list    |

**Why:** PER allows these splits, so this is an extra rule, in Jumbo only. Other sniffs already do the same for a call,
an array, a method signature, a condition and a loop header.

These are left alone:

- A chain of two or more methods, each on its own line. A single wrapped `->` is collapsed.
- A comment, a heredoc or nowdoc, or a multi-line string.
- A line break only inside a call or array, whose own sniffs report it.
- A line break another sniff lays out: one in an expression that
  [`ExpressionFormat`](PERCS31_Custom_Sniffs.md#percs31formattingexpressionformat) reads, at an operator, an
  assignment, a ternary's `?` or `:`, grouping parentheses, a call's bracket, a chain or an `echo` list; one in a
  compound type, which [`CompoundType`](PERCS31_Custom_Sniffs.md#percs31typehintscompoundtype) joins; or one beside `++`
  or `--`, which `Generic.WhiteSpace.IncrementDecrementSpacing` reports.

So it's the catch-all for the rest, such as a break after `return`, `throw` or `yield`, a `global` or `static` list, and
a `case` label. A statement with a closure, `match` or anonymous class body, or a call or array too long for one line,
can't be collapsed. So the lines around it are joined instead, and it moves left to match:

```php
$a = $b
    ? function () {
        return 1;
    }
    : null;

// Becomes:
$a = $b ? function () {
    return 1;
} : null;
```

**Auto-fixable:** yes.

**Good:**

```php
$a = $b ? 1 : 2;

/**
 * @param list<int> $items
 */
function total(array $items): int
{
    return 0;
}
```

**Bad:**

```php
return
    $total;

global $config,
    $logger;

/**
 * @param list<int> $items
 */
function total(
    array $items,
): int {
    return 0;
}
```

**Configuration:**

| Property        | Type | Default | Description                               |
| --------------- | ---- | ------- | ----------------------------------------- |
| `maxLineLength` | int  | 120     | Maximum line length for a collapsed line. |

To use a different limit, set every line-length property, as described in [Line Length](LineLength.md).

---

## Jumbo.Functions.RequireArrowFunction

Requires an arrow function for a closure whose body is only a `return`, as
`SlevomatCodingStandard.Functions.RequireArrowFunction` does, but only where that doesn't change what the code does. It
extends that sniff.

**Why:** the parent converts any such closure, which can change its meaning or break it:

- An operator after the closure joins the arrow function's body, so `function () { return 1; } ?? null` becomes
  `fn() => 1 ?? null`, which returns `1 ?? null`.
- An arrow function captures every outer variable it uses, so `function () { return $x; }`, which doesn't see an outer
  `$x`, would start returning it.
- A bare `return;` becomes `fn() =>`, which PHP rejects.
- A closure in a constant expression (PHP 8.5), such as a constant's value, becomes an arrow function, which PHP rejects
  there.

So a closure is only converted when its `return` has an expression, nothing after the closure continues the expression
it's in, and every variable in the expression is a parameter, a `use` variable, `$this` or a superglobal. A closure
nested in the expression counts only its `use` list, and a variable variable or a nested arrow function is never
treated as safe. A closure that captures a variable by reference is left alone, as by the parent. So is one in a
constant expression: a constant's value, a property's or parameter's default, an attribute's argument, or a static
variable's value. One with a comment in a part the fix would remove is reported, but not fixed.

**Auto-fixable:** yes, except for a comment in the way.

**Good:**

```php
$double = fn($x) => $x * 2;

// An outer variable, which an arrow function would capture.
$read = function () {
    return $outer;
};

// A constant expression, where an arrow function isn't allowed.
const DOUBLE = static function (int $x): int {
    return $x * 2;
};
```

**Bad:**

```php
$double = function ($x) {
    return $x * 2;
};
```

---

## Jumbo.Namespaces.OneImportPerStatement

Requires one import per `use` statement, and splits a statement with several:

| Code                | Bad                            | Good                                       |
| ------------------- | ------------------------------ | ------------------------------------------ |
| `CompoundNamespace` | `use Vendor\{ClassA, ClassB};` | `use Vendor\ClassA;`, `use Vendor\ClassB;` |
| `MultipleImports`   | `use ClassA, ClassB;`          | `use ClassA;`, `use ClassB;`               |

A `function` or `const` inside the braces of a compound namespace moves to its own statement, as in
`use function Vendor\Package\helper;`. An alias is kept. The new statements are in the order the imports were, by
kind: classes, then functions, then constants. `SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses` then sorts
them.

**Why:** PER Coding Style 3.1 allows a compound namespace, and doesn't say how many imports a statement can have, so
this is an extra rule. One import per line is easier to scan, and gives a clean diff when one is added or removed.
Slevomat's namespace sniffs also skip a compound namespace, so it would hide unused and unsorted imports. It replaces
`SlevomatCodingStandard.Namespaces.DisallowGroupUse` and `MultipleUsesPerLine`, which have no fix.

**Auto-fixable:** yes, unless a comment is in the statement.

**Good:**

```php
use App\Models\Order;
use App\Models\User;
use function App\Support\format;
```

**Bad:**

```php
use App\Models\{Order, User, function format};
```

---

## Jumbo.Namespaces.UnusedUses

Disallows unused `use` statements, including in annotations. This replaces
`SlevomatCodingStandard.Namespaces.UnusedUses`.

**Why:** the Slevomat sniff reads the type of a `use` statement with a case-sensitive check, so
`use Function Vendor\helper;` is treated as a class import. It then reports the import as unused, and `phpcbf` deletes
it, which can break the code. This sniff skips the whole file while a `function` or `const` keyword after `use` isn't in
lower case. `Universal.UseStatements.LowercaseFunctionConst` reports that as an error and fixes it, and on `phpcbf`'s
next pass the import is read correctly. Everything else is left to the parent. It can be removed once Slevomat fixes the
check.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.NamingConventions.ValidNamespaceName

Requires a namespace's name to be in ASCII, as `NonAscii`.

**Why:** PER Coding Style 3.1 has no rule for this, so this is an extra rule. PHP accepts any byte from `\x80` in a
name, so any Unicode character, including invisible ones and look-alike letters, such as a Cyrillic `а` for a Latin
`a`, and two names can look the same and be different. An accent can also be one character or a letter and a
combining mark. Jumbo's other naming sniffs already reject a non-ASCII class, function, method, property, constant or
variable name, as their case patterns only allow ASCII; this covers a namespace. It widens php-cs-fixer's
`no_homoglyph_names`.

**Auto-fixable:** no. There's no safe transliteration, and renaming one use of a namespace breaks the others.

**Good:**

```php
namespace Vendor\Cafe;
```

**Bad:**

```php
namespace Vendor\Café;
```

---

## Jumbo.NamingConventions.ValidVariableName

Requires variables, parameters and properties in lowerCamelCaps, with no leading underscore on a variable or parameter.
It replaces `Squiz.NamingConventions.ValidVariableName`, which reports the same, with the same messages and codes, but
has no fix, and allows a leading underscore inside a class. See [Variable and Property Names](VariableAndPropertyNames.md).

| Code                 | Reported for                                                                            |
| -------------------- | --------------------------------------------------------------------------------------- |
| `NotCamelCaps`       | A variable or parameter not in camel caps. Outside a class, a leading underscore counts |
| `MemberNotCamelCaps` | A property not in camel caps, ignoring a leading underscore, declared or read           |
| `StringNotCamelCaps` | A variable not in camel caps, in a double-quoted string or heredoc                      |
| `Underscore`         | A warning for a leading underscore on a variable or parameter in a class                |

Superglobals, such as `$_GET`, are exempt. A property's leading underscore is
[`PERCS31.Classes.PropertyDeclaration`](PERCS31_Custom_Sniffs.md#percs31classespropertydeclaration)'s. Squiz's
`PublicHasUnderscore` and `PrivateNoUnderscore` codes are gone, as they were Squiz's own convention.

**Why:** PER Coding Style 3.1 has no rule for variable names, so this is an extra rule. Squiz strips a leading
underscore inside a class before checking camel caps, because its convention prefixes private members with one.

**Auto-fixable:** partly. A local variable is renamed throughout its function, as all its uses are there:
`$user_name` becomes `$userName`, `$HTTP_CODE` becomes `$httpCode`, and `$_local` becomes `$local`. The rename covers
the variable in strings, heredocs and `@var` tags. It's done only when:

- It isn't a parameter, as a caller may pass it by name, nor a closure's `use` variable, a property, a global or a
  `static` variable, and isn't at file scope, where other files can see it.
- The function doesn't use `compact()`, `extract()`, `get_defined_vars()`, `eval()`, a variable variable, `include` or
  `require`, any of which can reach a variable by its name.
- No closure, arrow function, function or class inside the function uses the name.
- The new name isn't already used in the function.

**Good:**

```php
class Order
{
    /**
     * @param list<int> $items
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
class Order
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

---

## Jumbo.PHP.AssignmentPlacement

Checks where an assignment is: one in a condition, which may be a typo for a comparison, and one inside a statement or
a larger expression, which is easy to miss. Each place has its own code, and a property to turn its check off. All are
on by default.

| Code               | Property                | Severity | Reported for                                                                            |
| ------------------ | ----------------------- | -------- | --------------------------------------------------------------------------------------- |
| `InCondition`      | `checkInCondition`      | Warning  | An `if`, `elseif`, `switch`, `match` or `case` condition, or a `for` loop's middle part |
| `InWhileCondition` | `checkInWhileCondition` | Warning  | A `while` or `do ... while` condition                                                   |
| `InStatement`      | `checkInStatement`      | Error    | After `return`, `echo`, `print`, `throw`, `yield` or `yield from`                       |
| `InExpression`     | `checkInExpression`     | Error    | Inside any other expression, as in `$a = $b = 1`, `foo($a = 1)` or `[$b = 1]`           |

An assignment in a `for` loop's first or last part, a default value, a property's declaration, or after a ternary's `?`
or `:` is allowed. An assignment in a condition is only ever `InCondition` or `InWhileCondition`. `InWhileCondition` has
its own code, as `while ($line = fgets($handle))` is an idiom some projects allow.

**Why:** PER Coding Style 3.1 has no rule for these, so this is an extra rule. `if ($a = 1)` is usually a typo for
`if ($a == 1)`, the problem Yoda conditions were meant to solve, without dictating operand order. See
[Yoda-style Comparisons](../README.md#yoda-style-comparisons).

**Replaces:**

- `Generic.CodeAnalysis.AssignmentInCondition`, whose `Found` and `FoundInWhileCondition` codes are `InCondition` and
  `InWhileCondition`. It has no fix.
- `Squiz.PHP.DisallowMultipleAssignments`, whose `Found` code is split into `InStatement` and `InExpression`, and whose
  `FoundInControlStructure` code is `InCondition`'s. It has no fix, and reported an assignment in an `if` condition as
  Generic's sniff did, so Jumbo had to exclude that code.
- `Jumbo.ControlStructures.AssignmentInCondition` and `Jumbo.PHP.DisallowMultipleAssignments`, which replaced those two
  for a while, merged here.

**Auto-fixable:** partly.

- `InCondition`: the assignment moves to a statement before the structure, leaving its variable in the condition, only
  where it always runs, and runs first: in an `if`, `switch` or `match`, not a `while`, `for`, `elseif` or `case`; an
  `if` or `switch` that starts its statement, so not `else if`, or a `match` that starts it or follows `return` or
  `$variable =`; an assignment that's the whole condition, or its leftmost operand, so not after `&&`, `||` or `??`,
  which may skip it; to a plain variable, which takes its place, as reading anything else again could have a side
  effect; and no comment in its value.
- `InExpression`: a chain is split from the innermost out, so `$a = $b = foo();` becomes `$b = foo();`, then
  `$a = $b;`. That's done only for a chain that's a whole statement, on lines of its own, where every target but the
  first is a plain variable, so reading it again gives the value assigned, as a property can go through a hook or
  `__set()`. The first target is a variable, or a property read through names only, so nothing in it runs before the
  value where it ran after. There's no comment between the targets.
- `InStatement`: the assignment moves to a statement before, leaving its variable in its place, so
  `return $total = 5;` becomes `$total = 5;`, then `return $total;`. It's the first thing after the keyword, so it
  always runs, and runs first. That's done only where the keyword starts a statement of its own line, ending with `;`,
  so not `$x = yield $v = 1;` or a `match` arm's `throw`; the target is a plain variable, so reading it again gives the
  value assigned; the value ends at the `;`, or at a comma in `echo`, not at `and`, `or` or `xor`; it's a plain `=`,
  not `= &`; and there's no comment in it.
- `InWhileCondition` isn't fixed.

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

---

## Jumbo.PHP.BuiltInNameCase

Requires names PHP defines to be written in their own case:

- **`ClassNameCase`:** a built-in class, interface or enum, wherever it's referenced or imported: `new \datetime()`
  becomes `new \DateTime()`, and `use random\randomizer;` becomes `use Random\Randomizer;`.
- **`MagicMethodCase`:** a magic method, where it's declared and where it's called with `->`, `?->` or `::`:
  `__tostring()` becomes `__toString()`, and `__CONSTRUCT()` becomes `__construct()`.

Each class name is resolved as PHP resolves it, through `use` statements and the current namespace, and matched against
the classes built into the PHP running PHP_CodeSniffer, so a project class is never touched. A class from an extension
that isn't loaded there is missed. An alias, as in `use DateTime as Moment`, is left alone.

**Why:** PER Coding Style 3.1 has no rule for this, so this is an extra rule. PHP ignores the case of class and method
names, but a reader and a search don't, and the documented case is what everyone knows. These are php-cs-fixer's
`class_reference_name_casing` and Laravel Pint's `magic_method_casing`. Functions are covered by
`Squiz.PHP.LowercasePHPFunctions`.

**Auto-fixable:** yes.

**Good:**

```php
$date = new \DateTime();
return $this->__toString();
```

**Bad:**

```php
$date = new \datetime();
return $this->__tostring();
```

---

## Jumbo.PHP.DisallowInvisibleCharacters

Disallows any invisible or non-printable character except a space, a line feed and a carriage return, as
`InvisibleCharacter`. By Unicode category, that's:

- Control characters (`Cc`) except a line feed and a carriage return: a tab, form feed, NUL and the rest.
- Format characters (`Cf`): a zero-width space, joiner or non-joiner, a soft hyphen, a byte order mark inside the
  file, and the bidirectional controls used in "Trojan Source" attacks.
- Separators (`Zs`, `Zl`, `Zp`) except a space: a no-break, thin or em space, and the line and paragraph separators.

A byte order mark at the very start of the file is left to `Generic.Files.ByteOrderMark`, and a carriage return to
[`PERCS31.Files.LineEndings`](PERCS31_Custom_Sniffs.md#percs31fileslineendings), which checks every one.

**The fix depends on where the character is:**

- **A double-quoted string or a heredoc:** an escape, such as `\t`, `\0`, `\x1F` or `\u{00A0}`, which keeps the
  value. One inside or straight after an interpolated variable is reported only.
- **A single-quoted string or a nowdoc:** these can't hold an escape, so the string becomes double-quoted, or the
  nowdoc a heredoc, if it has no `$` or `\` that would then mean something. Otherwise it's reported only, as is a
  single-quoted string over several lines.
- **Code or a comment:** a space, or nothing for a character with no width (a format character). A tab becomes spaces
  to the next tab stop, so the fix agrees with `Generic.WhiteSpace.DisallowTabIndent`, which reports some of the same
  tabs.
- **A name or inline HTML:** reported only, as a fix would change the name, or the output.

**Why:** an invisible character can hide what code does. A bidirectional control can make code read differently from
how it runs, and a no-break or zero-width space looks like a space, or like nothing, in an editor and a diff. No
inherited sniff covers them all: `Generic.WhiteSpace.DisallowTabIndent` only checks indents, and the line endings sniff
only line ends.

**Auto-fixable:** mostly.

**Good:**

```php
$label = "Total:\u{00A0}{$total}";
```

**Bad:**

```php
$label = "Total: {$total}"; // A no-break space after the colon.
```

**Configuration:**

| Property    | Type | Default | Description                                                                 |
| ----------- | ---- | ------- | --------------------------------------------------------------------------- |
| `allowTabs` | bool | false   | Allow a tab outside a string, to indent with tabs. A tab in a string isn't. |

---

## Jumbo.Operators.BooleanOperatorPrecedence

Requires parentheses where different boolean operators are mixed in an expression, as in `($a && $b) || $c`, as
`MissingParentheses`. It replaces `Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence`, which reports the
same, with the same message and code, but has no fix.

**Why:** PER Coding Style 3.1 has no rule for this, so this is an extra rule. `&&` binds tighter than `||`, but a
reader shouldn't have to remember that.

**Auto-fixable:** partly. A mix of `&&` and `||` gets each `&&` group wrapped in parentheses, which PHP already reads
it as. That's done only when every token in the expression binds tighter than `&&`, such as a variable, a call, a
comparison or `!`, with anything in brackets taken as one operand. These are reported but not fixed:

- An assignment after the operators, as in `$a || $b && $c = 1`, which takes everything after the `=` as its value.
- A mix with `and`, `or` or `xor`, which `Squiz.Operators.ValidLogicalOperators` reports anyway.
- A token that might bind more loosely, such as `fn`, `match` or a closure.
- Operators either side of a looser one, as in `$a && $b ?? $c || $d`, which are separate expressions.

**Good:**

```php
if (($user !== null && $user->isActive()) || $isAdmin) {
    grant();
}
```

**Bad:**

```php
if ($user !== null && $user->isActive() || $isAdmin) {
    grant();
}
```

---

## Jumbo.Operators.IncrementStyle

Requires a standalone increment or decrement after its variable: `$i++;`, not `++$i;`, as `PreIncrement`. Standalone
means a statement of its own, or a `for` loop's step, where its value isn't used, so the two forms do the same. One
whose value is used, as in `$x = ++$i`, is left alone.

It also requires an increment or decrement in place of adding or subtracting 1 from a variable: `$i++;`, not
`$i += 1;`, `$i -= 1;`, `$i = $i + 1;` or `$i = $i - 1;`, as `IncrementAssignment`. It replaces
`Squiz.Operators.IncrementDecrementUsage`'s `Found` code, which reports the same, but has no fix.

And it requires an increment or decrement to be standalone, as `NotStandalone`, not used for its value, as in
`$items[$i++] = $value;`. It replaces
`SlevomatCodingStandard.Operators.RequireOnlyStandaloneIncrementAndDecrementOperators`, which reports the same, but has
no fix. A `for` loop's step with several, as in `$i++, $j--`, counts as standalone, which Slevomat's didn't, as their
values aren't used.

**Why:** PER Coding Style 3.1 has no rule for these, so they're extra rules. One form reads the same everywhere, and
an increment hidden in an expression is easy to miss. The first is Laravel Pint's `increment_style`, with the post
form.

**Auto-fixable:** `PreIncrement`, yes. `IncrementAssignment`, only when standalone and the variable is certainly a
number, as `++` does nothing to `null` or a `bool`, where `+= 1` gives `1` or `2`, and increments the letters of a
string. That's when it's a parameter typed `int` or `float`, or every write to it in the function is a number: a
numeric literal, or arithmetic on it and numeric literals. Nothing else may write to it: not `&`, `global`, `static`,
`foreach`, `list()`, a call that may take it by reference, or `extract()`, `eval()`, `include` or a variable variable in
the function. A decrement also needs it defined, as `--` does nothing to `null`: a typed parameter, or a first use that
assigns it a number, directly in the function's body.

`NotStandalone` is fixed by moving a prefix increment to a statement before, and a postfix one to a statement after,
so `$items[$i++] = $value;` becomes `$items[$i] = $value;` and `$i++;`. That's done only for a plain variable in a
function, named once in the statement, which is a whole statement of its own on its own line, not `return`, `throw` or
a control structure's header. Nothing in it may skip the increment, as `&&`, `??`, `?:`, `?->` or `match` can, or reach
the variable another way, as a closure, `compact()` or a variable variable can, and the function can't make the variable
a reference or a global.

**Good:**

```php
for ($i = 0; $i < 10; $i++) {
    $count--;
}
```

**Bad:**

```php
for ($i = 0; $i < 10; ++$i) {
    --$count;
}
```

---

## Jumbo.PHP.EmbeddedPhp

Sets the layout of a multi-line PHP block in a file with markup. This is a fork of `Squiz.PHP.EmbeddedPhp`.

- Nothing comes after `<?php` on its line, and nothing comes before `?>` on its line, except an indent.
- With nothing but an indent before `<?php`, the code directly inside is level with the tag.
- With markup before `<?php`, the code is indented one level past that line.
- `?>` is level with the line `<?php` is on. Markup may follow it.
- A tag on one line is exempt, such as `<?php foo(); ?>` or `<?php declare(strict_types=1) ?>`, unless it's empty, as
  in `<?php ?>`, or only echoes. A last block with no `?>` is exempt too.
- An empty block is removed, whether it's on one line or several.
- A short echo tag must be on one line, with no semicolon before its `?>`, which is redundant there:
  `<?= $x; ?>` becomes `<?= $x ?>` (`ShortEchoSemicolon`).
- A tag on one line that holds only an `echo` becomes a short echo tag: `<?php echo $x; ?>` becomes `<?= $x ?>`
  (`ShortEchoTag`), as php-cs-fixer's `echo_tag_syntax` does with `format: short`. A tag with more stays `<?php`, as
  `Universal.PHP.OneStatementInShortEchoTag` requires. `<?=` is always available, since PHP 5.4.
- A blank line just inside the tags is allowed.

**Why:** PER doesn't set this layout. The PERCS31 standard allows the code level with the tags, or one level past them.
The Squiz sniff skips a file's first tag, so a file with one block wouldn't be checked, and it requires a semicolon that
PER's own `<?php declare(strict_types=1) ?>` doesn't have. Its fix also splits markup from the tags, which changes the
HTML's whitespace.

**Auto-fixable:** yes, except a short echo tag over several lines, as the right rewrite is a judgement call.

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

---

## Jumbo.PHP.FunctionCalls

Reports calls to PHP's functions that have a better form, and fixes them where the fix is certain to keep what the code
does. Only calls to PHP's global functions are checked: an unqualified name that a `use function` statement imports
from elsewhere, or that the file declares a function by, is left alone. So is a first-class callable, as in
`strlen(...)`, or a partial function application, as in `intval(?)` (PHP 8.6), as neither has argument values.
Language constructs, such as `die` and `print`, are [`LanguageConstructs`](#jumbophplanguageconstructs)'.

| Code                   | Reported                                                     | Fixed to                                    |
| ---------------------- | ------------------------------------------------------------ | ------------------------------------------- |
| `CastFunction`         | `strval()`, `intval()`, `floatval()`, `boolval()`            | A cast, as in `(int) $a`                    |
| `SetType`              | `settype($a, 'int');`, as a statement, with a literal type   | `$a = (int) $a;`                            |
| `FunctionAlias`        | An alias, such as `sizeof()`, `join()` or `is_integer()`     | The main name: `count()`, `implode()` ...   |
| `DedicatedIniFunction` | `ini_set()` for a setting with its own function              | The function, as a statement with a literal |
| `ModernStringFunction` | `strpos($h, $n) !== false`, `=== 0` and the like             | `str_contains()`, `str_starts_with()` ...   |
| `ArrayFirstLast`       | `$a[array_key_first($a)]`, with `php_version` 8.5 or later   | `array_first($a)`                           |
| `StringLength`         | `strlen($a) === 0`, `!== 0` or `> 0`                         | `$a === ''` or `$a !== ''`                  |
| `ArrayPush`            | `array_push($a, $b);` with one value, as a statement         | `$a[] = $b;`                                |
| `ImplodeSeparator`     | `implode($pieces)`                                           | `implode('', $pieces)`                      |
| `UselessSprintf`       | `sprintf('text')`, with no `%`                               | `'text'`                                    |
| `UselessPrintf`        | `printf('text');`, with no `%`, as a statement               | `echo 'text';`                              |
| `Pow`                  | `pow($a, $b)`                                                | `$a ** $b`                                  |
| `CallUserFunc`         | `call_user_func()` and `call_user_func_array()`              | A direct call, as in `$callback($a)`        |
| `FopenTextMode`        | A warning for `t` in a literal `fopen()` mode                | Not fixed                                   |

- **Casts:** a call with a base, as in `intval($a, 16)`, is left alone. An argument that isn't simple gets parentheses:
  `(string) ($a + 1)`.
- **Aliases:** from [PHP's list of function aliases](https://www.php.net/manual/en/aliases.php).
- **`ini_set()`:** for `max_execution_time` (`set_time_limit()`), `error_reporting`, `date.timezone`
  (`date_default_timezone_set()`), `include_path` (`set_include_path()`), `bcmath.scale` (`bcscale()`),
  `ignore_user_abort`, `mbstring.language`, `.substitute_character` and `.regex_encoding`, and `session.name`,
  `.save_path`, `.cache_limiter` and `.cookie_*`. It's only fixed as a statement, with a literal value converted to the
  function's type, as `ini_set()` returns the old value as a string, where the functions return other things, and
  takes a string, where `set_time_limit('30')` is a `TypeError` under strict types. A cookie setting is reported only.
- **Modern functions:** only patterns whose fix keeps the behaviour: strict comparisons only, and
  `str_ends_with()` only for a non-empty literal needle, as `substr($h, -strlen(''))` is all of `$h`. A comparison
  inside a tighter operator, as in `1 + strpos($h, $n) !== false`, isn't touched. `array_first()` and `array_last()`
  need PHP 8.5, so `php_version` must be set, as in `<config name="php_version" value="80500"/>`.
- **`pow()`:** an operand that isn't simple gets parentheses, as `**` binds tighter than nearly everything:
  `pow(-2, 2)` becomes `(-2) ** 2`. `pow($a, $b) ** $c` keeps its order, as `($a ** $b) ** $c`.
- **`call_user_func()`:** a string callable becomes a call to that function, fully qualified in a namespace, an array
  of a variable and a method name becomes `$object->method()`, and a variable becomes `$callable()`.
  `call_user_func_array()` unpacks its array. A call where an argument assigns to the callable's variable is left
  alone.
- **`fopen()`:** `t` is Windows-only text mode, which translates line endings there. Removing it changes what the
  code does on Windows, so it isn't fixed. `b` is PHP's default everywhere, so it isn't checked.

**Why:** PER Coding Style 3.1 has no rules for which functions to call, so this is an extra rule. These are
php-cs-fixer's `set_type_to_cast`, `no_alias_language_construct_call`, `no_mixed_echo_print`, `modernize_strpos`,
`string_length_to_empty`, `array_push`, `implode_call`, `no_useless_sprintf`, `no_useless_printf`,
`pow_to_exponentiation`, `regular_callable_call` and `fopen_flags`, with php-collective's `PreferCastOverFunction` and
`RemoveFunctionAlias`, which this replaces, in one sniff, so a call goes straight to its final form.

**Auto-fixable:** mostly.

**Good:**

```php
$count = (int) $input;
if (str_contains($name, ' ')) {
    $parts[] = $name;
}
```

**Bad:**

```php
$count = intval($input);
if (strpos($name, ' ') !== false) {
    array_push($parts, $name);
}
```

---

## Jumbo.PHP.IntegerLiteral

Checks how an integer literal is written. Both fixes keep the value.

- **`LiteralCase`:** the prefix in lower case and hex digits in upper case: `0XFF` and `0xff` become `0xFF`, `0B101`
  becomes `0b101`, and `0O17` becomes `0o17`.
- **`OctalPrefix`:** a legacy octal literal, `0755`, becomes `0o755`, the explicit prefix PHP 8.1 added. Only when
  PHP_CodeSniffer's `php_version` is 8.1 or later, as in `<config name="php_version" value="80100"/>`, as the project
  may support an older PHP.

**Why:** PER Coding Style 3.1 has no rule for number literals, so this is an extra rule. A lower-case `b`, `o` or `x`
stands out from both the leading `0` and the digits, as in `0xDEADBEEF`, and `0o755` can't be mistaken for a decimal
number. These are php-cs-fixer's `integer_literal_case` and `octal_notation`.

**Auto-fixable:** yes.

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

---

## Jumbo.PHP.LanguageConstructs

Reports language constructs that have a better form, and fixes them:

| Code                | Bad                                | Good             |
| ------------------- | ---------------------------------- | ---------------- |
| `DieAlias`          | `die`                              | `exit`           |
| `PrintStatement`    | `print 'x';`, as a statement       | `echo 'x';`      |
| `ConsecutiveIssets` | `isset($a) && isset($b)`           | `isset($a, $b)`  |
| `ConsecutiveUnsets` | `unset($a);` then `unset($b);`     | `unset($a, $b);` |

- **`print`:** only as a statement. One whose value is used, as in `$a = print 'x';`, is left alone.
- **`isset()`:** only calls that are whole operands of `&&`, so `!isset($a) && isset($b)` and
  `isset($a) && isset($b) === $c` are left alone.
- **`unset()`:** only statements with nothing between them, not even a comment.

**Why:** PER Coding Style 3.1 has no rule for these, so this is an extra rule. `exit` is the main name and `die` its
alias, `echo` is the statement `print` imitates, and one `isset()` or `unset()` says it once. These are
php-cs-fixer's `no_alias_language_construct_call`, `no_mixed_echo_print`, `combine_consecutive_issets` and
`combine_consecutive_unsets`.

**Auto-fixable:** yes, unless a comment is in the code the fix would remove.

---

## Jumbo.PHP.RemoveUselessCode

Requires code that does nothing to be removed:

| Code             | Bad                                 | Good          |
| ---------------- | ----------------------------------- | ------------- |
| `NullsafeThis`   | `$this?->name`                      | `$this->name` |
| `BinaryString`   | `b'abc'`                            | `'abc'`       |
| `UnneededBraces` | `{ foo(); }`, a block on its own    | `foo();`      |
| `UselessReturn`  | `return;` at the end of a function  | nothing       |

- **Braces:** a block that isn't a control structure's, function's or class's, including one inside a `case` body,
  followed by more of it. Braces that wrap a whole `case` body are
  [`PERCS31.ControlStructures.SwitchDeclaration`](PERCS31_Custom_Sniffs.md#percs31controlstructuresswitchdeclaration)'s.
  A block with a function or class declared in it is left alone, as the braces make the declaration conditional.
- **`return;`:** only the last statement of a function or closure. One that ends a branch early is left alone.

It also reports a type in a `catch` that an earlier `catch` in the same `try` already catches, as `MaskedCatch`:
`Throwable`, the same class, or a parent class or interface of it, alone or in a union. When every type in a `catch` is
masked, the `catch` can never run. Only PHP's own classes have a parent that can be known, as a sniff can't load the
code that declares the rest. It replaces `SlevomatCodingStandard.Exceptions.DeadCatch`, which only finds a `catch` after
one for `Throwable`.

**Why:** PER Coding Style 3.1 has no rule for these, so this is an extra rule. `$this` is never null, the `b` prefix
has done nothing since PHP 6 was dropped, braces don't make a scope in PHP, a function returns at its end anyway, and
an earlier `catch` takes a masked type first. The first four are php-cs-fixer's `no_useless_nullsafe_operator`, and
Laravel Pint's `no_binary_string`, `no_unneeded_braces` and `no_useless_return`.

**Auto-fixable:** mostly: all but `MaskedCatch`, unless a comment is in the code the fix would remove. The fix for
braces leaves the block's code indented as it was, for the indent sniff to fix. A masked catch isn't fixed, as its code
was usually meant to run, with the catches in the wrong order, so a person decides whether to reorder or remove them.

---

## Jumbo.PhpUnit.RequireDedicatedAssertions

Requires PHPUnit's dedicated assertions, in a test class:

- `assertNull($a)`, `assertTrue($a)` or `assertFalse($a)`, not `assertSame()` with `null`, `true` or `false`, as
  `InvalidAssert`.
- An assertion of its own, not `assertTrue()` or `assertFalse()` of a check, as `DedicatedAssertion`:
  `assertIsInt($a)` or `assertIsNotInt($a)` for `is_int()`, and the same for the other `is_*()` type checks,
  `assertNull()` for `is_null()`, `assertNan()`, `assertFinite()` and `assertInfinite()`, `assertFileExists()` for
  `file_exists()`, `assertDirectoryExists()` for `is_dir()`, `assertIsReadable()` and `assertIsWritable()`, and
  `assertArrayHasKey($k, $a)` for `array_key_exists($k, $a)`.

Only exact equivalents are fixed: `is_nan()` and the like have no negative assertion, `is_resource()` differs on a
closed resource, `is_file()` isn't `assertFileExists()`, and `empty()` (which differs on an undefined variable) and
`in_array()` (loose, where `assertContains()` is strict) aren't checked. The check must be the assertion's whole first
argument, so `assertTrue(!is_int($a))` and `assertTrue(is_int($a) && $b)` are left alone.

A test class is one that extends `PHPUnit\Framework\TestCase`. The `DedicatedAssertion` check covers `$this->`,
`self::` and `static::` calls.

**Why:** PER Coding Style 3.1 has no rules for tests, so this is an extra rule. A dedicated assertion fails with a
clearer message: "Failed asserting that 'abc' is of type int", not "Failed asserting that false is true". It extends
`PhpCollective.Testing.AssertPrimitives`, which it replaces in Jumbo, and adds php-cs-fixer's
`php_unit_dedicate_assert`. The parent only checks files named `*Test.php`.

**Auto-fixable:** yes.

**Good:**

```php
$this->assertNull($result);
$this->assertIsInt($count);
```

**Bad:**

```php
$this->assertSame(null, $result);
$this->assertTrue(is_int($count));
```

---

## Jumbo.PhpUnit.TestClass

Checks a PHPUnit test class's declarations:

- **No PHPUnit annotations** (`TestAnnotation` and `Annotation`). PHPUnit 12 reads attributes only, so an annotation
  is silently ignored: a method marked only `@test` never runs, and `@dataProvider` or `@depends` does nothing.
  - `@test` is fixed to a `test` prefix on the method's name, as in `testAddsNumbers()`, and a `#[Depends]` or
    `@depends` naming the method in the class is renamed too. It's not fixed if the new name is taken.
  - Any other is fixed to its attribute, written fully qualified for
    `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` to import: `@dataProvider provideCases` becomes
    `#[DataProvider('provideCases')]`, `@requires PHP 8.4` becomes `#[RequiresPhp('>= 8.4')]`, and so on, as
    php-cs-fixer's `php_unit_attributes` does. `@coversDefaultClass` has no attribute, so it's removed, and a
    class-level `@covers ::method` names that class.
  - One with no attribute where it is, such as `@covers` on a method, or whose value can't be read, is reported but
    not fixed.
- **`setUp()`, `tearDown()`, `setUpBeforeClass()` and `tearDownAfterClass()` `protected`** (`HookVisibility`), not
  `public`, as PHPUnit's `TestCase` declares them.

A test class is one that extends `PHPUnit\Framework\TestCase`, resolved through the file's `use` statements. A class
that extends a project's own base test class isn't checked. `@author`, which PHPUnit also reads as a group, is left
alone, as it's a general doc tag.

**Why:** PER Coding Style 3.1 has no rules for tests, so this is an extra rule. An annotation PHPUnit ignores is a bug
waiting to be found. No inherited sniff checks either.

**Auto-fixable:** mostly.

**Good:**

```php
#[CoversClass(Calculator::class)]
final class CalculatorTest extends TestCase
{
    protected function setUp(): void {}

    #[DataProvider('provideCases')]
    public function testAddsNumbers(int $a): void {}
}
```

**Bad:**

```php
/**
 * @covers \Vendor\Calculator
 */
final class CalculatorTest extends TestCase
{
    public function setUp(): void {}

    /**
     * @test
     * @dataProvider provideCases
     */
    public function addsNumbers(int $a): void {}
}
```

---

## Jumbo.Strings.InterpolatedVariables

Checks how variables are interpolated in double-quoted strings and heredocs: braces around every variable, as in
`"Hi {$name}"`, no quotes around a string that's just one variable, where it's converted to a string anyway, and no
`${name}`.

**Why braces:** braces show exactly what's interpolated. Without them, `"$className::create()"` takes the class name
and leaves `::create()` as text, while `"$user->name"` takes the property read too. PER has no rule for it, so this is
an extra rule, in Jumbo only. It's the same rule as PHP-CS-Fixer's `explicit_string_variable`. MO4's
`Strings.VariableInDoubleQuotedString` makes the same check with a regular expression, whose fix wraps an escaped
`\$price` and turns `"$row[id]"` into `"{$row[id]}"`, where `id` is a constant. This sniff uses PHP's own tokenizer.

A variable takes any property read or array access written after it. An array key that isn't a variable or an integer
as PHP writes it, as in `$row[id]` or `$row[01]`, is a string there, so it's quoted.

**Why no `${name}`:** PHP 8.2 deprecated it. `"${name}"` becomes `"{$name}"`, and `"${name['key']}"` becomes
`"{$name['key']}"`. Any other expression inside is a variable variable, and becomes `{${expression}}`, which means the
same. It replaces `SlevomatCodingStandard.Strings.DisallowVariableParsing`, which has no fix.

**Why no quotes:** `"{$name}"` on its own is just `$name`, converted to a string. Where it's converted anyway, the
quotes do nothing. `PERCS31.Formatting.ExpressionFormat` can leave such a string when it splits a long one. The quotes
are removed only where removing them can't change what the code does:

- An operand of `.`, unless the operator on its other side binds more tightly and takes the string instead, as in
  `$x + "{$a}" . 'b'`, `(int) "{$a}" . 'b'` or `'b' . "{$a}"[0]`.
- The whole value after `.=`.
- The whole of a value `echo`, `print` or `<?=` writes.

Anywhere else, as in `$a = "{$b}";` or `foo("{$b}")`, the quotes make a string of a value that may not be one, so
they're kept. A heredoc that's just one variable is left alone. Where both checks apply, as to `'Hi ' . "$name"`, only
the quotes are reported.

| Code                | Reported for                                                          |
| ------------------- | --------------------------------------------------------------------- |
| `MissingBraces`     | A variable in a string without braces                                 |
| `UnnecessaryQuotes` | A string that's just one variable, where it's converted to one anyway |
| `DollarBraces`      | A `${...}` in a string                                                |

**Auto-fixable:** yes.

**Good:**

```php
$a = "Hi {$name}, you're {$user->age}, ID {$row['id']}.";
$a = "Escaped \$price, and {$total}.";
$a = 'Hi ' . $name;
echo $user->name;
```

**Bad:**

```php
$a = "Hi $name, you're $user->age, ID $row[id].";
$a = "Old ${name}.";
$a = 'Hi ' . "{$name}";
echo "{$user->name}";
```

**Configuration:**

| Property                  | Type | Default | Description                                                          |
| ------------------------- | ---- | ------- | -------------------------------------------------------------------- |
| `requireBraces`           | bool | true    | Whether to require braces around every variable in a string.         |
| `removeUnnecessaryQuotes` | bool | true    | Whether to remove the quotes around a string that's just a variable. |
| `disallowDollarBraces`    | bool | true    | Whether to disallow `${...}` in a string.                            |

---

## Jumbo.TypeHints.DeclareStrictTypes

Requires `declare(strict_types=1)` at the top of each file. This replaces
`SlevomatCodingStandard.TypeHints.DeclareStrictTypes`.

**Why:** the Slevomat sniff only reads the first declare statement, and its fix adds `strict_types` to it, which in a
block `declare` is a fatal error. Its other checks are already made by PERCS31's sniffs. This sniff:

- Accepts `strict_types=1` in any of the declare statements at the top of the file, in any case, as PHP does, as in
  `declare(ticks=1);` then `declare(strict_types=1);`.
- Checks a template with only `<?=` tags too.
- Leaves the rest to PERCS31. [`PERCS31.Files.DeclareStatement`](PERCS31_Custom_Sniffs.md#percs31filesdeclarestatement)
  reports spaces inside the parentheses, and a directive that isn't in lower case.
  [`PERCS31.Files.FileHeader`](PERCS31_Custom_Sniffs.md#percs31filesfileheader) checks the blank lines around the
  declare statements, and that in a file with markup, the declaration is on the first line, as in
  `<?php declare(strict_types=1) ?>`. [PER Coding Style 3.1, Section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements) says that in a file containing markup
  outside PHP tags, the declaration "MUST be on the first line".

`strict_types=0` is reported as `DeclareStrictTypesDisabled`, and a missing declaration as `DeclareStrictTypesMissing`.

**Auto-fixable:** yes. The fix for `strict_types=0` sets it to 1. The fix for a missing declaration adds
`declare(strict_types=1);` as a statement of its own:

- Before any other declare statements, never as a directive in one.
- Otherwise after the file docblock, as the header's order is the opening tag, the file docblock, then the declare
  statements.
- In a file with markup, or a template with only `<?=` tags, as `<?php declare(strict_types=1) ?>` on the first line.
  PHP skips a shebang line, so in a file starting with one, on the second line.

---

## Jumbo.TypeHints.ParameterTypeHint

Requires a type hint on each parameter, skipping a function with a hook on a promoted constructor parameter. This
replaces `SlevomatCodingStandard.TypeHints.ParameterTypeHint`.

**Why:** the parent treats every variable between a function's parentheses as a parameter, so `$value` or `$this` in a
hook on a promoted constructor parameter is reported as a parameter with no type hint. The other parameters of that
function aren't checked either. [PER Coding Style 3.1, Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) allows a single short hook there, so this sniff skips
a function with one, and leaves everything else to the parent. See [`PERCS31.Classes.PropertyHooks`](PERCS31_Custom_Sniffs.md#percs31classespropertyhooks).

The parent's fix also replaces every line break in the signature with a space, even one inside a token: a `//` comment
then hides the rest of the code, a heredoc or nowdoc no longer parses, and a string written over several lines changes
its value. So this sniff skips a signature with a comment, string, heredoc or nowdoc that has a line break in it.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.TypeHints.ParameterTypeHintSpacing

Checks the spacing around parameter type hints, skipping a function with a hook on a promoted constructor parameter.
This replaces `SlevomatCodingStandard.TypeHints.ParameterTypeHintSpacing`.

**Why:** the parent treats every variable between a function's parentheses as a parameter, so `$value` or `$this` in a
hook on a promoted constructor parameter is reported as a parameter with bad spacing. The other parameters of that
function aren't checked either. [PER Coding Style 3.1, Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) allows a single short hook there, so this sniff skips
a function with one, and leaves everything else to the parent. See [`PERCS31.Classes.PropertyHooks`](PERCS31_Custom_Sniffs.md#percs31classespropertyhooks).

The parent's fix also replaces every line break in the signature with a space, even one inside a token: a `//` comment
then hides the rest of the code, a heredoc or nowdoc no longer parses, and a string written over several lines changes
its value. So this sniff skips a signature with a comment, string, heredoc or nowdoc that has a line break in it.

**Auto-fixable:** yes, as the parent.

---

## Jumbo.WhiteSpace.BlockBlankLines

Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block `declare`, a
property's hook list and a hook's body. A blank line between two statements, or between two hooks, isn't reported.

**Why:** PER only rules these blank lines out for a class and a control structure, and at the end of a function's body.
It has no rule for a block `declare` or a property hook, so the [PERCS31](PERCS31.md) standard allows them. This is an extra
rule, so that every block in braces starts and ends the same way. See
[Blank Lines in a Block `declare`](PER-CS_3.1_Judgement_Calls.md#blank-lines-in-a-block-declare) and
[Blank Lines Inside a Hook's Braces](PER-CS_3.1_Judgement_Calls.md#blank-lines-inside-a-hooks-braces).

No inherited sniff covers these blocks. `Squiz.WhiteSpace.ControlStructureSpacing` has a fixed list of control
structures, without `declare`, and PHP_CodeSniffer doesn't read a hook's braces as a scope. The start of a function's
body is checked by `Squiz.WhiteSpace.FunctionOpeningBraceSpace`.

**Auto-fixable:** yes.

**Good:**

```php
public string $name {
    get {
        return $this->name;
    }

    set {
        $this->name = trim($value);
    }
}
```

**Bad:**

```php
public string $name {

    get {

        return $this->name;

    }

}
```

---

## Jumbo.WhiteSpace.DocBlockSpacing

Disallows a blank line between a doc comment and the declaration it's for: a class, interface, trait, enum, function,
method, property, constant or enum case. The fix removes it. A local variable's inline `@var` isn't checked.

**Why:** PER Coding Style 3.1 has no rule for doc comments, so this is an extra rule. It extends
`PhpCollective.WhiteSpace.DocBlockSpacing`, which only checks a class, interface, trait or function. Its tokens are set
in code, which a ruleset can't change, so this only adds the others. With an attribute between the doc comment and the
declaration, the attribute's line is the one checked.

**Auto-fixable:** yes.

**Good:**

```php
/** The largest batch. */
public const int LIMIT = 100;
```

**Bad:**

```php
/** The largest batch. */

public const int LIMIT = 100;
```

---

## Jumbo.WhiteSpace.DuplicateSpaces

Disallows a run of spaces in code, other than indentation, as
[`SlevomatCodingStandard.Whitespaces.DuplicateSpaces`](Jumbo_Inherited_Sniffs.md#slevomatcodingstandardwhitespacesduplicatespaces)
does, with one more property.

- **`ignoreSpacesBeforeComment`** (default `false`, on in Jumbo): the whitespace between code and a `//`, `#` or block
  comment after it on the same line isn't checked.
- The parent's properties work as before. Jumbo turns on `ignoreSpacesInComment` and `ignoreSpacesInAnnotation`.

**Why:** comments after code may be lined up in a column, and the Slevomat sniff has no setting to allow the spaces
that do it. [`Jumbo.Commenting.TrailingComment`](#jumbocommentingtrailingcomment) still requires at least one.

**Auto-fixable:** yes.

**Good:**

```php
$count = 10;    // Lined up.
$total = 120;   // Lined up.
```

**Bad:**

```php
$count  = 10;
foo($a,  $b);
```

---

## Jumbo.WhiteSpace.LanguageConstructSpacing

Requires a single space after a language construct, with no line break: `echo`, `print`, `return`, `include`,
`include_once`, `require`, `require_once`, `yield`, `yield from`, `throw`, `namespace`, `use` and `goto`. This replaces
`Generic.WhiteSpace.LanguageConstructSpacing`.

**Why:** PER has no such rule, so `return` then a line break is allowed in the [PERCS31](PERCS31.md) standard. The Generic sniff also
checks `new`, which PER's section 8 puts on its own line before an anonymous class's attributes, and its fix turns
`(yield)` into `(yield )`. This sniff skips both, and leaves everything else to the parent. A comment after a construct
isn't reported, as the parent leaves it alone.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
return $total;
```

**Bad:**

```php
return
    $total;
```
