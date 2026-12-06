# PERCS31: Formatting

The sniffs that lay out statements and expressions over lines: one statement per line, what follows a closing brace,
empty bodies, trailing commas, method chains, and how a long expression is split. They cover rules from [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines),
[Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas), [Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods), and [Section 6](https://www.php-fig.org/per/coding-style/#6-operators) of PER Coding Style 3.1. [Jumbo](../Jumbo/Formatting.md) adds more.

Back to [PERCS31](Index.md).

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
function, or property hook. PERCS31 reads section 4's rule as two:

- **No statement after any closing brace,** as in `} run();` after an `if`, as section 2.3 allows one statement per
  line.
- **No comment after the closing brace of a class, method, function, or property hook,** which are what section 4 is
  about. A comment is allowed after any other brace, as in `} // for $i`.

`PSR12.Classes.ClosingBrace` checks classes and functions only, and reports both under one code that can't be fixed. No
inherited sniff checks a control structure's brace, or a property hook's.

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

Requires each statement to be on a line of its own. The subclass changes three things:

- **`{ get; set; }` on an abstract or interface property** is allowed. The Generic sniff counted it as two statements,
  but [section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) requires it on one line.
- **The hooks of a promoted constructor parameter** are skipped. Section 4.9 only allows a single short hook there, and
  [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks) reports anything else, which a person has to move into the class body. Splitting the
  hooks over lines first would only leave a layout nobody wants.
- **A statement that starts after a `;` on its line,** and ends on a later line, as in `$a = 1; foo(`, or has no `;`, as
  in `$a = 1; if ($b) {`, is reported. The Generic sniff only compared the lines of two `;`s.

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

## Jumbo.Formatting.EmptyBody

- **From:** Jumbo, new
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) and [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): an empty body "SHOULD be abbreviated as
  `{}`", [7. Closures](https://www.php-fig.org/per/coding-style/#7-closures): an empty closure body "MUST be abbreviated as `{}`", and [8. Anonymous Classes](https://www.php-fig.org/per/coding-style/#8-anonymous-classes)
- **Fixable:** yes, apart from a body after a `//` or `#` comment, as `{}` can't go on the comment's line

Requires an empty body to be written as `{}` on the declaration's line, after a single space. It's a warning for a
class, interface, trait, enum, function, or method, as sections 4 and 4.4 say SHOULD, including a constructor that only
promotes properties. It's an error for a closure or anonymous class, as section 7 says MUST, and section 8 applies the
closure rules to an anonymous class. A body with a comment in it isn't empty. No inherited sniff checks any of these.

Section 5 has no rule for a control structure's empty body, so it isn't checked. Both `catch (Exception $e) {}` and
braces on separate lines pass. Turn `strict` on to report every empty body that isn't `{}` as an error, a control
structure's included, as [Jumbo](../Jumbo/Index.md#percs31) does.

Section 7 also says an empty closure SHOULD be replaced with an arrow function, "if possible", as in `fn() => null`. An
empty closure that could be one gets a warning, whatever `strict` is. A closure with a `void` or `never` return type
can't be one, as an arrow function always returns a value, and nor can one that returns by reference, so those are left
alone. The fix replaces the closure, so `function (int $a) use ($b) {}` becomes `fn(int $a) => null`. The `use` list is
dropped, as an empty body doesn't use it. A closure with a comment anywhere in it is reported but not fixed.

After a block comment, the fix puts `{}` after it, as in `function a() /* Why. */ {}`.

**Good:**

```php
final class NotFoundException extends Exception {}

final class Point
{
    public function __construct(public int $x, public int $y) {}

    public function reset(): void {}
}

$noop = static function (): void {};
```

**Bad:**

```php
final class NotFoundException extends Exception
{
}

final class Point
{
    public function __construct(public int $x, public int $y)
    {
    }

    public function reset(): void{}
}

$noop = static function (): void {
};

$fallback = function () {};
```

**Codes:**

