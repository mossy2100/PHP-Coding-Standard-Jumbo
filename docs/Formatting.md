# Formatting

The sniffs that lay out statements and expressions over lines: one statement per line, what follows a closing brace,
empty bodies, trailing commas, method chains, how a long expression is split, and joining a split statement that fits.
They cover rules from [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines), [Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas), [Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods), and [Section 6](https://www.php-fig.org/per/coding-style/#6-operators) of PER Coding Style 3.1, and add extra rules.

Back to [Jumbo](Index.md).

---

## Generic.Formatting.SpaceAfterCast

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [6.1 Unary Operators](https://www.php-fig.org/per/coding-style/#61-unary-operators): "Type casting operators ... MUST be separated from the variable they are operating on
  by exactly one space"
- **Fixable:** yes, unless a comment is in the way

Requires exactly one space after a cast, as in `(int) $value`.

**Good:**

```php
$count = (int) $value;
```

**Bad:**

```php
$count = (int)$value;
$total = (int)  $value;
```

**Codes:**

- `NoSpace`: no space after the cast.
- `TooMuchSpace` and `TooLittleSpace`: the wrong number of spaces after the cast.
- `CommentFound`: a comment between the cast and its value.

**Settings:**

| Property         | Default | Description                       |
| ---------------- | ------- | --------------------------------- |
| `spacing`        | `1`     | The number of spaces after a cast |
| `ignoreNewlines` | `false` | Allow a line break after a cast   |

---

## Jumbo.Formatting.AfterClosingBrace

- **From:** Jumbo, new. It replaces `PSR12.Classes.ClosingBrace`.
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods): "Any closing brace MUST NOT be followed by any comment or statement
  on the same line", and [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "There MUST NOT be more than one statement per line"
- **Fixable:** partly. A statement moves to the next line, unless a comment comes before it, or it's the `;` of an empty
  statement, as in `class Foo {};`. A comment isn't moved, as where it should go is a person's call.

Disallows a statement after any closing brace on its line, and a comment after the closing brace of a class, method,
function, or property hook. Section 4's rule is read as two:

- **No statement after any closing brace,** as in `} run();` after an `if` or a block on its own, as section 2.3 allows
  one statement per line.
- **No comment after the closing brace of a class, method, function, or property hook,** which are what section 4 is
  about. A comment is allowed after any other brace, as in `} // for $i`.

What continues the brace's own statement isn't a new statement, so these are allowed:

- `} else {`, `} elseif (...) {`, `} catch (...) {`, and `} finally {`.
- The `} while (...);` of a `do` loop.
- What follows the brace of a closure, an anonymous class, or a `match`, as in `});`. A statement after its `;` is
  reported by [`DisallowMultipleStatements`](#jumboformattingdisallowmultiplestatements).

Also allowed after a brace:

- A phpcs annotation, as it only works on that line.
- A closing PHP tag.
- Another closing brace, which [`Jumbo.WhiteSpace.ScopeClosingBrace`](WhiteSpace.md#jumbowhitespacescopeclosingbrace) reports.
- The `,` or `)` after a promoted property's hook list. A comment after that comma is still reported.
- The next hook after a hook's body, which [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks) reports.

A block `declare` in the file header is skipped, as [`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader) reports what follows it.

**Good:**

```php
final class Counter
{
    public int $count = 0;
}

if ($ready) {
    start();
} // $ready

stop();
```

**Bad:**

```php
final class Counter
{
    public int $count = 0;
} // Counts calls.

if ($ready) {
    start();
} stop();
```

**Codes:**

- `StatementAfter`: a statement after a closing brace on its line.
- `CommentAfter`: a comment after the closing brace of a class, method, function, or property hook.

---

## Jumbo.Formatting.DisallowMultipleStatements

- **From:** Jumbo, a subclass of `Generic.Formatting.DisallowMultipleStatements`, from PHP_CodeSniffer
- **PER-CS:** [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "There MUST NOT be more than one statement per line"
- **Fixable:** yes

Requires each statement to be on a line of its own, with these differences from the Generic sniff:

- **`{ get; set; }` on an abstract or interface property** is allowed, as [section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) requires it on one line.
- **The hooks of a promoted constructor parameter** are skipped. Section 4.9 only allows a single short hook there, and
  [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks) reports anything else, which a person has to move into the class body. Splitting the
  hooks over lines first would only leave a layout nobody wants.
- **A statement that starts after a `;` on its line,** and ends on a later line, as in `$a = 1; foo(`, or has no `;`, as
  in `$a = 1; if ($b) {`, is reported.
- **A short echo tag** is skipped, as [`Universal.PHP.OneStatementInShortEchoTag`](PHP.md#universalphponestatementinshortechotag) reports one with several statements.

**Good:**

```php
interface HasName
{
    public string $name { get; set; }
}

$a = 1;
$b = 2;
```

**Bad:**

```php
$a = 1; $b = 2;

$c = 1; if ($d) {
    run();
}
```

**Codes:**

- `SameLine`: a statement on the same line as the one before.

---

## Jumbo.Formatting.ExpressionFormat

- **From:** Jumbo, new
- **PER-CS:** [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "Lines SHOULD NOT be longer than 80 characters; lines longer than that SHOULD be split into
  multiple subsequent lines", [6.4 Operators' Placement](https://www.php-fig.org/per/coding-style/#64-operators-placement): "A statement that includes an operator MAY be split across
  multiple lines", and [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls)
- **Extra rule:** every expression on one line if it fits, otherwise split only before its loosest operators, and string
  expressions written as the fewest strings, as errors (`strict` and `reflowStringExpressions` set to `true`). With one
  right layout, an expression reads the same everywhere, and a diff shows only real changes.
- **Extra rule:** the checks of [variables in strings](#variables-in-strings). Braces show exactly what's interpolated,
  quotes around one variable do nothing, and PHP 8.2 deprecates `${name}`. The braces check is PHP-CS-Fixer's
  `explicit_string_variable`. PER Coding Style 3.1 doesn't cover any of them.
- **Fixable:** yes. Without `reflowStringExpressions`, laying out an expression changes only line breaks and white space,
  and the trailing comma of a call, array, or `match` arm's conditions that it splits or joins.

Lays out an expression over lines, split only before its loosest operators. It works in two modes:

- **Not strict, the default:** an expression written on one line that's too long is reported, as `TooLong`, and split.
  Any split already written is left alone, as PER lets a statement be split before any operator. The reports are
  warnings, as the line length is soft.
- **`strict`:** the one layout below is required: on one line if it fits, otherwise split only before its loosest
  operators. Without it, an expression can be split anywhere, even inside a group while the operators around the group
  stay on one line. Jumbo turns it on, and makes the reports errors, apart from `TooLong`, as the line length is soft.

Splitting before the loosest operators first is a judgement call that never gives a layout PER forbids. See
[A Statement Over the Line Length](JudgementCalls.md#a-statement-over-the-line-length).

### The Layout

1. If the expression fits on one line within `maxLineLength`, it goes on one line.
2. Otherwise, it's split only before the operators that bind most loosely, outside any grouping parentheses, such as the
   `||` in `$a && $b || $c`. Each line holds as many operands as fit.
3. An operand too long for a line of its own is split the same way, at its own loosest operators. Without parentheses,
   its new lines keep the same indent. In grouping parentheses, the parentheses stay with their contents, and the new
   lines are indented once past the line with the `(`.

An expression fits on its line if its own text, and any punctuation straight after it, such as a `;`, `,`, or `)`, fit
within `maxLineLength`. What follows that, such as an array value after its key, or a comment, is never a reason to
split it.

Each new line starts with its operator, and is indented once past the line the expression starts on, or past the `=` or
`=>` before it, if that starts a line. In a control structure's condition or a loop header, every line is indented once
past the line with the `(`, whatever operator starts it. These are the indents [`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement)
checks. This sniff only reports where the lines break. A wrong indent, or an operator at the end of a line, is that
sniff's to report.

It covers every binary operator, including `.`, `instanceof`, and, on PHP 8.5, `|>`. `and`, `or`, or `xor` ends an
expression, as they bind more loosely than assignment. So does a `,`, any other `=>`, an assignment inside a ternary's
branch, or the brackets of a call, array, or control structure. Each argument of a call is its own expression.

### Calls and Arrays

A call or array written on one line is part of the expression it's in, and is split after its operators, outermost
first, only if still too long:

- **Chopped down,** one argument per line with a trailing comma, if that lets each argument fit on its own line.
- **Hugged,** if the call has only one argument, too long even on a line of its own, and it's an array, a call, a
  `match`, an operator expression, a ternary, a chain, or a string when `reflowStringExpressions` is on. The argument
  starts on the call's line and is split by its own rules, its new lines indented once, and the closing bracket follows
  its last line. A hugged call splits its own arguments the same way. Section 4.7 says "A single argument being split
  across multiple lines (as might be the case with a closure or array) does not constitute splitting the argument list
  itself". Hugging an argument among others, or a closure, makes the call harder to read, so only these are hugged.
- **Otherwise chopped down,** including any call with two or more arguments, and a closure, arrow function, or anonymous
  class, which is never hugged. An array's values always go one per line.

For example, with each call too long for its line, and each hugged argument too long for a line of its own:

```php
$customer = Customer::create([
    'name' => 'Alice',
    'nationality' => 'Spanish',
]);

$y = sin(cos(sqrt(
    $x + $a + $b ** 4 + sin(M_PI / 4),
)));

$x = sqr($a + $b + $containerSize * $miscVariable * $monkeysPerRoom
    - sqrt($buffaloAvgMass));

$size = sqr(match ($age) {
    10, 11 => 123,
    default => 789,
});

$names = $users->map(
    function (User $user) {
        return $user->name;
    },
);
```

An expression's last operand that's a call or array too long even on a line of its own stays after its operator, as in
`$ok = $value !== null && isStatement(`, and is split there, as breaking before the operator would save nothing.

Without `strict`, a call already split over lines isn't changed, but each argument on its own line is checked as an
expression of its own. With `strict`, a call or array split over lines is checked too: one that fits on one line is
joined, and one split any other way is laid out again. A closure's, `match`'s, or anonymous class's body isn't changed,
only where it starts. [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent) re-indents a body that moves. Empty brackets split over lines are
joined, and so is a destructuring list, unless it skips an element, as in `[$a, , $c]`.

A line break before a call's opening bracket, or after `new`, is never a place to split, so with `strict` it's joined,
as in `new Order()`. An `echo` with several values is a call without brackets: joined if it fits, and otherwise one
value per line, the first after `echo`, each later one indented once, with no trailing comma.

### Chains

A chain with two or more `->` or `?->`, as in `$query->where($a)->get()`, that's too long for its line puts each arrow
at the start of a line of its own, property accesses included, indented once past the line with the object, as PER's own
example does. Each link is then laid out in its own line's room, so a link's call can hug its argument.

A `::` stays with its class, as in `Foo::create()`, unless a line is still too long with everything else split, any `=`
or `=>` at the start of a line included. Then as few `::`s as it takes to fit start a line, indented once:

```php
$latestNotification = CustomerAccountNotificationRepositoryFactoryForOverdueInvoices
    ::createWithDefaultConnectionAndCacheAndLoggerForReports()
    ->findLatest();
```

A single arrow with no `::` is part of a call, as in `$this->process(`, so only its arguments are split. A chain that's
an expression's last operand doesn't stay after its operator when it's too long for its own line: the operator starts a
line first.

### Ternaries

A ternary too long for its line takes three lines: the condition, then `?` and its value, then `:` and its value, each
new line indented once, as section 6.4 says "ternaries MUST occupy 3 lines, never 2". A short ternary takes two, with
`?:` starting the second. Each part is then split in the room its own line leaves it, outermost first. After a group
split over lines, such as one holding a split ternary, the next operator starts a line.

### Pairs and Assignments

A `key => value` pair, in an array, a `yield`, or a `match` arm with one condition, is one expression. So is an
assignment, `$target = $value`, with its target as the key, with any assignment operator, and a property's default or a
constant's value. One that doesn't fit on one line is laid out by the first of these that lets every line fit:

1. The value starts after the `=>` or `=`, and is split there: at its operators, as a call, array, ternary, or chain,
   or, with `reflowStringExpressions`, as a string. A string split inside a word doesn't count as fitting.
2. The `=>` or `=` starts a line, indented once. If the value has to be split there too, its new lines are indented once
   past it.
3. It's left as written, and only [`Jumbo.Files.LineLength`](Files.md#jumbofileslinelength) reports it.

A key is split, at its operators or as a string, only if it's too long for a line of its own. The `=>` or `=` then
follows its last line, as in `] = $pair` after a destructuring list.

A `match` arm with several conditions is a pair too, with its conditions as the key. Conditions too long for their line
go one per line, level with the first, with a trailing comma, and `=>` starts a line of its own, indented once. Split
conditions that fit on one line are joined, without the trailing comma. There's never a line break after a `=>`.

An arrow function is a pair too, with its signature as the key. A signature split over lines ends with its `)` or return
type, as in `): int`, and `=> body` goes on that line if it fits. Otherwise, the `=>` starts a line, as it's an arrow
function's loosest operator, and the body is split only if it's too long for that line:

```php
$total = fn(Order $order, Customer $customer, ShippingMethod $method): float
    => $order->subtotalExcludingTax * $customer->exchangeRate + $order->shippingCost->amount + $method->handlingFee
        - $customer->loyaltyDiscount->amount;
```

A call, an array, or a `match` that's too long for that line stays after the signature, and is split at its brackets.

As an argument, named or not, an arrow function is an ordinary one: never hugged, so a call holding one is chopped down
when it doesn't fit.

Nested arrow functions, as in `fn($a) => fn($b) => $a + $b`, break before the fewest `=>` that let every line fit with
the body on one line, the outer arrows first on a tie. Each `=>` that breaks starts a line indented once past the line
before it. If no such layout fits, every `=>` breaks, and the body is split in its own line's room.

### What's Left Alone

These are left alone. The first is still checked by [`Jumbo.Formatting.RequireSingleLineStatement`](#jumboformattingrequiresinglelinestatement).

- An expression with a comment, a heredoc or nowdoc, a multi-line string, or a line break inside an operand it doesn't
  read, such as `$a` then `->b` on the next line.
- A `case` condition.
- An expression written on one line that's too long, unless it's a whole statement, a value after an assignment or
  `return`, a `key => value` pair that starts its line, a condition on its own line, or an argument or value on its own
  line in a call or array split over lines. Anywhere else, a split would clash with the layout around it.
- A ternary with another inside it that isn't in brackets.
- An expression with a closure whose attribute blocks aren't on lines of their own yet, which [`AttributeLayout`](Attributes.md#jumboattributesattributelayout) lays out
  first. Once they are, the blocks, the closure, the parentheses around them, and a named argument's name before them
  are laid out as one closure, whose own lines are never split or joined.
- An expression in a promoted property's hook is never split, however long, as section 4.9 says the hook "MUST be only a
  single hook, with a short-syntax body, defined on a single line".
- An expression with a closure or arrow function whose signature, on one line, is too long for it.
  [`Jumbo.Functions.FunctionDeclaration`](Functions.md#jumbofunctionsfunctiondeclaration) splits the signature where it is, and the expression is laid out once it's
  split.

### String Expressions

With `reflowStringExpressions` on, as it is in Jumbo, a string expression is rewritten as the fewest strings it can be,
then laid out. A string expression is a chain of `.` operations, a string literal, or an argument of `echo`, `print`, or
`<?=`.

- Text is merged: `'cat ' . 'dog'` becomes `'cat dog'`.
- A variable, with any property reads, nullsafe property reads, method calls, or array accesses, is interpolated:
  `'Age: ' . $user->age` becomes `"Age: {$user->age}"`. Its braces are as set for
  [variables in strings](#variables-in-strings).
- `(string)` and `->__toString()` are dropped in a concatenation, where the value is converted to a string anyway.
  Around a whole argument of `echo`, `print`, or `<?=`, they're reported by [`Jumbo.PHP.RemoveUnnecessaryCode`](PHP.md#jumbophpremoveunnecessarycode).
- Anything else stays an operand of `.`: a number, a call, a constant, a static property, arithmetic, a ternary, and the
  like. A number isn't merged as text, as the text PHP converts it to can differ from how it's written.
- Grouping parentheses are dropped around a concatenation inside a concatenation, and around anything that becomes one
  string, as in `(' ' . $type->name)`.
- Text from a single-quoted string is escaped when it goes into a double-quoted one, including every `$`. An octal or
  hex escape before a digit from the next string is written in full, so it keeps its value: `"\0" . "5"` becomes
  `"\0005"`.
- A line break is written as `\n`, so the string is double-quoted. A string written over several lines is written on one
  line, unless it becomes a heredoc or nowdoc. Any other invisible character, such as a tab, is written as it is, and
  [`Jumbo.PHP.DisallowInvisibleCharacters`](PHP.md#jumbophpdisallowinvisiblecharacters) escapes it.
- A string that's exactly one literal as written keeps its quotes, for `Squiz.Strings.DoubleQuoteUsage` to decide. Any
  other is single-quoted if it can be.

If the result doesn't fit, each line breaks before the last `.` that fits on it. A string too long for a line of its own
is read as runs of spaces, runs of other characters, and variables, and split after the last of these that fits with its
closing quote, or, if there's none, after the last character that fits. So a split can come before or after a word or a
variable. The new lines start with `.`, indented as above. A piece that's just a variable is written without quotes, as
in `. $user->name`, as the `.` converts it to a string anyway.

A string expression is laid out like this where an expression on one line can be split, as above, where it starts its
own line, and where it's a whole ternary branch whose `?` or `:` starts a line. One that this sniff puts on its own
line, after a split before an outer operator, is laid out from there too. Anywhere else, it's only rewritten, and only
if the result fits on its line. A string with a comment, a heredoc, or a nowdoc is left alone, as is one in `declare()`,
one with `${`, until that's been fixed, and one with a carriage return, until [`Jumbo.Files.LineEndings`](Files.md#jumbofileslineendings) has fixed it.

### Variables in Strings

Every double-quoted string and heredoc is checked, whatever the layout, with or without `strict` and
`reflowStringExpressions`.

**Braces:** with `checkInterpolatedVariablesBraces` on, `requireBracesForInterpolatedVariables` sets which variables
have them:

- **On, the default:** every variable. Without braces, `"$className::create()"` takes the class name and leaves
  `::create()` as text, while `"$user->name"` takes the property read too.
- **Off:** only a variable that needs them, as in `"{$size}px"` or `"{$user->getName()}"`. Any others are removed.

| Written          | On               | Off          |
| ---------------- | ---------------- | ------------ |
| `"Hi $name"`     | `"Hi {$name}"`   | unchanged    |
| `"Hi {$name}"`   | unchanged        | `"Hi $name"` |
| `"{$size}px"`    | unchanged        | unchanged    |
| `"$row[id]"`     | `"{$row['id']}"` | unchanged    |
| `"{$row['id']}"` | unchanged        | `"$row[id]"` |
| `'Hi ' . $name`  | `"Hi {$name}"`   | `"Hi $name"` |

With `checkInterpolatedVariablesBraces` off, a variable already in a string is left as it's written. One that
`reflowStringExpressions` joins into a string still follows `requireBracesForInterpolatedVariables`.

A variable without braces takes one property read or array access written after it. An array key that isn't a variable,
or an integer as PHP writes it, as in `$row[id]` or `$row[01]`, is a string there, so it's quoted in braces. A `$`
straight before braces is escaped, as in `"\${$price}"`, as `${` means something else.

**No `${name}`:** PHP 8.2 deprecated it. `"${name}"` becomes `"{$name}"`, and `"${name['key']}"` becomes
`"{$name['key']}"`. Any other expression inside is a variable variable, and becomes `{${expression}}`, which means the
same. It's always reported, whatever the settings.

**No quotes around one variable:** `"{$name}"` on its own is just `$name`, converted to a string. Where it's converted
anyway, the quotes do nothing. They're removed only where that can't change what the code does:

- The whole value after `.=`.
- The whole of a value `echo`, `print`, or `<?=` writes.

Anywhere else, as in `$a = "{$b}";` or `foo("{$b}")`, the quotes make a string of a value that may not be one, so
they're kept. A heredoc that's just one variable is left alone. Where the braces are wrong too, as in `$a .= "$name"`,
only the quotes are reported.

### Heredocs and Nowdocs

With `reflowStringExpressions` on, a string that becomes one string, with two or more line breaks, and doesn't fit on
its line with them written as `\n`, is written as a heredoc instead, or a nowdoc if it would be single-quoted, as
php-cs-fixer's `multiline_string_to_heredoc` does. That includes a string literal written over several lines.

Its value never changes: `\n` becomes a line break, `\"` a `"`, and in a nowdoc `\'` a `'` and `\\` a `\`. A trailing
line break keeps an empty line before the closing marker. The body and the marker are indented once past the line the
`<<<` is on, as [`Jumbo.Strings.HeredocLayout`](Strings.md#jumbostringsheredoclayout) requires.

The marker names the content's language only where that's certain, with no escape or variable in it: `JSON` if it starts
with `{` or `[` and is valid JSON, `XML` if it starts with `<?xml` and parses, and `HTML` if it starts with
`<!DOCTYPE html` or `<html`. Otherwise it's `TEXT`, then `TEXT2` and so on, where a line of the content would end the
heredoc early. A name straight after the string, as in `"..."and $b`, gets a space after the closing marker. Whether a
heredoc should be a nowdoc is left to `Generic.Strings.UnnecessaryHeredoc`.

A string isn't written as a heredoc, but written on one line and split as above:

- Where a line of the heredoc would be too long, including its first line with the code before it, and its last line
  with the code after it.
- In a function's parameters, as PHP_CodeSniffer loses track of the function's body after a heredoc there.
- In a file whose line breaks aren't `\n`, as a heredoc's line breaks are the file's, so its value would change.

### Examples and Codes

**Good:**

```php
$isMatch = ($bestValue < 1.0 && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0 && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$message = 'Cannot convert ' . Units::format($quantity) . ' to ' . Units::format($targetUnit)
    . ' as their dimensions differ: ' . Units::dimensions($quantity) . ' and ' . Units::dimensions($targetUnit) . '.';

$message = "The distance from here to the Sun is {$earth->distSun}km, which takes light about {$minutes} minutes to "
    . 'cross.';

$notificationHandlerForOverdueCustomerAccounts
    = NotificationHandlerFactory::DEFAULT_HANDLER_FOR_OVERDUE_CUSTOMER_ACCOUNT_NOTIFICATIONS;

$result = $cachedValue
    ?? "Some long message about the {$thing} that goes on and on, well past the limit of the line, to the end.";

$isValid = !empty($type)
    && (self::isBasicType($type) || self::isPseudoType($type) || self::isResourceType($type)
        || self::isClassType($type));

$labels = [
    'description' => 'A long description that does not fit on the line with its key, so the string is split, and its '
        . 'second line is indented once.',
    'canCheckout' => $age >= 18 && !$isBanned && $balance - $price * (1 - $discount / 100) >= 0 && $creditLimit > 0
        && $hasAddress,
];

$a = "Hi {$name}, you're {$user->age}, ID {$row['id']}.";
$a = "Escaped \$price, and {$total}.";
$a .= $suffix;
echo $user->name;
```

**Bad**, an expression on one line that's too long:

```php
$isMatch = ($bestValue < 1.0 && $prefixedValue > $bestValue) || ($prefixedValue >= 1.0 && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);
```

**Bad**, expressions that fit on one line, or aren't split before their loosest operators, and a string expression that
isn't the fewest strings:

```php
$isMatch = ($bestValue < 1.0
    && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0
        && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$total = $price
    + $tax;

$message = 'Hello, ' . $name . '!';

$labels = [
    'description'
        => 'A long description that does not need a line of its own, as the string can be split after the => instead.',
];
```

**Bad**, variables in strings:

```php
$a = "Hi $name, you're $user->age, ID $row[id].";
$a = "Old ${name}.";
$a .= "{$suffix}";
echo "{$user->name}";
```

**Codes:**

- `TooLong`: an expression written on one line that's too long. Always a warning, as the line length is soft.
- `ShouldBeSingleLine`: a split expression that fits on one line. Only with `strict`.
- `IncorrectSplit`: a longer expression not laid out as above. Only with `strict`.
- `IncorrectStringFormat`: a string expression not written or laid out as above. Only with `reflowStringExpressions`.
- `UseHeredoc`: a string with two or more line breaks that doesn't fit, not written as a heredoc. Only with
  `reflowStringExpressions`. One whose only problem is its length is reported as `TooLong`.
- `MissingBraces`: a variable in a string without braces. Only with `requireBracesForInterpolatedVariables`.
- `UnnecessaryBraces`: a variable in a string with braces it doesn't need. Only without
  `requireBracesForInterpolatedVariables`.
- `UnnecessaryQuotes`: a string that's just one variable, where it's converted to one anyway.
- `DollarBraces`: a `${...}` in a string.

**Settings:**

| Property                                | Default                   | Description                                                 |
| --------------------------------------- | ------------------------- | ----------------------------------------------------------- |
| `maxLineLength`                         | `120`                     | The longest line an expression may make                     |
| `reflowStringExpressions`               | `false` (`true` in Jumbo) | Rewrite and lay out string expressions                      |
| `strict`                                | `false` (`true` in Jumbo) | Require the one layout, not only a split of what's too long |
| `indent`                                | `4`                       | The number of spaces in one indent level                    |
| `checkInterpolatedVariablesBraces`      | `true`                    | Check the braces of the variables already in strings        |
| `requireBracesForInterpolatedVariables` | `true`                    | Braces around every variable, or only one that needs them   |
| `removeUnnecessaryQuotes`               | `true`                    | Remove the quotes around a string that's one variable       |

> [!TIP]
> To change the line length, set `maxLineLength` on the whole standard, as [`Jumbo.Files.LineLength`](Files.md#jumbofileslinelength) shows, so every
> sniff that checks or wraps long lines agrees.

---

## Jumbo.Formatting.MethodChaining

- **From:** Jumbo, new. It replaces `PEAR.WhiteSpace.ObjectOperatorIndent`.
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls): "Method chaining MAY be put on separate lines, where each subsequent line
  is indented once. When doing so, the first method MUST be on the next line"
- **Fixable:** yes, apart from an operator followed by a comment

Checks a method chain split over lines:

- The first property access or method call is on the next line, not on the line with the object. A property can have
  hooks, so accessing it is effectively a method call. A `::` can stay on the first line, as a static call is easier to
  read with its class. See [Method Chaining](JudgementCalls.md#method-chaining).
- There's no blank line before the first one. One before a later one is allowed.
- No `->` or `?->` ends a line.
- Each line that starts with one, or with a `::`, is indented once past the line the chain starts on.

A split chain that fits on one line is also reported by [`Jumbo.Formatting.ExpressionFormat`](#jumboformattingexpressionformat) as `ShouldBeSingleLine`,
which joins it instead. Both reports stand, as PER allows either form, and `phpcbf` ends on one line.

A chain is one expression, so it ends at an operator, a comma, or an enclosing bracket. In `$a->isValid()` then `&& $b`
then `->check()`, the first call is on one line, and isn't part of the chain that's split. The indent is measured from
the line with the chain's object. When the chain is a ternary's branch, or follows a wrapped operator, that's a
continuation line, and the chain's lines are indented once past it.

**Good:**

```php
$activeCustomers = $queryBuilder
    ->select('customer')
    ->from(Customer::class, 'customer')
    ->where('customer.isActive = true')
    ->orderBy('customer.name')
    ->getQuery();

$name = $user->getName();
```

**Bad:**

```php
$someInstance->create()
    ->prepare()
    ->run();

$name = $order->customer
    ->getName();

$user = $repository->
    find($id);
```

**Codes:**

- `FirstMethodOnSameLine`: the first property access or method call on the object's line.
- `BlankLineBeforeFirstMethod`: a blank line before the first property access or method call.
- `OperatorAtEndOfLine`: a `->` or `?->` at the end of a line.
- `Indent`: a line of the chain not indented once past the line it starts on.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Formatting.TrailingComma

- **From:** Jumbo, new
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If the list is split across multiple lines, then the last item MUST have a trailing
  comma", and "If that list is contained on a single line, then the last item MUST NOT have a trailing comma"
- **Fixable:** yes. A missing comma goes after the last item, before any comment. A comma that isn't allowed is removed,
  and a comment after it is kept.

Requires a trailing comma after the last item of a list split over lines, and disallows one on a list on one line, for
the lists the inherited sniffs miss:

- A `match` expression's arms.
- A compound namespace's names, as in `use Vendor\{A, B};`. Jumbo disallows compound namespaces, through
  [`Jumbo.Namespaces.OneImportPerStatement`](Namespaces.md#jumbonamespacesoneimportperstatement), so this only applies with that sniff turned off.
- `list()`.
- The arguments of an anonymous class, `clone()`, `exit()`, `die()`, and a call through an expression, as in
  `$handlers[$name](`.
- A `set` hook's parameters, as in `set(string $value)`.
- A `match` arm's conditions. No comma before the `=>` when they're on one line, so `1, 2, => 'a'` is reported, and one
  when they're split. A list of several with one that spans lines, such as an array, is split. One condition on its own
  never is, so it gets no comma.

A single argument split over lines, as in `clone($a, [` ... `]);`, doesn't split the argument list, so a comma after it
is reported, as [`Jumbo.Functions.DisallowTrailingCommaInCall`](Functions.md#jumbofunctionsdisallowtrailingcommaincall) does for a call.

It also reports a trailing comma with a comment after it, on one line, in a parameter list, a closure's `use` list, an
array, and a short list, as in `[1, 2, /* Why. */]`. The sniffs that check those lists look for the comma straight
before the closing bracket, so the comment hides it from them. `Squiz.Arrays.ArrayDeclaration` also skips a short list
after a `foreach`'s `as`, so a comma in one on a single line, as in `foreach ($rows as [$a, $b,])`, is reported here.

**Good:**

```php
$label = match ($code) {
    200, 201 => 'OK',
    default => 'Error',
};

$first = new class (1, 2) {};
$second = new class (
    $this->config->minimumLogLevelForProduction,
    $this->config->logDirectory,
    $this->config->logDateFormat,
) {};
```

**Bad:**

```php
$label = match ($code) {
    200, 201, => 'OK',
    default => 'Error'
};

$first = new class (1, 2,) {};
$second = new class (
    $this->config->minimumLogLevelForProduction,
    $this->config->logDirectory,
    $this->config->logDateFormat
) {};
```

**Codes:**

- `Missing`: no trailing comma after the last item of a list split over lines.
- `Disallowed`: a trailing comma after the last item of a list on one line.

---

## Jumbo.Formatting.RequireSingleLineStatement

- **From:** Jumbo, new
- **Extra rule:** one right layout for each statement, so it reads the same everywhere. PER Coding Style 3.1 lets a
  statement be split at an operator.
- **Fixable:** yes

Requires a statement or `case` label split over lines to be joined, if the whole line fits.

It's the catch-all for line breaks no other sniff lays out, such as a break after a comma in a `global` or `static`
list. A break after a keyword, such as `return`, `throw`, or `yield`, is reported by
[`Jumbo.WhiteSpace.LanguageConstructSpacing`](WhiteSpace.md#jumbowhitespacelanguageconstructspacing) too, and the fixes agree. These keep their own messages, so this sniff
doesn't report them:

- [`Jumbo.Formatting.ExpressionFormat`](#jumboformattingexpressionformat) lays out an expression it reads: at its operators, an assignment, a ternary's `?`
  or `:`, grouping parentheses, a call's or array's brackets, a chain, an `echo` list, or an arrow function's `=>`.
- [`Jumbo.TypeHints.CompoundType`](TypeHints.md#jumbotypehintscompoundtype) joins a split type.
- [`Jumbo.WhiteSpace.IncrementDecrementSpacing`](WhiteSpace.md#jumbowhitespaceincrementdecrementspacing) reports a break beside `++` or `--`.
- [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration) requires a single space after a `switch`'s `case`, and no white space
  before its colon.
- [`FunctionDeclaration`](Functions.md#jumbofunctionsfunctiondeclaration), [`ClassDeclaration`](Classes.md#jumboclassesclassdeclaration), [`AnonClassDeclaration`](Classes.md#jumboclassesanonclassdeclaration), and [`HeaderLayout`](ControlStructures.md#jumbocontrolstructuresheaderlayout) join a signature, a class
  header, an anonymous class's header, and a control structure's header.

A `case` label that can't go on one line, such as one with a closure in its condition, is left alone, as
[`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration) lays it out. Any other statement with a closure, `match`, or anonymous class
body, or a call or array too long for one line, can't be joined whole. So the lines around it are joined instead, and it
moves left to match:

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

A ternary's `?`, `?:`, or `:` that starts a line keeps it, as the ternary still spans lines, and [PER-CS section 6.4](https://www.php-fig.org/per/coding-style/#64-operators-placement)
says: "When doing so, the operator MUST be placed at the beginning of the new line; ternaries MUST occupy 3 lines, never
2." So this is left alone:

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
- The lines from `new` to the `class` of an anonymous class with attributes, which [`Jumbo.Attributes.AttributeLayout`](Attributes.md#jumboattributesattributelayout)
  lays out. [PER-CS section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says: "If an anonymous class has attributes, they MUST be placed starting on the next line
  after the `new` keyword, indented once".
- The lines of a closure's or an arrow function's attributes, which the same sniff lays out, as [section 12.2](https://www.php-fig.org/per/coding-style/#122-placement) puts a
  function's attributes "on their own line".

**Good:**

```php
static $count = 0, $total = 0;

return $total;
```

**Bad:**

```php
static $count = 0,
    $total = 0;

return
    $total;
```

**Codes:**

- `ShouldBeSingleLine`: a split statement that fits on one line.

**Settings:**

| Property        | Default | Description                                  |
| --------------- | ------- | -------------------------------------------- |
| `maxLineLength` | `120`   | The longest line a joined statement may make |
