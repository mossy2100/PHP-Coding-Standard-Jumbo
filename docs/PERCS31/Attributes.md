# PERCS31: Attributes

The sniffs that check attributes, for [Section 12](https://www.php-fig.org/per/coding-style/#12-attributes) of PER Coding Style 3.1, and for an attribute block's trailing comma,
[Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas). [Jumbo](../Jumbo/Attributes.md) adds more.

The spec calls `#[...]` an **attribute block**. One block can hold several attributes, as in `#[A, B]`.

Back to [PERCS31](Index.md).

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

## Universal.Attributes.DisallowAttributeParentheses

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [12.1 Basics](https://www.php-fig.org/per/coding-style/#121-basics): "If an attribute has no arguments, the `()` MUST be omitted"
- **Fixable:** yes

Disallows `()` after an attribute with no arguments.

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

## Universal.Attributes.TrailingComma

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained on a single line, then the last item MUST NOT have a
  trailing comma"
- **Fixable:** yes

Disallows a trailing comma in an attribute block. A block's list of attributes is never split over lines in PERCS31, as
[12.3](https://www.php-fig.org/per/coding-style/#123-compound-attributes) puts split attributes in separate blocks. So a trailing comma is never allowed, even after one attribute whose
arguments are split over lines.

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

## SlevomatCodingStandard.Attributes.RequireAttributeAfterDocComment

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [12.2 Placement](https://www.php-fig.org/per/coding-style/#122-placement): "the comment block MUST come first, followed by any attributes, followed by the structure
  itself"
- **Fixable:** yes

Requires a docblock to come before the attributes, not between them and their target.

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

## Jumbo.Attributes.AttributeLayout

- **From:** Jumbo, new
- **PER-CS:** [12.2 Placement](https://www.php-fig.org/per/coding-style/#122-placement): "Attributes on classes, methods, functions, constants and properties MUST be placed on
  their own line, immediately prior to the structure being described", [12.3 Compound Attributes](https://www.php-fig.org/per/coding-style/#123-compound-attributes), and
  [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes)
- **Fixable:** yes, unless a comment is between the attribute and its target, or in a joined block

Checks where each attribute block goes, that separate blocks are on separate lines, and that a block split over lines
holds one attribute.

`SlevomatCodingStandard.Attributes.AttributeAndTargetSpacing`, `DisallowAttributesJoining`, and
`DisallowMultipleAttributesPerLine` cover some of this, so PERCS31 doesn't use them. The first can only allow or
disallow an attribute on its target's line everywhere, and its fix for a blank line deletes a comment between the
attribute and its target. The second disallows several attributes in one block, which 12.3 allows, and its fix leaves a
block written over lines in a poor layout. The third reports two blocks in a single-line list, which 12.2 allows, and
misses a property hook.

### Where an Attribute Goes

**Classes, methods, functions, constants, and properties:** on the line before the target, as 12.2 says. An enum case is
treated as a constant, so it's the same.

**Parameters:** inline, after a single space, in a single-line parameter list. On the line before the parameter, at the
same indent, in a split list. A blank line between one parameter and the next one's attributes is allowed, as 12.2 says.

**Property hooks:** a hook with a body in braces is laid out like a method, so its attribute goes on the line before. A
short hook, as in `get => 'a';`, or one with no body, fits on a line, so its attribute may be inline or on the line
before.

**Closures and arrow functions** aren't in 12.2's list. As a call's argument, the attribute follows the rule for a
parameter:

- In a single-line argument list, inline, after a single space, as in
  `array_map(#[Pure] static fn($x) => $x * 2, $items)`. A closure split over lines doesn't split the list, as [4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says.
- In a split list, on its own line before the closure, at the same indent.
- After a named argument's `:`, always inline, as PHP doesn't allow the attribute before the name.

Anywhere else, such as in an assignment, PER says nothing, so the attribute may be on the closure's line, after a single
space, or on the line before.

**Anonymous classes** follow section 8 instead. The attributes start on the line after `new`, indented once, with
`class` on the line after them at the same indent. A comment may come between `new` and the first attribute, but a blank
line may not.

**Two or more blocks** each go on their own line, with the target on the line after them, as 12.2 separates blocks "in a
multi-line context". Where the blocks and their target are all on one line, it isn't one, so they may share it, each
followed by a single space:

- In a single-line parameter or argument list.
- Before an arrow function outside a call that's all on the line, as in `$pure = #[A] #[B] static fn($x) => $x;`.
- Before a short hook, or one with no body, as in `#[A] #[B] get => 'a';`.

A `function` closure's body is on lines of its own, so its blocks always go on lines of their own. When code comes
before the blocks, as in `$pure = #[A]`, the blocks after the first, and the closure, continue the statement, so each
starts a line indented once past it. See [Two Blocks on One Line](JudgementCalls.md#two-blocks-on-one-line).

### What's Between an Attribute and Its Target

No blank line between a docblock and the attributes after it, between two attribute blocks, or between the last
attribute and its target. No comment between an attribute and its target, or between two blocks, as the attributes go
"immediately prior" to the structure. A comment at the end of an attribute's line, as in `#[Override] // Stringable`, is
fine.

### Several Attributes in One Block

Allowed on one line, as in `#[Marker, Label]`. A block split over lines must hold only one attribute, as 12.3 says. The
fix puts each attribute in its own block, on its own line.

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
        #[SensitiveParameter]
        string $password,
    ): void {}
}

#[Marker, Label]
final class Report {}

$handler = new
    #[Marker]
    class {
        public int $retries = 3;
    };

$doubled = array_map(#[Pure] static fn($x) => $x * 2, $items);
$tripled = #[Pure] #[Label] static fn($x) => $x * 3;
$handler = #[Marker]
    #[Label]
    static function (int $x): int {
        return $x * 4;
    };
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

$handler = #[Marker] #[Label] static function (int $x): int {
    return $x * 4;
};
```

**Codes:**

- `SameLine`: an attribute on its target's line, where it must be on the line before.
- `NotOnOwnLine`: an attribute after other code on its line, as in `public int $a = 1; #[Label]`.
- `SameLineSpacing`: not a single space between an attribute and its target on the same line.
- `ParameterSpacing`: not a single space between an attribute and its parameter.
- `BlockSpacing`: not a single space between two blocks on one line.
- `ClosureSpacing`: a closure's attribute that isn't inline, after a single space, in a single-line argument list.
- `ClosureIndent`: a closure's attribute not at the closure's indent, in a split argument list.
- `AnonClass`: an anonymous class's attributes not laid out as section 8 says.
- `BlankLineBefore`: a blank line between a docblock and the attributes, or between two blocks.
- `BlankLineAfter`: a blank line between the last attribute and its target.
- `CommentBeforeTarget`: a comment between an attribute and its target.
- `Joined`: several attributes in a block split over lines.
- `BlocksOnOneLine`: two blocks on one line, where they and their target aren't all on it.
- `ContinuationIndent`: a block after the first, or the closure, that continues a statement, not indented once past it.
- `ClosureParentheses`: with `parenthesiseClosure` on, two or more blocks after code, before a closure that doesn't fit
  on one line, not in parentheses.

**Settings:**

| Property              | Default | Description                                                                       |
| --------------------- | ------- | --------------------------------------------------------------------------------- |
| `parenthesiseClosure` | `false` | Put two or more blocks before a closure that doesn't fit on a line in parentheses |
| `maxLineLength`       | `120`   | The line length `parenthesiseClosure` measures against                            |
| `indent`              | `4`     | The number of spaces in one indent level                                          |

> [!TIP]
> With `parenthesiseClosure` on, as in [Jumbo](../Jumbo/Index.md#percs31), the parentheses keep the blocks lined up with each other and with the
> closure:
>
> ```php
> $handler = (
>     #[Marker]
>     #[Label]
>     static function (int $x): int {
>         return $x * 4;
>     }
> );
> ```
> 
> This layout satisfies several conditions:
> 1. PER is ambiguous about how attributes should be formatted for closures, but based off the rules for functions and anonymous classes, we can infer that each attribute block should be placed on its own line, preceding the closure.
> 2. It avoids having the `=` operator at the end of the line. Normally when we break at an operator, the rule is to place the operator at the start of the next line (PER-CS 3.1 section 6.4).
> 3. The parentheses allow the attribute blocks to be indented equally (i.e. aligned), which looks neater and matches all examples given in PER-CS 3.1.
