# Strings

The sniffs for strings: heredocs and nowdocs, when to use double quotes, and how to write a variable in a string. How a
long string is split over lines is [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat)'s.

Back to [Jumbo](Index.md).

---

## Generic.Strings.UnnecessaryHeredoc

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [10. Heredoc and Nowdoc](https://www.php-fig.org/per/coding-style/#10-heredoc-and-nowdoc): "A nowdoc SHOULD be used wherever possible."
- **Fixable:** yes

A warning for a heredoc with no interpolation or escape sequence, which could be a nowdoc. A nowdoc tells the reader the
text is taken as it is.

**Good:**

```php
$text = <<<'EOT'
    Hello
    EOT;
```

**Bad:**

```php
$text = <<<EOT
    Hello
    EOT;
```

**Codes:**

- `Found`: a warning for a heredoc that could be a nowdoc.

---

## Squiz.Strings.DoubleQuoteUsage

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** single quotes tell the reader there's nothing to look for in the string. PER Coding Style 3.1 doesn't
  cover it.
- **Fixable:** yes

Requires single quotes for a string with no variable and no escape sequence, such as `\n` or `\t`, as double quotes then
do nothing. Only the `NotRequired` code runs. `ContainsVar`, which reports a variable in double quotes, is left out, as
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) sets how to write one.

**Good:**

```php
$name = 'World';
$line = "Hello\n";
```

**Bad:**

```php
$name = "World";
```

**Codes:**

- `NotRequired`: double quotes on a string that doesn't need them.
- `ContainsVar`: a variable in a double-quoted string. Excluded in Jumbo.

---

## Jumbo.Strings.HeredocLayout

- **From:** Jumbo, new
- **PER-CS:** [10. Heredoc and Nowdoc](https://www.php-fig.org/per/coding-style/#10-heredoc-and-nowdoc): "Declared heredocs or nowdocs MUST begin on the same line as the context the
  declaration is being used in. Subsequent lines in the heredoc or nowdoc MUST be indented once past the scope
  indentation they are declared in."
- **Fixable:** yes, apart from a comment in the way of joining two lines

Requires a heredoc or nowdoc to begin on the line of its context, and its body and closing marker to be indented once
past the line the `<<<` is on, as the spec's examples are. See [Placement and Indent](JudgementCalls.md#placement-and-indent).

- **The context's line:** the `<<<` can't follow `=`, `=>`, or a keyword such as `return` on an earlier line. `$x`
  followed by `= <<<` on the next line is reported too: section 10 says the heredoc MUST be on the same line as the
  variable it's set against, and section 6.4 only allows a split before `=`, so nothing requires one here.
- **A list item:** a `<<<` on its own line is allowed after `(`, `[`, or `,`. After a binary operator,
  [`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement) moves the operator to the start of the `<<<` line.
- **The indent:** PHP removes the closing marker's indent from every body line, and rejects a body line indented less
  than the marker, so this sniff checks the marker. The fix moves the marker and every body line by the same amount,
  keeping any extra indent within the text.

**Good:**

```php
function greet(string $name): string
{
    return <<<EOT
        Hello, {$name}.
        EOT;
}

var_dump(
    'foo',
    <<<'EOT'
        Hello
        EOT,
);
```

**Bad:**

```php
function greet(string $name): string
{
    return <<<EOT
Hello, {$name}.
EOT;
}

function farewell(): string
{
    return
        <<<'EOT'
            Goodbye
            EOT;
}

$notAllowed =
    <<<'EOT'
        Hello
        EOT;

$alsoNotAllowed
    = <<<'EOT'
        Hello
        EOT;
```

**Codes:**

- `NotOnContextLine`: a heredoc or nowdoc that doesn't begin on its context's line.
- `Indent`: a body or closing marker not indented once past the `<<<` line.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---
