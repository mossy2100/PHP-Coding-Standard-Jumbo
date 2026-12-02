# Jumbo: Strings

The string sniffs Jumbo adds to [PERCS31's](../PERCS31/Strings.md), which all run in Jumbo too. PER Coding Style has no
rule for either: when to use double quotes, and how to write a variable in a string.

Back to [Jumbo](Index.md).

---

## Squiz.Strings.DoubleQuoteUsage

- **From:** PHP_CodeSniffer, Squiz standard
- **Fixable:** yes

Requires single quotes for a string with no variable and no escape sequence, such as `\n` or `\t`, as double quotes
then do nothing. Jumbo only uses the `NotRequired` code. `ContainsVar`, which reports a variable in double quotes, is
left out, as [`Jumbo.Strings.InterpolatedVariables`](#jumbostringsinterpolatedvariables) sets how to write one.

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

## Jumbo.Strings.InterpolatedVariables

- **From:** Jumbo, new. The braces check is PHP-CS-Fixer's `explicit_string_variable`.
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
[`PERCS31.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#percs31formattingexpressionformat) can leave such a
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