- `NotAbbreviated`: an empty body not written as `{}`. A warning for a class or function, and an error for a closure, an
  anonymous class, or anything with `strict` on.
- `ClosureNotArrowFunction`: a warning for an empty closure that could be an arrow function.

**Settings:**

| Property | Default | Description                                                                         |
| -------- | ------- | ----------------------------------------------------------------------------------- |
| `strict` | `false` | Report every empty body that isn't `{}` as an error, a control structure's included |

---

## Jumbo.Formatting.ExpressionFormat

- **From:** Jumbo, new
- **PER-CS:** [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "Lines SHOULD NOT be longer than 80 characters; lines longer than that SHOULD be split into
  multiple subsequent lines", [6.4 Operators' Placement](https://www.php-fig.org/per/coding-style/#64-operators-placement): "A statement that includes an operator MAY be split across
  multiple lines", and [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls)
- **Fixable:** yes. Without `reflowStringExpressions`, only the white space around its operators and inside its grouping
  parentheses changes.

Lays out an expression over lines, split only before its loosest operators. It works in two modes:

- **Not strict, the default:** an expression written on one line that's too long is reported, as `TooLong`, and split.
  Any split already written is left alone, as PER lets a statement be split before any operator. The reports are
  warnings, as the line length is soft.
- **`strict`:** the one layout below is required: on one line if it fits, otherwise split only before its loosest
  operators. Without it, an expression can be split anywhere, even inside a group while the operators around the group
  stay on one line. [Jumbo](../Jumbo/Index.md#percs31) turns it on, and makes the reports errors, apart from `TooLong`.

Splitting before the loosest operators first is a judgement call that never gives a layout PER forbids.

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

Each new line starts with its operator, and is indented once past the line the expression starts on. In a control
structure's condition or a loop header, the lines split at `&&` or `||` are indented once past the line with the `(`,
and a line split at any other operator once past the line its operand starts on. These are the indents
[`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement) checks. This sniff only reports where the lines break. A wrong indent, or an
operator at the end of a line, is that sniff's to report.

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
  itself". Hugging an argument among others, or a closure, makes the call harder to read, so PERCS31 hugs only these.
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

A line break before a call's opening bracket, as after `new` or before a `::`, is never a place to split, so with
`strict` it's joined, as in `new Order()`. An `echo` with several values is a call without brackets: joined if it fits,
and otherwise one value per line, the first after `echo`, each later one indented once, with no trailing comma.

### Chains

A chain with two or more `->` or `?->`, as in `$query->where($a)->get()`, that's too long for its line puts each arrow
at the start of a line of its own, property accesses included, indented once past the line with the object, as PER's own
example does. Each link is then laid out in its own line's room, so a link's call can hug its argument.

A `::` never starts a line, so a static call stays with its class, as in `Foo::create()`. A single arrow is part of a
call, as in `$this->process(`, so only its arguments are split. A chain that's an expression's last operand doesn't stay
after its operator when it's too long for its own line: the operator starts a line first.

### Ternaries

A ternary too long for its line takes three lines: the condition, then `?` and its value, then `:` and its value, each
new line indented once, as section 6.4 says "ternaries MUST occupy 3 lines, never 2". A short ternary takes two, with
`?:` starting the second. Each part is then split in the room its own line leaves it, outermost first. After a group
split over lines, such as one holding a split ternary, the next operator starts a line.

### Pairs and Assignments

A `key => value` pair, in an array, a `yield`, or a `match` arm with one condition, is one expression. So is an
assignment, `$target = $value`, with its target as the key, with any assignment operator, and a property's default or a
constant's value. The first preference is always the key and the value each on a single line. One that doesn't fit on
one line is laid out by the first of these that applies:

1. A key too long for its line is split, at its operators or as a string, and `=>` or `=` goes on a line of its own,
   indented once.
2. A value that fits on a line of its own goes there, starting with the `=>` or `=`, indented once. A string expression
   that becomes one string, such as `'a ' . 'b'`, counts as one value.
3. Otherwise, the value stays after `key =>`, as breaking before `=>` would save nothing, and is split there: at its
   operators, as a call or array, or as a string.
4. Only when `key =>` leaves no room for even the start of the value does `=>` start a line anyway. The value's new
   lines are then indented once past it.
5. A value whose start fits neither after `key =>` nor on a line of its own stays where it is, as in `$a =` and a
   string too long for any line. Only [`Jumbo.Files.LineLength`](Files.md#jumbofileslinelength) reports it. With
   `reflowStringExpressions`, the string is split instead.

A `match` arm with several conditions is a pair too, with its conditions as the key. Conditions too long for their line
go one per line, level with the first, with a trailing comma, and `=>` goes on a line of its own. Split conditions that
fit on one line are joined, without the trailing comma. There's never a line break after a `=>`.

An arrow function is a pair too, with its signature as the key. A signature split over lines ends with its `)` or
return type, as in `): int`, and `=> body` goes on that line if it fits, and otherwise as for any pair. As an argument,
an arrow function is an ordinary one: never hugged, so a call holding one is chopped down when it doesn't fit.

Nested arrow functions, as in `fn($a) => fn($b) => $a + $b`, break before the fewest `=>` that let every line fit with
the body on one line, the outer arrows first on a tie. Each `=>` that breaks starts a line indented once past the line
before it. If no such layout fits, every `=>` breaks, and the body is split in its own line's room.

### What's Left Alone

These are left alone. In Jumbo, [`Jumbo.Formatting.RequireSingleLineStatement`](../Jumbo/Formatting.md#jumboformattingrequiresinglelinestatement) still checks the first.

- An expression with a comment, a heredoc or nowdoc, a multi-line string, or a line break inside an operand it doesn't
  read, such as `$a` then `->b` on the next line.
- A `case` condition.
- An expression written on one line that's too long, unless it's a whole statement, a value after an assignment or
  `return`, a `key => value` pair that starts its line, a condition on its own line, or an argument or value on its own
  line in a call or array split over lines. Anywhere else, a split would clash with the layout around it.
- A ternary with another inside it that isn't in brackets.
- An expression with two or more attribute blocks before a closure, whose layout is [`AttributeLayout`](Attributes.md#jumboattributesattributelayout)'s.
- An expression with a closure or arrow function whose signature, on one line, is too long for it. In Jumbo,
  [`Jumbo.Functions.FunctionSignatureLayout`](../Jumbo/Functions.md#jumbofunctionsfunctionsignaturelayout) splits the
  signature where it is, and the expression is laid out once it's split.

### String Expressions

With `reflowStringExpressions` on, as it is in Jumbo, a string expression is rewritten as the fewest strings it can be,
then laid out. A string expression is a chain of `.` operations, a string literal, or an argument of `echo`, `print`, or
`<?=`.

- Text is merged: `'cat ' . 'dog'` becomes `'cat dog'`.
- A variable, with any property reads, nullsafe property reads, method calls, or array accesses, is interpolated:
  `'Age: ' . $user->age` becomes `"Age: $user->age"`. It gets braces where it needs them, as in `"{$d}km"`.
- `(string)` and `->__toString()` are dropped in a concatenation, where the value is converted to a string anyway.
  Around a whole argument of `echo`, `print`, or `<?=`, Jumbo reports them with [`Jumbo.PHP.RemoveUselessCode`](../Jumbo/PHP.md#jumbophpremoveuselesscode).
- A decimal integer is merged as text. Anything else stays an operand of `.`: a call, a constant, a static property,
  arithmetic, a float, a ternary, and the like.
- Grouping parentheses are dropped around a concatenation inside a concatenation, and around anything that becomes one
  string, as in `(' ' . $type->name)`.
- Text from a single-quoted string is escaped when it goes into a double-quoted one, including every `$`.
- A string that's exactly one literal as written keeps its quotes, for `Squiz.Strings.DoubleQuoteUsage` to decide. Any
  other is single-quoted if it can be.
- Braces already around a variable are kept. [`Jumbo.Strings.InterpolatedVariables`](../Jumbo/Strings.md#jumbostringsinterpolatedvariables) adds the rest, in Jumbo.

If the result doesn't fit, each line breaks before the last `.` that fits on it. A string too long for a line of its own
is split after the last space that fits, or, if there's none, after the last variable, or, if there's none, after the
last character. The new lines start with `.`, indented as above. A piece that's just a variable is written without
quotes, as in `. $user->name`, as the `.` converts it to a string anyway.

A string expression is laid out like this where an expression on one line can be split, as above, where it starts its
own line, and where it's a whole ternary branch whose `?` or `:` starts a line. One that this sniff puts on its own
line, after a split before an outer operator, is laid out from there too. Anywhere else, it's only rewritten, and only
if the result fits on its line. A string with a comment, a heredoc or nowdoc, or `${` is left alone, as is one in
`declare()`, and one with a line break inside it, unless it's written as a heredoc or nowdoc.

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

A string isn't written as a heredoc, but split as above, or left alone if it's written over several lines:

- Where a line of the heredoc would be too long, including its first line with the code before it, and its last line
  with the code after it.
- In a function's parameters, as PHP_CodeSniffer loses track of the function's body after a heredoc there.
- In a file whose line breaks aren't `\n`, as a heredoc's line breaks are the file's, so its value would change.
- Where a line starts with a tab, as PHP rejects a body indented with both tabs and spaces.

**Good:**

```php
$isMatch = ($bestValue < 1.0 && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0 && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$message = 'Cannot convert ' . Units::format($quantity) . ' to ' . Units::format($targetUnit)
    . ' as their dimensions differ: ' . Units::dimensions($quantity) . ' and ' . Units::dimensions($targetUnit) . '.';

$message
    = "The distance from here to the Sun is {$earth->distSun}km, which takes light about {$minutes} minutes to cross.";

$result = $cachedValue
    ?? "Some long message about the {$thing} that goes on and on, well past the limit of the line, to the end.";

$isValid = !empty($type)
    && (self::isBasicType($type) || self::isPseudoType($type) || self::isResourceType($type)
        || self::isClassType($type));

$labels = [
    'description'
        => 'A long description that fits on a line of its own, so the line breaks before its => to put it there.',
    'canCheckout' => $age >= 18 && !$isBanned && $balance - $price * (1 - $discount / 100) >= 0 && $creditLimit > 0
        && $hasAddress,
];
```

**Bad**, in PERCS31, an expression on one line that's too long:

```php
$isMatch = ($bestValue < 1.0 && $prefixedValue > $bestValue) || ($prefixedValue >= 1.0 && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);
```

**Bad**, with `strict` and `reflowStringExpressions` on, as in Jumbo:

```php
$isMatch = ($bestValue < 1.0
    && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0
        && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$total = $price
    + $tax;

$message = 'Hello, ' . $name . '!';

$labels = [
    'description' => 'A long description that fits on a line of its own, so the line breaks before its => to put it '
        . 'there.',
];
```

**Codes:**

- `TooLong`: an expression written on one line that's too long.
- `ShouldBeSingleLine`: a split expression that fits on one line. Only with `strict`.
- `IncorrectSplit`: a longer expression not laid out as above. Only with `strict`.
- `IncorrectStringFormat`: a string expression not written or laid out as above. Only with `reflowStringExpressions`.
- `UseHeredoc`: a string with two or more line breaks that doesn't fit, not written as a heredoc. Only with
  `reflowStringExpressions`.

**Settings:**

| Property                  | Default | Description                                                 |
| ------------------------- | ------- | ----------------------------------------------------------- |
| `maxLineLength`           | `120`   | The longest line an expression may make                     |
| `reflowStringExpressions` | `false` | Rewrite and lay out string expressions                      |
| `strict`                  | `false` | Require the one layout, not only a split of what's too long |
| `indent`                  | `4`     | The number of spaces in one indent level                    |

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

- The first method is on the next line, not on the line with the object. Property accesses before it, as in
  `$this->query`, can stay on that line. A blank line before the first method is reported. One before a later method is
  allowed.
- Each `->` or `?->` starts its line, as PER's example shows.
- Each of those lines is indented once past the line the chain starts on.

A chain is one expression, so it ends at an operator, a comma, or an enclosing bracket. In `$a->isValid()` then `&& $b`
then `->check()`, the first call is on one line, and isn't part of the chain that's split. The indent is measured from
the line with the chain's object. When the chain is a ternary's branch, or follows a wrapped operator, that's a
continuation line, and the chain's lines are indented once past it.

The PEAR sniff, which PSR-12 doesn't include but was the nearest, has no setting for any of these:

- It took every `->` in a statement as one chain, and measured the indent from the line the statement starts on. So it
  reported a chain in a ternary's branch that was indented past its object, and its fix lined the two up.
- It let the first method stay on the object's line.
- Its check skipped a statement's first operator, so `$user = $repository->` then `find($id);` passed, and its fix left
  a blank line when the operator was alone on its line.

**Good:**

```php
$someInstance
    ->create()
    ->prepare()
    ->run();

$query = $this->em
    ->createQueryBuilder()
    ->select('u');

$name = $user->getName();
```

**Bad:**

```php
$someInstance->create()
    ->prepare()
    ->run();

$user = $repository->
    find($id);
```

**Codes:**

- `FirstMethodOnSameLine`: the first method on the object's line.
- `BlankLineBeforeFirstMethod`: a blank line before the first method.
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
- A compound namespace's names, as in `use Vendor\{A, B};`.
- `list()`.
- The arguments of an anonymous class, `clone()`, `exit()`, `die()`, and a call through an expression, as in
  `$handlers[$name](`.
- A `match` arm's conditions. No comma before the `=>` when they're on one line, so `1, 2, => 'a'` is reported, and one
  when they're split. A list with a condition that spans lines, such as an array, is split.

Slevomat's trailing comma sniffs cover calls, declarations, and closure `use` lists, and its array sniff covers arrays
and short lists, but none covers the lists above. Its call sniffs also skip a call unless a name, a variable, or a `)`
comes before its `(`, so they miss `$handlers[$name](`, `[$object, 'method'](`, `$object->{$method}(`, and `'strlen'(`.
`PhpCollective.PHP.DisallowTrailingCommaInSingleLine` covers some, but it goes by the comma's line, not the list's, so
it also reports a comma PER requires in a split list.

A single argument split over lines, as in `clone($a, [` ... `]);`, doesn't split the argument list, so a comma after it
is reported, as [`Jumbo.Functions.DisallowTrailingCommaInCall`](Functions.md#jumbofunctionsdisallowtrailingcommaincall) does for a call.

It also reports a trailing comma with a comment after it, on one line, in a parameter list, a closure's `use` list, an
array, and a short list, as in `[1, 2, /* Why. */]`. The sniffs that check those lists look for the comma straight
before the closing bracket, so the comment hides it from them. `Squiz.Arrays.ArrayDeclaration` also skips a short list
after a `foreach`'s `as`, so a comma in one on a single line, as in `foreach ($rows as [$a, $b,])`, is reported here.

**Good:**

```php
use Vendor\Package\{
    ClassA,
    ClassB,
};
use Vendor\Other\{ClassC, ClassD};

$label = match ($code) {
    200, 201 => 'OK',
    default => 'Error',
};

$first = new class (1, 2) {};
$second = new class (
    1,
    2,
) {};
```

**Bad:**

```php
use Vendor\Package\{
    ClassA,
    ClassB
};
use Vendor\Other\{ClassC, ClassD,};

$label = match ($code) {
    200, 201, => 'OK',
    default => 'Error'
};

$first = new class (1, 2,) {};
$second = new class (
    1,
    2
) {};
```

**Codes:**

- `Missing`: no trailing comma after the last item of a list split over lines.
- `Disallowed`: a trailing comma after the last item of a list on one line.
