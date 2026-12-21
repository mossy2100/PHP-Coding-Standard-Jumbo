# White Space

The sniffs for indentation, trailing whitespace, blank lines, and the space around commas, casts, parentheses, `->`,
`::`, `=>`, keywords, and the spread operator. The space around binary and unary operators is on the [Operators](Operators.md) page, and
the space in a function's declaration or call on the [Functions and Methods](Functions.md) page.

PER Coding Style allows extra spaces and blank lines in many places, for readability. Jumbo's extra rules take most of
that freedom away, so code reads the same whoever wrote it.

Back to [Jumbo](Index.md).

---

## Generic.WhiteSpace.ArbitraryParenthesesSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** one layout, so code reads the same whoever wrote it. PER Coding Style 3.1 allows more.
- **Fixable:** yes

Disallows a space just inside grouping parentheses, as in `( $a + $b ) * 2`. A line break inside them is allowed, with
`ignoreNewlines` on, as the layout of a split expression is left to [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) and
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
- `FoundEmpty`: empty grouping parentheses. Not used in Jumbo, as PHP rejects them, and it reports `__halt_compiler();`.

**Settings:**

| Property         | Default                   | Description                            |
| ---------------- | ------------------------- | -------------------------------------- |
| `spacing`        | `0`                       | The spaces just inside the parentheses |
| `ignoreNewlines` | `false` (`true` in Jumbo) | Allow a line break just inside them    |

---

## Generic.WhiteSpace.HereNowdocIdentifierSpacing

- **From:** PHP_CodeSniffer, Generic standard
- **Extra rule:** one layout, so code reads the same whoever wrote it. PER Coding Style 3.1 allows more.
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

## Generic.WhiteSpace.SpreadOperatorSpacingAfter

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "There MUST NOT be a space between the variadic three dot operator and
  the argument name"
- **Fixable:** yes, unless a comment follows the `...`

Disallows white space, including a line break, after a spread `...`, wherever it's used: a variadic parameter, as in
`int ...$rest`, a call's arguments, as in `foo(...$args)`, and an array, as in `[...$a]`. Section 4.5 states the rule
for a parameter, and it's read as the rule for every spread. See [The Spread Operator Outside a Parameter List](JudgementCalls.md#the-spread-operator-outside-a-parameter-list).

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
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body MUST be on the next line after the opening brace" and "The closing brace
  MUST be on the next line after the body"
- **Fixable:** yes

