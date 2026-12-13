# Strings

The sniffs for strings: heredocs and nowdocs, when to use double quotes, and how to write a variable in a string. How
a long string is split over lines is [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat)'s.

Back to [Jumbo](Index.md).

---

## Generic.Strings.UnnecessaryHeredoc

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [10. Heredoc and Nowdoc](https://www.php-fig.org/per/coding-style/#10-heredoc-and-nowdoc), which prefers a nowdoc where a heredoc's interpolation isn't needed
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
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires single quotes for a string with no variable and no escape sequence, such as `\n` or `\t`, as double quotes
then do nothing. Only the `NotRequired` code runs. `ContainsVar`, which reports a variable in double quotes, is left
out, as [`Jumbo.Strings.InterpolatedVariables`](#jumbostringsinterpolatedvariables) sets how to write one.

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
past the line the `<<<` is on, as the spec's examples are. No inherited sniff checks it. See [Placement and Indent](JudgementCalls.md#placement-and-indent).

- **The context's line:** the `<<<` can't follow `=`, `=>`, or a keyword such as `return` on an earlier line. `$x`
  followed by `= <<<` on the next line is reported too: section 10 says the heredoc MUST be on the same line as the
  variable it's set against, and section 6.4 only allows a split before `=`, so nothing requires one here.
- **A list item:** a `<<<` on its own line is allowed after `(`, `[`, or `,`. After a binary operator, that operator's
  own sniff moves it to the start of the `<<<` line.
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

## Jumbo.Strings.InterpolatedVariables

- **From:** Jumbo, new. The braces check is PHP-CS-Fixer's `explicit_string_variable`.
- **Extra rule:** braces and no needless quotes are a personal preference, and PHP 8.2 deprecates `${name}`. PER
  Coding Style 3.1 doesn't cover them.
- **Fixable:** yes

Checks how variables are written in double-quoted strings and heredocs: braces around every variable, as in
`"Hi {$name}"`, no quotes around a string that's just one variable, where it's converted to a string anyway, and no
`${name}`.

It replaces `SlevomatCodingStandard.Strings.DisallowVariableParsing`, which has no fix. MO4's
`Strings.VariableInDoubleQuotedString` makes the braces check with a regular expression, whose fix wraps an escaped
`\$price`, and turns `"$row[id]"` into `"{$row[id]}"`, where `id` is a constant. This sniff uses PHP's own tokenizer.

### Braces

Braces show exactly what's interpolated. Without them, `"$className::create()"` takes the class name and leaves
`::create()` as text, while `"$user->name"` takes the property read too.

A variable takes any property read or array access written after it. An array key that isn't a variable, or an integer
as PHP writes it, as in `$row[id]` or `$row[01]`, is a string there, so the fix quotes it.

### No `${name}`

PHP 8.2 deprecated it. `"${name}"` becomes `"{$name}"`, and `"${name['key']}"` becomes `"{$name['key']}"`. Any other
expression inside is a variable variable, and becomes `{${expression}}`, which means the same.

### No Quotes Around One Variable

`"{$name}"` on its own is just `$name`, converted to a string. Where it's converted anyway, the quotes do nothing.
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) can leave such a
string when it splits a long one. The quotes are removed only where that can't change what the code does:

- An operand of `.`, unless the operator on its other side binds more tightly and takes the string instead, as in
  `$x + "{$a}" . 'b'`, `(int) "{$a}" . 'b'`, or `'b' . "{$a}"[0]`.
- The whole value after `.=`.
- The whole of a value `echo`, `print`, or `<?=` writes.

Anywhere else, as in `$a = "{$b}";` or `foo("{$b}")`, the quotes make a string of a value that may not be one, so
they're kept. A heredoc that's just one variable is left alone. Where both checks apply, as to `'Hi ' . "$name"`, only
the quotes are reported.

**Good:**

```php
$a = "Hi {$name}, you're {$user->age}, ID {$row['id']}.";
$a = "Escaped \$price, and {$total}.";
$a .= $suffix;
echo $user->name;
```

**Bad:**

```php
$a = "Hi $name, you're $user->age, ID $row[id].";
$a = "Old ${name}.";
$a .= "{$suffix}";
echo "{$user->name}";
```

**Codes:**

- `MissingBraces`: a variable in a string without braces.
- `UnnecessaryQuotes`: a string that's just one variable, where it's converted to one anyway.
- `DollarBraces`: a `${...}` in a string.

**Settings:**

| Property                  | Default | Description                                           |
| ------------------------- | ------- | ----------------------------------------------------- |
| `requireBraces`           | `true`  | Require braces around every variable in a string      |
| `removeUnnecessaryQuotes` | `true`  | Remove the quotes around a string that's one variable |
| `disallowDollarBraces`    | `true`  | Disallow `${...}` in a string                         |
