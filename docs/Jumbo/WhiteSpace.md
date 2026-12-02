# Jumbo: White Space

The white space sniffs Jumbo adds to [PERCS31's](../PERCS31/WhiteSpace.md), which all run in Jumbo too. PER Coding Style
allows extra spaces and blank lines in many places, for readability. Jumbo takes most of that freedom away, so code
reads the same whoever wrote it.

Jumbo also tightens PERCS31's white space sniffs: exactly one space around `=>`, a comment's indent checked, and a
comment indented as a statement would be. Those changes are listed under [PERCS31](Index.md#percs31).

Back to [Jumbo](Index.md).

---

## Generic.WhiteSpace.ArbitraryParenthesesSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** yes, apart from empty parentheses

Disallows a space just inside grouping parentheses, as in `( $a + $b ) * 2`. A line break inside them is allowed, with
`ignoreNewlines` on, as the layout of a split expression is left to
[`PERCS31.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#percs31formattingexpressionformat) and
[`PERCS31.Operators.OperatorPlacement`](../PERCS31/Operators.md#percs31operatorsoperatorplacement).

**Good:**

```php
$total = ($price + $tax) * 2;
```

**Bad:**

```php
$total = ( $price + $tax ) * 2;
```

**Codes:**

- `SpaceAfterOpen`: a space after the `(`.
- `SpaceBeforeClose`: a space before the `)`.
- `FoundEmpty`: empty grouping parentheses. Not fixed.

**Settings:**

| Property         | Default | Jumbo  | Description                            |
| ---------------- | ------- | ------ | -------------------------------------- |
| `spacing`        | `0`     |        | The spaces just inside the parentheses |
| `ignoreNewlines` | `false` | `true` | Allow a line break just inside them    |

---

## Generic.WhiteSpace.HereNowdocIdentifierSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** yes

Disallows a space between `<<<` and a heredoc's or nowdoc's identifier, as in `<<< 'EOT'`.

**Good:**

```php
$text = <<<'EOT'
    Hello
    EOT;
```

**Bad:**

```php
$text = <<< 'EOT'
    Hello
    EOT;
```

**Codes:**

- `SpaceFound`: a space after `<<<`.

---

## Squiz.WhiteSpace.FunctionOpeningBraceSpace

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** yes

Disallows a blank line straight after the opening brace of a function, method, or closure. PER only rules one out
before the closing brace, which [`PSR2.Methods.FunctionClosingBrace`](../PERCS31/Functions.md#psr2methodsfunctionclosingbrace)
reports. Jumbo only uses the `SpacingAfter` code.

**Good:**

```php
function total(): int
{
    return 0;
}
```

**Bad:**

```php
function total(): int
{

    return 0;
}
```

**Codes:**

- `SpacingAfter`: a blank line after a function's `{`.

---

## Squiz.WhiteSpace.SemicolonSpacing

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** yes

Disallows white space before a semicolon, including a line break. In a `for` header,
[`Squiz.ControlStructures.ForLoopDeclaration`](../PERCS31/ControlStructures.md#squizcontrolstructuresforloopdeclaration)
reports the same space, and both fixes agree.

**Good:**

```php
$total = 0;
```

**Bad:**

```php
$total = 0 ;
```

**Codes:**

- `Incorrect`: white space before a semicolon.

---

## PhpCollective.WhiteSpace.EmptyLines

- **From:** [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Fixable:** yes

Disallows more than one blank line in a row, anywhere in PHP code.
[Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows blank lines wherever they aren't forbidden, so
PERCS31 allows any number. A blank line inside a heredoc, a nowdoc, or a block comment is part of that string or
comment, so it's left alone, as is HTML outside the PHP tags.

**Good:**

```php
$a = 1;

$b = 2;
```

**Bad:**

```php
$a = 1;


$b = 2;
```

**Codes:**

- `EmptyLines`: more than one blank line in a row.

---

## Jumbo.WhiteSpace.BlockBlankLines

- **From:** Jumbo, new
- **Fixable:** yes

Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block `declare`, a
property's hook list, and a hook's body. A blank line between two statements, or between two hooks, isn't reported.

PER only rules these blank lines out for a class and a control structure, and at the end of a function's body. It has
no rule for a block `declare` or a property hook, so PERCS31 allows them. This is an extra rule, so that every block in
braces starts and ends the same way. See
[Blank Lines in a Block `declare`](../PERCS31/PER-CS_3.1_Judgement_Calls.md#blank-lines-in-a-block-declare) and
[Blank Lines Inside a Hook's Braces](../PERCS31/PER-CS_3.1_Judgement_Calls.md#blank-lines-inside-a-hooks-braces).

No inherited sniff covers these blocks. `Squiz.WhiteSpace.ControlStructureSpacing` has a fixed list of control
structures, without `declare`, and PHP_CodeSniffer doesn't read a hook's braces as a scope. The start of a function's
body is [`Squiz.WhiteSpace.FunctionOpeningBraceSpace`](#squizwhitespacefunctionopeningbracespace)'s.

**Good:**

```php
final class User
{
    public string $name {
        get {
            return $this->name;
        }

        set {
            $this->name = trim($value);
        }
    }
}
```

**Bad:**

```php
final class User
{
    public string $name {

        get {

            return $this->name;

        }

    }
}
```

**Codes:**

- `AfterOpeningBrace`: a blank line after the `{`.
- `BeforeClosingBrace`: a blank line before the `}`.

---

## Jumbo.WhiteSpace.DocBlockSpacing

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.DocBlockSpacing`, from
  [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Fixable:** yes

Disallows a blank line between a doc comment and the declaration it's for: a class, interface, trait, enum, function,
method, property, constant, or enum case. The fix removes it. A local variable's inline `@var` isn't checked.

The PhpCollective sniff only checks a class, interface, trait, or function. Its tokens are set in code, which a ruleset
can't change, so this subclass only adds the others. With an attribute between the doc comment and the declaration, the
attribute's line is the one checked.

**Good:**

```php
final class Batch
{
    /**
     * The largest batch.
     */
    public const int LIMIT = 100;
}
```

**Bad:**

```php
final class Batch
{
    /**
     * The largest batch.
     */

    public const int LIMIT = 100;
}
```

**Codes:**

- `InvalidSpacing`: a blank line between a doc comment and its declaration.

---

## Jumbo.WhiteSpace.DuplicateSpaces

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Whitespaces.DuplicateSpaces`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows a run of spaces in code, other than an indent, as a safety net for the sniffs that check each construct's
spacing. Comments after code may be lined up in a column, and the Slevomat sniff has no setting to allow the spaces that
do it, so this subclass adds `ignoreSpacesBeforeComment`.
[`Jumbo.Commenting.TrailingComment`](Commenting.md#jumbocommentingtrailingcomment) still requires at least one.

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

**Codes:**

- `DuplicateSpaces`: a run of spaces in code.

**Settings:**

| Property                       | Default | Jumbo  | Description                                                  |
| ------------------------------ | ------- | ------ | ------------------------------------------------------------ |
| `ignoreSpacesBeforeComment`    | `false` | `true` | Allow spaces between code and a comment after it on the line |
| `ignoreSpacesInComment`        | `false` | `true` | Allow spaces in a comment                                    |
| `ignoreSpacesInAnnotation`     | `false` | `true` | Allow spaces in a docblock's tags                            |
| `ignoreSpacesBeforeAssignment` | `false` |        | Allow spaces before `=`, to line assignments up              |
| `ignoreSpacesInParameters`     | `false` |        | Allow spaces in a function's parameters                      |
| `ignoreSpacesInMatch`          | `false` |        | Allow spaces in a `match` arm                                |
