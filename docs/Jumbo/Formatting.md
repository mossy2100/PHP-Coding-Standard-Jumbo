# Jumbo: Formatting

The formatting sniff Jumbo adds to [PERCS31's](../PERCS31/Formatting.md), which all run in Jumbo too. PER Coding Style
has no rule for it. Jumbo's changes to PERCS31's formatting sniffs, such as turning on `ExpressionFormat`'s `strict`
and `reflowStringExpressions`, are listed under [PERCS31](Index.md#percs31).

Back to [Jumbo](Index.md).

---

## Jumbo.Formatting.RequireSingleLineStatement

- **From:** Jumbo, new
- **Fixable:** yes

Requires a statement or `case` label split over lines to be joined, if the whole line fits. PER lets a statement be
split at an operator, so this is an extra rule.

It's the catch-all for line breaks no other sniff lays out, such as a break after `return`, `throw`, or `yield`, in a
`global` or `static` list, or in a `case` label. It only reports a line break that another sniff doesn't, so those keep
their own messages:

- [`Jumbo.Formatting.ExpressionFormat`](../PERCS31/Formatting.md#jumboformattingexpressionformat) lays out an
  expression it reads: at its operators, an assignment, a ternary's `?` or `:`, grouping parentheses, a call's or
  array's brackets, a chain, or an `echo` list.
- [`Jumbo.TypeHints.CompoundType`](../PERCS31/TypeHints.md#jumbotypehintscompoundtype) joins a split type.
- `Generic.WhiteSpace.IncrementDecrementSpacing` reports a break beside `++` or `--`.
- [`FunctionSignatureLayout`](Functions.md#jumbofunctionsfunctionsignaturelayout),
  [`RequireSingleLineClassHeader`](Classes.md#jumboclassesrequiresinglelineclassheader), and
  [`HeaderLayout`](ControlStructures.md#jumbocontrolstructuresheaderlayout) join a signature, a class header, and a
  control structure's header.

A statement with a closure, `match`, or anonymous class body, or a call or array too long for one line, can't be joined
whole. So the lines around it are joined instead, and it moves left to match:

```php
return
    function () {
        $total = 1;
        return $total;
    };

// Becomes:
return function () {
    $total = 1;
    return $total;
};
```

A ternary's `?`, `?:`, or `:` that starts a line keeps it, as the ternary still spans lines, and
[PER-CS section 6.4](https://www.php-fig.org/per/coding-style/#64-operators-placement) says: "When doing so, the
operator MUST be placed at the beginning of the new line; ternaries MUST occupy 3 lines, never 2." So this is left
alone:

```php
$a = $b
    ? function () {
        $total = 1;
        return $total;
    }
    : null;
```

These are skipped:

- A chain of two or more methods, each on its own line, which `ExpressionFormat` lays out. A single wrapped `->` is
  joined.
- An import or a function declaration, which have their own rules.
- A heredoc or nowdoc, and any part of a statement with a comment or a multi-line string.
- The lines from `new` to the `class` of an anonymous class with attributes, which
  [`Jumbo.Attributes.AttributeLayout`](../PERCS31/Attributes.md#jumboattributesattributelayout) lays out.
  [PER-CS section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says: "If an anonymous class has
  attributes, they MUST be placed starting on the next line after the `new` keyword, indented once".
- The lines of a closure's or an arrow function's attributes, which the same sniff lays out, as
  [section 12.2](https://www.php-fig.org/per/coding-style/#122-placement) puts a function's attributes "on their own
  line".

**Good:**

```php
return $total;

throw new RuntimeException("No order with the ID {$id} was found.");
```

**Bad:**

```php
return
    $total;

throw
    new RuntimeException("No order with the ID {$id} was found.");
```

**Codes:**

- `ShouldBeSingleLine`: a split statement that fits on one line.

**Settings:**

| Property        | Default | Description                                  |
| --------------- | ------- | -------------------------------------------- |
| `maxLineLength` | `120`   | The longest line a joined statement may make |
