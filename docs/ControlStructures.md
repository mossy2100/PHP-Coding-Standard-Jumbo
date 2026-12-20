# Control Structures

The sniffs that check control structures, `if`, `switch`, `match`, the loops, and `try`, for [Section 5](https://www.php-fig.org/per/coding-style/#5-control-structures) of PER Coding
Style 3.1. Also the extra rules Jumbo adds for them. Most of those replace a longer form with a shorter one that says
the same thing: `??`, `?:`, `?->`, a ternary, or a plain `return`.

Back to [Jumbo](Index.md).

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

| Property         | Default | Description                                                     |
| ---------------- | ------- | --------------------------------------------------------------- |
| `ignoreNewlines` | `false` | Allow a line break after each `;`. `true` in Jumbo, from PSR-12 |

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
> there. [`Jumbo.ControlStructures.ControlSignature`](#jumbocontrolstructurescontrolsignature) wants no space before
> its colon, as in `if ($a):`.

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

## Jumbo.ControlStructures.ControlSignature

- **From:** Jumbo, replacing `Squiz.ControlStructures.ControlSignature`
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "There MUST be one space after the control structure keyword", "one space
  between the closing parenthesis and the opening brace", and "The body MUST be on the next line after the opening
  brace"
- **Fixable:** yes, unless a comment is between a `}` and the keyword after it

Checks the spacing around a control structure's keyword and braces: one space after the keyword, after the `)`, and
after a `}` that a keyword follows, as in `} else {`. A `do`-`while`'s `;` has no space before it. The body starts on the
line after the `{`, but a comment after the `{` on its line is allowed.

Nothing but a space goes before the `{`, so the fix moves the `{` before a comment there: `else // Why.` with the `{` on
the next line becomes `else { // Why.`

Section 5 has no rule for an empty body, which has nothing to put on the next line, so it may be `{}`.
[`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody) requires that, an extra rule.

The Squiz sniff reports `{}`, misses the `{` on the line after `else // Why.`, and stops the file being checked with an
error on a `while` with no braces straight after a block on its own.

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

try {
    run();
} catch (Exception $e) {}
```

**Bad:**

```php
if  ($a){
    run();
}else // Why.
{
    stop();
}

do { run();
} while ($a) ;
```

**Codes:**

- `SpaceAfterKeyword`: not one space after the keyword, or more than that before the `{` of a structure with no
  parentheses.
- `SpaceAfterCloseParenthesis`: anything but one space between the `)` and the `{`.
- `NewlineAfterOpenBrace`: code after the `{` on its line.
- `SpaceAfterCloseBrace`: not one space between a `}` and the keyword after it.
- `SpaceBeforeSemicolon`: a space before a `do`-`while`'s `;`.

**Settings:**

| Property                    | Default | Description                                                                    |
| --------------------------- | ------- | ------------------------------------------------------------------------------ |
| `requiredSpacesBeforeColon` | `0`     | Spaces before the alternative syntax's colon, as in `if ($a):`, if it's allowed |

---

## Jumbo.ControlStructures.ControlStructureEmptyStatement

- **From:** Jumbo, a subclass of `PhpCollective.ControlStructures.ControlStructureEmptyStatement`, from
  [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer)
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body of each structure MUST be enclosed by braces"
- **Fixable:** yes, apart from an `else` with a comment before its `;`

Requires braces on a control structure with no body, so `while (next($items));` is reported. Section 5 makes no
exception for a structure with no body. `Jumbo.ControlStructures.InlineControlStructure`, which reports a body without
braces, skips one with no body at all.

The fix gives a structure with parentheses its braces on two lines, and turns `else;` into `else {}`.
[`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody) then asks for `{}` on one line.

The parent checks `if`, `elseif`, `for`, `foreach`, and `while`. The subclass changes two things:

- **It adds `else`.** The parent looks for the `;` after a structure's `)`, so it can't see `else;`, which has none.
- **It skips a `do` loop's `while`, when the loop has no braces,** as in `do $i++; while ($i < 10);`. The parent only
  knows that `while` by the `}` before it, so it reported it, and its fix replaced the `;` with `{}`, which PHP rejects.
  `Jumbo.ControlStructures.InlineControlStructure` reports the loop instead, and its fix gives it braces.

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
- **Extra rule:** no blank line before a split header's `)` (`BlankLineBeforeCloseParenthesis`), and a split `foreach`
  or `match` header laid out like the other headers; a personal preference.
- **Fixable:** yes

Checks the layout of a control structure's parentheses: no space just inside them, and for a header split over lines,
the first expression on the line after the `(`, each line indented, and `)` with `{` on a line of their own. A comment
may follow a split header's `(` on its line, as in `if ( // Both must be ready.`

**A `foreach` or `match`.** Section 5.5 has no rule for an expression split inside a `foreach`'s parentheses, unlike
`if`, `switch`, `while`, `do`-`while`, and `for`. Section 5.2 gives the rule to `switch`, and not to `match`. Jumbo
gives both the layout the other control structures have, as an extra rule: the first expression on the line after the
`(`, and `) {` on a line of their own. A `foreach`'s `as` starts a line too, level with the expression, with the loop's
variables after it. A header that fits on one line is still joined, by
[`Jumbo.ControlStructures.HeaderLayout`](#jumbocontrolstructuresheaderlayout).

**An array that starts a `foreach` or `match` header** goes on the line after the `(` if it fits there, indented once.
If it doesn't, it has to be split, and section 11 says "the opening bracket MUST NOT be placed on its own line". So the
header hugs it: the `[` stays on the `(` line, and the rest of the header follows the `]` on its line, as in `] as
$value) {` or `]) {`. The same goes for an array that only starts the expression, as in `[...] + $defaults`, and for
one with a comment or closure in it, which can't be put on one line. Section 4.7 treats a split array argument the same
way: "A single argument being split across multiple lines (as might be the case with a closure or array) does not
constitute splitting the argument list itself."

**A condition split only inside a call.** For every other control structure, a condition that spans lines is split, even
when only a call or array in it does, as in `if (foo(`. Section 4.7's exemption for a single argument split over lines
is only for a call's argument list. See [A Condition Split Only Inside a Call](JudgementCalls.md#a-condition-split-only-inside-a-call).

**The `)` of a split header.** Sections 5.1 to 5.4 put it and the `{` "together on their own line", so a `)` on the last
expression's line is reported, as `CloseParenthesisNotOnOwnLine`. PER doesn't forbid a blank line before the `)`, so it
has its own code, `BlankLineBeforeCloseParenthesis`, an extra rule, as no multi-line list in Jumbo ends with a blank
line. See [Blank Lines in a List](JudgementCalls.md#blank-lines-in-a-list). Both replace the parent's
`CloseParenthesisLine`, which reports either, and which Jumbo excludes.

**Good:**

```php
foreach (
    $this->customerRepository->findActiveCustomersByRegion($region, $includeArchived, $sortOrder)
    as $customerId => $customer
) {
    echo $customer->name;
}

if (
    in_array($code, [
        'gold',
        'silver',
    ], true)
) {
    $order->upgrade();
}

foreach ([
    'customer.created' => $this->onCustomerCreated(...),
    'customer.updated' => $this->onCustomerUpdated(...),
    'customer.deleted' => $this->onCustomerDeleted(...),
] as $event => $handler) {
    $this->events->listen($event, $handler);
}
```

**Bad:**

```php
foreach ( $items as $value ) {
    echo $value;
}

foreach ([
    'first',
    'second',
] as $value) {
    echo $value;
}

if (in_array($code, [
    'gold',
    'silver',
], true)) {
    $order->upgrade();
}

foreach (
    [
        'customer.created' => $this->onCustomerCreated(...),
        'customer.updated' => $this->onCustomerUpdated(...),
        'customer.deleted' => $this->onCustomerDeleted(...),
    ]
    as $event => $handler
) {
    $this->events->listen($event, $handler);
}
```

**Codes:**

- `SpacingAfterOpenBrace`: a space after the `(`.
- `SpaceBeforeCloseBrace`: a space before the `)`.
- `FirstExpressionLine`: the first expression of a split header on the `(` line.
- `LineIndent`: a line of a split header not indented at least once.
- `CloseParenthesisNotOnOwnLine`: the `)` of a split header on the last expression's line.
- `BlankLineBeforeCloseParenthesis`: a blank line before the `)` of a split header.
- `AsNotOnOwnLine`, `AsIndent`, and `VariablesNotOnAsLine`: a split `foreach`'s `as` not starting a line, level with the
  expression, with the loop's variables after it.
- `ArrayNotHugged`: the `[` of an array a split `foreach` or `match` header hugs not on the `(` line.
- `HuggedArrayNotEnded`: a line break after a hugged array's `]`, before the header's `)`.

**Settings:**

| Property        | Default | Description                                                                  |
| --------------- | ------- | ---------------------------------------------------------------------------- |
| `maxLineLength` | `120`   | The line length that decides whether an array that starts a header is hugged |
| `indent`        | `4`     | The number of spaces in one indent level                                     |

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

## Jumbo.ControlStructures.InlineControlStructure

- **From:** Jumbo, a subclass of `Generic.ControlStructures.InlineControlStructure`, from PHP_CodeSniffer
- **PER-CS:** [5. Control Structures](https://www.php-fig.org/per/coding-style/#5-control-structures): "The body of each structure MUST be enclosed by braces"
- **Fixable:** yes

Requires braces around a control structure's body. A structure with no body at all, as in `while (next($items));`, is
left to [`Jumbo.ControlStructures.ControlStructureEmptyStatement`](#jumbocontrolstructurescontrolstructureemptystatement).

The parent's fix puts the closing brace before the `;` of a statement that ends with a `match` or an anonymous class,
as in `if ($a) $b = match ($c) { ... };`, which is a parse error. The subclass puts it after the whole statement.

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

## Jumbo.ControlStructures.MatchArmPlacement

- **From:** Jumbo, new
- **PER-CS:** [5.2 `switch`, `case`, `match`](https://www.php-fig.org/per/coding-style/#52-switch-case-match): a `match` expression looks like the example, which has one arm per line
- **Fixable:** yes, unless a comment is in the way

Requires each `match` arm to start on a new line. Several conditions in one arm, as in `1, 2, 3 => 'a',`, are one arm.

An arm's conditions are a list, and every list the spec splits over lines has one item per line: arguments, parameters,
an array's values, and interfaces. So if an arm has several conditions, and they don't start and end on the same line,
each starts a line. That includes a list with a condition that spans lines, such as an array.
[`Jumbo.Formatting.TrailingComma`](Formatting.md#jumboformattingtrailingcomma) requires the comma after the last one.

In Jumbo, conditions that fit on one line are joined instead, by
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat).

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
- **Extra rule:** no blank line straight after a `case` or `default` label (`BodyOnNextLineCase` and
  `BodyOnNextLineDefault`), which section 5.2 doesn't forbid; a personal preference.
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

Jumbo excludes four of its codes:

- `StatementOnLabelLine`, which reports code on a label's line, as `BodyOnNextLineCase` and `BodyOnNextLineDefault`
  report that, and a blank line straight after the label too. See [Blank Line After a `case` Label](JudgementCalls.md#blank-line-after-a-case-label).
- `caseNotLower` and `defaultNotLower`, as [`Jumbo.PHP.LowerCaseKeyword`](PHP.md#jumbophplowercasekeyword) reports an upper-case `CASE` or `DEFAULT`
  already.
- `BreakNotNewLine`, as PHP_CodeSniffer takes a `throw` or `exit` in an expression, as in `$b = foo() ?? throw $e;`, for
  the statement that ends the case. So it reported code that follows the rules, and its fix never finished. A
  terminating statement that shares a line is still reported, by `BodyOnNextLineCase` or `BodyOnNextLineDefault`,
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
- `BodyOnNextLineCase` and `BodyOnNextLineDefault`: code after a label's `:` on its line, or a blank line straight
  after the label.
- `StatementOnLabelLine`: code after a label's `:` on its line. A comment is allowed. Excluded in Jumbo.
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

---

## Jumbo.ControlStructures.HeaderLayout

- **From:** Jumbo, new
- **Extra rule:** a personal preference. PER Coding Style 3.1 allows either layout for a header that fits on one line.
- **Fixable:** yes

Requires a control structure's header on one line if it fits, and split over lines if it doesn't. It covers `if`,
`elseif`, `while`, a `do`-`while`'s `while`, `foreach`, `for`, `switch`, `match`, and `catch`.

For a header that doesn't fit, PER shows the layout, but no other sniff makes it. A header split over lines is also
often left over after [`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) joins an
array in it.

- **A header split over lines** is joined if the whole line, up to and including ` {`, fits. A comment after the `{`
  isn't counted. A header with a comment, heredoc, multi-line string, or closure body is left alone. A multi-catch's types are joined with no space around the
  `|`.
- **A header on one line that's too long** is split. Its condition goes on its own line after the `(`, indented once,
  and `) {` on the next line, level with the keyword. A `for` header's expressions go on a line each, and so do a
  multi-catch's types, each after the first starting with its `|`, and the variable on the last type's line.
- **A `foreach` or `match` header that starts with an array** too long for a line of its own hugs it instead: the array
  is split, one value per line with a trailing comma, and the header stays on its first and last lines, as in `foreach
  ([` ... `] as $value) {`. See
  [`Jumbo.ControlStructures.ControlStructureSpacing`](#jumbocontrolstructurescontrolstructurespacing).

The condition itself isn't changed. If it's still too long on its own line, `ExpressionFormat` splits it, and
[`Jumbo.ControlStructures.ControlStructureSpacing`](ControlStructures.md#jumbocontrolstructurescontrolstructurespacing)
puts a `foreach`'s `as` on its own line.

**Good:**

```php
foreach ([$m->inv(), $m->pow(-1)] as $inverse) {
    $this->check($inverse);
}

if (
    is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)
) {
    return true;
}

try {
    $this->run();
} catch (
    InvalidArgumentException
    |UnexpectedValueException
    |Vendor\Package\Exceptions\VeryLongExceptionNameThatPushesTheLinePastTheLimit $e
) {
    $this->log($e);
}
```

**Bad:**

```php
foreach (
    [$m->inv(), $m->pow(-1)] as $inverse
) {
    // ...
}

try {
    // ...
} catch (
    \RuntimeException $e
) {
    // ...
}

if (is_int($caseCloser) && $caseCloser < $endOfScope && in_array($tokens[$caseCloser]['code'], self::TERMINATORS, true)) {
    return true;
}
```

**Codes:**

- `ShouldBeSingleLine`: a split header that fits on one line.
- `ShouldBeMultiLine`: a warning for a header on one line that's too long, as the line length is a soft limit.

**Settings:**

| Property        | Default | Description                               |
| --------------- | ------- | ----------------------------------------- |
| `maxLineLength` | `120`   | The longest line a joined header may make |
| `indent`        | `4`     | The number of spaces in one indent level  |

---

## Jumbo.ControlStructures.MaskedCatch

- **From:** Jumbo, new
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no

Disallows a type in a `catch` that an earlier `catch` in the same `try` already catches: `Throwable`, the same class,
or a parent class or interface of it, alone or in a union. The type never reaches the later `catch`, and when every
type in a `catch` is masked, the `catch` can never run.

Only PHP's own classes have a parent that can be known, as a sniff can't load the code that declares the rest.

It isn't fixed, as the code was usually meant to run, with the catches in the wrong order, so a person decides whether
to reorder or remove them.

It replaces `SlevomatCodingStandard.Exceptions.DeadCatch`, which only finds a `catch` after one for `Throwable`.

**Good:**

```php
try {
    $this->load();
} catch (JsonException $e) {
    $this->log($e);
} catch (Exception $e) {
    $this->fail($e);
}
```

**Bad:**

```php
try {
    $this->load();
} catch (Exception $e) {
    $this->fail($e);
} catch (JsonException $e) {
    $this->log($e);
}
```

**Codes:**

- `MaskedType`: a type in a `catch` that an earlier `catch` already catches.

---

## Jumbo.ControlStructures.MatchArmWrapIndent

- **From:** Jumbo, new
- **Extra rule:** a personal preference, which keeps each arm distinct. PER doesn't say how a wrapped arm is laid out.
- **Fixable:** yes, unless a comment is among the arm's parts

Sets the indent of a `match` arm that's wrapped over lines.

- **The conditions stay on one line.** A line that starts with the `=>`, or with the value after it, is indented one
  level past the arm's first line.
- **The conditions are split,** one per line with a trailing comma, as
  [`Jumbo.ControlStructures.MatchArmPlacement`](#jumbocontrolstructuresmatcharmplacement) requires. Each is level with the first,
  and the `=>` starts the next line, indented once. That makes the trailing comma useful: adding a condition then
  changes one line.

The sniff also has two codes for where an arm's lines break, which Jumbo excludes, as that's
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat)'s job.

**Good:**

```php
$label = match ($code) {
    200, 201 => 'OK',
    $thisIsALongCondition, $andThisIsAnotherOne, $andAThirdCondition, $andAFourthCondition, $andAFifthCondition
        => $this->describe($code),
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
    $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne,
        => 'Long',
    default => 'Error',
};
```

**Bad:**

```php
$label = match ($code) {
    $thisIsALongCondition, $andThisIsAnotherOne, $andAThirdCondition, $andAFourthCondition, $andAFifthCondition
    => $this->describe($code),
    $thisIsAnExtremelyLongConditionThatTakesUpMostOfTheLineByItself,
        $andThisIsAnotherOneThatWillNotFitOnTheSameLineAsThatOne,
        => 'Long',
    default => 'Error',
};
```

**Codes:**

- `Indent`: a wrapped line of an arm not indented one level past its first line.
- `ConditionIndent`: a split condition not level with the first.
- `ShouldBeSingleLine`: an arm that's wrapped, but fits on one line. Excluded in Jumbo.
- `ArrowNotOnOwnLine`: the `=>` on the last condition's line, when the conditions are split. Excluded in Jumbo.

**Settings:**

| Property        | Default | Description                                   |
| --------------- | ------- | --------------------------------------------- |
| `indent`        | `4`     | The number of spaces in one indent level      |
| `maxLineLength` | `120`   | The longest line an arm's first line may make |

---

## Jumbo.ControlStructures.RequireNonCapturingCatch

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Exceptions.RequireNonCapturingCatch`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Requires a `catch` with no variable where the variable isn't used, as PHP 8.0 allows.

The Slevomat sniff only looks for the variable's name, so it dropped `$e` from a `catch` whose body includes a template
that reads `$e`. The subclass skips a `catch` whose function or file has an `include`, a `require`, `eval()`, a call to
`compact()`, `get_defined_vars()`, or `extract()`, or a variable variable, as in `$$name`. It skips one in a loop that
reads the variable anywhere too, as that may be the value the `catch` set on the pass before. One with a comment next to
the variable is reported without a fix, which would delete the comment.

**Good:**

```php
try {
    run();
} catch (Exception) {
    stop();
}
```

**Bad:**

```php
try {
    run();
} catch (Exception $e) {
    stop();
}
```

**Codes:**

- `NonCapturingCatchRequired`: a `catch` variable that isn't used.

---

## Jumbo.ControlStructures.RequireNullCoalesceEqualOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireNullCoalesceEqualOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Requires `??=` where a variable is assigned its own value `??` another.

The Slevomat sniff's fix to `??=` can change what the code does. The subclass skips:

- **A ternary after the `??`,** as in `$a = $a ?? $b ? 'yes' : 'no'`. `??` binds more tightly, so `$a` is always
  `'yes'` or `'no'`, but `$a ??= $b ? 'yes' : 'no'` leaves `$a` as it was if it's set. The same for `?:`.
- **A variable variable,** as in `$$a = $a ?? 1`, which the Slevomat sniff reads as `$a`.
- **A call in the variable,** as in `$a[next($b)] = $a[next($b)] ?? 1`, as `??=` calls it once, not twice.

One with a comment before the `??` is reported without a fix, which would delete the comment.

**Good:**

```php
$options['limit'] ??= 10;
```

**Bad:**

```php
$options['limit'] = $options['limit'] ?? 10;
```

**Codes:**

- `RequiredNullCoalesceEqualOperator`: an assignment that could use `??=`.

**Settings:**

| Property            | Default | Description                                                  |
| ------------------- | ------- | ------------------------------------------------------------ |
| `checkIfConditions` | `false` | Report `if (!isset($a)) { $a = 'x'; }` and similar `if`s too |

---

## Jumbo.ControlStructures.RequireNullCoalesceOperator

- **From:** Jumbo, replacing `SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator`
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in the ternary, or its default would need parentheses

Requires `??` in place of a ternary that tests `isset()` or `null`, as in `$a !== null ? $a : 1` or
`null === $a ? 1 : $a`.

The Slevomat sniff's fix deletes comments, and can change what the code does. This sniff skips:

- **A condition that's more than the test,** as in `'x' . isset($a) ? $a : 1`, which means
  `('x' . isset($a)) ? $a : 1`. The same for a cast or a `??` before the test.
- **A variable with a call in it,** as in `$a->next() !== null ? $a->next() : 1`, as `??` calls it once, not twice.

**Good:**

```php
$name = $user['name'] ?? 'Guest';
```

**Bad:**

```php
$name = isset($user['name']) ? $user['name'] : 'Guest';
```

**Codes:**

- `NullCoalesceOperatorNotUsed`: a ternary that could be `??`.

---

## Jumbo.ControlStructures.RequireNullSafeObjectOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireNullSafeObjectOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Requires `?->` in place of a ternary that tests for `null` before using an object.

The Slevomat sniff's fix can make code PHP rejects, or change what it does. The subclass skips:

- **A method call that makes a closure:** a first-class callable, as in `$a->b(...)`, or a partial function
  application, as in `$a->b(?)`, as PHP doesn't allow `?->` on one.
- **A tested expression with a call,** as in `$c->find() !== null ? $c->find()->id : null`, as `$c->find()?->id` calls
  it once, not twice.
- **A default that isn't `null`,** as in `$a !== null ? $a->name : 'none'`. The fix, `$a?->name ?? 'none'`, gives
  `'none'` where `$a->name` is `null`, and hides the warning for an undefined property.

One with a comment in it is reported without a fix, which would delete the comment.

**Good:**

```php
$country = $user?->getCountry();
```

**Bad:**

```php
$country = $user !== null ? $user->getCountry() : null;
```

**Codes:**

- `RequiredNullSafeObjectOperator`: a `null` test that could be `?->`.

---

## Jumbo.ControlStructures.RequireShortTernaryOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireShortTernaryOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Requires `$a ?: $b` in place of `$a ? $a : $b`.

PHP_CodeSniffer reads two other `?`s as a ternary's: the one in `set(?int $value)`, as it doesn't know about property
hooks, and a partial function application's placeholder, as in `foo(1, ?)`. The Slevomat sniff then looks for a `:`
that isn't there, and the error stops the file being checked. The subclass skips those `?`s.

It reports a ternary without a fix where a comment is in it, or where the condition has a call, as in
`foo() ? foo() : 1`. `foo() ?: 1` calls it once, not twice, and only a person knows whether that's the same.

**Good:**

```php
$label = $title ?: 'Untitled';
```

**Bad:**

```php
$label = $title ? $title : 'Untitled';
```

**Codes:**

- `RequiredShortTernaryOperator`: a ternary that could be `?:`.

---

## Jumbo.ControlStructures.RequireTernaryOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.RequireTernaryOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in the way, or the condition has an assignment or a ternary

Requires a ternary in place of an `if`-`else` whose branches each only assign to the same variable, or only return a
value.

The Slevomat sniff's fix drops the condition's parentheses, and can delete code or comments. The subclass:

- **Reports without a fix** an `if` whose condition has an assignment or a ternary outside brackets, as in
  `if (!$a = foo())`, which the fix made `return !$a = foo() ? 1 : $a;`. Wrap the assignment in parentheses, and it's
  fixed.
- **Reports without a fix** an `if` with a comment between the `if` and its `{`, or before the `else`'s `{`, which the
  fix deleted. One inside a branch already stopped the fix.
- **Skips** a branch with `return;`, as a ternary needs a value on both sides. The fix deleted everything before it.
- **Skips** a branch whose value has `and`, `or`, `xor`, an assignment, `yield`, or another operator that binds more
  loosely than a ternary, as in `$b = $c and $d;`.
- **Skips** a function that returns by reference, as a ternary's result isn't a reference.

**Good:**

```php
$sign = $value >= 0 ? '+' : '-';
```

**Bad:**

```php
if ($value >= 0) {
    $sign = '+';
} else {
    $sign = '-';
}
```

**Codes:**

- `TernaryOperatorNotUsed`: an `if`-`else` that could be a ternary.

**Settings:**

| Property          | Default | Description                                              |
| ----------------- | ------- | -------------------------------------------------------- |
| `ignoreMultiLine` | `false` | Skip an `if`-`else` whose condition or value spans lines |

---

## Jumbo.ControlStructures.SimplifyForLoop

- **From:** Jumbo, new
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in a part the fix would remove

Requires a `while` loop where a `for` loop has only a condition, or none. A `for` loop with nothing to set up or step
is a `while` loop, written less plainly. A condition of several expressions, as in `for (; $a, $b;)`, can't be a
`while` loop's, so it's left alone.

It replaces `Generic.CodeAnalysis.ForLoopShouldBeWhileLoop`, which only warned, and adds php-cs-fixer's
`empty_loop_condition`.

**Good:**

```php
while ($i < 10) {
    $i++;
}

while (true) {
    break;
}
```

**Bad:**

```php
for (; $i < 10;) {
    $i++;
}

for (;;) {
    break;
}
```

**Codes:**

- `CanSimplify`: a `for` loop with only a condition.
- `Infinite`: `for (;;)`.

---

## Jumbo.ControlStructures.SwitchContinue

- **From:** Jumbo, replacing
  `SlevomatCodingStandard.ControlStructures.DisallowContinueWithoutIntegerOperandInSwitch`
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes

Disallows a `continue` that applies to a `switch`. PHP counts a `switch` as a loop, so `continue` does the same as
`break` in one, and PHP warns about it. It's almost always a mistake for `continue 2`, which carries on with the loop
around the `switch`. The fix changes it to `break`, which is what it does.

The `continue` may be at any depth in the `case`, such as in an `if` or a `catch`, which the Slevomat sniff misses. Its
level is counted, so `continue 2` in a `switch` inside another one is reported too.

**Good:**

```php
foreach ($items as $item) {
    switch ($item) {
        case 1:
            continue 2;
        default:
            break;
    }
}
```

**Bad:**

```php
foreach ($items as $item) {
    switch ($item) {
        case 1:
            if ($isDone) {
                continue;
            }

            break;
        default:
            break;
    }
}
```

**Codes:**

- `Found`: a `continue` that applies to a `switch`.

---

## Jumbo.ControlStructures.UnneededElse

- **From:** Jumbo, a subclass of `PhpCollective.ControlStructures.UnneededElse`, from
  [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes

Disallows an `else` or `elseif` after branches whose last statements all start with `return`, `throw`, `exit`, `die`,
`continue`, or `break`. The fix removes the `else`, and moves its body out, which leaves less nesting.

The PhpCollective sniff takes a branch as exiting when one of those keywords is anywhere in its last statement, as in
`$b = $c ?: exit(1);`, which only exits when `$c` is empty. Its fix then makes the `else` branch always run. The
subclass checks that the keyword starts the statement. It reports an `else` with a comment before its `{` without a fix,
which would delete the comment.

**Good:**

```php
if ($value > 0) {
    throw new RangeException();
}

log($value);
```

**Bad:**

```php
if ($value > 0) {
    throw new RangeException();
} else {
    log($value);
}
```

**Codes:**

- `UnneededElse`: an `else` or `elseif` after a branch that exits.

---

## Jumbo.ControlStructures.UselessIfConditionWithReturn

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.UselessIfConditionWithReturn`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes, where the condition is certainly a boolean, and safe to negate

Disallows an `if` that only returns `true` or `false`, when returning the condition would do. Where the condition might
not be a boolean, it's reported but not fixed, as the fix would need a `(bool)` cast.

The Slevomat sniff's fix can change what the code returns, or delete code. The subclass:

- **Reports without a fix** a condition with a `!` before a comparison's operand, as in `!$a === $b`, which means
  `(!$a) === $b`, so removing the `!` doesn't negate it. The same for a `??`, as `$a ?? $b > 1` may be `$a`, and for a
  ternary, an assignment, or `and`, `or`, or `xor`.
- **Reports without a fix** a branch with more after its `return`, which the fix deleted.
- **Skips** an `if` that returns the same value either way.
- **Skips** an `if` straight after `else`, with no braces, whose fix lost the `return` after it.

**Good:**

```php
return $age >= 18;
```

**Bad:**

```php
if ($age >= 18) {
    return true;
}

return false;
```

**Codes:**

- `UselessIfCondition`: an `if` that only returns `true` or `false`.

**Settings:**

| Property                                         | Default | Description                                         |
| ------------------------------------------------ | ------- | --------------------------------------------------- |
| `assumeAllConditionExpressionsAreAlreadyBoolean` | `false` | Fix every case, as if each condition were a boolean |

---

## Jumbo.ControlStructures.UselessTernaryOperator

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.ControlStructures.UselessTernaryOperator`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** writes the same logic in the shorter form PHP has for it, which is quicker to read. PER Coding Style
  3.1 doesn't cover it.
- **Fixable:** yes, where the condition is certainly a boolean, and safe to negate

Disallows a ternary that only gives `true` or `false`, as in `$a > $b ? true : false`.

The Slevomat sniff's fix can change what the code does, even in the statement before. The subclass:

- **Reports without a fix** a ternary after `echo`, `yield`, or a compound assignment such as `.=`, as the Slevomat
  sniff read the statement before as part of the condition, and negated it too.
- **Reports without a fix** the conditions that
  [`Jumbo.ControlStructures.UselessIfConditionWithReturn`](#jumbocontrolstructuresuselessifconditionwithreturn) leaves
  unfixed, such as `!$a === $b`, or one with `??`.
- **Reports without a fix** a ternary followed by anything but the end of a statement or list item, or a bracket, such
  as a `match` arm's `=>`, which the fix deleted.
- **Reports without a fix** a ternary with a comment after its condition, which the fix deleted.
- **Skips** one that gives the same value either way, as in `? true : true` or `?: true`.

**Good:**

```php
$isBig = $size > 10;
```

**Bad:**

```php
$isBig = $size > 10 ? true : false;
```

**Codes:**

- `UselessTernaryOperator`: a ternary that only gives `true` or `false`.

**Settings:**

| Property                                         | Default | Description                                         |
| ------------------------------------------------ | ------- | --------------------------------------------------- |
| `assumeAllConditionExpressionsAreAlreadyBoolean` | `false` | Fix every case, as if each condition were a boolean |