Disallows a blank line at the start or end of a control structure's body. It skips a body that starts or ends with a
function or a class, which [`Jumbo.WhiteSpace.BlockBlankLines`](#jumbowhitespaceblockblanklines) checks. PSR-12 only uses these two of its codes. The space
inside a control structure's parentheses is [`Jumbo.ControlStructures.ControlStructureSpacing`](ControlStructures.md#jumbocontrolstructurescontrolstructurespacing)'s.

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

## Squiz.WhiteSpace.FunctionOpeningBraceSpace

- **From:** PHP_CodeSniffer, Squiz standard
- **Extra rule:** one layout, so code reads the same whoever wrote it. PER Coding Style 3.1 allows more.
- **Fixable:** yes

Disallows a blank line straight after the opening brace of a function, method, or closure. PER only rules one out before
the closing brace, which [`PSR2.Methods.FunctionClosingBrace`](Functions.md#psr2methodsfunctionclosingbrace) reports. Only the `SpacingAfter` code runs.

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
- **PER-CS:** [4.8 Function Callable References](https://www.php-fig.org/per/coding-style/#48-function-callable-references): "the `...` MUST NOT include any whitespace before or after. That is, the
  correct format is `foo(...)`."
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

## Jumbo.WhiteSpace.ArrowSpacing

- **From:** Jumbo, new
- **PER-CS:** [5.2 `switch`, `case`, `match`](https://www.php-fig.org/per/coding-style/#52-switch-case-match) and [11. Arrays](https://www.php-fig.org/per/coding-style/#11-arrays), whose examples have one space each side of `=>`
- **Extra rule:** exactly one space, not at least one (`allowSeveralSpaces` off), so arrows aren't lined up, and
  changing one key doesn't change the lines around it.
- **Fixable:** yes

Requires exactly one space before and after the `=>` in a `match` arm, an array element, and a `yield`, so arrows aren't
lined up. By default it requires at least one, so they can be. It replaces `Squiz.Arrays.ArrayDeclaration`'s arrow
spacing checks, which cover only a single-line array.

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
| `allowSeveralSpaces` | `false` | Allow more than one space each side, so arrows can line up |

---

## Jumbo.WhiteSpace.BlockBlankLines

- **From:** Jumbo, new
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body MUST be on the next line after the opening brace" and "The closing brace
  MUST be on the next line after the body"
- **Extra rule:** the other blocks, so every block in braces starts and ends the same way. PER Coding Style 3.1 doesn't
  cover them.
- **Fixable:** yes

Disallows a blank line straight after the opening brace, or straight before the closing brace, of a block `declare`, a
property's hook list, and a hook's body, and straight after an anonymous class's opening brace. One before an anonymous
class's closing brace is checked by [`PSR12.Classes.AnonClassDeclaration`](Classes.md#psr12classesanonclassdeclaration).

It does the same in a control structure whose body starts with a function, a class, an interface, a trait, an enum, or a
docblock, or ends with one of the first five, as in `if (!function_exists('greet')) { ... }`.
[`Squiz.WhiteSpace.ControlStructureSpacing`](#squizwhitespacecontrolstructurespacing) skips those, and checks the rest. A blank line between two statements isn't
reported. The blank lines between two hooks are checked by [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks).

A comment that ends the opening brace's line, as in `get { // Why.`, is part of that line, so a blank line after it is
reported. One after a comment on a line of its own isn't.

PER only rules these blank lines out for a class and a control structure, and at the end of a function's body. It has no
rule for a block `declare` or a property hook, and section 8 gives an anonymous class the closure rules, which have none
for these lines. See [Blank Lines in a Block `declare`](JudgementCalls.md#blank-lines-in-a-block-declare) and [Blank Lines Inside a Hook's Braces](JudgementCalls.md#blank-lines-inside-a-hooks-braces).

The start of a function's body is [`Squiz.WhiteSpace.FunctionOpeningBraceSpace`](#squizwhitespacefunctionopeningbracespace)'s.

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

## Jumbo.WhiteSpace.ConsistentIndent

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.ConsistentIndent`, from [PhpCollective](https://github.com/php-collective/code-sniffer)
- **PER-CS:** [2.4 Indenting](https://www.php-fig.org/per/coding-style/#24-indenting): "Code MUST use an indent of 4 spaces for each indent level". Section 5 says a structure's
  body is indented once.
- **Extra rule:** a comment or docblock indented further than its scope (`checkComments` set to `true`), so a comment
  lines up with the code it's about.
- **Fixable:** yes

Reports a line indented further than its scope, when the line before it ends a statement. [`Jumbo.WhiteSpace.ScopeIndent`](#jumbowhitespacescopeindent)
reports too little indent, and too much on a body's first line. This sniff reports a later line indented too far.
ScopeIndent also checks some lines exactly, so this sniff leaves those to it: a line starting with a keyword that has a
body, such as `if` or `function`, with its closing brace, or with a declaration's modifier, as in `public const`.

It skips a line it can't judge safely:

- **A continuation line,** and an array's. Any binary operator section 6.4 allows a statement to be split at may start
  one, and so may `::`, and the `=>` of an arrow function or a `match` arm.
- **A line under a PHP open tag that isn't at the start of its line,** as in a template. In a block, either 0 or 1
  levels past the tags is allowed, as PER doesn't say, and its example in section 3 uses 1.
- **A statement directly in a block of PHP in markup,** which [`Jumbo.PHP.EmbeddedPhp`](PHP.md#jumbophpembeddedphp) checks.

Unlike the PhpCollective sniff, it checks closures, anonymous classes, and `switch` bodies, measured from the line each
one opens on, and reports a line indented only 1 to 3 spaces too far. Dead code in a `switch`, after the statement that
ends a case, must be level with that statement.

A comment's indent isn't checked by default, as PER has no rule for it. With `checkComments` on, as in Jumbo, a comment
or docblock indented further than its scope after a complete statement is reported, at the top level too, as with a
docblock indented before a class. The fix moves every line of a docblock. A `/* */` comment over several lines isn't
fixed.

**Good:**

```php
function total(int $price, int $tax): int
{
    $sum = $price + $tax;

    return $sum;
}
```

**Bad:**

```php
function total(int $price, int $tax): int
{
    $sum = $price + $tax;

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

## Jumbo.WhiteSpace.DocBlockSpacing

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.DocBlockSpacing`, from [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** one layout, so code reads the same whoever wrote it. PER Coding Style 3.1 allows more.
- **Fixable:** yes

Disallows a blank line between a doc comment and the declaration it's for: a class, interface, trait, enum, function,
method, property (promoted or not), constant, or enum case. The fix removes it. A local variable's inline `@var` isn't
checked.

The PhpCollective sniff only checks a class, interface, trait, or function. A blank line between a doc comment and an
attribute is [`Jumbo.Attributes.AttributeLayout`](Attributes.md#jumboattributesattributelayout)'s.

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

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Whitespaces.DuplicateSpaces`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** nothing is lined up, so changing one line doesn't change the lines around it. PER Coding Style 3.1
  allows extra spaces, for readability.
- **Fixable:** yes

Disallows a run of spaces in code, other than an indent, as a safety net for the sniffs that check each construct's
spacing. Comments after code may be lined up in a column, and so may the text in a docblock.
[`Jumbo.Commenting.SingleLineComment`](Commenting.md#jumbocommentingsinglelinecomment) still requires at least one before a comment.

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

| Property                       | Default | Description                                                                          |
| ------------------------------ | ------- | ------------------------------------------------------------------------------------ |
| `ignoreSpacesBeforeComment`    | `true`  | Allow spaces between code and a comment after it on the line                         |
| `ignoreSpacesInComment`        | `true`  | Allow spaces in a docblock                                                           |
| `ignoreSpacesInAnnotation`     | `false` | Allow spaces in a docblock's tags. No effect with `ignoreSpacesInComment` on.        |
| `ignoreSpacesBeforeAssignment` | `false` | Allow spaces before `=`, to line assignments up                                      |
| `ignoreSpacesInParameters`     | `false` | Allow spaces in a function's parameters                                              |
| `ignoreSpacesInMatch`          | `false` | Allow spaces in a `match` arm                                                        |

The spaces inside a `//` or `/* */` comment are never checked.

---

## Jumbo.WhiteSpace.EmptyLines

- **From:** Jumbo, a subclass of `PhpCollective.WhiteSpace.EmptyLines`, from [PhpCollective](https://github.com/php-collective/code-sniffer)
- **Extra rule:** one layout, so code reads the same whoever wrote it. PER Coding Style 3.1 allows more.
- **Fixable:** yes

Disallows more than one blank line in a row, anywhere in PHP code. [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows blank lines wherever they aren't
forbidden, so PER allows any number. A blank line inside a heredoc, a nowdoc, or a block comment is part of that string
or comment, so it's left alone, as is HTML outside the PHP tags.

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

## Jumbo.WhiteSpace.IncrementDecrementSpacing

- **From:** Jumbo, a subclass of `Generic.WhiteSpace.IncrementDecrementSpacing`, from PHP_CodeSniffer
- **PER-CS:** [6.1 Unary Operators](https://www.php-fig.org/per/coding-style/#61-unary-operators): "The increment/decrement operators MUST NOT have any space between the operator and
  operand."
- **Fixable:** yes, unless a comment is in the way

Disallows a space between `++` or `--` and its operand.

That includes an operand the Generic sniff misses: a property named by an expression, as in `$order->{$name} ++`, a
static property, as in `++ self::$count`, or an expression in parentheses.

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
`include_once`, `require`, `require_once`, `yield`, `yield from`, `throw`, `namespace`, `use`, `goto`, and `global`. See
[Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example).

These aren't reported:

- **`new` before an anonymous class's attributes,** as [section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says "If an anonymous class has attributes, they MUST
  be placed starting on the next line after the `new` keyword".
- **A `yield` with no value** before `)`, `]`, or `,`, as in `(yield)`.
- **Any construct followed straight by a `(`,** as in `echo('x')`, whose parentheses [`Jumbo.PHP.RemoveUnnecessaryCode`](PHP.md#jumbophpremoveunnecessarycode)
  removes. The ones in `new($class)()` can't go, so that is reported.

A comment after a construct isn't reported. A closure's `use` is left to [`Jumbo.Functions.FunctionDeclaration`](Functions.md#jumbofunctionsfunctiondeclaration), which
checks the space on each side of it.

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

A `->` at the end of a line is reported by [`Jumbo.Formatting.MethodChaining`](Formatting.md#jumboformattingmethodchaining).

White space or a line break around a comment beside a `::` is reported without a fix, as joining the lines would move
the comment.

**Good:**

```php
$user = $repository->find($id);
$name = $user?->name;
$limit = self::LIMIT;

$report = $repository
    ->query()
    ->where('status', 'active')
    ->where('region', $customer->region)
    ->orderBy('created_at')
    ->limit(50)
    ->get();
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
- **PER-CS:** [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "the closing brace MUST go on the next line following the body", and
  [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The closing brace MUST be on the next line after the body"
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
  before one of those is already reported, by [`Jumbo.Classes.ClassDeclaration`](Classes.md#jumboclassesclassdeclaration), [`PSR12.Classes.AnonClassDeclaration`](Classes.md#psr12classesanonclassdeclaration), or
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
- `Indent`: a closing brace not level with its opener's line. Excluded, as [`Jumbo.WhiteSpace.ScopeIndent`](#jumbowhitespacescopeindent) reports the
  same brace, and doesn't take a brace inside a PHP block in markup for an indented one.

---

## Jumbo.WhiteSpace.ScopeIndent

- **From:** Jumbo, a fork of `Generic.WhiteSpace.ScopeIndent`, from PHP_CodeSniffer 4.0.4
- **PER-CS:** [2.4 Indenting](https://www.php-fig.org/per/coding-style/#24-indenting): "Code MUST use an indent of 4 spaces for each indent level, and MUST NOT use tabs for
  indenting."
- **Extra rule:** a comment or docblock on its own line is indented as a statement would be (`ignoreIndentationTokens`
  empty), so it lines up with the code it's about.
- **Fixable:** yes

Checks that code is indented correctly, including property hooks and an anonymous class with attributes.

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
  indented by 1 to 3 spaces must be indented by at least 4, in the file's first PHP block too. See
  [A Tag Indented by Part of a Level](JudgementCalls.md#a-tag-indented-by-part-of-a-level).
- **`phpcs:set`:** a `phpcs:set` comment for this sniff's own code sets its `exact` property, as one for the original's
  code does there.
- **A fall-through into a braced `case` body:** the braced `case` is placed as any label after a fall-through is.
- **A comment in an array:** a comment on its own line between an array's elements must be indented exactly once past
  the line the array opens on, as [`Generic.Arrays.ArrayIndent`](Arrays.md#genericarraysarrayindent) requires for the elements. That sniff doesn't check
  comments, and the original only reports one indented less than the scope.
- **A block comment's later lines:** a line inside a block comment, after its first, isn't checked. Only the comment's
  first line is placed like code.
- **A block in a `case`, with statements after it:** its `}` isn't checked. PER doesn't forbid the braces, but
  [`Jumbo.PHP.RemoveUnnecessaryCode`](PHP.md#jumbophpremoveunnecessarycode) reports them.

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
- `IncorrectExact`: a line not indented exactly as it should be, where that's required: a line starting with a scope
  keyword, such as `if`, `function`, or `class`, or with `else`, a closing brace, a declaration starting with a
  modifier, a body's first line, a `match` arm, an anonymous class with attributes, a comment between an array's
  elements, or any line with `exact` on.

**Settings:**

These are the original's properties, with its defaults.

| Property                  | Default | Description                         |
| ------------------------- | ------- | ----------------------------------- |
| `indent`                  | `4`     | The spaces for each level           |
| `exact`                   | `false` | Require exactly the expected indent |
| `tabIndent`               | `false` | Fix with tabs; PER requires spaces  |
| `ignoreIndentationTokens` | empty   | Tokens whose indent isn't checked   |

> [!TIP]
> To change the indent, set it on the whole standard, not on this sniff alone. See [Changing the Indent](../README.md#changing-the-indent).

---

## Jumbo.WhiteSpace.ScopeKeywordSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.ScopeKeywordSpacing`, from PHP_CodeSniffer
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "All keywords MUST be on a single line, and MUST be separated by a single space"
- **Fixable:** yes, unless a comment is in the way

Requires one space after a modifier, such as `public`, `static`, `readonly`, `final`, or `abstract`, on a class, a
member, or a promoted constructor parameter. A set-visibility, as in `private(set)`, is a modifier too. The Squiz sniff
passes a comment after a modifier with the next keyword on a later line, so this one reports it.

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

## Jumbo.WhiteSpace.SemicolonSpacing

- **From:** Jumbo, a subclass of `Squiz.WhiteSpace.SemicolonSpacing`, from PHP_CodeSniffer
- **PER-CS:** every example writes a semicolon with no space before it. See [Spacing Shown by Example](JudgementCalls.md#spacing-shown-by-example).
- **Fixable:** yes, unless a comment is before the semicolon

Disallows white space before a semicolon, including a line break. In a `for` header,
[`Squiz.ControlStructures.ForLoopDeclaration`](ControlStructures.md#squizcontrolstructuresforloopdeclaration) reports the same space, and both fixes agree.

A semicolon after a comment, as in `foo() /* Done. */;`, is reported without a fix.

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
