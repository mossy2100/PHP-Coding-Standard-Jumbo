# White Space

The sniffs for indentation, trailing whitespace, blank lines, and the space around commas, casts, parentheses, `->`,
`::`, `=>`, keywords, and the spread operator. The space around binary and unary operators is on the
[Operators](Operators.md) page, and the space in a function's declaration or call on the
[Functions and Methods](Functions.md) page.

PER Coding Style allows extra spaces and blank lines in many places, for readability. Jumbo's extra rules take most of
that freedom away, so code reads the same whoever wrote it.

Back to [Jumbo](Index.md).

---

## Generic.WhiteSpace.SpreadOperatorSpacingAfter

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters), which disallows a space after a variadic parameter's `...`
- **Fixable:** yes, unless a comment follows the `...`

Disallows white space, including a line break, after a spread `...`, wherever it's used: a variadic parameter, as in
`int ...$rest`, a call's arguments, as in `foo(...$args)`, and an array, as in `[...$a]`. Section 4.5 states the rule
for a parameter, and it's read as the rule for the operator, as PSR-12's own sniff only checks a parameter.

A first-class callable's `...`, as in `foo(...)`, isn't a spread, so it's skipped, and
[`Universal.WhiteSpace.FirstClassCallableSpacing`](#universalwhitespacefirstclasscallablespacing) checks it.

**Good:**

```php
function sum(int ...$numbers): int
{
    return array_sum([...$numbers]);
}
```

**Bad:**

```php
function sum(int ... $numbers): int
{
    return array_sum([... $numbers]);
}
```

**Codes:**

- `TooMuchSpace`: white space after a `...`.
- `CommentFound`: a comment after a `...`. Not fixed.
- `NoSpace` and `TooLittleSpace`: too little space, with `spacing` above 0.

**Settings:**

| Property         | Default | Description                      |
| ---------------- | ------- | -------------------------------- |
| `spacing`        | `0`     | The spaces after a `...`         |
| `ignoreNewlines` | `false` | Allow a line break after a `...` |

---

## Squiz.WhiteSpace.CastSpacing

- **From:** PHP_CodeSniffer, Squiz standard, by way of PSR-12
- **PER-CS:** [6.1 Unary Operators](https://www.php-fig.org/per/coding-style/#61-unary-operators): "Type casting operators MUST NOT have any space within the parentheses."
- **Fixable:** yes

Disallows a space inside a cast's parentheses. The space after a cast is [`Generic.Formatting.SpaceAfterCast`](Formatting.md#genericformattingspaceaftercast)'s.

**Good:**

```php
$count = (int) $input;
```

**Bad:**

```php
$count = ( int ) $input;
```

**Codes:**

- `ContainsWhiteSpace`: a space inside a cast's parentheses.

---

## Squiz.WhiteSpace.ControlStructureSpacing

- **From:** PHP_CodeSniffer, Squiz standard, by way of PSR-12
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures), whose examples put the body on the line after the opening brace, and the closing
  brace on the line after the body
- **Fixable:** yes

Disallows a blank line at the start or end of a control structure's body. It skips a body that starts or ends with a
function or a class, which [`Jumbo.WhiteSpace.BlockBlankLines`](#jumbowhitespaceblockblanklines) checks. PSR-12 only uses these two of its codes. The
space inside a control structure's parentheses is [`Jumbo.ControlStructures.ControlStructureSpacing`](ControlStructures.md#jumbocontrolstructurescontrolstructurespacing)'s.

**Good:**

```php
if ($ready) {
    start();
}
```

**Bad:**

```php
if ($ready) {

    start();

}
```

**Codes:**

- `SpacingAfterOpen`: a blank line after the `{`.
- `SpacingBeforeClose`: a blank line before the `}`.
- `SpacingAfterOpenBrace`, `SpaceBeforeCloseBrace`, `LineAfterClose`, and `NoLineAfterClose`: not used by PSR-12.

---

## Squiz.WhiteSpace.SuperfluousWhitespace

- **From:** PHP_CodeSniffer, Squiz standard, by way of PSR-12
- **PER-CS:** [2.3 Lines](https://www.php-fig.org/per/coding-style/#23-lines): "There MUST NOT be trailing whitespace at the end of lines."
- **Fixable:** yes

Disallows whitespace at the end of a line, blank lines included. PSR-12 turns off its other codes, as blank lines MAY be
added to improve readability. A blank line at the start or end of the file is left to [`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader) and
[`Jumbo.Files.EndFileNewline`](Files.md#jumbofilesendfilenewline).

No examples, as whitespace at the end of a line is invisible.

**Codes:**

- `EndLine`: whitespace at the end of a line.
- `StartFile`, `EndFile`, and `EmptyLines`: whitespace at the start or end of the file, or two or more blank lines in a
  row. Turned off by PSR-12.

---

## Universal.WhiteSpace.CommaSpacing

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements), [4.5](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters), [4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls), [5.2](https://www.php-fig.org/per/coding-style/#52-switch-case-match), [11](https://www.php-fig.org/per/coding-style/#11-arrays), and [12.3](https://www.php-fig.org/per/coding-style/#123-compound-attributes), whose examples all have no space before a comma and one after
- **Fixable:** yes

Requires no space before a comma and one after, in an attribute block, as in `#[Foo, Bar]`, and in any other list, such
as an array, a compound namespace, `match` conditions, or `clone()`. It also covers lists with no example, such as
`echo 1, 2;` and `global $a, $b;`.

A comma at the start of the line after its item is reported too. A heredoc's comma goes after its closing marker, as in
`EOT,`.

Its codes ending in `InFunctionCall` check a comma inside a call's parentheses. They replace
`Generic.Functions.FunctionCallArgumentSpacing`, which misses a comma on the line after a heredoc's closing marker, and
one in an array or a `match` inside the call, as in `foo([1,2])`. Those ending in `InFunctionDeclaration` and
`InClosureUse` check a comma inside a declaration's parentheses, including one in a parameter's default array. Its codes
for a `declare` statement aren't used, as [`Jumbo.Files.DeclareStatement`](Files.md#jumbofilesdeclarestatement) checks that.

**Good:**

```php
$point = [1, 2];
echo max($a, $b);
```

**Bad:**

```php
$point = [1 ,2];
echo max($a,$b);
$messages = [
    'greeting' => 'Hello, and welcome to the application. We hope you enjoy your stay here with us.'
    , 'farewell' => 'Goodbye, and thank you for using the application. Please come back again soon.',
];
```

**Codes:**

- `SpaceBefore`, `NoSpaceAfter`, and `TooMuchSpaceAfter`: the space around a comma in a list.
- The same three ending in `InFunctionCall`: in a call's arguments.
- The same three ending in `InFunctionDeclaration` and `InClosureUse`: in a parameter list or a closure's `use` list.
- The same three ending in `InAttributeBlock`: in an attribute block.
- `CommaAfterComment`: a comma after a comment, which the fix moves before it.
- The codes ending in `InDeclare`, and `TooMuchSpaceAfterCommaBeforeTrailingComment`: not used.

---

## Universal.WhiteSpace.FirstClassCallableSpacing

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [4.8 Function Callable References](https://www.php-fig.org/per/coding-style/#48-function-callable-references), whose examples write `foo(...)`
- **Fixable:** yes

Requires a first-class callable written as `foo(...)`, with no white space or line break inside the parentheses.

**Good:**

```php
$trim = trim(...);
```

**Bad:**

```php
$trim = trim( ... );
```

**Codes:**

- `SpacingBefore`: white space between the `(` and the `...`.
- `SpacingAfter`: white space between the `...` and the `)`.

**Settings:**

| Property  | Default | Description                       |
| --------- | ------- | --------------------------------- |
| `spacing` | `0`     | The spaces each side of the `...` |

---

## Generic.WhiteSpace.ArbitraryParenthesesSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows a space just inside grouping parentheses, as in `( $a + $b ) * 2`. A line break inside them is allowed, with
`ignoreNewlines` on, as the layout of a split expression is left to
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) and
[`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement).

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
- `FoundEmpty`: empty grouping parentheses. Not used in Jumbo, as PHP rejects them, and it reports
  `__halt_compiler();`.

**Settings:**

| Property         | Default                   | Description                            |
| ---------------- | ------------------------- | -------------------------------------- |
| `spacing`        | `0`                       | The spaces just inside the parentheses |
| `ignoreNewlines` | `false` (`true` in Jumbo) | Allow a line break just inside them    |

---

## Generic.WhiteSpace.HereNowdocIdentifierSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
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
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows a blank line straight after the opening brace of a function, method, or closure. PER only rules one out
before the closing brace, which [`PSR2.Methods.FunctionClosingBrace`](Functions.md#psr2methodsfunctionclosingbrace)
reports. Only the `SpacingAfter` code runs.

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

## Jumbo.WhiteSpace.ScopeKeywordSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.ScopeKeywordSpacing`, from PHP_CodeSniffer
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "All keywords MUST be on a single line, and MUST be separated by a single space"
- **Fixable:** yes, unless a comment is in the way

Requires one space after a modifier, such as `public`, `static`, `readonly`, `final`, or `abstract`, on a class, a
member, or a promoted constructor parameter. The Squiz sniff passes a comment after a modifier with the next keyword on
a later line, so this one reports it.

**Good:**

```php
final class Order
{
    private static int $count = 0;
}
```

**Bad:**

```php
final  class Order
{
    private  static int $count = 0;

    public // Shared.
    static int $total = 0;
}
```

**Codes:**

- `Incorrect`: not one space after a modifier.

---

## Jumbo.WhiteSpace.ArrowSpacing

- **From:** Jumbo, new
- **PER-CS:** [5.2 `switch`, `case`, `match`](https://www.php-fig.org/per/coding-style/#52-switch-case-match) and [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays), whose examples have one space each side of `=>`
- **Extra rule:** exactly one space, not at least one (`allowSeveralSpaces` set to `false`); a personal preference.
- **Fixable:** yes

Requires exactly one space before and after the `=>` in a `match` arm, an array element, and a `yield`, so arrows
aren't lined up. By default it requires at least one, so they can be. No inherited sniff checks a `match` arm, which
has its own token. It replaces `Squiz.Arrays.ArrayDeclaration`'s arrow spacing checks, which cover only a single-line
array.

Section 5.2 shows a `match` expression with one space each side of `=>`, and says to "note the placement of parentheses,
spaces, and braces". Section 11's example, which "shows correct array usage", has one space each side of an array's `=>`
too. Neither lines its arrows up, but each has too few arrows to rule that out, and [section 6](https://www.php-fig.org/per/coding-style/#6-operators) says "multiple spaces MAY
be used for readability purposes". See [`=>` in a `match` Arm, an Array or `yield`](JudgementCalls.md#-in-a-match-arm-an-array-or-yield).

- PER says nothing about a `yield`'s `=>`, so it's treated as an array's is, for consistency.
- A `foreach`'s, an arrow function's, and a property hook's `=>` have their own sniffs.
- A line break before or after the arrow is allowed, for wrapping a long arm, element, or value.

**Good:**

```php
$label = match ($size) {
    1 => 'one',
    default => 'many',
};
```

**Bad:**

```php
$label = match ($size) {
    1=>'one',
    default =>'many',
};

$label = match ($size) {
    1       => 'one',
    default => 'many',
};
```

**Codes:**

- `SpacingBefore`: no space, or with `allowSeveralSpaces` off, not one space, before a `=>`.
- `SpacingAfter`: the same after a `=>`.

**Settings:**

| Property             | Default                   | Description                                                |
| -------------------- | ------------------------- | ---------------------------------------------------------- |
| `allowSeveralSpaces` | `true` (`false` in Jumbo) | Allow more than one space each side, so arrows can line up |

---

## Jumbo.WhiteSpace.ConsistentIndent

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.ConsistentIndent`, from [PhpCollective](https://github.com/php-collective/code-sniffer)
- **PER-CS:** [2.4 Indenting](https://www.php-fig.org/per/coding-style/#24-indenting): "Code MUST use an indent of 4 spaces for each indent level". Section 5 says a structure's
  body is indented once.
- **Extra rule:** a comment or docblock indented further than its scope (`checkComments` set to `true`); a personal
  preference.
- **Fixable:** yes

Reports a line indented further than its scope, when the line before it ends a statement. [`Jumbo.WhiteSpace.ScopeIndent`](#jumbowhitespacescopeindent)
reports too little indent, and too much on a body's first line. This sniff reports a later line indented too far.

### What the Subclass Changes

The PhpCollective sniff skips continuation lines and arrays, which it can't judge safely. This subclass changes it:

- **Closures, anonymous classes, and `switch` bodies:** the original skips them, as it counts levels from column 0, so
  this sniff checks them itself, measuring from the line each one opens on.
- **Continuation lines:** every binary operator section 6.4 allows a statement to be split at may start one, and those
  lines are skipped. The original's list predates `|>`, so it reported section 6.4's own example. It also missed `%`,
  `**`, `instanceof`, bitwise, comparison, and assignment operators, `::`, and the `=>` of an arrow function or a
  `match` arm.
- **PHP in markup:** the lines under a PHP open tag that isn't at the start of its line, as in a template, are skipped.
  The original measures from column 1, so it reported PHP indented to match the markup around it. So in a block, either
  0 or 1 levels past the tags is allowed, as PER doesn't say, and its example in section 3 uses 1.
- **Counting spaces:** the original counts whole levels, rounding down, so a line indented 1 to 3 spaces too far passed.
  This sniff makes the original's check itself, copied from PhpCollective 0.6.10, counting spaces, and gives the real
  number in its message.
- **One more line** is checked, indented exactly: dead code in a `switch` after the statement that ends a case, level
  with that statement. A value wrapped after an array's `=>` is checked by [`Jumbo.Arrays.MultiLineArrayLayout`](Arrays.md#jumboarraysmultilinearraylayout).

A comment's indent isn't checked by default, as PER has no rule for it. With `checkComments` on, as in Jumbo, a comment
or docblock indented further than its scope after a complete statement is reported, at the top level too, as with a
docblock indented before a class. The fix moves every line of a docblock. A `/* */` comment over several lines isn't
fixed.

**Good:**

```php
function total(array $items): int
{
    $sum = array_sum($items);
    return $sum;
}
```

**Bad:**

```php
function total(array $items): int
{
    $sum = array_sum($items);
        return $sum;
}
```

**Codes:**

- `Incorrect`: a line indented further than its scope.
- `Comment`: a comment or docblock indented further than its scope, with `checkComments` on.

**Settings:**

| Property        | Default                   | Description                                                         |
| --------------- | ------------------------- | ------------------------------------------------------------------- |
| `checkComments` | `false` (`true` in Jumbo) | Report a comment indented further than its scope, after a statement |
| `indent`        | `4`                       | The number of spaces in one indent level                            |

---

## Jumbo.WhiteSpace.IncrementDecrementSpacing

- **From:** Jumbo, a subclass of `Generic.WhiteSpace.IncrementDecrementSpacing`, from PHP_CodeSniffer
- **PER-CS:** [6.1 Unary Operators](https://www.php-fig.org/per/coding-style/#61-unary-operators): "The increment/ decrement operators MUST NOT have any space between the operator and
  operand."
- **Fixable:** yes, unless a comment is in the way

Disallows a space between `++` or `--` and its operand.

The Generic sniff only knows an operand that starts with a variable or a name, or ends with one of those or a `]`. So it
missed a space after a property named by an expression, as in `$order->{$name} ++`, and one before `self::$count`,
`static::$count`, `parent::$count`, or an expression in parentheses. The subclass adds those.

**Good:**

```php
$count++;
$items[$key]--;
```

**Bad:**

```php
$count ++;
$items[$key] --;
```

**Codes:**

- `SpaceAfterIncrement`: a space between a `++` and its operand, on either side.
- `SpaceAfterDecrement`: a space between a `--` and its operand, on either side.

---

## Jumbo.WhiteSpace.LanguageConstructSpacing

- **From:** Jumbo, a subclass of `Generic.WhiteSpace.LanguageConstructSpacing`, from PHP_CodeSniffer
- **PER-CS:** every example writes one space after these, as in `new Foo();`, `return 'foo';`, and
  `namespace Vendor\Package;`
- **Fixable:** yes

Requires a single space after a language construct, with no line break: `new`, `echo`, `print`, `return`, `include`,
`include_once`, `require`, `require_once`, `yield`, `yield from`, `throw`, `namespace`, `use`, `goto`, and `global`.
Nobody means to write `new  Foo()`. The Generic sniff doesn't check `global`, so this subclass adds it. See
[Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example).

The Generic sniff gets two cases wrong, which this subclass skips:

- **`new` before an anonymous class's attributes:** [section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says "If an anonymous class has attributes, they MUST be
  placed starting on the next line after the `new` keyword", but the Generic sniff reports the line break.
- **A `yield` with no value** before `)`, `]`, or `,`: the Generic sniff's fix turns `(yield)` into `(yield )`.

It also skips any construct followed straight by a `(`, as in `echo('x')`, whose parentheses
[`Jumbo.PHP.RemoveUnnecessaryCode`](PHP.md#jumbophpremoveunnecessarycode) removes. The ones in `new($class)()` can't go, so this subclass reports that.

A comment after a construct isn't reported, as the parent leaves it alone. A closure's `use` is left to
[`Jumbo.Functions.MultiLineFunctionDeclaration`](Functions.md#jumbofunctionsmultilinefunctiondeclaration), which checks the space on each side of it.

**Good:**

```php
$order = new Order($items);

return $order->total();
```

**Bad:**

```php
$order = new  Order($items);

return
    $order->total();
```

**Codes:**

- `IncorrectSingle`: more than one space, a tab, or a line break after a construct.
- `Incorrect`: no space after a construct, as in `echo'x'` or `new($class)()`.
- `IncorrectYieldFrom` and `IncorrectYieldFromWithComment`: the same between `yield` and `from`. The second, with a
  comment between them, isn't fixed.

---

## Jumbo.WhiteSpace.ObjectOperatorSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.ObjectOperatorSpacing`, from PHP_CodeSniffer
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls), whose "lines [that] show correct calls" have `$foo->bar($arg1);` and
  `Foo::bar($arg2, $arg3);`
- **Fixable:** yes

Disallows white space around `->`, `?->`, and `::`, except a line break before `->` or `?->` that starts a line in a
split chain. A line break around `::` is reported.

Section 6 doesn't list these, and says "All operators not described here are left undefined". That means section 6 has
no rule for them, not that no other section may. Section 4.7's calls, and section 4.2's `A::smallTalk insteadof B;`,
which "MUST be used as follows taking note of indentation, spacing, and new lines", are templates, which makes each a
rule. Every other example agrees, such as `self::Spades` in section 9. See [Operators Not Listed](JudgementCalls.md#operators-not-listed).

The Squiz sniff's `ignoreNewlines` property allows a line break around all three, or none. A split chain needs one
before `->` and `?->`, but `::` takes none, so this subclass turns the property on by default, and off for `::`. A `->`
at the end of a line is reported by [`Jumbo.Formatting.MethodChaining`](Formatting.md#jumboformattingmethodchaining).

White space or a line break around a comment beside a `::` is reported without a fix, as joining the lines would move
the comment.

**Good:**

```php
$user = $repository->find($id);
$name = $user?->name;
$limit = self::LIMIT;

$repository
    ->query()
    ->run();
```

**Bad:**

```php
$user = $repository -> find($id);
$name = $user?-> name;
$limit = self :: LIMIT;

$limit = self
    ::LIMIT;
```

**Codes:**

- `Before`: white space before an operator.
- `After`: white space after an operator.

**Settings:**

| Property         | Default | Description                                             |
| ---------------- | ------- | ------------------------------------------------------- |
| `ignoreNewlines` | `true`  | Allow a line break before `->` or `?->`. Never for `::` |

---

## Jumbo.WhiteSpace.ScopeClosingBrace

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.ScopeClosingBrace`, from PHP_CodeSniffer
- **PER-CS:** [4. Classes, Properties, and Methods](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods), [4.4](https://www.php-fig.org/per/coding-style/#44-methods-and-functions), and [7. Closures](https://www.php-fig.org/per/coding-style/#7-closures), which allow an empty body as `{}` on one line
- **Fixable:** yes, unless markup comes before the brace's `<?php` on its line, as in `<hr><?php } ?>`, where a line
  break would be output

Requires a scope's closing brace on a line by itself, except in an empty body written as `{}` on one line, as in
`class Foo {}` or `function () {}`. The Squiz sniff rejects that, which PER requires for a closure and recommends for a
class or function. See [`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody).

It also skips:

- **A control structure's empty body** written as `{}`, which [`Jumbo.ControlStructures.ControlSignature`](ControlStructures.md#jumbocontrolstructurescontrolsignature) allows.
- **`case` and `default`,** which have no braces. The parent treats a case's terminating statement, such as `break`, as
  its closing brace. Where that statement goes is checked by [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration),
  [`Jumbo.Formatting.DisallowMultipleStatements`](Formatting.md#jumboformattingdisallowmultiplestatements), and [`Jumbo.Formatting.AfterClosingBrace`](Formatting.md#jumboformattingafterclosingbrace).
- **The closing brace of a class, interface, trait, enum, or anonymous class,** and of a trait's conflict block, as code
  before one of those is already reported, by [`Jumbo.Classes.ClassDeclaration`](Classes.md#jumboclassesclassdeclaration), `PSR12.Classes.AnonClassDeclaration`, or
  [`Jumbo.Classes.TraitUseLayout`](Classes.md#jumboclassestraituselayout).

**Good:**

```php
if ($ready) {
    start();
}

$noop = static function (): void {};
```

**Bad:**

```php
if ($ready) {
    start(); }
```

**Codes:**

- `ContentBefore`: code before a closing brace on its line.
- `Indent`: a closing brace not level with its opener's line. Excluded, as [`Jumbo.WhiteSpace.ScopeIndent`](#jumbowhitespacescopeindent)
  reports the same brace, and doesn't take a brace inside a PHP block in markup for an indented one.

---

## Jumbo.WhiteSpace.ScopeIndent

- **From:** Jumbo, a fork of `Generic.WhiteSpace.ScopeIndent`, from PHP_CodeSniffer 4.0.4. It isn't a subclass, as every
  change is inside `process()`, one long method with no smaller one to override.
- **PER-CS:** [2.4 Indenting](https://www.php-fig.org/per/coding-style/#24-indenting): "Code MUST use an indent of 4 spaces for each indent level, and MUST NOT use tabs for
  indenting."
- **Extra rule:** a comment or docblock on its own line is indented as a statement would be
  (`ignoreIndentationTokens` set to an empty list); a personal preference.
- **Fixable:** yes

Checks that code is indented correctly, including property hooks and an anonymous class with attributes. Every change is
marked with a `Jumbo:` comment in the source, so a diff against the original shows only these.

### What the Fork Changes

- **Property hooks:** PHP_CodeSniffer's tokenizer doesn't treat a hook's braces as a scope, so the original doesn't
  check the indent inside a hook.
- **An anonymous class with attributes:** [section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) indents it once from the line with `new`, and its body from `class`.
  The original expects `class` at the statement's indent. See [`Jumbo.Attributes.AttributeLayout`](Attributes.md#jumboattributesattributelayout).
- **A `match` arm:** a line starting an arm must be indented exactly once past the line the `match`'s `(` is on, as
  section 5.2 shows, even when a split subject puts the `{` on a continuation line. A later condition in an arm, split
  over lines, isn't checked, as PER says nothing about it. The original only reports an indent that's too small.
- **A body's first line:** it must be indented exactly once, past the line its `{` is on, or past the line a `)` before
  the `{` opens on. After a return type, that's the parameter or `use` list's `(`, as the type may be split over lines.
  This includes closures, `case` bodies, and property hooks.
- **PHP in markup:** the code in a PHP block may be level with its open tag, or indented once past it, and the indent of
  `?>` isn't checked, as PER has no rule on either. The original reports a `?>` that isn't level with its `<?php`.
- **An opening tag:** its indent isn't checked, and it isn't moved. White space before it is outside the PHP tags, so
  PHP outputs it, and between a `switch` and its first `case` it's a parse error. The code after the tag is measured
  from it.
- **The file's first opening tag:** its indent is rounded up to a whole level, as a later tag's is. So code after a tag
  indented by 1 to 3 spaces must be indented by at least 4, in the file's first PHP block too. The original only
  rounded for later tags, so the same code passed in the first block and was reported in the next. See
  [A Tag Indented by Part of a Level](JudgementCalls.md#a-tag-indented-by-part-of-a-level).
- **`phpcs:set`:** a `phpcs:set` comment for this sniff's own code sets its `exact` property, as one for the original's
  code does there.
- **A braced `case` body:** after one, the original never finished on `} default:`, as its jump over a scope on one line
  could move back. The fork's jump never does.
- **A fall-through into a braced `case` body:** the original wanted the braced `case`, its body, and its `}` indented
  once more, and its fix never finished. The fork places that label as it places any label after a fall-through.
- **A block comment's later lines:** a line inside a block comment, after its first, isn't checked. Only the comment's
  first line is placed like code.
- **A block in a `case`, with statements after it:** its `}` isn't checked. PHP_CodeSniffer reads the block as the
  case's whole body, so the original wanted the `}` level with `case`, and its fix left the statements after it indented
  wrongly. PER doesn't forbid the braces, but [`Jumbo.PHP.RemoveUnnecessaryCode`](PHP.md#jumbophpremoveunnecessarycode) reports them.

A comment's or docblock's indent is checked as a statement's is. PER has no rule for it.

**Good:**

```php
class User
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
class User
{
    public string $name {
    get {
        return $this->name;
    }
    }
}
```

**Codes:**

- `Incorrect`: a line indented less than it should be.
- `IncorrectExact`: a line not indented exactly as it should be, where that's required: a body's first line, a `match`
  arm, or any line with `exact` on.

**Settings:**

These are the original's properties. Only `ignoreIndentationTokens`'s default differs from the original's, which is
empty, and Jumbo sets it to an empty list.

| Property                  | Default                                                | Description                         |
| ------------------------- | ------------------------------------------------------ | ----------------------------------- |
| `indent`                  | `4`                                                    | The spaces for each level           |
| `exact`                   | `false`                                                | Require exactly the expected indent |
| `tabIndent`               | `false`                                                | Fix with tabs; PER requires spaces  |
| `ignoreIndentationTokens` | `T_COMMENT`, `T_DOC_COMMENT_OPEN_TAG` (empty in Jumbo) | Tokens whose indent isn't checked   |

> [!TIP]
> PER requires 4 spaces. For another indent, set `indent` on the whole standard, in your `phpcs.xml`. PHP_CodeSniffer
> passes it to every sniff in the standard that measures an indent:
>
> ```xml
> <rule ref="Jumbo">
>     <properties>
>         <property name="indent" value="2"/>
>     </properties>
> </rule>
> ```
>
> Setting it on one sniff leaves the others at 4, so they report each other's indents.

---

## Jumbo.WhiteSpace.SemicolonSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.SemicolonSpacing`, from PHP_CodeSniffer
- **PER-CS:** every example writes a semicolon with no space before it. See [Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example).
- **Fixable:** yes, unless a comment is before the semicolon

Disallows white space before a semicolon, including a line break. In a `for` header,
[`Squiz.ControlStructures.ForLoopDeclaration`](ControlStructures.md#squizcontrolstructuresforloopdeclaration) reports the same space, and both fixes agree.

The Squiz sniff's fix moves a comment, so `foo() /* Done. */;` becomes `foo(); /* Done. */`. The subclass reports that
one without a fix.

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

## Jumbo.WhiteSpace.BlockBlankLines

- **From:** Jumbo, new
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body MUST be on the next line after the opening brace" and "The closing
  brace MUST be on the next line after the body"
- **Extra rule:** the other blocks, so every block in braces starts and ends the same way. PER Coding Style 3.1 doesn't
  cover them.
- **Fixable:** yes

Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block `declare`, a
property's hook list, and a hook's body, and straight after an anonymous class's opening brace. One before an anonymous
class's closing brace is `PSR12.Classes.AnonClassDeclaration`'s.

It does the same in a control structure whose body starts with a function, a class, an interface, a trait, an enum, or a
docblock, or ends with one of the first five, as in `if (!function_exists('greet')) { ... }`.
[`Squiz.WhiteSpace.ControlStructureSpacing`](#squizwhitespacecontrolstructurespacing) skips those, and checks the rest. A blank line between two statements isn't
reported. The blank lines between two hooks are checked by [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks).

A comment that ends the opening brace's line, as in `get { // Why.`, is part of that line, so a blank line after it is
reported. One after a comment on a line of its own isn't.

PER only rules these blank lines out for a class and a control structure, and at the end of a function's body. It has
no rule for a block `declare` or a property hook, and section 8 gives an anonymous class the closure rules, which have
none for these lines. See [Blank Lines in a Block `declare`](JudgementCalls.md#blank-lines-in-a-block-declare) and
[Blank Lines Inside a Hook's Braces](JudgementCalls.md#blank-lines-inside-a-hooks-braces).

No inherited sniff covers the other blocks. `Squiz.WhiteSpace.ControlStructureSpacing` has a fixed list of control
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
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows a blank line between a doc comment and the declaration it's for: a class, interface, trait, enum, function,
method, property (promoted or not), constant, or enum case. The fix removes it. A local variable's inline `@var`
isn't checked.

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
- **Extra rule:** a personal preference. PER Coding Style 3.1 allows extra spaces for readability.
- **Fixable:** yes

Disallows a run of spaces in code, other than an indent, as a safety net for the sniffs that check each construct's
spacing. Comments after code may be lined up in a column, and the Slevomat sniff has no setting to allow the spaces that
do it, so this subclass adds `ignoreSpacesBeforeComment`.
[`Jumbo.Commenting.LineComment`](Commenting.md#jumbocommentinglinecomment) still requires at least one.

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

| Property                       | Default                   | Description                                                  |
| ------------------------------ | ------------------------- | ------------------------------------------------------------ |
| `ignoreSpacesBeforeComment`    | `false` (`true` in Jumbo) | Allow spaces between code and a comment after it on the line |
| `ignoreSpacesInComment`        | `false` (`true` in Jumbo) | Allow spaces in a comment                                    |
| `ignoreSpacesInAnnotation`     | `false` (`true` in Jumbo) | Allow spaces in a docblock's tags                            |
| `ignoreSpacesBeforeAssignment` | `false`                   | Allow spaces before `=`, to line assignments up              |
| `ignoreSpacesInParameters`     | `false`                   | Allow spaces in a function's parameters                      |
| `ignoreSpacesInMatch`          | `false`                   | Allow spaces in a `match` arm                                |

---

## Jumbo.WhiteSpace.EmptyLines

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.EmptyLines`, from
  [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Disallows more than one blank line in a row, anywhere in PHP code.
[Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows blank lines wherever they aren't forbidden, so
PER allows any number. A blank line inside a heredoc, a nowdoc, or a block comment is part of that string or
comment, so it's left alone, as is HTML outside the PHP tags.

The PhpCollective sniff missed two blank lines after a `//` or `#` comment, as PHP_CodeSniffer keeps that line's break
in the comment. The subclass reports those too.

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
