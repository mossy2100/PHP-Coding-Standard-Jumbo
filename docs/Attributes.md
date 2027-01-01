# Attributes

The sniffs that check attributes, for [Section 12](https://www.php-fig.org/per/coding-style/#12-attributes) of PER Coding Style 3.1, and for an attribute block's trailing comma,
[Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas). One more, which PER has no rule for, sorts the attribute blocks. The space around a comma in a block is
checked by [`Universal.WhiteSpace.CommaSpacing`](WhiteSpace.md#universalwhitespacecommaspacing).

The spec calls `#[...]` an **attribute block**. One block can hold several attributes, as in `#[A, B]`.

Back to [Jumbo](Index.md).

---

## Universal.Attributes.BracketSpacing

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [12.1 Basics](https://www.php-fig.org/per/coding-style/#121-basics): "Attribute names MUST immediately follow the opening attribute block indicator `#[` with no
  space", and the `]` follows the last character "with no preceding space"
- **Fixable:** yes

Disallows white space after `#[` or before `]`, a line break included.

**Good:**

```php
#[Marker]
final class Session {}
```

**Bad:**

```php
#[ Marker ]
final class Session {}
```

**Codes:**

- `SpaceAfterOpener`: white space after `#[`.
- `SpaceBeforeCloser`: white space before `]`.
- `BlankLineAtStart` and `BlankLineAtEnd`: a blank line after `#[` or before `]`. These only show with `ignoreNewlines`
  on.

**Settings:**

| Property         | Default | Description                                    |
| ---------------- | ------- | ---------------------------------------------- |
| `spacing`        | `0`     | The number of spaces after `#[` and before `]` |
| `ignoreNewlines` | `false` | Allow a line break after `#[` and before `]`   |

---

## Universal.Attributes.TrailingComma

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained on a single line, then the last item MUST NOT have a
  trailing comma"
- **Fixable:** yes

Disallows a trailing comma in an attribute block. A block's list of attributes is never split over lines, as [12.3](https://www.php-fig.org/per/coding-style/#123-compound-attributes) puts
split attributes in separate blocks. So a trailing comma is never allowed, even after one attribute whose arguments are
split over lines.

**Good:**

```php
#[Marker, Label]
final class Session {}

#[Marker(
    'first',
    'second',
)]
final class Report {}
```

**Bad:**

```php
#[Marker, Label,]
final class Session {}

#[Marker(
    'first',
    'second',
),]
final class Report {}
```

**Codes:**

- `ForbiddenSingleLine`: a trailing comma in a block on one line.
- `ForbiddenSingleAttributeMultiLine`: a trailing comma after one attribute whose arguments are split over lines.

---

## Jumbo.Attributes.DisallowAttributeParentheses

- **From:** Jumbo, replacing `Universal.Attributes.DisallowAttributeParentheses`, from PHPCSExtra
- **PER-CS:** [12.1 Basics](https://www.php-fig.org/per/coding-style/#121-basics): "If an attribute has no arguments, the `()` MUST be omitted"
- **Fixable:** yes, unless a comment is in the parentheses

Disallows `()` after an attribute with no arguments. The PHPCSExtra sniff's fix leaves a comment in the parentheses
after the attribute's name, as in `#[Marker/* Why. */]`, so this one reports those without a fix.

**Good:**

```php
#[Marker]
final class Session {}
```

**Bad:**

```php
#[Marker()]
final class Session {}
```

**Codes:**

- `Found`: an empty `()` after an attribute.

---

## Jumbo.Attributes.RequireAttributeAfterDocComment

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Attributes.RequireAttributeAfterDocComment`
- **PER-CS:** [12.2 Placement](https://www.php-fig.org/per/coding-style/#122-placement): "the comment block MUST come first, followed by any attributes, followed by the structure
  itself"
- **Fixable:** yes, unless the docblock or the attribute shares a line with code

Requires a docblock to come before the attributes, not between them and their target.

The Slevomat sniff misses a docblock after a comment, as in `#[Marker] // Why.`, and its fix moves the docblock's lines
whole, with any code on them, which could delete a function. This one does neither.

**Good:**

```php
/**
 * A marker.
 */
#[Marker]
final class Session {}
```

**Bad:**

```php
#[Marker]
/**
 * A marker.
 */
final class Session {}
```

**Codes:**

- `AttributeBeforeDocComment`: an attribute before its target's docblock.

---

## Jumbo.Attributes.AttributesOrder

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Attributes.AttributesOrder`
- **Extra rule:** attribute blocks in alphabetical order, so a reader finds them in the same order everywhere. PER has
  no rule for their order, and its own example in 12.4 isn't sorted.
- **Fixable:** yes, unless a comment is between two blocks, other than one that ends a block's line

Requires attribute blocks in alphabetical order of their first attribute's name. The attributes inside one block, as in
`#[Marker, Label]`, aren't sorted.

A comment that ends a block's line, as in `#[Marker] // Why.`, moves with its block. The Slevomat sniff left it on the
line, where it would describe another attribute, and didn't sort the blocks after it.

**Good:**

```php
#[Entity]
#[Label]
#[Marker]
final class Session {}
```

**Bad:**

```php
#[Label]
#[Marker]
#[Entity]
final class Session {}
```

**Codes:**

- `IncorrectOrder`: attribute blocks out of order.

**Settings:**

| Property              | Default                   | Description                                                     |
| --------------------- | ------------------------- | --------------------------------------------------------------- |
| `orderAlphabetically` | `false` (`true` in Jumbo) | Sort the blocks alphabetically, by their first attribute's name |
| `order`               | `[]`                      | A fixed order, as a list of names                               |

Set one of the two, not both. In `order`, a name ending in `*` matches every name that starts with the rest, and a name
not in the list goes last.

> [!TIP]
> To put `#[Override]` first and leave the rest alone, turn `orderAlphabetically` off, and set `order`:
>
> ```xml
> <rule ref="Jumbo.Attributes.AttributesOrder">
>     <properties>
>         <property name="orderAlphabetically" value="false"/>
>         <property name="order" type="array">
>             <element value="Override"/>
>         </property>
>     </properties>
> </rule>
> ```

---

## Jumbo.Attributes.AttributeLayout

- **From:** Jumbo, new
- **PER-CS:** [12.1 Basics](https://www.php-fig.org/per/coding-style/#121-basics): the name follows the `#[`, and the `]` the name or its arguments, [12.2 Placement](https://www.php-fig.org/per/coding-style/#122-placement): "Attributes
  on classes, methods, functions, constants and properties MUST be placed on their own line, immediately prior to the
  structure being described", [12.3 Compound Attributes](https://www.php-fig.org/per/coding-style/#123-compound-attributes): "If the attribute list is split into multiple lines for any
  reason, then the attributes MUST be placed in separate attribute blocks", and [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes): "they MUST be
  placed starting on the next line after the `new` keyword, indented once"
- **Fixable:** yes, unless a comment is between the attribute and its target, in a joined block, or just inside a
  block's brackets

Checks where each attribute block goes, that separate blocks are on separate lines, and that a block split over lines
holds one attribute.

It replaces Slevomat's `AttributeAndTargetSpacing`, `DisallowAttributesJoining`, and
`DisallowMultipleAttributesPerLine`, which report layouts that 12.2 and 12.3 allow.

### Where an Attribute Goes

**Classes, methods, functions, constants, and properties:** on the line before the target, as 12.2 says. An enum case is
treated as a constant, so it's the same.

**Parameters:** inline, after a single space, in a single-line parameter list. On the line before the parameter, at the
same indent, in a split list. A blank line between one parameter and the next one's attributes is allowed, as 12.2 says.

**Property hooks:** a hook with a body in braces is laid out like a method, so its attribute goes on the line before. A
short hook, as in `get => 'a';`, or one with no body, fits on a line, so its attribute may be inline or on the line
before.

**Closures and arrow functions** are functions, so each attribute block goes on its own line, straight before the
closure and indented the same, however short the closure is. An attribute can't have a line of its own while code comes
before it on that line, so:

- As an argument, or an element of a list array, the argument list or the array is split, and the attribute starts the
  item's line. A closure with no attribute may still start on the call's line, as [4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says.
- After a named argument's `name:`, an operator such as `=`, or `return`, the attribute blocks and the closure go in
  parentheses: each on a line of its own, indented once, with the closing parenthesis level with the line of the opening
  one. This includes a parameter's default value, a constant's value and a property's.
- After an associative array's `=>`, the same. Section 12.2 would allow a line break after the `=>` too, but Jumbo's
  layout for a pair never breaks there.
- A closure already in parentheses of its own, as one called where it's written, needs no more.

The fix splits the list or adds the parentheses. See [Closures and Arrow Functions](JudgementCalls.md#closures-and-arrow-functions).

**Anonymous classes** follow section 8 instead. The attributes start on the line after `new`, indented once, with
`class` on the line after them at the same indent. A comment may come between `new` and the first attribute, but a blank
line may not.

**Two or more blocks** each go on their own line, with the target on the line after them, as 12.2 separates blocks "in a
multi-line context". Where the blocks and their target are all on one line, it isn't one, so they may share it, each
followed by a single space:

- In a single-line parameter list.
- Before a short hook, or one with no body, as in `#[A] #[B] get => 'a';`.

A closure's blocks always go on lines of their own. See [Two Blocks on One Line](JudgementCalls.md#two-blocks-on-one-line).

### What's Between an Attribute and Its Target

No blank line between a docblock and the attributes after it, between two attribute blocks, or between the last
attribute and its target. No comment between an attribute and its target, or between two blocks, as the attributes go
"immediately prior" to the structure. A comment at the end of an attribute's line, as in `#[Override] // Stringable`, is
fine.

### Just Inside a Block's Brackets

No comment after the `#[` or before the `]`, as in `#[/* Why. */ Marker]`. Section 12.1 says the attribute's name
follows the `#[`, and the `]` follows the name or its arguments. Where the comment goes is left to you.
[`Universal.Attributes.BracketSpacing`](#universalattributesbracketspacing) checks for white space there.

### Several Attributes in One Block

Allowed on one line, as in `#[Marker, Label]`, even when the target has other blocks. A block can't span lines if it
holds several attributes. Section 12.3 says that if the list is split, "the attributes MUST be placed in separate
attribute blocks", and that an attribute with split arguments "MUST be the only one in its attribute block". The fix
puts each attribute in its own block, on its own line.

### Examples and Codes

**Good:**

```php
#[Marker]
final class Session
{
    #[Label]
    public function login(#[SensitiveParameter] string $password): bool
    {
        return true;
    }

    public function connect(
        string $host,
        string $username,
        #[SensitiveParameter]
        string $password,
        int $timeoutInSeconds = 30,
        bool $isPersistent = false,
    ): void {}
}

#[Marker, Label]
final class Report {}

$handler = new
    #[Marker]
    class {
        public int $retries = 3;
    };

$doubled = array_map(
    #[Pure]
    static fn($x) => $x * 2,
    $items,
);
$tripled = (
    #[Label]
    #[Pure]
    static fn($x) => $x * 3
);
$items->each(
    callback: (
        #[Marker]
        static function (int $x): void {
            echo $x * 4;
        }
    ),
);
```

**Bad:**

```php
#[Marker] final class Session
{
    #[Label]

    public function login(#[SensitiveParameter]  string $password): bool
    {
        return true;
    }

    public function connect(
        string $host,
        #[SensitiveParameter] string $password,
    ): void {}
}

#[
    Marker(1),
    Label,
]
final class Report {}

$handler = new #[Marker] class {
    public int $retries = 3;
};

#[Marker] #[Label]
final class Audit {}

$doubled = array_map(#[Pure] static fn($x) => $x * 2, $items);
$tripled = #[Label] #[Pure] static fn($x) => $x * 3;
$items->each(callback: #[Marker] static function (int $x): void {
    echo $x * 4;
});
```

**Codes:**

- `SameLine`: an attribute on its target's line, where it must be on the line before.
- `NotOnOwnLine`: an attribute after other code on its line, as in `public int $a = 1; #[Label]` or `$f = #[Pure]`.
- `SameLineSpacing`: not a single space between an attribute and its target on the same line.
- `ParameterSpacing`: not a single space between an attribute and its parameter.
- `BlockSpacing`: not a single space between two blocks on one line.
- `ClosureIndent`: a closure, or one of its attribute blocks, not indented the same as the first block, or a closure in
  parentheses with its attributes not indented once.
- `AnonClass`: an anonymous class's attributes not laid out as section 8 says.
- `BlankLineBefore`: a blank line between a docblock and the attributes, or between two blocks.
- `BlankLineAfter`: a blank line between the last attribute and its target.
- `CommentBeforeTarget`: a comment between an attribute and its target.
- `CommentInsideBrackets`: a comment after a block's `#[`, or before its `]`.
- `Joined`: several attributes in a block split over lines.
- `BlocksOnOneLine`: two blocks on one line, where they and their target aren't all on it.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |
