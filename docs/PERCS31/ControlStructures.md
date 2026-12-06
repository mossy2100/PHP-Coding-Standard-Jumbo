# PERCS31: Control Structures

The sniffs that check control structures, `if`, `switch`, `match`, the loops, and `try`, for [Section 5](https://www.php-fig.org/per/coding-style/#5-control-structures) of PER Coding
Style 3.1. [Jumbo](../Jumbo/ControlStructures.md) adds more.

Back to [PERCS31](Index.md).

---

## PSR2.ControlStructures.ElseIfDeclaration

- **From:** PHP_CodeSniffer, PSR-2 standard
- **PER-CS:** [5.1 `if`, `elseif`, `else`](https://www.php-fig.org/per/coding-style/#51-if-elseif-else): "The keyword `elseif` SHOULD be used instead of `else if` so that all control
  keywords look like single words"
- **Fixable:** yes

A warning for `else if`, which should be `elseif`. It's a warning as the spec says SHOULD.

**Good:**

```php
if ($a) {
    run();
} elseif ($b) {
    stop();
}
```

**Bad:**

```php
if ($a) {
    run();
} else if ($b) {
    stop();
}
```

**Codes:**

- `NotAllowed`: a warning for `else if`.

---

## Generic.ControlStructures.InlineControlStructure

- **From:** PHP_CodeSniffer, Generic standard
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body of each structure MUST be enclosed by braces"
- **Fixable:** yes

Requires braces around a control structure's body. A structure with no body at all, as in `while (next($items));`, is
left to [`Jumbo.ControlStructures.ControlStructureEmptyStatement`](#jumbocontrolstructurescontrolstructureemptystatement).

**Good:**

```php
if ($a) {
    run();
}
```

**Bad:**

```php
if ($a) run();

while ($a) echo 1;
```

**Codes:**

- `NotAllowed`: a body with no braces.

**Settings:**

| Property | Default | Description                                                  |
| -------- | ------- | ------------------------------------------------------------ |
| `error`  | `true`  | Report an error; `false` reports a warning, as `Discouraged` |

---

## Squiz.ControlStructures.ControlSignature

- **From:** PHP_CodeSniffer, Squiz standard
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "There MUST be one space after the control structure keyword", and "one space
  between the closing parenthesis and the opening brace"
- **Fixable:** yes

Checks the spacing around a control structure's keyword and braces: one space after the keyword, after the `)`, and
after a `}` that a keyword follows, as in `} else {`. A `do`-`while`'s `;` has no space before it.

Its check that the body starts on the line after the `{` is replaced by [`Jumbo.ControlStructures.BodyOnNextLine`](#jumbocontrolstructuresbodyonnextline), which
allows an empty body as `{}`, so PERCS31 excludes `NewlineAfterOpenBrace`.

**Good:**

```php
if ($a) {
    run();
} else {
    stop();
}

do {
    run();
} while ($a);
```

**Bad:**

```php
if  ($a){
    run();
}else {
    stop();
}

do {
    run();
} while ($a) ;
```

**Codes:**

- `SpaceAfterKeyword`: not one space after the keyword.
- `SpaceAfterCloseParenthesis`: not one space between the `)` and the `{`.
- `SpaceAfterCloseBrace`: not one space between a `}` and the keyword after it.
- `SpaceBeforeSemicolon`: a space before a `do`-`while`'s `;`.

---

## Squiz.ControlStructures.ForLoopDeclaration

- **From:** PHP_CodeSniffer, Squiz standard
- **PER-CS:** [5.4 `for`](https://www.php-fig.org/per/coding-style/#54-for): `for ($i = 0; $i < 10; $i++)`, "Note the placement of parentheses, spaces, and braces"
- **Fixable:** yes

Requires no space before each `;` in a `for` loop's header, and one space after it. A line break after a `;` is allowed,
as section 5.4 lets the header be split. The space inside the parentheses is left to
[`Jumbo.ControlStructures.ControlStructureSpacing`](#jumbocontrolstructurescontrolstructurespacing), so PSR-12 turns this sniff's own codes for it off.

**Good:**

```php
for ($i = 0; $i < 10; $i++) {
    run();
}
```

**Bad:**

```php
for ($i = 0 ;$i < 10;  $i++) {
    run();
}
```

**Codes:**

- `SpacingBeforeFirst` and `SpacingBeforeSecond`: a space before a `;`.
- `NoSpaceAfterFirst` and `NoSpaceAfterSecond`: no space after a `;`.
- `SpacingAfterFirst` and `SpacingAfterSecond`: more than one space after a `;`.

**Settings:**

| Property         | Default | PERCS31 | Description                       |
| ---------------- | ------- | ------- | --------------------------------- |
| `ignoreNewlines` | `false` | `true`  | Allow a line break after each `;` |

---

## Universal.ControlStructures.DisallowAlternativeSyntax

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body of each structure MUST be enclosed by braces"
- **Fixable:** yes

Disallows the alternative syntax, as in `if ($a): ... endif;`, as a structure's body must be in braces. See
[The Alternative Syntax](JudgementCalls.md#the-alternative-syntax).

**Good:**

```php
if ($a) {
    run();
}
```

**Bad:**

```php
if ($a):
    run();
endif;
```

**Codes:**

- `FoundIf`, `FoundFor`, `FoundForeach`, `FoundWhile`, `FoundSwitch`, and `FoundDeclare`: a structure in the alternative
  syntax. Each has a `WithInlineHTML` version, as in `FoundIfWithInlineHTML`, for one with HTML in its body.

**Settings:**

| Property              | Default | Description                                         |
| --------------------- | ------- | --------------------------------------------------- |
| `allowWithInlineHTML` | `false` | Allow the alternative syntax around a block of HTML |

> [!TIP]
> In a template, where PHP and HTML mix, turn `allowWithInlineHTML` on. The alternative syntax is easier to follow
> there.

---

## Jumbo.ControlStructures.BodyOnNextLine

- **From:** Jumbo, a fork of one check of `Squiz.ControlStructures.ControlSignature`, `NewlineAfterOpenBrace`, from
  PHP_CodeSniffer 4.0.4
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body MUST be on the next line after the opening brace"
- **Fixable:** yes

Requires a control structure's body to start on the line after its `{`, allowing an empty body as `{}`. A comment after
the `{` on its line is allowed.

Section 5 has no rule for an empty body, which has nothing to put on the next line. So an empty body isn't checked, here
or by any other PERCS31 sniff, and `{}`, `{ }`, and braces on separate lines all pass. [Jumbo](../Jumbo/Index.md) requires `{}`, with the
`strict` setting of [`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody).

The Squiz check reports `{}`. It's in the middle of that sniff's `process()`, with no setting to change it, so a
subclass can't skip it. So PERCS31 excludes the Squiz code, and this sniff makes the same check, copied from
PHP_CodeSniffer 4.0.4, with its message and code, but skips an empty body.

**Good:**

```php
try {
    run();
} catch (Exception $e) {}

while (next($items)) {
    count();
}
```

**Bad:**

```php
while (next($items)) { count();
}
```

**Codes:**

- `NewlineAfterOpenBrace`: code after the `{` on its line.

---

## Jumbo.ControlStructures.CatchVariableSpacing

- **From:** Jumbo, new
- **PER-CS:** [5.6 `try`, `catch`, `finally`](https://www.php-fig.org/per/coding-style/#56-try-catch-finally): `catch (FirstThrowableType $e)`, "Note the placement of parentheses,
  spaces, and braces"
- **Fixable:** yes, unless a comment is in the way

Requires one space between a `catch`'s type and its variable. A line break before the variable is reported too, and
fixed to one space. A multi-catch's types may be split over lines, but before each `|`, so the variable stays on the
last type's line.

A catch's parentheses are laid out like a parameter list with one parameter. But the inherited sniffs that check the
space between a parameter's type and its name, `Squiz.Functions.FunctionDeclarationArgumentSpacing` and
`SlevomatCodingStandard.TypeHints.ParameterTypeHintSpacing`, read the parameters with a function's own parser, which
doesn't accept a `catch`.

**Good:**

```php
try {
    $order->submit();
} catch (PaymentException $exception) {
    $order->cancel();
}
```

**Bad:**

```php
try {
    $order->submit();
} catch (PaymentException  $exception) {
    $order->cancel();
}
```

**Codes:**

- `SpaceBeforeVariable`: not one space between the type and the variable.

---

## Jumbo.ControlStructures.ControlStructureEmptyStatement

- **From:** Jumbo, a subclass of `PhpCollective.ControlStructures.ControlStructureEmptyStatement`, from
  [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer)
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body of each structure MUST be enclosed by braces"
- **Fixable:** yes, apart from an `else` with a comment before its `;`

Requires braces on a control structure with no body, so `while (next($items));` is reported. Section 5 makes no
exception for a structure with no body. `Generic.ControlStructures.InlineControlStructure`, which reports a body without
braces, skips one with no body at all.

The fix gives a structure with parentheses its braces on two lines, and turns `else;` into `else {}`. Both pass, as an
empty body isn't checked. [Jumbo](../Jumbo/Index.md) then asks for `{}` on one line.

The parent checks `if`, `elseif`, `for`, `foreach`, and `while`. The subclass changes two things:

- **It adds `else`.** The parent looks for the `;` after a structure's `)`, so it can't see `else;`, which has none.
- **It skips a `do` loop's `while`, when the loop has no braces,** as in `do $i++; while ($i < 10);`. The parent only
  knows that `while` by the `}` before it, so it reported it, and its fix replaced the `;` with `{}`, which PHP rejects.
  `Generic.ControlStructures.InlineControlStructure` reports the loop instead, and its fix gives it braces.

**Good:**

```php
while (next($items)) {}
```

**Bad:**

```php
while (next($items));
```

**Codes:**

- `EmptyStatement`: a structure with no body, and no braces.

---

## Jumbo.ControlStructures.ControlStructureSpacing

- **From:** Jumbo, a subclass of `PSR12.ControlStructures.ControlStructureSpacing`, from PHP_CodeSniffer
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "There MUST NOT be a space after the opening parenthesis", and "before the closing
  parenthesis", and [5.1](https://www.php-fig.org/per/coding-style/#51-if-elseif-else) to [5.4](https://www.php-fig.org/per/coding-style/#54-for): expressions split over lines start on the line after the `(`, and "The closing
  parenthesis and opening brace MUST be placed together on their own line"
- **Fixable:** yes

Checks the layout of a control structure's parentheses: no space just inside them, and for a header split over lines,
the first expression on the line after the `(`, each line indented, and `)` with `{` on a line of their own.

**A `foreach` or `match`.** Section 5.5 has no rule for an expression split inside a `foreach`'s parentheses, unlike
`if`, `switch`, `while`, `do`-`while`, and `for`. Section 5.2 gives the rule to `switch`, and not to `match`. The parent
applies one to both anyway, so it rejects an array in the header, or a call with one argument split over lines, as in
`match ($this->lookup([`. Moving the array down then breaks section 11, which forbids `[` on a line of its own. So for a
split `foreach` or `match`, this sniff only checks the space just inside the parentheses.

**A condition split only inside a call.** For every other control structure, a condition that spans lines is split, even
when only a call or array in it does, as in `if (foo(`. Section 4.7's exemption for a single argument split over lines
is only for a call's argument list. See [A Condition Split Only Inside a Call](JudgementCalls.md#a-condition-split-only-inside-a-call).

**The `)` of a split header.** Sections 5.1 to 5.4 put it and the `{` "together on their own line", so a `)` on the last
expression's line is reported, as `CloseParenthesisNotOnOwnLine`. A blank line before the `)` isn't forbidden, so it has
its own code, `BlankLineBeforeCloseParenthesis`, which PERCS31 excludes and [Jumbo](../Jumbo/Index.md#percs31) turns on. Both replace the parent's
`CloseParenthesisLine`, which reports either, and which PERCS31 excludes.

**Good:**

```php
foreach ([
    'first',
    'second',
] as $value) {
    echo $value;
}

if (
    in_array($code, [
        'gold',
        'silver',
    ], true)
) {
    $order->upgrade();
}
```

**Bad:**

```php
foreach ( $items as $value ) {
    echo $value;
}

if (in_array($code, [
    'gold',
    'silver',
], true)) {
    $order->upgrade();
}
```

**Codes:**

- `SpacingAfterOpenBrace`: a space after the `(`.
- `SpaceBeforeCloseBrace`: a space before the `)`.
- `FirstExpressionLine`: the first expression of a split header on the `(` line.
- `LineIndent`: a line of a split header not indented at least once.
- `CloseParenthesisNotOnOwnLine`: the `)` of a split header on the last expression's line.
- `BlankLineBeforeCloseParenthesis`: a blank line before the `)` of a split header. Excluded in PERCS31.
- `AsNotOnOwnLine`, `AsIndent`, and `VariablesNotOnAsLine`: a split `foreach`'s `as` not starting a line, level with the
  expression, with the loop's variables after it. These only show with `splitForeachAndMatch` on.

**Settings:**

| Property               | Default | Description                                                            |
| ---------------------- | ------- | ---------------------------------------------------------------------- |
| `splitForeachAndMatch` | `false` | Give a split `foreach` or `match` the same layout as the other headers |
| `indent`               | `4`     | The number of spaces in one indent level                               |

> [!TIP]
> To have one layout for every split header, as Jumbo does, turn `splitForeachAndMatch` on. A split `foreach` then looks
> like this, with `as` starting a line:
>
> ```php
> foreach (
>     array_filter($items, function ($item) {
>         return $item->ok;
>     })
>     as $key => $item
> ) {
>     // ...
> }
> ```
>
> [`Jumbo.Arrays.MultiLineArrayLayout`](Arrays.md#jumboarraysmultilinearraylayout) has a setting of the same name, which lets an array that starts such a header
> start a line. Turn both on together.

---

## Jumbo.ControlStructures.ForEachSpacing

- **From:** Jumbo, new. It replaces `Squiz.ControlStructures.ForEachLoopDeclaration`.
- **PER-CS:** [5.5 `foreach`](https://www.php-fig.org/per/coding-style/#55-foreach): `foreach ($iterable as $key => $value)`, "Note the placement of parentheses, spaces, and
  braces"
- **Fixable:** yes

Requires one space, or a line break, before and after a `foreach`'s `as` and `=>`. Section 5.5 has no rule for a
`foreach` split inside its parentheses, so a line break may take a space's place.

The Squiz sniff, which PSR-12 includes, reports an `as` or `=>` that starts a line, and its fix leaves the line indented
by one space. It also checks the `=>` of a key in `as ['key' => $value]`, which [`Jumbo.WhiteSpace.ArrowSpacing`](WhiteSpace.md#jumbowhitespacearrowspacing) checks
as a list's. It has no setting for either. This is a new sniff, not a subclass, as PSR-12 turns the Squiz sniff's other
checks off, so nothing of it would be left to call.

**Good:**

```php
foreach ($customers as $id => $customer) {
    echo $customer->name;
}

foreach (
    $this->repository->findActiveCustomers($region)
    as $id => $customer
) {
    echo $customer->name;
}
```

**Bad:**

```php
foreach ($customers  as  $id=>$customer) {
    echo $customer->name;
}
```

**Codes:**

- `SpacingBeforeAs` and `SpacingAfterAs`: not one space, or a line break, each side of `as`.
- `SpacingBeforeArrow` and `SpacingAfterArrow`: not one space, or a line break, each side of `=>`.

---

## Jumbo.ControlStructures.MatchArmPlacement

- **From:** Jumbo, new
- **PER-CS:** [5.2 `switch`, `case`, `match`](https://www.php-fig.org/per/coding-style/#52-switch-case-match): a `match` expression looks like the example, which has one arm per line
- **Fixable:** yes, unless a comment is in the way

Requires each `match` arm to start on a new line. Several conditions in one arm, as in `1, 2, 3 => 'a',`, are one arm.

An arm's conditions are a list, and every list the spec splits over lines has one item per line: arguments, parameters,
an array's values, and interfaces. So if the conditions don't start and end on the same line, each starts a line. That
includes a list with a condition that spans lines, such as an array. [`Jumbo.Formatting.TrailingComma`](Formatting.md#jumboformattingtrailingcomma) requires the comma
after the last one.

**Good:**

```php
$label = match ($code) {
    200, 201 => 'OK',
    301,
    302,
    307, => 'Redirect',
    default => 'Error',
};
```

**Bad:**

```php
$label = match ($code) {
    200, 201 => 'OK', default => 'Error',
};

$label = match ($code) {
    301, 302,
    307, => 'Redirect',
    default => 'Error',
};
```

**Codes:**

- `NotOnOwnLine`: an arm that doesn't start a line.
- `ConditionNotOnOwnLine`: a condition that doesn't start a line, when the arm's conditions are split.

---

## Jumbo.ControlStructures.SwitchDeclaration

- **From:** Jumbo, a fork of `PSR2.ControlStructures.SwitchDeclaration`, from PHP_CodeSniffer 4.0.4
- **PER-CS:** [5.2 `switch`, `case`, `match`](https://www.php-fig.org/per/coding-style/#52-switch-case-match)
- **Fixable:** yes, apart from a `default` that falls through, or with a comment in the way, as in `case // Why.` with
  the condition on the next line

Checks `switch` statements: the `case` and `default` labels, their bodies, and the statement that ends each one. It
keeps the PSR-2 sniff's codes and messages, apart from two renamed for clarity, and adds these rules from section 5.2:

- The last case with a body ends with a terminating statement, such as `break`, `return`, or `throw`.
- A `default` with a body that falls through to the next case has a comment saying so, as a `case` must.
- A case condition split over lines is wrapped in parentheses, with `):` on a line of its own, level with the `case`.
  The first condition goes on the line after the `(`, and each line is indented at least once past the `case`. A
  condition that spans lines only because a call or array in it does counts. See [Further Indents](JudgementCalls.md#further-indents).
- A condition on one line that fits on the `case` line isn't split, so it isn't wrapped, as in `case` then `0:` on the
  next line. The line break after `case`, or before the `:`, is reported, and the fix joins it, as `case 0:`. See
  [A One-Line `case` Condition](JudgementCalls.md#a-one-line-case-condition).
- A case's body isn't wrapped in braces. A block followed by more of the body, even just `break`, passes, as section 5.2
  only forbids wrapping the body. See [A Block in a `case`](JudgementCalls.md#a-block-in-a-case).

It's a fork, not a subclass, as two of the PSR-2 sniff's problems are in the middle of its one long check. It reported
every block straight after a label, and it crashed after a braced body, so the rest of the file wasn't checked, and
`phpcbf` stopped.

PERCS31 excludes five of its codes:

- `BodyOnNextLineCase` and `BodyOnNextLineDefault` report a blank line straight after a label, which section 5.2 doesn't
  forbid, as well as code on the label's line. This sniff's own `StatementOnLabelLine` reports only the code. See
  [Blank Line After a `case` Label](JudgementCalls.md#blank-line-after-a-case-label). [Jumbo](../Jumbo/Index.md#percs31) swaps them back.
- `caseNotLower` and `defaultNotLower`, as [`Jumbo.PHP.LowerCaseKeyword`](PHP.md#jumbophplowercasekeyword) reports an upper-case `CASE` or `DEFAULT`
  already.
- `BreakNotNewLine`, as PHP_CodeSniffer takes a `throw` or `exit` in an expression, as in `$b = foo() ?? throw $e;`, for
  the statement that ends the case. So it reported code that follows the rules, and its fix never finished. A
  terminating statement that shares a line is still reported, by `StatementOnLabelLine`,
  [`Jumbo.Formatting.DisallowMultipleStatements`](Formatting.md#jumboformattingdisallowmultiplestatements), or [`Jumbo.Formatting.AfterClosingBrace`](Formatting.md#jumboformattingafterclosingbrace).

**Good:**

```php
switch (true) {
    case (
        $total > 100
        && $isMember
    ):
        applyDiscount();
        break;
    case 2: // The second.
        run();
        // no break
    default:
        chargeFullPrice();
        break;
}
```

**Bad:**

```php
switch (true) {
    case $total > 100
        && $isMember:
        applyDiscount();
        break;
    case 2: run();
        break;
    case 3: {
        run();
        break;
    }
    case  4;
        break;
    default:
        chargeFullPrice();
}
```

**Codes:**

- `SpacingAfterCase`: not one space after `case`, including a line break.
- `SpaceBeforeColonCase` and `SpaceBeforeColonDefault`: white space before a label's `:`, including a line break.
- `MissingColon`: a label that ends with `;`, not `:`.
- `StatementOnLabelLine`: code after a label's `:` on its line. A comment is allowed.
- `CaseBodyInBraces`: a case's body wrapped in braces.
- `BreakIndent`: a terminating statement not at the body's indent.
- `TerminatingComment`: a case with a body that falls through with no comment saying so.
- `MissingTerminator`: the last case with a body not ending with a terminating statement.
- `MultiLineConditionParentheses`: a split condition not wrapped in parentheses.
- `MultiLineConditionFirstLine`: a split condition's first line on the `(` line.
- `MultiLineConditionIndent`: a line of a split condition not indented past the `case`.
- `MultiLineConditionCloser` and `MultiLineConditionCloserIndent`: the `):` not on its own line, or indented further
  than the `case`.

**Settings:**

| Property        | Default | Description                                          |
| --------------- | ------- | ---------------------------------------------------- |
| `indent`        | `4`     | The number of spaces in one indent level             |
| `maxLineLength` | `120`   | The longest line a condition joined to `case` makes  |
