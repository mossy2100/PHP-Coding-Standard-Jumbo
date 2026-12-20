# Functions and Methods

The sniffs that check functions, methods, closures, and arrow functions, both where they're declared and where they're
called, for [Section 4.4](https://www.php-fig.org/per/coding-style/#44-methods-and-functions) to [Section 4.8](https://www.php-fig.org/per/coding-style/#48-function-callable-references) and [Section 7](https://www.php-fig.org/per/coding-style/#7-closures) of PER Coding Style 3.1. A method's visibility is checked by
[`Jumbo.Classes.MemberVisibility`](Classes.md#jumboclassesmembervisibility), and an empty body by [`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody). Some sniffs here add extra rules,
which PER has no rule for, on a function's length and layout, and on some calls.

Back to [Jumbo](Index.md).

---

## PSR2.Methods.FunctionClosingBrace

- **From:** PHP_CodeSniffer, PSR-2 standard
- **PER-CS:** [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "the closing brace MUST go on the next line following the body"
- **Fixable:** yes

Disallows a blank line before the `}` of a function, method, or closure.

**Good:**

```php
function greet(): string
{
    return 'Hello';
}
```

**Bad:**

```php
function greet(): string
{
    return 'Hello';

}
```

**Codes:**

- `SpacingBeforeClose`: a blank line before the `}`.

---

## PSR2.Methods.MethodDeclaration

- **From:** PHP_CodeSniffer, PSR-2 standard
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): "When present, they MUST be in the following order", with `abstract` or `final`
  before the visibility, and `static` after it
- **Fixable:** yes

Requires a method's modifiers in the order section 4.6 sets. Its `Underscore` code is replaced by
[`Jumbo.NamingConventions.ValidFunctionName`](NamingConventions.md#jumbonamingconventionsvalidfunctionname).

**Good:**

```php
final public static function make(): static {}
```

**Bad:**

```php
public final function make(): static {}

static public function create(): static {}
```

**Codes:**

- `AbstractAfterVisibility` and `FinalAfterVisibility`: `abstract` or `final` after the visibility.
- `StaticBeforeVisibility`: `static` before the visibility.

---

## PSR12.Functions.ReturnTypeDeclaration

- **From:** PHP_CodeSniffer, PSR-12 standard
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "The colon and declaration MUST be on the same line as the argument
  list closing parenthesis with no spaces between the two characters", and "there MUST be one space after the colon
  followed by the type declaration"
- **Fixable:** yes, unless a comment is in the way

Requires no space before a return type's `:`, and one space after it.

**Good:**

```php
function greet(): string {}
```

**Bad:**

```php
function greet() : string {}

function wave():string {}
```

**Codes:**

- `SpaceBeforeColon`: a space before the `:`.
- `SpaceBeforeReturnType`: not one space between the `:` and the type.

---

## Squiz.Functions.FunctionDeclarationArgumentSpacing

- **From:** PHP_CodeSniffer, Squiz standard
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "There MUST NOT be a space after the opening parenthesis, and there
  MUST NOT be a space before the closing parenthesis", and [6.2 Binary Operators](https://www.php-fig.org/per/coding-style/#62-binary-operators), as a default value's `=` "MUST be
  preceded and followed by at least one space"
- **Extra rule:** exactly one space each side of a default value's `=`, where PER allows more, so nothing is lined up.
  See [A Default Value's `=`](JudgementCalls.md#a-default-values-).
- **Fixable:** yes

Checks the spacing in a parameter list: none just inside the parentheses, one between a parameter's type and its name,
and one each side of a default value's `=`.

Its codes for the spacing after a visibility, a set-visibility, or `readonly` are excluded, as
[`Jumbo.WhiteSpace.ScopeKeywordSpacing`](WhiteSpace.md#jumbowhitespacescopekeywordspacing) checks it everywhere, and so are its codes for the spacing after `&` and `...`,
which [`Jumbo.Operators.UnaryOperatorSpacing`](Operators.md#jumbooperatorsunaryoperatorspacing) and [`Generic.WhiteSpace.SpreadOperatorSpacingAfter`](WhiteSpace.md#genericwhitespacespreadoperatorspacingafter) check everywhere. Its
codes for the spacing around a comma are excluded, as [`Universal.WhiteSpace.CommaSpacing`](WhiteSpace.md#universalwhitespacecommaspacing) also checks a comma in a
parameter's default array.

**Good:**

```php
function greet(string $name, int ...$times): void {}

function wave(string $name = 'you'): void {}
```

**Bad:**

```php
function greet( string  $name, int ...$times ): void {}

function wave(string $name='you'): void {}
```

**Codes:**

- `SpacingAfterOpen` and `SpacingBeforeClose`: a space just inside the parentheses.
- `SpacingBetween`: a space in an empty parameter list.
- `SpacingAfterHint`: not one space between a parameter's type and its name.
- `SpaceBeforeEquals` and `SpaceAfterEquals`: not one space each side of a default value's `=`.

---

## Modernize.FunctionCalls.Dirname

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Modernize standard
- **Extra rule:** uses what PHP added for the job, `__DIR__` (5.3) and `dirname()`'s `levels` argument (7.0), which say
  the same thing in one call. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** yes, unless a comment is in the way

Requires `__DIR__` in place of `dirname(__FILE__)`, and `dirname()`'s `levels` argument in place of nested calls.

**Good:**

```php
$dir = __DIR__;
$root = dirname(__DIR__, 2);
```

**Bad:**

```php
$dir = dirname(__FILE__);
$root = dirname(dirname(__DIR__));
```

**Codes:**

- `FileConstant`: `dirname(__FILE__)`.
- `Nested`: a `dirname()` call inside another.

---

## Universal.FunctionDeclarations.NoLongClosures

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** a long closure is clearer as a named function or method, which can be tested and reused. PER Coding
  Style 3.1 doesn't cover it.
- **Fixable:** no

A warning for a closure over 10 lines of code, and an error over 20. Blank lines and comments aren't counted.

**Good:**

```php
$totals = array_map($this->calculateTotal(...), $orders);
```

**Bad,** with `// ...` standing for another 8 lines of code:

```php
$totals = array_map(
    static function (Order $order): float {
        $total = 0.0;
        foreach ($order->lines as $line) {
            // ...
        }

        return $total;
    },
    $orders,
);
```

**Codes:**

- `ExceedsRecommended`: a warning for a closure over `recommendedLines`.
- `ExceedsMaximum`: an error for a closure over `maxLines`.

**Settings:**

| Property             | Default             | Description                           |
| -------------------- | ------------------- | ------------------------------------- |
| `recommendedLines`   | `5` (`10` in Jumbo) | The most lines before a warning       |
| `maxLines`           | `8` (`20` in Jumbo) | The most lines before an error        |
| `ignoreCommentLines` | `true`              | Don't count lines with only a comment |
| `ignoreEmptyLines`   | `true`              | Don't count blank lines               |

---

## SlevomatCodingStandard.Functions.ArrowFunctionDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [7.1 Short Closures](https://www.php-fig.org/per/coding-style/#71-short-closures): "The `fn` keyword MUST NOT be succeeded by a space", and "The `=>` symbol MUST be
  preceded and succeeded by a space"
- **Fixable:** yes

Requires no space after `fn`, and one space after `=>`. The expression may be on the next line, with `=>` starting it,
as section 7.1 allows.

**Good:**

```php
$double = static fn(int $x): int => $x * 2;
```

**Bad:**

```php
$double = static fn (int $x): int =>$x * 2;
```

**Codes:**

- `IncorrectSpacesAfterKeyword`: a space after `fn`.
- `IncorrectSpacesAfterArrow`: not one space after `=>`.
- `IncorrectSpacesBeforeArrow`: not used, as [`Jumbo.Functions.ArrowFunctionSpacing`](#jumbofunctionsarrowfunctionspacing) checks it.

**Settings:**

| Property                  | Default                   | Description                                 |
| ------------------------- | ------------------------- | ------------------------------------------- |
| `spacesCountAfterKeyword` | `1` (`0` in Jumbo)        | The number of spaces after `fn`             |
| `spacesCountBeforeArrow`  | `1`                       | The number of spaces before `=>`            |
| `spacesCountAfterArrow`   | `1`                       | The number of spaces after `=>`             |
| `allowMultiLine`          | `false` (`true` in Jumbo) | Allow a line break before or after `=>`     |
| `disallowReturnTypeHint`  | `false`                   | Disallow a return type on an arrow function |

---

## SlevomatCodingStandard.Functions.DisallowTrailingCommaInClosureUse

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained on a single line, then the last item MUST NOT have a
  trailing comma"
- **Fixable:** yes

Disallows a trailing comma in a closure's `use` list on one line.

**Good:**

```php
$logBoth = static function () use ($a, $b): void {
    log($a, $b);
};
```

**Bad:**

```php
$logBoth = static function () use ($a, $b,): void {
    log($a, $b);
};
```

**Codes:**

- `DisallowedTrailingComma`: a trailing comma in a `use` list on one line.

**Settings:**

| Property         | Default                   | Description                   |
| ---------------- | ------------------------- | ----------------------------- |
| `onlySingleLine` | `false` (`true` in Jumbo) | Check a list on one line only |

---

## SlevomatCodingStandard.Functions.DisallowTrailingCommaInDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If that list is contained on a single line, then the last item MUST NOT have a
  trailing comma"
- **Fixable:** yes

Disallows a trailing comma in a parameter list on one line. For a call, [`Jumbo.Functions.DisallowTrailingCommaInCall`](#jumbofunctionsdisallowtrailingcommaincall)
does the same.

**Good:**

```php
function logBoth(int $a, int $b): void {}
```

**Bad:**

```php
function logBoth(int $a, int $b,): void {}
```

**Codes:**

- `DisallowedTrailingComma`: a trailing comma in a parameter list on one line.

**Settings:**

| Property         | Default                   | Description                   |
| ---------------- | ------------------------- | ----------------------------- |
| `onlySingleLine` | `false` (`true` in Jumbo) | Check a list on one line only |

---

## SlevomatCodingStandard.Functions.FunctionLength

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Extra rule:** a long function is usually doing several jobs, and is clearer split into smaller ones. PER Coding
  Style 3.1 doesn't cover it.
- **Fixable:** no

Limits a function or method to 100 lines of code, not counting comments and blank lines.

**Good:**

```php
public function import(string $path): void
{
    $rows = $this->readRows($path);
    $this->validateRows($rows);
    $this->saveRows($rows);
}
```

**Bad,** with `// ...` standing for more than 100 lines of code:

```php
public function import(string $path): void
{
    $rows = [];
    // ...
}
```

**Codes:**

- `FunctionLength`: a function over the limit.

**Settings:**

| Property            | Default               | Description                                |
| ------------------- | --------------------- | ------------------------------------------ |
| `maxLinesLength`    | `20` (`100` in Jumbo) | The most lines of code a function may have |
| `includeComments`   | `false`               | Count lines with only a comment            |
| `includeWhitespace` | `false`               | Count blank lines                          |

> [!TIP]
> Like [the class limit](Classes.md#slevomatcodingstandardclassesclasslength), 100 is a ceiling, not a target. Lower it if your functions stay short.

---

## SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If the list is split across multiple lines, then the last item MUST have a trailing
  comma"
- **Fixable:** yes

Requires a trailing comma in a parameter list split over lines. For a call, [`Jumbo.Functions.RequireTrailingCommaInCall`](#jumbofunctionsrequiretrailingcommaincall)
does the same.

**Good:**

```php
function logShipment(
    string $originAddress,
    string $destinationAddress,
    DateTimeImmutable $departure,
    DateTimeImmutable $arrival,
): void {}
```

**Bad:**

```php
function logShipment(
    string $originAddress,
    string $destinationAddress,
    DateTimeImmutable $departure,
    DateTimeImmutable $arrival
): void {}
```

**Codes:**

- `MissingTrailingComma`: no trailing comma in a parameter list split over lines.

---

## Jumbo.Functions.ArrowFunctionSpacing

- **From:** Jumbo, new
- **PER-CS:** [7.1 Short Closures](https://www.php-fig.org/per/coding-style/#71-short-closures): "The `fn` keyword MUST NOT be succeeded by a space", "The `=>` symbol MUST be preceded
  and succeeded by a space", and when the expression is split, "the `=>` MUST be included on the second line"
- **Fixable:** yes, unless a comment follows `fn` on its line

Checks three things about an arrow function that [`SlevomatCodingStandard.Functions.ArrowFunctionDeclaration`](#slevomatcodingstandardfunctionsarrowfunctiondeclaration) doesn't.
The space before the `;` that ends it is [`Jumbo.WhiteSpace.SemicolonSpacing`](WhiteSpace.md#jumbowhitespacesemicolonspacing)'s.

- **No line break after `fn`.** The Slevomat sniff reports a space there, but its `allowMultiLine` setting, which lets
  `=>` start the next line, turns that check off for a line break.
- **No blank line before a wrapped `=>`**, as it goes on the second line.
- **One space before any other `=>`.** The Slevomat sniff's check never settles on a `=>` that starts the line after a
  comment, so Jumbo excludes it.

**Good:**

```php
$double = static fn(int $x): int => $x * 2;

$describe = static fn(Customer $customer, Subscription $subscription, DateTimeImmutable $renewalDate): string
    => "{$customer->name} renews {$subscription->name}";
```

**Bad:**

```php
$double = static fn(int $x): int

    => $x * 2;

$triple = static fn
(int $x): int => $x * 3;

$half = static fn(int $x): float=> $x / 2;
```

**Codes:**

- `LineBreakAfterFn`: a line break after `fn`.
- `BlankLineBeforeArrow`: a blank line before a wrapped `=>`.
- `SpaceBeforeArrow`: not one space before a `=>` on its line.

---

## Jumbo.Functions.DefaultValuesLast

- **From:** Jumbo, new
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "Method and function parameters with default values MUST go at the end
  of the argument list"
- **Fixable:** no

Requires parameters with default values to come after the required ones, in a function, method, closure, or arrow
function. A default before a required parameter can never be used, as the parameter can't be left out, and PHP warns
that it's treated as required. Each such default is reported, `null` included. A variadic parameter isn't required, so a
default may come before one.

It isn't fixable, as only the author knows which was meant: remove the default, or make the parameters after it optional
too. Moving the parameter would change the order every caller passes the arguments in.

A `null` default on a type that doesn't allow null, as in `string $name = null`, is left to
[`Jumbo.TypeHints.NullableTypeForNullDefaultValue`](TypeHints.md#jumbotypehintsnullabletypefornulldefaultvalue), which makes the type nullable. Once it's `?string $name = null`, it's
reported here.

It replaces `PEAR.Functions.ValidDefaultValue`.

**Good:**

```php
function greet(string $name, string $greeting = 'Hello'): string {}

function tag(string $label = 'none', string ...$names): string {}
```

**Bad:**

```php
function greet(string $greeting = 'Hello', string $name): string {}

function find(int|null $id = null, string $name): string {}
```

**Codes:**

- `NotAtEnd`: a default value before a required parameter.

---

## Jumbo.Functions.DisallowTrailingCommaInCall

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Functions.DisallowTrailingCommaInCall`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas), and [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls): "A single argument being split across multiple
  lines (as might be the case with a closure or array) does not constitute splitting the argument list itself"
- **Fixable:** yes

Disallows a trailing comma after a call's last argument, unless the argument list is split over lines. A list is split
when its first argument starts on the line after the `(`, its `)` is on a line of its own, or an argument starts on a
later line than the one before it ends. So in `foo([` ... `],);`, the list isn't split, and the comma isn't allowed.

When a comment follows the comma, as in `foo($a, /* Why. */);`, the fix removes only the comma.
[`Jumbo.Formatting.TrailingComma`](Formatting.md#jumboformattingtrailingcomma) applies the same rule to the arguments of an anonymous class, `clone()`, `exit()`, and
`die()`.

**Good:**

```php
$customer = createCustomer([
    'name' => $request->customerName(),
    'email' => $request->primaryEmailAddress(),
    'phone' => $request->primaryPhoneNumber(),
]);

$total = calculateTotalIncludingTax(
    $order->linesExcludingCancelledOnes(),
    $order->customer->taxRegion(),
    $this->config->roundingPrecision,
);
```

**Bad:**

```php
$customer = createCustomer([
    'name' => $request->customerName(),
    'email' => $request->primaryEmailAddress(),
    'phone' => $request->primaryPhoneNumber(),
],);

$total = sum($first, $second,);
```

**Codes:**

- `DisallowedTrailingComma`: a trailing comma after the last argument of a list that isn't split.

---

## Jumbo.Functions.FunctionCallLayout

- **From:** Jumbo, a subclass of `PSR2.Methods.FunctionCallSignature`, from PHP_CodeSniffer
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls): "there MUST NOT be a space between the method or function name and the
  opening parenthesis", no space just inside the parentheses, and "Argument lists MAY be split across multiple lines,
  where each subsequent line is indented once. When doing so, the first item in the list MUST be on the next line, and
  there MUST be only one argument per line"
- **Extra rule:** no blank line straight before the `)` of a split list (`BlankLineBeforeCloseBracket`), so no list
  starts or ends with one.
- **Fixable:** yes, apart from a space before the `(` with a comment in it

Checks a call's argument list: no space before the `(` or just inside the parentheses, and when it's split, the first
argument on the line after the `(`, one argument per line, each indented once, and the `)` on a line of its own.

It's named Layout, not Signature like its parent, as a function's signature is its declaration. It differs from the
PSR-2 sniff in these:

- **`clone()`,** which section 4.7 calls a function, is checked. Parentheses that may only group the object, as in
  `clone ($a)->b`, aren't an argument list.
- **A comment before the `(`,** as in `foo /* Why. */ ($a)`, is reported with no fix.
- **A `set` hook's parameter list,** as in `set (string $value)`, is skipped, as [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks) checks
  it.
- **A first-class callable split over lines,** as in `foo(` then `...` then `)`, is skipped, as
  [`Universal.WhiteSpace.FirstClassCallableSpacing`](WhiteSpace.md#universalwhitespacefirstclasscallablespacing) reports the split.
- **`require` and `include`,** and their `_once` forms, are skipped. They're language constructs, so the parentheses in
  `include ($a ? 'x' : 'y') . '.php';` only group an expression. PER has no rule for them.
- **An argument after a closure or `match` split over lines,** as in `foo(function () {` ... `},` then `$b);`, splits
  the list. Section 4.7 only exempts "A single argument being split across multiple lines".
- **A blank line between two arguments** is allowed, as section 2.3 allows blank lines "except where explicitly
  forbidden". One straight after the `(` is reported, as the first argument goes on the next line, and so is one
  straight before the `)`, as an extra rule. See [Blank Lines in a List](JudgementCalls.md#blank-lines-in-a-list). A comment that ends the `(` line, as in
  `foo( // Why.`, is part of that line, so a blank line after it is reported too.
- **A heredoc or nowdoc argument's closing marker** is left alone by the indent fix. [`Jumbo.Strings.HeredocLayout`](Strings.md#jumbostringsheredoclayout) moves
  it with the body.

PSR-12 turns off the PSR-2 sniff's `SpaceAfterCloseBracket` and `OpeningIndent` codes, so they're off here too.

**Good:**

```php
$customer = createCustomer([
    'name' => $request->customerName(),
    'email' => $request->primaryEmailAddress(),
    'phone' => $request->primaryPhoneNumber(),
]);

$total = calculateTotalIncludingTax(
    $order->linesExcludingCancelledOnes(),
    $order->customer->taxRegion(),
    $this->config->roundingPrecision,
);

$length = strlen(...);
```

**Bad:**

```php
$copy = clone ( $original );

$total = sum($first,
    $second);

$total = sum(
    $first, $second,
);
```

**Codes:**

- `SpaceBeforeOpenBracket`: a space before the `(`.
- `SpaceAfterOpenBracket` and `SpaceBeforeCloseBracket`: a space just inside the parentheses.
- `ContentAfterOpenBracket`: the first argument of a split list on the line with the `(`. The parent's
  `FirstArgumentPosition` is excluded, as `BlankLine` reports the same blank line after the `(`.
- `MultipleArguments`: more than one argument on a line, in a split list.
- `Indent`: a line of a split list not indented once.
- `CloseBracketLine`: the `)` of a split list not on its own line.
- `BlankLine`: a blank line straight after the `(`.
- `BlankLineBeforeCloseBracket`: a blank line straight before the `)`.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Functions.FunctionSignatureLayout

- **From:** Jumbo, new
- **Extra rule:** one right layout for each signature, so it reads the same everywhere. PER Coding Style 3.1 allows
  either, as [4.5](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters) says "Argument lists MAY be split across multiple lines".
- **Fixable:** yes, unless a comment or a property hook is in the way

Requires a function's, method's, closure's, or arrow function's signature to be on one line if it fits, and split if it
doesn't.

A signature runs from the start of its line to the end of its return type, or of its `use` list or `)` if there's none.
Its line must also hold a closure's ` {`, or the `;` of a method with no body. A function's or method's `{` isn't
counted, as it goes on the next line when the signature is on one line. Nor is an arrow function's `=>` and body, which
[`Jumbo.Formatting.ExpressionFormat`](Formatting.md#jumboformattingexpressionformat) lays out.

- **Joining:** a split signature that fits on one line is joined. A function's or method's `{` stays where it is, for
  [`MultiLineFunctionDeclaration`](#jumbofunctionsmultilinefunctiondeclaration) to move to the next line. One with a comment, a heredoc or nowdoc, a multi-line string,
  or a promoted property's hook is left as it is.
- **Splitting:** a signature too long for its line is split, each parameter on its own line, indented once, with a
  trailing comma. Then comes `)` with the rest of the signature, and a function's or method's `{` after it.
- **A closure with parameters and a `use` list** splits the wider list, with more characters between its parentheses, if
  every line then fits. Otherwise it splits the other list, if every line then fits, and otherwise both. On a tie, the
  parameters are wider.
- **Not fixed:** a signature on one line with a comment or a property hook in it is reported, but not split. One with
  nothing to split, such as `function veryLongName(): void`, is left to [`Jumbo.Files.LineLength`](Files.md#jumbofileslinelength).

A split signature too long for one line is left as it is, for [`Jumbo.Functions.MultiLineFunctionDeclaration`](#jumbofunctionsmultilinefunctiondeclaration) to check
its layout. A property hook's parameter list is checked by [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks).

**Good:**

```php
function total(int $price, int $quantity): int
{
    return $price * $quantity;
}

function describeShipment(
    string $origin,
    string $destination,
    DateTimeImmutable $departure,
    DateTimeImmutable $arrival,
): string {
    return "{$origin} to {$destination}";
}

$format = static function (
    string $messageTemplate,
    string $replacementValue,
    bool $escapeHtml,
) use ($locale, $fallbackLocale): string {
    $message = translate($messageTemplate, $replacementValue, $locale, $fallbackLocale);

    return $escapeHtml ? htmlspecialchars($message) : $message;
};
```

**Bad:**

```php
function total(
    int $price,
    int $quantity,
): int {
    return $price * $quantity;
}

function describeShipment(string $origin, string $destination, DateTimeImmutable $departure, DateTimeImmutable $arrival): string
{
    return "{$origin} to {$destination}";
}

$format = static function (string $messageTemplate, string $replacementValue, bool $escapeHtml) use ($locale, $fallbackLocale): string {
    $message = translate($messageTemplate, $replacementValue, $locale, $fallbackLocale);

    return $escapeHtml ? htmlspecialchars($message) : $message;
};
```

**Codes:**

- `ShouldBeSingleLine`: a split signature that fits on one line.
- `ShouldBeMultiLine`: a warning for a signature on one line that's too long, as the line length is a soft limit.

**Settings:**

| Property        | Default | Description                              |
| --------------- | ------- | ---------------------------------------- |
| `maxLineLength` | `120`   | The longest line a signature may make    |
| `indent`        | `4`     | The number of spaces in one indent level |

---

## Jumbo.Functions.MultiLineFunctionDeclaration

- **From:** Jumbo, a subclass of `Squiz.Functions.MultiLineFunctionDeclaration`, from PHP_CodeSniffer
- **PER-CS:** [4.4 Methods and Functions](https://www.php-fig.org/per/coding-style/#44-methods-and-functions): "The opening brace MUST go on its own line", and "Method and function names
  MUST NOT be declared with space after the method name", [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): when split, "the first
  item in the list MUST be on the next line, and there MUST be only one argument per line", and [7. Closures](https://www.php-fig.org/per/coding-style/#7-closures): they "MUST
  be declared with a space after the `function` keyword, and a space before and after the `use` keyword"
- **Extra rule:** no blank line straight before the `)` of a split parameter list or `use` list
  (`BlankLineBeforeCloseBracket`), so no list starts or ends with one.
- **Fixable:** yes

Checks the layout of a function, method, closure, or arrow function declaration: the spacing around `function` and
`use`, the space before the `(`, where the `{` goes, and a parameter list or `use` list split over lines. It differs
from the Squiz sniff, which it replaces, in these:

- **An empty body written as `{}`** on one line, as in `function reset(): void {}`, is allowed, as sections 4.4 and 7
  ask for it. [`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody) checks it.
- **A blank line between two parameters** is allowed, as section 2.3 allows blank lines, and section 12.4's example has
  one. One straight after the `(`, or after a parameter's attributes, which section 12.2 forbids, is reported, and so is
  one straight before the `)`, as an extra rule. See [Blank Lines in a List](JudgementCalls.md#blank-lines-in-a-list). A comment that ends the `(` line is part of
  that line, so a blank line after it is reported too.
- **A default value wrapped at an operator,** as in `string $name = 'a'` then `. 'b',`, continues its parameter, so
  section 6.4 indents it once more. This sniff checks only a line that starts a parameter, a `use` variable, or their
  attributes, and each closing parenthesis. A continuation line is left to [`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement).
- **A list split only by an attribute,** as in `function a(#[Sensitive]` then `$password)`, is split, so the first
  parameter goes on the line after `(`.
- **A list on one line beside a split one,** as in `function (` and its parameters, then `) use ($locale, $fallback) {`,
  is allowed, as sections 4.5 and 7 ask for one item per line only in a split list.
- **A comment after the `{`,** as in `function () { // Why.`, is allowed.
- **An arrow function's split parameter list** is checked, as section 7.1 says an arrow function follows a closure's
  rules: the first parameter on the line after `fn(`, one per line, each indented once, and the `)` on its own line.
- **A promoted parameter's hook list split over lines** is left alone, as [`Jumbo.Classes.PropertyHooks`](Classes.md#jumboclassespropertyhooks) reports it.
- **A closure's `use` on the line after the `)`** is joined to the `)`'s line.

**Good:**

```php
function describeShipment(
    string $originAddress,
    string $destinationAddress,

    DateTimeImmutable $departure,
    DateTimeImmutable $arrival,
): string {
    return "{$originAddress} to {$destinationAddress}";
}

$addTwice = static function (int $a) use ($b): int {
    $a += $b;

    return $a + $b;
};
```

**Bad:**

```php
function process(int $first) {
    return $first;
}

function combine(

    int $first,
    int $second,
)
{
    return $first;
}

function split(int $first,
    int $second) {}

$addTwice = static function (int $a)
    use ($b): int {
    $a += $b;

    return $a + $b;
};
```

**Codes:**

- `BraceOnSameLine`: a function's or method's `{` on the line with its signature, when the signature is on one line.
- `NewlineBeforeOpenBrace`: the `{` not on the `)` line, when the parameter list is split.
- `ContentAfterBrace`: code after the `{` on its line.
- `BraceOnNewLine`: a closure's `{` not on the line with its signature.
- `SpaceBeforeOpenBrace`: not one space before the `{` of a split declaration.
- `SpaceBeforeOpenParen`: a space between a function's or method's name and its `(`.
- `SpaceBeforeSemicolon`: a space before the `;` of a method with no body.
- `SpaceAfterFunction`: not one space after a closure's `function`.
- `SpaceBeforeUse` and `SpaceAfterUse`: not one space each side of a closure's `use`.
- `FirstParamSpacing`: the first parameter of a split list not on the line after the `(`.
- `OneParamPerLine`: more than one parameter on a line, in a split list.
- `CloseBracketLine`: the `)` of a split list not on its own line.
- `UseFirstParamSpacing`, `UseOneParamPerLine`, and `UseCloseBracketLine`: the same as the three codes above, for a
  split `use` list.
- `CloseBracketNewLine`: a line break before the `)` of an empty parameter list.
- `ParameterIndent`: a line that starts a parameter, or a closing parenthesis, not indented as it should be.
- `BlankLine`: a blank line straight after the `(`, or after a parameter's attributes.
- `BlankLineBeforeCloseBracket`: a blank line straight before the `)`.

**Settings:**

| Property | Default | Description                              |
| -------- | ------- | ---------------------------------------- |
| `indent` | `4`     | The number of spaces in one indent level |

---

## Jumbo.Functions.NamedArgumentSpacing

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Functions.NamedArgumentSpacing`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [4.7 Method and Function Calls](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls): "there MUST NOT be a space between the argument name and colon, and there
  MUST be a single space between the colon and the argument value"
- **Fixable:** yes, unless a comment is before the `:`

Requires no space before a named argument's `:`, and one space after it. A comment before the `:` is reported without a
fix.

**Good:**

```php
$user = find(id: 5);
```

**Bad:**

```php
$user = find(id : 5);
$user = find(id:5);
```

**Codes:**

- `WhitespaceBeforeColon`: a space before the `:`.
- `NoWhitespaceAfterColon`: not one space after the `:`.

---

## Jumbo.Functions.NullableTypeDeclaration

- **From:** Jumbo, a subclass of `PSR12.Functions.NullableTypeDeclaration`, from PHP_CodeSniffer
- **PER-CS:** [4.5 Method and Function Parameters](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters): "there MUST NOT be a space between the question mark and the type"
- **Fixable:** yes, unless a comment comes after the `?`

Disallows a space between the `?` of a nullable type and the type, wherever a type can appear. That includes a `set`
hook's parameter, which the PSR-12 sniff misses.

**Good:**

```php
class Counter
{
    public ?int $count {
        set(?int $value) => $value;
    }
}
```

**Bad:**

```php
class Counter
{
    public ? int $count {
        set(? int $value) => $value;
    }
}
```

**Codes:**

- `WhitespaceFound`: a space after a nullable type's `?`.
- `UnexpectedCharactersFound`: a comment after a nullable type's `?`. Not fixed.

---

## Jumbo.Functions.RequireArrowFunction

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Functions.RequireArrowFunction`, from [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [7 Closures](https://www.php-fig.org/per/coding-style/#7-closures): "If possible, empty-body closures SHOULD be replaced with arrow functions"
- **Extra rule:** an arrow function for a closure whose body is only a `return` too, where that keeps its meaning, as an
  error (`checkEmptyOnly` set to `false`), as it's shorter, and reads as the one value it gives.
- **Fixable:** yes, unless a comment is in a part the fix would remove

Requires an arrow function in place of an empty closure, as in `fn() => null`. It's a warning, as section 7 says SHOULD.
See [Empty Closures and Arrow Functions](JudgementCalls.md#empty-closures-and-arrow-functions).

It isn't always possible, so these are left alone:

- A closure with a `void` or `never` return type, as an arrow function always returns a value.
- A closure that returns by reference.
- A closure with a variable by reference in its `use` list. Binding one creates the variable in the scope around the
  closure, even when the body is empty, and an arrow function captures by value.
- A closure in a constant expression: a constant's value, a property's or parameter's default, an attribute's argument,
  or a static variable's value. PHP allows a closure there, but not an arrow function.

The fix drops a `use` list, as an empty body doesn't use it, so `function (int $a) use ($b) {}` becomes
`fn(int $a) => null`. A closure with a comment before its body is reported but not fixed.

A converted closure with an operator before or after it goes in parentheses, as in `$a ?? (fn() => null)`. Anything
beside the closure counts as an operator, apart from an assignment, an opening bracket, a comma, a `=>`, `return`,
`yield`, or a named argument's `:` before it, and a `;`, a comma, or a closing bracket after it. See
[Parentheses Around a Converted Closure](JudgementCalls.md#parentheses-around-a-converted-closure).

With `checkEmptyOnly` off, as Jumbo sets it, a closure whose body is only a `return` must be an arrow function too.
That's an error. The Slevomat sniff converts any such closure, which can change its meaning or break it:

- An arrow function captures every outer variable it uses, so `function () { return $x; }`, which doesn't see an outer
  `$x`, would start returning it.
- A bare `return;` becomes `fn() =>`, which PHP rejects.

So the subclass only converts one whose `return` has an expression and nothing after it, where every variable in the
expression, strings included, is a parameter, a `use` variable, `$this`, a superglobal, or a static property's name, as
in `self::$items`. A closure nested in the expression counts only its `use` list. An expression that can reach a
variable by its name, with `compact()`, `extract()`, `get_defined_vars()`, `eval()`, `include`, `require`, or a variable
variable, or with a nested arrow function, is never treated as safe.

**Good:**

```php
$noop = static fn() => null;

$handler = $custom ?? (static fn() => null);

// An arrow function can't be void.
$run = static function (): void {};
```

**Bad:**

```php
$noop = static function () {};

$handler = $custom ?? static function () {};

$double = static function (int $x): int {
    return $x * 2;
};
```

**Codes:**

- `EmptyClosure`: a warning for an empty closure that could be an arrow function.
- `RequiredArrowFunction`: a closure that only returns, and could be an arrow function. Only with `checkEmptyOnly` off.

**Settings:**

| Property         | Default                   | Description                                            |
| ---------------- | ------------------------- | ------------------------------------------------------ |
| `checkEmptyOnly` | `true` (`false` in Jumbo) | Only check an empty closure, not one that only returns |

---

## Jumbo.Functions.RequireTrailingCommaInCall

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Functions.RequireTrailingCommaInCall`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If the list is split across multiple lines, then the last item MUST have a trailing
  comma"
- **Fixable:** yes

Requires a trailing comma after the last argument of a call split over lines.

A first-class callable split over lines is skipped, as a comma after its `...` is a parse error.
[`Universal.WhiteSpace.FirstClassCallableSpacing`](WhiteSpace.md#universalwhitespacefirstclasscallablespacing) reports the split, and fixes it to `foo(...)`.

**Good:**

```php
$total = calculateTotalIncludingTax(
    $order->linesExcludingCancelledOnes(),
    $order->customer->taxRegion(),
    $this->config->roundingPrecision,
);
```

**Bad:**

```php
$total = calculateTotalIncludingTax(
    $order->linesExcludingCancelledOnes(),
    $order->customer->taxRegion(),
    $this->config->roundingPrecision
);
```

**Codes:**

- `MissingTrailingComma`: no trailing comma after the last argument of a split call.

---

## Jumbo.Functions.RequireTrailingCommaInClosureUse

- **From:** Jumbo, new. It replaces `SlevomatCodingStandard.Functions.RequireTrailingCommaInClosureUse`.
- **PER-CS:** [2.6 Trailing Commas](https://www.php-fig.org/per/coding-style/#26-trailing-commas): "If the list is split across multiple lines, then the last item MUST have a trailing
  comma"
- **Fixable:** yes

Requires a trailing comma after the last variable in a closure's `use` list split over lines. A comment after the last
comma, as in `$second, // Why.`, is allowed.

**Good:**

```php
$register = static function (CustomerRegistrationRequest $request) use (
    $customerRepository,
    $welcomeMailer,
    $auditLogger,
    $configuration, // Read when the closure runs.
): void {
    $customer = $customerRepository->register($request);
    $welcomeMailer->send($customer);
};
```

**Bad:**

```php
$register = static function (CustomerRegistrationRequest $request) use (
    $customerRepository,
    $welcomeMailer,
    $auditLogger,
    $configuration
): void {
    $customer = $customerRepository->register($request);
    $welcomeMailer->send($customer);
};
```

**Codes:**

- `MissingTrailingComma`: no trailing comma in a `use` list split over lines.

---

## Jumbo.Functions.StrictCall

- **From:** Jumbo, new. It replaces `SlevomatCodingStandard.Functions.StrictCall`, which missed `strict: false`, and a
  call with a `match` in it.
- **Extra rule:** catches a likely bug. PER Coding Style 3.1 doesn't cover it.
- **Fixable:** no, as turning on strict comparison can change the result

Requires the strict argument, set to `true`, in a call to `in_array()`, `array_search()`, `array_keys()`, or
`base64_decode()`. Without it, `in_array('1e1', ['10'])` is `true`. The argument may be named, as `strict: true`. A call
with an unpacked argument, as in `in_array(...$arguments)`, is skipped.

**Good:**

```php
$found = in_array($value, $values, true);
```

**Bad:**

```php
$found = in_array($value, $values);
$found = in_array($value, $values, false);
```

**Codes:**

- `StrictParameterMissing`: no strict argument.
- `NonStrictComparison`: the strict argument set to `false`.
