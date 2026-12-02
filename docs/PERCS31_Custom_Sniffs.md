# PERCS31 Custom Sniffs

The sniffs written for the [PERCS31](PERCS31/Index.md) standard. Each one fills a gap in the [inherited sniffs](PERCS31_Inherited_Sniffs.md), or replaces an inherited
sniff that conflicts with PER Coding Style. Each section gives the reason.

| Sniff                                                      | Checks                                                                  | Fixable |
|------------------------------------------------------------|-------------------------------------------------------------------------|---------|
| `PERCS31.Arrays.ArrayBracketSpacing`                       | No blank line after a multi-line array's `[`, or before its `]`         | Yes     |
| `PERCS31.Arrays.MultiLineArrayLayout`                      | A multi-line array's `[` not on its own line, and a value per line      | Yes     |
| `PERCS31.Attributes.AttributeLayout`                       | An attribute on its own line, and one per block in a split block        | Yes     |
| `PERCS31.Attributes.DisallowMultipleAttributesPerLine`     | Separate attribute blocks on separate lines                             | Yes     |
| `PERCS31.Classes.AnonClassLayout`                          | The space before an anonymous class's `{` and `extends`                 | Yes     |
| `PERCS31.Classes.ClassDeclaration`                         | Class declarations, allowing an empty body as `{}`                      | Yes     |
| `PERCS31.Classes.ClassInstantiationParentheses`            | No `(new Foo())->bar()`, and an argument list after `new (...)`         | Yes     |
| `PERCS31.Classes.ConstantDeclaration`                      | One constant per statement, and one space after `const` and `case`      | Yes     |
| `PERCS31.Classes.MemberVisibility`                         | A visibility on every member, no `var`, and `private` in an enum        | Mostly  |
| `PERCS31.Classes.PropertyDeclaration`                      | No leading `_` on a property, and one space after its type              | Partly  |
| `PERCS31.Classes.PropertyHooks`                            | A hook list's layout, `get` first, and a promoted parameter's hooks     | Partly  |
| `PERCS31.Classes.TraitUseBlock`                            | A trait's `as` clause spacing, and its conflict block's lines           | Yes     |
| `PERCS31.ControlStructures.BodyOnNextLine`                 | A structure's body on the line after its `{`, allowing `{}`             | Yes     |
| `PERCS31.ControlStructures.CatchVariableSpacing`           | One space between a `catch`'s type and its variable                     | Yes     |
| `PERCS31.ControlStructures.ControlStructureEmptyStatement` | Braces on a structure with no body, `else` included                     | Yes     |
| `PERCS31.ControlStructures.ControlStructureSpacing`        | The parentheses, with no split rule for `foreach` or `match`            | Yes     |
| `PERCS31.ControlStructures.ForEachSpacing`                 | A space or line break each side of a `foreach`'s `as` and `=>`          | Yes     |
| `PERCS31.ControlStructures.MatchArmPlacement`              | Each `match` arm, and each split condition, starts a line               | Yes     |
| `PERCS31.ControlStructures.SwitchDeclaration`              | `switch` rules, with a `break` in the last case                         | Yes     |
| `PERCS31.Files.DeclareStatement`                           | No spaces in `declare(...)`, with one directive or several              | Yes     |
| `PERCS31.Files.Encoding`                                   | A file is encoded in UTF-8                                              | No      |
| `PERCS31.Files.FileHeader`                                 | The file header, allowing `<?php declare(...) ?>` above markup          | Yes     |
| `PERCS31.Files.LineEndings`                                | Every line ends in LF, with a CR in a value escaped                     | Mostly  |
| `PERCS31.Formatting.AfterClosingBrace`                     | No statement after a `}`, or comment after a class's or function's      | Partly  |
| `PERCS31.Formatting.DisallowMultipleStatements`            | One statement per line, allowing `{ get; set; }`                        | Yes     |
| `PERCS31.Formatting.EmptyBody`                             | An empty class, function, closure or anonymous class body is `{}`       | Yes     |
| `PERCS31.Formatting.ExpressionFormat`                      | An expression too long for its line is split at its loosest operators   | Yes     |
| `PERCS31.Formatting.MethodChaining`                        | A split chain's first method, its `->` and their indent                 | Yes     |
| `PERCS31.Formatting.TrailingComma`                         | Trailing commas in `match`, compound namespace, `list()` and some calls | Yes     |
| `PERCS31.Functions.ArrowFunctionSpacing`                   | An arrow function's `;`, the line after `fn`, and a wrapped `=>`        | Yes     |
| `PERCS31.Functions.DisallowTrailingCommaInCall`            | No trailing comma in a call, unless the argument list is split          | Yes     |
| `PERCS31.Functions.FunctionCallLayout`                     | A call's argument list, including `clone()`'s                           | Yes     |
| `PERCS31.Functions.MultiLineFunctionDeclaration`           | Function, closure and `fn` declarations, allowing `{}` bodies           | Yes     |
| `PERCS31.Functions.NullableTypeDeclaration`                | No space after the `?` of a nullable type, in any position              | Yes     |
| `PERCS31.Functions.RequireTrailingCommaInCall`             | A trailing comma in a split call, but not after `foo(...)`'s `...`      | Yes     |
| `PERCS31.Namespaces.CompoundNamespaceLayout`               | A compound namespace's layout: on one line, or one name per line        | Yes     |
| `PERCS31.NamingConventions.AcronymCasing`                  | A warning for an acronym in capitals in a name                          | No      |
| `PERCS31.NamingConventions.ValidClassName`                 | Classes, interfaces, traits and enums in PascalCase                     | No      |
| `PERCS31.NamingConventions.ValidConstantName`              | Constants in UPPER_CASE, or PascalCase in an enum, with no `_` prefix   | No      |
| `PERCS31.NamingConventions.ValidEnumCaseName`              | Enum cases in PascalCase                                                | No      |
| `PERCS31.Operators.OperatorPlacement`                      | A wrapped operator starts its line, and a split ternary takes three     | Yes     |
| `PERCS31.Operators.OperatorSpacing`                        | At least one space around binary operators, including `\|>`             | Yes     |
| `PERCS31.Operators.UnaryOperatorSpacing`                   | No whitespace after a reference `&`                                     | Yes     |
| `PERCS31.PHP.CanonicalTypes`                               | Short type names, and types in lower case, in code and doc comments     | Yes     |
| `PERCS31.PHP.LowerCaseKeyword`                             | Keywords in lower case, including a property hook's `get` or `set`      | Yes     |
| `PERCS31.PHP.RequireCloneParentheses`                      | A warning for `clone $a`, or `clone($a)->b`, not `clone($a)`            | Yes     |
| `PERCS31.Strings.HeredocLayout`                            | Where a heredoc or nowdoc begins, and its indentation                   | Yes     |
| `PERCS31.TypeHints.CompoundType`                           | A compound type's spacing and split lines, and `null` last              | Yes     |
| `PERCS31.WhiteSpace.ArrowSpacing`                          | The space around `=>` in `match` arms and arrays                        | Yes     |
| `PERCS31.WhiteSpace.ConsistentIndent`                      | No line indented further than its scope, after a statement              | Yes     |
| `PERCS31.WhiteSpace.LanguageConstructSpacing`              | One space after `new`, `return`, `echo` and others, with no line break  | Yes     |
| `PERCS31.WhiteSpace.ObjectOperatorSpacing`                 | No white space around `->`, `?->` and `::`                              | Yes     |
| `PERCS31.WhiteSpace.ScopeClosingBrace`                     | A closing brace on its own line, allowing `{}`                          | Yes     |
| `PERCS31.WhiteSpace.ScopeIndent`                           | Indentation, including property hooks and anonymous classes             | Yes     |

## PERCS31.Arrays.ArrayBracketSpacing

Disallows a blank line after the opening bracket of a multi-line array, and before its closing bracket. This extends
`PhpCollective.Arrays.ArrayBracketSpacing`, from [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer).

**Why:** [PER Coding Style 3.1, Section 11](https://www.php-fig.org/per/coding-style/#11-arrays) says the closing bracket MUST be on the next line after the last value.
`Generic.Arrays.ArrayIndent` only checks that it starts a line.

Section 11 also says the first value MUST be on the next line after the opening bracket. The parent has no check for
that end, so this subclass reports a blank line there, as `BlankLineAfterOpener`. A comment counts as the first thing in
the array, so a blank line after a comment on the bracket's line isn't reported.

It also skips a destructuring assignment, which isn't an array declaration, so section 2.3 allows the blank line.

**Auto-fixable:** yes, except a blank line before the closing bracket that follows a comment.

**Good:**

```php
$values = [
    1,
    2,
];
```

**Bad:**

```php
$values = [
    1,
    2,

];
```

---

## PERCS31.Arrays.MultiLineArrayLayout

Checks the layout of a multi-line array: its opening bracket isn't on a line of its own, and each value starts a line.

**The opening bracket.** It can't be on a line of its own, e.g. after `=` or `return`, reported as `OwnLine`. These are
allowed, as each has to start a line:

- An element of a multi-line array.
- An argument in an argument list, including an attribute's.
- A condition of a `match` arm.
- The first condition of a split `if`, `elseif`, `while`, `switch` or `for`.
- A destructuring assignment such as `[$a, $b] = pair();` split over lines.

**Why:** [PER Coding Style 3.1, Section 11](https://www.php-fig.org/per/coding-style/#11-arrays) says the opening bracket of a multi-line array MUST NOT be on its own line.
PER's own example puts a nested array's `[` on its own line, hence the first exception. [Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) puts each argument
of a split argument list on its own line, hence the second, and a `match` arm starts a line too. Sections 5.1 to 5.4 put
the first condition of a split control structure on the line after the `(`, hence the fourth. A `foreach` and a `match`
have no such rule, so `foreach ([` and `match ([` are required, unless `splitForeachAndMatch` is on, as it is in [Jumbo](Jumbo/Index.md),
which gives both the split rule. No inherited sniff checks it.

**The values.** Each value starts on a new line, including the first, reported as `ValueNoNewline`. Section 11 says that
when an array is split across lines, the first value MUST be on the next line, and there MUST be only one value per
line.

This replaces `Squiz.Arrays.ArrayDeclaration`'s `ValueNoNewline` check, which only looks at an array with two or more
values and no keys. This sniff also checks an array with one value, and one that mixes keyed and unkeyed values, as in
`'a' => 1, 2,`, which no Squiz check covers. An array whose values all have keys is left to the Squiz sniff's
`IndexNoNewline` check.

The Squiz check also reads an attribute on a value as an earlier value on the line, so it reports
`#[Pure] static fn() => 1,` though it's on a line of its own. PER doesn't say where a closure's attribute goes, and the
attribute is part of the value. A subclass can't fix this, as the check is in the middle of the Squiz sniff's
`processMultiLineArray()`.

**Auto-fixable:** yes. The fix moves the `[` to the end of the previous line, or starts the value on a new line, and
`Generic.Arrays.ArrayIndent` then indents the elements. A `[` after a comment is left to a person.

**Good:**

```php
$response = $client->post([
    'name' => $customer->fullName(),
    'email' => $customer->primaryEmailAddress(),
    'message' => 'Thanks for signing up. Your account is now active.',
]);

$response = $client->post(
    '/customers/welcome',
    [
        'name' => $customer->fullName(),
        'email' => $customer->primaryEmailAddress(),
        'message' => 'Thanks for signing up. Your account is now active.',
    ],
);

$rows = [
    [
        'id' => 1,
        'name' => 'Alice Example',
        'email' => 'alice@example.com',
        'team' => 'Platform Engineering',
        'role' => 'Administrator',
    ],
];

$handlers = [
    #[Pure] static fn(int $x): int => $x,
    #[Pure] static fn(int $x): int => $x * 2,
];
```

**Bad:**

```php
$payload =
    [
        'name' => $customer->fullName(),
        'email' => $customer->primaryEmailAddress(),
        'message' => 'Thanks for signing up. Your account is now active.',
    ];

$values = [1,
    2, 3,
];
```

**Configuration:**

| Property               | Type | Default | Description                                                                |
| ---------------------- | ---- | ------- | -------------------------------------------------------------------------- |
| `splitForeachAndMatch` | bool | false   | Let an array that starts a split `foreach` or `match` header start a line. |

---

## PERCS31.Attributes.AttributeLayout

Checks the layout of attribute blocks: where each goes, and that a block split over lines holds one attribute.

An attribute must be on the line before its target, as [PER Coding Style 3.1, Section 12.2](https://www.php-fig.org/per/coding-style/#122-placement) requires. The exception is a
parameter in a single-line parameter list, whose attribute must be inline.

The attribute must have that line to itself. One that follows other code on its line, as in
`public int $a = 1; #[Deprecated]`, is reported as `NotOnOwnLine`, and the fix starts a new line before it. That covers
the same targets as an attribute on its target's line: the ones section 12.2 lists, an enum case, and a hook with a body
in braces.

A closure or arrow function isn't a structure in section 12.2's list. As a call's argument, its attribute follows the
rule for a parameter:

- **Argument list on one line:** inline, after a single space, e.g. `array_map(#[Pure] static fn($x) => $x, $items)`. A
  closure split over lines doesn't split the list, as [section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says, so
  `usort($items, #[Pure] static function ($a, $b) {` keeps its attribute inline.
- **Argument list split:** on its own line before the closure, indented the same.

A named argument's closure keeps its attribute inline, even in a split list, as `callback: #[Pure] function () {`.
Section 4.7 requires a single space between the colon and the value, and PHP doesn't allow the attribute before the
name.

Anywhere else, such as in an assignment or an array, PER says nothing about where the attribute goes, so it may be on
the closure's line or the line before. Only two things are checked there:

- An attribute on the closure's line is followed by a single space, so `$a = #[Pure]  fn() => 1;` is reported.
- Two or more blocks go on lines of their own, with the closure on the line after them.

An enum case isn't in section 12.2's list either. It's treated as a constant, so its attribute goes on the line before,
and `#[Label] case Active;` is reported, and fixed. Nor is a property hook:

- **A hook with a body in braces** is laid out like a method, so its attribute goes on the line before. `#[Label] get {`
  is reported, and fixed.
- **A short hook, or one with no body,** fits on a line, so `#[Label] get => 'a';` and `#[Label] get;` pass, as does the
  attribute on the line before.

A hook's parameter follows the parameter rule.

With two or more attribute blocks, the target goes on the line after them, as each block must be on its own line. So
`#[A] #[B] case X;` becomes three lines. [`PERCS31.Attributes.DisallowMultipleAttributesPerLine`](#percs31attributesdisallowmultipleattributesperline) puts each block on its
own line. One block holding several attributes can stay inline on a short hook, as in `#[A, B] get => 'a';`.

A single-line parameter or argument list is the exception, as section 12.2 only separates blocks "in a multi-line
context". There, two or more blocks stay inline, each followed by a single space, so `function f(#[A] #[B] int $c) {}`
passes, and `function f(#[A]  #[B] int $c) {}` is reported and fixed.

When code comes before the blocks on their line, the blocks after the first, and the target, are indented one level
more, as a continuation of the statement:

```php
$pure = #[A]
    #[B]
    static fn($x) => $x;
```

On a short hook, or a closure outside a call, an attribute on its target's line is followed by a single space, as
section 12.2 requires for a parameter in a single-line list. So `#[Label]  get => 'a';` is reported, and fixed.

**Why:** `SlevomatCodingStandard.Attributes.AttributeAndTargetSpacing` covers some of this, but its only option for an
attribute on its target's line, `allowOnSameLine`, is all or nothing, and its fix for a blank line deletes a comment
between the attribute and its target. So this sniff checks placement itself, and the PERCS31 ruleset doesn't use the
Slevomat sniff.

An attribute on an anonymous class follows [PER Coding Style 3.1, Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) instead. The attributes start on the line
after `new`, indented once, with `class`, or `readonly class`, on the line after them at the same indent.
`PERCS31.WhiteSpace.ScopeIndent` then indents the class body from `class`. A comment may come between `new` and the
first attribute, but a blank line may not.

It also reports a blank line between a docblock and the attributes after it, between two attribute blocks, or between
the last attribute and its target, and anything but a single space between an attribute and its parameter on the same
line, as section 12.2 requires. A blank line between a parameter and the next parameter's attributes is allowed, as 12.2
also says.

A comment between an attribute and its target is reported too, as `CommentBeforeTarget`, as the attributes go
immediately prior to the structure. That includes a comment between two attribute blocks, which is between the first one
and its target, and a comment on the same line, as in `#[A] /* Why. */ #[B] int $a`. A comment at the end of an
attribute's line, as in `#[Override] // Stringable`, is fine. Section 12.2 only says "prior to the parameter", but a
comment before a parameter is reported too.

**A block split over lines.** Several attributes in one block that spans more than one line are reported as `Joined`. A
block on one line, such as `#[Attribute, AllowDynamicProperties]`, is allowed. [PER Coding Style 3.1, Section 12.3](https://www.php-fig.org/per/coding-style/#123-compound-attributes) allows
several attributes in one block, but says that if the list is split into multiple lines, the attributes MUST be in
separate blocks. `SlevomatCodingStandard.Attributes.DisallowAttributesJoining` disallows joining altogether, and its fix
leaves a block written over several lines in a poor layout, so it isn't used.

**Auto-fixable:** yes, unless a comment is between the attribute and its target, or in a joined block. For an anonymous
class, the fix puts each attribute block on its own line. For a joined block, it puts each attribute in its own block,
on its own line.

**Good:**

```php
#[Attribute]
final class Session implements Authenticator
{
    #[Override]
    public function login(#[SensitiveParameter] string $password): bool
    {
        // ...
    }

    public function connect(
        string $host,
        #[SensitiveParameter]
        string $password,
    ): void {
        // ...
    }
}

$handler = new
    #[Attribute]
    class {
        public int $retries = 3;
    };

#[Attribute, AllowDynamicProperties]
final class Marker {}

#[Attribute(Attribute::TARGET_METHOD)]
#[AllowDynamicProperties]
final class MethodMarker {}
```

**Bad:**

```php
#[Attribute] final class Session implements Authenticator
{
    #[Override] public function login(#[SensitiveParameter] string $password): bool
    {
        // ...
    }

    public function connect(
        string $host,
        #[SensitiveParameter] string $password,
    ): void {
        // ...
    }
}

$handler = new #[Attribute] class {
    public int $retries = 3;
};

#[
    Attribute(Attribute::TARGET_METHOD),
    AllowDynamicProperties,
]
final class MethodMarker {}
```

---

## PERCS31.Attributes.DisallowMultipleAttributesPerLine

Requires separate attribute blocks on separate lines. This replaces
`SlevomatCodingStandard.Attributes.DisallowMultipleAttributesPerLine`, which it extends.

**Why:** [PER Coding Style 3.1, Section 12.2](https://www.php-fig.org/per/coding-style/#122-placement) says two separate attribute blocks MUST be on separate lines. The Slevomat
sniff checks this, with three problems:

- It reports blocks in a single-line parameter or argument list, as in `function f(#[A] #[B] int $c) {}`. Section 12.2
  only separates blocks "in a multi-line context", and requires a parameter's attribute inline in a single-line list, so
  this sniff skips that case. [`AttributeLayout`](#percs31attributesattributelayout) checks the single space after each block.
- It misses blocks on a property hook, as PHP_CodeSniffer doesn't know about hooks. This sniff reports them.
- When code comes before the blocks on their line, as in `$pure = #[A] #[B]`, its fix lines the next block up with the
  line. This sniff indents it one level more, as a continuation of the statement.

**Auto-fixable:** yes, unless there's a comment between the blocks.

**Good:**

```php
#[A]
#[B]
final class Marker {}
```

**Bad:**

```php
#[A] #[B]
final class Marker {}
```

---

## PERCS31.Classes.AnonClassLayout

Checks the spacing of an anonymous class's declaration: one space before its opening brace when it's on the
declaration's line, nothing after the brace on its line, and one space between its arguments and `extends` or
`implements`. This extends `Generic.Classes.OpeningBraceSameLine`, but has a name of its own, as the last check isn't
about the brace.

**Why:** [PER Coding Style 3.1, Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says anonymous classes MUST follow the same guidelines as closures, and its
examples show one space before the brace, and the body on the next line. `PSR12.Classes.AnonClassDeclaration` only
checks which line the brace is on. The Generic sniff makes both checks, but only for a class, interface, trait or enum,
and has no property to add to those. So this subclass registers an anonymous class instead.

Section 8's example writes `new class ($a) extends \Foo`, with one space after the arguments.
`PSR12.Classes.AnonClassDeclaration` reports more than one space there, but not none, so this sniff reports
`new class ($a)extends Foo`, as `SpaceAfterArguments`. See [After the Arguments](PERCS31/PER-CS_3.1_Judgement_Calls.md#after-the-arguments).

The parent also requires the brace on the declaration's line, as `BraceOnNewLine`. Section 8 allows the next line, and
requires it after a wrapped list of interfaces, so the ruleset excludes that code. An empty body, `{}`, is left to
[PERCS31.Formatting.EmptyBody](#percs31formattingemptybody). A comment after the brace is reported too, as it is for a closure.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
$counter = new class extends Base {
    public int $count = 0;
};
```

**Bad:**

```php
$counter = new class extends Base{
    public int $count = 0;
};

$counter = new class { public int $count = 0;
};

$counter = new class ($start)extends Base {
    public int $count = 0;
};
```

---

## PERCS31.Classes.ClassDeclaration

Checks the declaration of a class, interface, trait or enum, and the placement of its braces, except in an empty body
written as `{}` on one line, e.g. `class Foo {}`. This replaces `PSR2.Classes.ClassDeclaration`.

**Why:** `PSR2.Classes.ClassDeclaration` rejects an empty body written as `{}` on one line, which
[PER Coding Style 3.1, Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) recommends. This sniff skips that case, and leaves everything else to the parent. For an
empty body, the checks on `extends` and `implements` still run. See [PERCS31.Formatting.EmptyBody](#percs31formattingemptybody).

[Section 4.1](https://www.php-fig.org/per/coding-style/#41-extends-and-implements) says a split list of interfaces has "only one interface per line". The parent's check for that,
`InterfaceSameLine`, also reports an interface that follows a blank line, with the same message. [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows
blank lines "except where explicitly forbidden", and nothing forbids one between two interfaces. So the ruleset excludes
that code and `ExtendsInterfaceSameLine`, and this sniff reports an interface that shares a line with the one before it,
as `InterfaceNotOnOwnLine`.

Section 4.1 also forbids a blank line after the opening brace, which this sniff reports as `BlankLineAfterOpenBrace`.
That replaces `PSR12.Classes.OpeningBraceSpace`, which also reports an anonymous class. Section 8 gives an anonymous
class the closure rules, which allow a blank line there. See [PER-CS 3.1 Judgement Calls](PERCS31/PER-CS_3.1_Judgement_Calls.md#blank-lines-in-an-anonymous-classs-body).

The ruleset excludes the parent's `SpaceBeforeKeyword` and `NewlineBeforeKeyword`, for the space before `class`, as
`Squiz.WhiteSpace.ScopeKeywordSpacing` reports the space after every modifier, as in `final  readonly class`.

**Auto-fixable:** yes.

---

## PERCS31.Classes.ClassInstantiationParentheses

Checks the parentheses of a class instantiation: none around one that's immediately dereferenced, and an argument list
after `new (expression)`.

**Unnecessary parentheses.** Parentheses around a class instantiation that's immediately dereferenced with `->`, `?->`
or `::`, such as `(new Foo())->bar()`, get a warning, as `NewWithUnnecessaryParentheses`.

**Why:** [PER Coding Style 3.1, Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says the instantiation SHOULD NOT be wrapped in parentheses, and PHP 8.4 allows
`new Foo()->bar()`. As it's a SHOULD, this is a warning. `SlevomatCodingStandard.PHP.UselessParentheses` has a similar
check, but it misses `::`, and removes the parentheses from `(new Foo() ?: new Bar())->baz()`, changing its meaning.
This sniff only reports parentheses that group an expression, and hold exactly one `new` expression. Parentheses that
hold a call's arguments aren't reported, so `make(new Foo())->bar()` passes. A `new` without an argument list, such as
`(new Foo)->bar()`, is left until `PSR12.Classes.ClassInstantiation` has added the `()`, as PHP needs them.

A keyword before the parentheses doesn't make them a call's. So `echo (new Foo())->bar()` is reported, and so is
`include (new Foo())->path()`, as `include` and `require` aren't functions.

The parentheses in `clone(new Foo())->bar` group `new Foo()` too, as PHP reads that as a clone of `bar`. They're
reported by [`PERCS31.PHP.RequireCloneParentheses`](#percs31phprequirecloneparentheses), whose fix keeps a pair for `clone`, giving `clone(new Foo()->bar)`.

**A missing argument list.** `new (expression)` needs an argument list after it, as in `new (className())()`. Without
one, it's reported as `MissingParentheses`, an error.

**Why:** Section 4 also says parentheses MUST always be present when instantiating a class, even with no arguments.
`PSR12.Classes.ClassInstantiation` checks that, but it takes the first `(` after `new` for the argument list. In
`new (className())`, the parentheses hold the expression that gives the class, so it passes.
`SlevomatCodingStandard.ControlStructures.NewWithParentheses` reports it, but its fix turns `new Foo instanceof Bar`
into `new Foo instanceof Bar()`, which PHP rejects. This check only looks at a `new` followed by `(`, so the PSR-12
sniff still checks every other form.

**Auto-fixable:** yes, unless a comment is between the unnecessary parentheses and the expression.

**Good:**

```php
$total = new Calculator()->add(1, 2);

$fallback = ($cached ?: new Calculator())->add(1, 2);

$handler = new ($this->handlerClass($request))();
```

**Bad:**

```php
$total = (new Calculator())->add(1, 2);

$handler = new ($this->handlerClass($request));
```

---

## PERCS31.Classes.ConstantDeclaration

Requires one constant per class constant statement, a single space after its `const` keyword and between its type and
its name, and a single space after an enum case's `case` keyword. A line break counts as more than a single space.

**Why:** [PER Coding Style 3.1, Section 4.6](https://www.php-fig.org/per/coding-style/#46-modifier-keywords) says keywords MUST be on a single line, separated by a single space, and
[section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says there MUST be a space between a property's type and its name. Neither names a constant's type or name,
but a constant is declared like a property, so the same spacing is required. See [PER-CS 3.1 Judgement Calls](PERCS31/PER-CS_3.1_Judgement_Calls.md#spacing-in-a-constant-declaration).

`Squiz.WhiteSpace.ScopeKeywordSpacing` checks the space after a visibility or `final`, but not after `const` or the
type. `SlevomatCodingStandard.Classes.PropertyDeclaration` makes these checks for a property only, and
`SlevomatCodingStandard.Whitespaces.DuplicateSpaces` reports every run of spaces, which PER allows around operators. No
inherited sniff checks a constant alone.

[Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says "There MUST NOT be more than one property or constant declared per statement". That's checked by
`SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition`, which this sniff calls, so its fix splits the
statement and keeps the modifiers and type. The Slevomat sniff checks every `const` statement, with no setting to skip a
global one, so it isn't in the ruleset, and this sniff only gives it a class's constants, reported as
`DisallowedMultiConstantDefinition`. A global `const` with several constants passes, as section 4 is about classes. Set
`checkGlobalConstants` to check a global `const` too, for one constant per statement and one space after `const`, as
Jumbo does. Slevomat 8.31.3 or later is needed, which stops it flagging a comma inside parentheses, as in
`const I = new Complex(0, 1);`.

An enum case is declared like a constant, and section 9's example writes `case Hearts = 'H';`, so one space after `case`
is required too, reported as `SpaceAfterCase`. See [The Space After `case`](PERCS31/PER-CS_3.1_Judgement_Calls.md#the-space-after-case).

**Auto-fixable:** yes, unless a comment is in the way.

**Good:**

```php
final class Config
{
    public const int LIMIT = 10;
}
```

**Bad:**

```php
final class Config
{
    public const  int  LIMIT = 10;
}
```

---

## PERCS31.Classes.MemberVisibility

Checks a member's visibility keyword: one on every method, property and constant, no `var`, and `private`, not
`protected`, in an enum.

| Code              | Reported for                                                    |
| ----------------- | --------------------------------------------------------------- |
| `MethodMissing`   | A method with no visibility                                     |
| `PropertyMissing` | A property or promoted constructor parameter with no visibility |
| `VarUsed`         | A property declared with `var`                                  |
| `ConstantMissing` | A constant with no visibility                                   |
| `EnumProtected`   | A `protected` method or constant in an enum                     |

A member in a class, interface, trait, enum or anonymous class is checked. An enum case and a global constant can't
have a visibility, so they're exempt. A set-visibility alone, as in `private(set) int $a`, counts, as the public
get-visibility MAY then be left out.

**Why:** [PER Coding Style 3.1, Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says "Visibility MUST be declared on all properties" and "on all
constants", and "The var keyword MUST NOT be used to declare a property". [Section 4.4](https://www.php-fig.org/per/coding-style/#44-methods-and-functions) says "Visibility MUST be
declared on all methods". [Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations) says non-public methods and constants in an enum MUST use `private`, as enums
don't support inheritance. One sniff checks them all, with one fix for a missing visibility.

**Replaces:**

- `Squiz.Scope.MethodScope`, from PSR-12, for a method. It has no fix.
- `PSR12.Properties.ConstantVisibility`, for a constant. It's only a warning, and has no fix.
- `SlevomatCodingStandard.Classes.ClassConstantVisibility`, which PERCS31 briefly used for a constant, with its fix on.
- `PSR2.Classes.PropertyDeclaration`'s `ScopeMissing` and `VarUsed` codes, for a property, which have no fix and miss a
  promoted constructor parameter. They were then `PERCS31.Classes.PropertyDeclaration`'s, until moved here.
- `PERCS31.Classes.MethodVisibility` and `PERCS31.Classes.EnumMemberVisibility`, merged here as `MethodMissing` and
  `EnumProtected`.

**Auto-fixable:** yes, apart from a property with no modifier at all, which is a parse error. A missing visibility
gets `public`, which is PHP's default, after `final` or `abstract` and before any other modifier, as
[Section 4.6](https://www.php-fig.org/per/coding-style/#46-modifier-keywords) orders them. `var` becomes `public`. In an enum, `protected` becomes `private`, which doesn't change
behaviour, since nothing can extend an enum, and `final` is removed if present, as PHP warns that a private method
can't be final, and rejects a final private constant.

**Good:**

```php
enum Suit
{
    case Hearts;

    private const string Red = 'red';

    public static function first(): self
    {
        return self::Hearts;
    }
}
```

**Bad:**

```php
enum Suit
{
    case Hearts;

    protected const string Red = 'red';

    static function first(): self
    {
        return self::Hearts;
    }
}
```

---

## PERCS31.Classes.PropertyDeclaration

Verifies that properties are declared correctly. This replaces `PSR2.Classes.PropertyDeclaration`.

**Why:** PSR-12's `PSR2.Classes.PropertyDeclaration` misreads variables in PHP 8.4 property hook bodies, such as
`$value` and `$this`, as property declarations, and reports false errors on them, so this sniff skips them. It
reports a leading underscore as a `LeadingUnderscore` error, not a warning, as
[PER Coding Style 3.1, Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says MUST NOT, including on a promoted constructor property, which PSR-2's sniff
doesn't check. Its other checks are made elsewhere: a property's visibility and `var` by
[`PERCS31.Classes.MemberVisibility`](#percs31classesmembervisibility), and modifier order and several properties in
one statement by Slevomat sniffs. PSR-2's check for the last also reads a hook list as a second property, so it reports
every property with hooks. `get` before `set` in a property's hooks is checked by
[`PERCS31.Classes.PropertyHooks`](#percs31classespropertyhooks).

**Auto-fixable:** partly. The space after the type is fixed, unless a comment is in it. A leading underscore isn't
fixed, as renaming a property breaks code that uses it.

It reports:

- A property name with a leading underscore (`LeadingUnderscore`), for any visibility, including promoted constructor
  parameters. Section 4.3 says "a single underscore", so a double one, as in `$__a`, passes, as it does on a method.
- Anything but one space between a property's type and its name (`SpacingAfterType`), as PSR-2's sniff does.

`SlevomatCodingStandard.Classes.PropertyDeclaration` checks modifier order, and
`SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition` checks for several properties in one statement. The
space after a modifier is checked by `Squiz.WhiteSpace.ScopeKeywordSpacing`. Slevomat's own codes for these spaces are
excluded, as each repeated another sniff's report.

**Good:**

```php
class User
{
    private string $secret = '';
    public static int $total = 0;

    public function __construct(private int $id) {}
}
```

**Bad:**

```php
class User
{
    private string $_secret = '';  // Leading underscore.
    var $legacy;                   // The var keyword.
    static int $total = 0;         // No visibility.

    // Leading underscore on a promoted parameter.
    public function __construct(private int $_id) {}
}
```

---

## PERCS31.Classes.PropertyHooks

Checks a property's hooks: the layout of the hook list, its braces and a short hook's `=>`, `get` before `set`, and
which hooks a promoted constructor parameter may have.

**Why:** [PER Coding Style 3.1, Section 4.9](https://www.php-fig.org/per/coding-style/#49-property-hooks) sets the layout of property hooks, and no inherited sniff knows about them.
This sniff checks:

- The opening brace is on the same line as the property, after a single space.
- In the long form, the closing brace is on its own line. A comment or code after it on its line, such as the next
  property, is reported by [`PERCS31.Formatting.AfterClosingBrace`](#percs31formattingafterclosingbrace).
- In a list of short hooks over several lines, each hook starts on its own line, as only a single hook whose expression
  doesn't wrap may be inline. So `{ get => 1;` followed by `set => $value;` on the next line is reported.
- In a list with a `{}` body, each hook starts on its own line, each body starts on the line after its `{`, and each `}`
  is first on its line. An empty body, `{}`, has nothing to move, and a comment may follow the `{`.
- In a list over several lines, there's at most one blank line between hooks. Section 4.9 says hooks MAY be separated by
  an additional blank line, and its example shows them with none and with one.
- A short hook's `=>` has a single space either side, and its body starts on the same line.
- A short hook listed inline has a single space after the opening brace and before the closing one.
- A list with no bodies, as on an interface or abstract property, is on one line, written as `{ get; set; }`: a single
  space inside each brace, no space before each `;`, and a single space between operations ([Section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties)).
- A bodiless hook in a list with bodies has no space before its `;`.
- `get` comes before `set`, reported as `HookOrder`. Section 4.10 requires `get` first for an abstract or interface
  property, e.g. `{ get; set; }`, and every example in section 4.9 has `get` first too. So every hook list is checked,
  including ones with bodies, `&` or attributes. It's fixed unless there's a comment between the hooks.

Section 4.9 also says hooks on a constructor-promoted property MUST be only a single hook, with a short-syntax body,
defined on a single line, and that otherwise the property MUST NOT have hooks. Anything else there is reported as
`TooComplex`. It isn't fixed, as moving a property and its hooks into the class body is a bigger rewrite than a fixer
should risk.

Indentation is checked by `PERCS31.WhiteSpace.ScopeIndent`, and several statements on a line by
`PERCS31.Formatting.DisallowMultipleStatements`.

Section 4.9's text doesn't say where a hook's own `{` goes, or how a `set` hook's parameter list is spaced. Its examples
show `get {` and `set(string $value)`. So this sniff also requires:

- Exactly one space before a hook's own `{`, as in `get {`.
- A `set` hook's parameter list spaced like a method's: no space after `set`, and none just inside the parentheses.

A space after a by-reference hook's `&`, as in `& get`, is reported by [`PERCS31.Operators.UnaryOperatorSpacing`](#percs31operatorsunaryoperatorspacing).

**Auto-fixable:** yes, except `TooComplex`, or with a comment in the way.

**Good:**

```php
class User
{
    public string $name {
        get => ucfirst($this->name);
        set => trim($value);
    }

    public string $email { get => strtolower($this->email); }

    public function __construct(
        public string $nickname { set => trim($value); },
    ) {}
}

interface Named
{
    public string $name { get; set; }
}
```

**Bad:**

```php
class User
{
    public string $name
    {
        get  =>  ucfirst($this->name);
        set =>
            trim($value); }

    public string $email {get => strtolower($this->email);}

    public string $phone {
        get { return $this->phone; }
    }

    public string $city { get { return $this->city; } }

    public function __construct(
        public string $nickname {
            get => ucfirst($this->nickname);
            set => trim($value);
        },
    ) {}
}

interface Named
{
    public string $name {
        get ;
        set;
    }

    public string $email { set; get; }
}
```

---

## PERCS31.Classes.TraitUseBlock

Requires a single space after a visibility or `final` in a trait's `as` clause, as in `sayBye as private myBye;`. A line
break there is reported too. Also checks the lines of a trait's conflict block, the `{ ... }` after `use A, B`.

**Why:** [PER Coding Style 3.1, Section 4.2](https://www.php-fig.org/per/coding-style/#42-using-traits) says `insteadof` and `as` MUST be used as its example shows, "taking note of
indentation, spacing, and new lines". `PSR12.Traits.UseDeclaration` checks the space each side of `as` and `insteadof`,
but not the space after a modifier that follows `as`. `Squiz.WhiteSpace.ScopeKeywordSpacing` checks the space after a
visibility everywhere else, but skips one after `as`, and has no property to change that.

It's a sniff of its own, not a subclass. The Squiz sniff's skip is in the middle of its `process()`, and a subclass of
the PSR-12 sniff would rename every one of its codes for one new check.

A modifier with no alias, as in `sayHello as protected;`, has nothing after it to check.

Section 4.2's example puts each statement of a conflict block on a line of its own, between the braces. A statement on
the opening brace's line is reported as `StatementOnOpenBraceLine`, and a closing brace on a statement's line as
`CloseBraceNotOnOwnLine`. A blank line in the block has its own code, `BlankLine`, which the ruleset excludes, as an
example can't forbid a blank line. These replace `PSR12.Traits.UseDeclaration`'s `SpaceAfterOpeningBrace` and
`SpaceBeforeClosingBrace`, which report a blank line too, and which the ruleset excludes.

Section 4.2 also says the class's last trait `use` MUST have a blank line after it when more follows, and that otherwise
the class's closing brace goes on the next line. A last `use` with something on the next line is reported as
`NoBlankLineAfterUse`. A comment at the end of the `use` statement's line belongs to it, so `use A; // Why.` followed by
the closing brace passes. A comment on a line of its own follows the `use`, so it needs a blank line before it. This
replaces `PSR12.Traits.UseDeclaration`'s code of the same name, which takes a comment at the end of the line for
something after the `use`. It then asks for a blank line before the closing brace, which
[`PERCS31.Classes.ClassDeclaration`](#percs31classesclassdeclaration) removes, until `phpcbf` fails.

A blank line between two trait `use` statements has its own code, `BlankLineBetweenUses`, which the ruleset excludes, as
section 4.2 only requires a blank line after the last. A comment between them may stay, with no blank line around it.
[Jumbo](Jumbo/Index.md) turns it on.

**Auto-fixable:** yes, unless a comment is in the way.

**Good:**

```php
class Talker
{
    use Greeter {
        sayHello as protected;
        sayBye as private myBye;
    }
}
```

**Bad:**

```php
class Talker
{
    use Greeter {
        sayBye as private  myBye;
    }
}
```

---

## PERCS31.ControlStructures.BodyOnNextLine

Requires a control structure's body to start on the line after its opening brace, allowing an empty body as `{}`. This
replaces the `NewlineAfterOpenBrace` check of `Squiz.ControlStructures.ControlSignature`.

**Why:** [PER Coding Style 3.1, Section 5](https://www.php-fig.org/per/coding-style/#5-control-structures) says the body MUST be on the next line after the opening brace. It has no rule
for an empty body, which has nothing to put on the next line, so an empty body isn't checked, here or by any other
PERCS31 sniff.

The Squiz check reports `{}`. It's in the middle of that sniff's `process()`, with no property to change it, so a
subclass can't skip it for one case. So the ruleset excludes its code, and this sniff makes the same check, copied from
PHP_CodeSniffer 4.0.4 with its message and code. It changes one thing: an empty body isn't reported. No other installed
sniff makes the check with that exception.

A comment after the brace on its line is allowed, as by the Squiz check. An empty body isn't checked, so `{}`, `{ }` and
braces on separate lines all pass. The [Jumbo standard](Jumbo/Index.md) requires `{}`, with the `strict` property of
[`PERCS31.Formatting.EmptyBody`](#percs31formattingemptybody).

**Auto-fixable:** yes.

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

---

## PERCS31.ControlStructures.CatchVariableSpacing

Requires one space between a `catch`'s type and its variable, as in `catch (Exception $e)`.

**Why:** [PER Coding Style 3.1, Section 5.6](https://www.php-fig.org/per/coding-style/#56-try-catch-finally) shows `catch (FirstThrowableType $e)`, and says to note the placement of
spaces. A catch's parentheses are laid out like a function's parameter list with one parameter, but the inherited sniffs
that check the space between a parameter's type and its name, `Squiz.Functions.FunctionDeclarationArgumentSpacing` and
`SlevomatCodingStandard.TypeHints.ParameterTypeHintSpacing`, read the parameters with a function's own parser, which
doesn't accept a `catch`.

A line break before the variable is reported too, and fixed to one space. A multi-catch's types may be split over
lines, but before each `|`, so the variable stays on the last type's line.

**Auto-fixable:** yes, unless a comment is in the way.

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

---

## PERCS31.ControlStructures.ControlStructureEmptyStatement

Requires braces on a control structure with no body, so `while (next($items));` is reported. This extends
`PhpCollective.ControlStructures.ControlStructureEmptyStatement`, from [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer).

**Why:** [PER Coding Style 3.1, Section 5](https://www.php-fig.org/per/coding-style/#5-control-structures) says the body of each structure MUST be enclosed by braces, and makes no
exception for a structure with no body. `Generic.ControlStructures.InlineControlStructure`, which reports a body without
braces, skips a structure with no body at all.

The parent checks `if`, `elseif`, `for`, `foreach` and `while`. It looks for the `;` after a structure's closing
parenthesis, so it can't see `else;`, which has none, and no property changes that. This subclass adds `else`.

It also works around a bug in the parent (php-collective/code-sniffer 0.6.10). The parent only knows the `while` that
ends a `do` loop by the closing brace before it. A `do` loop with no braces, as in `do $i++; while ($i < 10);`, has
none, so the parent reports that `while`, and its fix replaces the `;` with `{}`, which PHP rejects. This subclass skips
it. The loop itself is reported by `Generic.ControlStructures.InlineControlStructure`, whose fix gives it braces:

```php
do {
    $i++;
} while ($i < 10);
```

**Auto-fixable:** yes. A structure with parentheses gets its braces on two lines, and `else;` becomes `else {}`. Both
pass, as an empty body isn't checked. The [Jumbo standard](Jumbo/Index.md) then asks for `{}` on one line. An `else` with a comment before
its `;` is left to a person.

**Good:**

```php
while (next($items)) {}
```

**Bad:**

```php
while (next($items));
```

---

## PERCS31.ControlStructures.ControlStructureSpacing

Checks the layout of a control structure's parentheses, as `PSR12.ControlStructures.ControlStructureSpacing` does,
except for a multi-line `foreach` or `match`. This extends that sniff.

**Why:** [PER Coding Style 3.1, Section 5.5](https://www.php-fig.org/per/coding-style/#55-foreach) has no rule for an expression split inside a `foreach`'s parentheses, unlike
`if`, `switch`, `while`, `do while` and `for`. [Section 5.2](https://www.php-fig.org/per/coding-style/#52-switch-case-match) gives the rule to `switch`, and not to `match`. The parent
applies one to both anyway, so it rejects an array in the header, and a call with one argument split over lines, as in
`match ($this->lookup([`. Moving an array down then breaks section 11, which forbids `[` on a line of its own.

For a multi-line `foreach` or `match`, this sniff only checks what section 5 requires of every control structure: no
space after the `(` or before the `)`.

Sections 5.1 to 5.4 put a split header's `)` and `{` "together on their own line", so a `)` on the last expression's
line is reported, as `CloseParenthesisNotOnOwnLine`. A blank line before the `)` isn't forbidden, so it has its own
code, `BlankLineBeforeCloseParenthesis`, which the ruleset excludes. Both replace the parent's `CloseParenthesisLine`,
which reports either, and which the ruleset excludes.

A standard that wants one layout for every split header, as [Jumbo](Jumbo/Index.md) does, turns `splitForeachAndMatch` on. A multi-line
`foreach` or `match` then gets the parent's rule too: the first expression on the line after `(`, and `)` on a line of
its own. A `foreach`'s `as` also starts a line, level with the expression, with the loop's variables after it:

```php
foreach (
    array_filter($items, function ($item) {
        return $item->ok;
    })
    as $key => $item
) {
    // ...
}
```

[`PERCS31.Arrays.MultiLineArrayLayout`](#percs31arraysmultilinearraylayout) has a property of the same name, which lets an array that starts such a header
start a line.

For every other control structure, a condition that spans lines is split, even when only a call or array in it does, as
in `if (foo(`. So its first condition goes on the line after `(`, and `)` with `{` on a line of their own. Section 4.7's
exemption for a single argument split over lines is only for a call's argument list. See "A Condition Split Only Inside
a Call" in [PER-CS 3.1 Judgement Calls](PERCS31/PER-CS_3.1_Judgement_Calls.md#a-condition-split-only-inside-a-call).

**Auto-fixable:** yes.

**Good:**

```php
foreach ([
    'first',
    'second',
] as $value) {
    echo $value;
}

$label = match ($this->lookup([
    'code' => $code,
])) {
    'gold' => 'Gold member',
    default => 'Member',
};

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
foreach ( [
    'first',
    'second',
] as $value ) {
    echo $value;
}

if (in_array($code, [
    'gold',
    'silver',
], true)) {
    $order->upgrade();
}
```

**Configuration:**

| Property               | Type | Default | Description                                                              |
| ---------------------- | ---- | ------- | ------------------------------------------------------------------------ |
| `splitForeachAndMatch` | bool | false   | Give a multi-line `foreach` or `match` the split layout, `as` on a line. |

---

## PERCS31.ControlStructures.ForEachSpacing

Requires one space, or a line break, before and after a `foreach`'s `as` and `=>`.

**Why:** [PER Coding Style 3.1, Section 5.5](https://www.php-fig.org/per/coding-style/#55-foreach) shows `foreach ($iterable as $key => $value)`, and says to note the placement
of spaces. It has no rule for a `foreach` split inside its parentheses, so a line break may take a space's place.

This replaces `Squiz.ControlStructures.ForEachLoopDeclaration`, which PSR-12 includes. That sniff reports an `as` or
`=>` that starts a line, and its fix leaves the line indented by one space. It also checks the `=>` of a key in
`as ['key' => $value]`, which [`PERCS31.WhiteSpace.ArrowSpacing`](#percs31whitespacearrowspacing) checks as a list's. It has no property for either. A
standalone sniff is used, not a subclass, as PSR-12 turns the original's other checks off, so nothing of it would be
left to call.

**Auto-fixable:** yes.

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

---

## PERCS31.ControlStructures.MatchArmPlacement

Requires each `match` arm to start on a new line. Several conditions in one arm, as in `1, 2, 3 => 'a',`, are one arm.
If an arm's conditions are split over lines, each condition starts a line.

**Why:** [PER Coding Style 3.1, Section 5.2](https://www.php-fig.org/per/coding-style/#52-switch-case-match) says a `match` expression looks like its example, which has one arm per line.
No inherited sniff checks it.

An arm's conditions are a list, and every list the spec splits over lines has one item per line: arguments (4.7),
parameters (4.5), an array's values (11) and interfaces (4.1). So if the list doesn't start and end on the same line,
each condition starts a line. That includes a list with a condition that spans lines, such as an array.
[`PERCS31.Formatting.TrailingComma`](#percs31formattingtrailingcomma) requires the comma after the last condition.

**Auto-fixable:** yes, except an arm with a comment in the way. The arm or condition moves to the next line, and
`PERCS31.WhiteSpace.ScopeIndent` indents an arm.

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

---

## PERCS31.ControlStructures.SwitchDeclaration

Checks `switch` statements. This is a fork of `PSR2.ControlStructures.SwitchDeclaration` from PHP_CodeSniffer 4.0.4,
with its codes and messages, apart from two renamed for clarity, and adds these rules:

- The last non-empty case MUST end with a terminating statement, such as `break`, `return` or `throw`.
- A multi-line case condition MUST be wrapped in parentheses, with `):` on a line of its own.
- A non-empty `default` that continues into the next case MUST have a comment saying so, as a `case` must.

**Why:** [PER Coding Style 3.1, Section 5.2](https://www.php-fig.org/per/coding-style/#52-switch-case-match) sets these rules. The original only checks a case that's followed by another,
and doesn't check multi-line conditions. It's a fork, not a subclass, as two of the original's problems are in the
middle of its one long check: it reports a block that's only part of a body, and it crashes after a braced body. See
below.

Code on a label's line, after the colon, is reported as `StatementOnLabelLine`. A comment there is allowed, as in
`case 1: // The first.` The original's `BodyOnNextLineCASE` and `BodyOnNextLineDEFAULT` codes report the same, and a
blank line straight after a label too, which section 5.2 doesn't forbid. So the ruleset excludes them. See
[Blank Line After a `case` Label](PERCS31/PER-CS_3.1_Judgement_Calls.md#blank-line-after-a-case-label).

The original's `caseNotLower` and `defaultNotLower` codes are excluded, as [`PERCS31.PHP.LowerCaseKeyword`](#percs31phplowercasekeyword) reports an
upper-case `CASE` or `DEFAULT` already.

The original's `BreakNotNewLine` code is excluded too. PHP_CodeSniffer 4.0.4 takes a `throw` or `exit` inside an
expression, as in `$b = foo() ?? throw new Exception();`, for the statement that ends the `case`, so the code was
reported on compliant code, and its fix never finished. A terminating statement that shares a line is still reported:
after the label by `StatementOnLabelLine`, after another statement by [`PERCS31.Formatting.DisallowMultipleStatements`](#percs31formattingdisallowmultiplestatements),
and after a closing brace by [`PERCS31.Formatting.AfterClosingBrace`](#percs31formattingafterclosingbrace).

A multi-line `case` condition must also follow the rule for any expression split inside parentheses. The first condition
must be on the line after `(`, and each line must be indented at least once past the `case`. A condition that spans
lines only because a call or array in it does is multi-line too, so `case foo(` over several lines is wrapped, as
`case (`, then `foo(` on the next line. The `):` line is level with the `case`, as the example in section 5.2 shows. One
indented further is reported as `MultiLineConditionCloserIndent`, and one indented too little by
[`PERCS31.WhiteSpace.ScopeIndent`](#percs31whitespacescopeindent). See [Further Indents](PERCS31/PER-CS_3.1_Judgement_Calls.md#further-indents).

A `case` or `default` body wrapped in braces is reported as `CaseBodyInBraces`, and fixed by removing the braces. It's
wrapped when a block starts straight
after the label, and its `}` is followed by the next label or the switch's `}`. A block followed by more of the body,
even just `break`, passes, as section 5.2 only forbids wrapping the body, and the case gets every other check, measured
from its colon. The original reports every block straight after a label. It also crashes after a braced body, so the
rest of the file wasn't checked, and `phpcbf` stopped, which the fork fixes. See [A Block in a `case`](PERCS31/PER-CS_3.1_Judgement_Calls.md#a-block-in-a-case).

**Auto-fixable:** yes. The fix removes the braces around a body, adds `break;` before the `}`, adds the parentheses,
moves the `)` to its own line, moves the first condition to the next line, or indents a line. It's left to a person when
there's a comment in the way, or the `}` follows code on its line. A `default` that falls through isn't fixable, as only
a person knows if that's intended.

**Good:**

```php
switch (true) {
    case (
        $total > 100
        && $isMember
    ):
        applyDiscount();
        break;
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
    default:
        chargeFullPrice();
}
```

---

## PERCS31.Files.DeclareStatement

Checks the format of a declare statement, including one with several directives or a string value. This is a fork of
`PSR12.Files.DeclareStatement`.

**Why:** [PER Coding Style 3.1, Section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements) says declare statements MUST NOT contain any spaces inside the parentheses. The
original assumes a single directive with an integer value, so it rejects `declare(ticks=1,strict_types=1);` and
`declare(encoding='UTF-8');`, however they're spaced, and its later checks, such as for a block declare's braces, then
look in the wrong place. The fork checks each directive in turn, with any value, so every check works for every declare
statement, including a block declare with several directives. Its codes and messages are the original's. It's temporary,
until PHP_CodeSniffer handles several directives.

The original's fix for the space before a block declare's `{` never ends on `){`, with no space at all. The fork's fix
removes whatever is between them, then adds one space.

A directive's name in upper or mixed case, as in `declare(STRICT_TYPES=1);`, is reported as `DirectiveNotLowercase`, and
fixed. PHP accepts any case, but the spec writes what PHP defines in lower case, apart from the magic constants. See
[The Case of a Directive](PERCS31/PER-CS_3.1_Judgement_Calls.md#the-case-of-a-directive).

The original's check that a block declare's closing brace is on a new line is removed, as
`PERCS31.WhiteSpace.ScopeClosingBrace` makes it. With both fixes, the result had a blank line before the brace.

With that check gone, the original's fix for the closing brace's alignment could delete the `;` before it, as in
`declare(ticks=1) {echo 1;}`. So the fork only checks the alignment of a brace that's first on its line. The ruleset
excludes that code, `CloseBracketNotAligned`, as [`PERCS31.WhiteSpace.ScopeIndent`](#percs31whitespacescopeindent)
reports the same brace.

The original reads the `:` of a block declare in the alternative syntax, as in `declare(ticks=1):`, as a misplaced `;`.
The fork skips it. `Universal.ControlStructures.DisallowAlternativeSyntax` reports the syntax itself.

**Auto-fixable:** yes.

**Good:**

```php
declare(ticks=1,strict_types=1);
```

**Bad:**

```php
declare(ticks=1, strict_types=1);
```

---

## PERCS31.Files.Encoding

Requires a file to be encoded in UTF-8.

**Why:** [PSR-1, Section 2.2](https://www.php-fig.org/psr/psr-1/#22-character-encoding), which PER Coding Style 3.1 includes, says PHP code MUST use only UTF-8 without BOM.
`Generic.Files.ByteOrderMark` reports the byte-order mark, but no inherited sniff checks the encoding itself.
`Drupal.Files.FileEncoding` does, as a warning, but it isn't worth a dependency on Drupal's standard.

The file is reported once, as `NotUtf8`, at the first line with bytes that aren't valid UTF-8.

**Auto-fixable:** no, as the file's real encoding can't be known. Convert it, e.g. with `iconv -f ISO-8859-1 -t UTF-8`.

---

## PERCS31.Files.FileHeader

Checks the blocks of the file header, and the blank lines between them. This replaces `PSR12.Files.FileHeader`, and
allows a `declare` statement between its own PHP tags on the first line of a file with markup.

**Why:** [PER Coding Style 3.1, Section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements) says that to declare strict types in a file containing markup outside PHP tags,
the declaration MUST be on the first line, with its own opening and closing tags. The parent reads that line as a
header, and requires a blank line after the tag and after the declaration, so it rejects PER's own example. This sniff
skips such a file, as the parent skips other files that mix PHP and markup. The `;` before the `?>` may be included or
left out.

A comment on that line is allowed, as in `<?php /* Why. */ declare(strict_types=1) ?>`.

In a file with markup, a `strict_types` declaration anywhere else is reported, as `StrictTypesNotOnFirstLine`, whether
it sets `strict_types` to 1 or 0, and whether or not other declare statements come before it. If it's all that's in its
PHP block, the fix collapses the block onto the first line. Otherwise, it adds the declaration between its own PHP tags
as the first line, and removes the statement and the blank line after it, or after another declare statement, the line
break before it. PHP skips a shebang line, so in a file starting with one, the second line counts as the first.

Section 3 also lists "One or more declare statements" as one block, with no blank line in it. The parent ends the header
at a block declare, and wants a blank line before one. This sniff counts one as a declare statement, so there's no blank
line between it and a declare statement before it.

A file with markup before its first `<?php`, such as a template, has no file header, so its blocks and blank lines
aren't checked. The parent already skips a file that mixes PHP and markup when it has several PHP tags, but with only
one, it reported a `declare` after the markup as a misplaced header, and its fixes looped. An import in such a file is
still reported, as it can't be at the top of the file.

Section 3 also says the opening tag on the first line MUST be on its own line "unless it is a file containing markup
outside of PHP opening and closing tags". So a template may start with `<?php require 'header.php'; ?>`, or a docblock
between tags. With only that one PHP tag in the file, the parent read the line as a header, and its fix split the tag
over three lines. This sniff skips the header's spacing checks in a file with markup whose first tag shares its line.

The parent ends a `use` statement at its first comma, so it reports `use A, B;` as missing a blank line before `B`.
Section 3 doesn't forbid several imports in one statement, so this sniff reads the statement to its semicolon. Section 3
also says "Import statements MUST never begin with a leading backslash", but `PSR12.Files.ImportStatement` only checks a
statement's first name, so this sniff reports one on each later name, as in `use A, \B;`, as `LeadingSlash`, and
removes it.

The parent also takes a comment at the end of a block's last line, as in `use A; // Why.`, for the start of the next
block. So it reports a missing blank line, and its fix moves the comment onto a line of its own, where a
`// phpcs:ignore` no longer applies to the `use`. This sniff counts the comment as part of the line it ends.

Code after the opening tag on the first line, as in `<?php echo 1;`, is reported by `PSR12.Files.OpenTag`, as
`NotAlone`. The parent reported it again, as a missing blank line after the tag, so this sniff leaves the tag's line
out of the header then. Once the code moves, the blank line after the tag is checked as usual.

The parent counts a docblock as code's only when the code after it, past any attributes, is a keyword with a body, such
as `function` or `class`, or a modifier, or when it has an `@var` tag. So it took a global constant's or a variable's
docblock for the file docblock, and reported it as out of place. This sniff counts a docblock directly before `const`
or a variable as that code's. A docblock with only a tool's annotations, such as PHPStan's or Psalm's, goes with the
line after it, like a comment, so it never counts as the file docblock. Any other docblock in the header is the file
docblock, so one after a `declare` statement, before code that isn't a declaration, is still reported as out of
place.

Section 3 says a header block MUST NOT contain a blank line, and the file docblock is one of them. So a line inside it
that's empty, or only spaces, is reported, as `SpacingInsideDocblockBlock`, and fixed to a `*` line, lined up with the
other stars. A line with only a `*` isn't blank. A docblock with no stars isn't fixed. See
[Blank Lines in the Header](PERCS31/PER-CS_3.1_Judgement_Calls.md#blank-lines-in-the-header).

Section 3 puts the imports before the rest of the code, and says that in a file with markup they MUST be at the top. The
parent only looks at the header, so this sniff reports an import after the rest of the code, as `ImportAfterCode`. A
file with more than one namespace is skipped, as each namespace has its own imports. In a file that starts with
`<?php declare(strict_types=1) ?>`, the header may carry on in the next PHP block. Then an import after that block's
header is reported, as in any PHP file. If markup or a `<?=` block comes first, an import after it is reported.

**Auto-fixable:** yes, as the parent, except `ImportAfterCode`, as moving an import can change what a name resolves to.

**Good:**

```php
<?php declare(strict_types=1) ?>
<html>
<body>
    <?php echo $title ?>
</body>
</html>
```

---

## PERCS31.Files.LineEndings

Requires every line of a file to end in LF. This replaces `Generic.Files.LineEndings`, but doesn't extend it.

**Why:** [PER Coding Style 3.1, Section 2.2](https://www.php-fig.org/per/coding-style/#22-files) says "All PHP files MUST use the Unix LF (linefeed) line ending only".
The Generic sniff only compares the line ending found on the file's first line. When that one is LF, a CRLF on a later
line passed, with only PHP_CodeSniffer's warning that the file has mixed line endings. One after code or a comment was
reported as trailing white space, but one in a string, a heredoc or markup wasn't reported or fixed at all. This sniff
reads the whole file instead. It has no `eolChar` property, as LF is the only line ending the spec allows, so setting
one in a ruleset is an error.

A file whose line endings are all CR, or all CRLF, was saved that way by an editor or a checkout, so a line ending in
one of its strings was never meant either. It's reported once, on line 1, and every line ending is converted, strings
included.

In a file with a mix, each CR is reported, as `InvalidEOLChar`, wherever it is:

- **Code or a comment:** a CRLF loses its CR, and a CR alone becomes an LF, so the lines don't join. PHP reads a CR
  alone as a line break, so it ends a `//` comment.
- **A string's value:** the CR may be meant, so it becomes a `\r` escape, which keeps the value. A CRLF keeps its LF,
  so the line break stays. A single-quoted string becomes double-quoted, and a nowdoc a heredoc, re-escaped as needed.
  The line break after a heredoc's opening marker, the one before its closing marker, and one inside an interpolated
  expression aren't part of the value, so they're fixed as code. A string inside an interpolated expression is a value
  again.
- **Markup outside the PHP tags:** reported only. The output may need CRLF, as CSV, iCalendar or an email does.

The ruleset turns off `Internal.LineEndings.Mixed`, as each CR is reported instead. A CRLF after code or a comment also
gets `Squiz.WhiteSpace.SuperfluousWhitespace.EndLine`, as that sniff sees the CR as trailing white space.

**Auto-fixable:** yes, except in markup.

**Good:**

```php
$header = "Name,Total\r\n";
```

**Bad**, in a file whose other lines end in LF, with a CRLF line break inside the string:

```php
$header = "Name,Total
";
```

---

## PERCS31.Formatting.AfterClosingBrace

Disallows a statement after any closing brace on the same line, and a comment after the closing brace of a class,
interface, trait, enum, method or function, or of a property's hook list or hook body. This replaces
`PSR12.Classes.ClosingBrace`.

**Why:** [PER Coding Style 3.1, Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says any closing brace MUST NOT be followed by any comment or statement on the
same line. PERCS31 reads that as two rules:

- **No statement after any closing brace**, as in `} run();` after an `if`. [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows one statement per line.
  Reported as `StatementAfter`.
- **No comment after the closing brace of a class, method, function or property hook**, which are what section 4 is
  about. Reported as `CommentAfter`. A comment is allowed after any other brace, such as `} // for $i`.

`PSR12.Classes.ClosingBrace` checks classes and functions only, and reports both under one code that can't be fixed. No
inherited sniff checks a control structure's brace, or a property hook's.

What continues the brace's own statement isn't a new statement, so these are allowed:

- `} else {`, `} elseif (...) {`, `} else if (...) {`, `} catch (...) {` and `} finally {`.
- The `} while (...);` of a `do`.
- What follows the brace of a closure, an anonymous class or a `match`, as in `});`. That brace isn't checked. A
  statement after its `;` is reported by [`PERCS31.Formatting.DisallowMultipleStatements`](#percs31formattingdisallowmultiplestatements).

Also allowed after a brace:

- A phpcs annotation, as it only works on that line.
- A closing PHP tag.
- Another closing brace, which [`PERCS31.WhiteSpace.ScopeClosingBrace`](#percs31whitespacescopeclosingbrace) reports.
- The `,` or `)` after a promoted property's hook list. A comment after that comma is still reported.
- The next hook after a hook's body, which [`PERCS31.Classes.PropertyHooks`](#percs31classespropertyhooks) reports.

A block `declare` in the file header is skipped, as [`PERCS31.Files.FileHeader`](#percs31filesfileheader) reports what follows it.

**Auto-fixable:** partly. A statement moves to the next line, unless a comment comes before it, or it's the `;` of an
empty statement, as in `class Foo {};`. A comment isn't moved, as where it should go is left to a person.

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

---

## PERCS31.Formatting.DisallowMultipleStatements

Requires each statement to be on a line by itself. This replaces `Generic.Formatting.DisallowMultipleStatements`.

**Why:** the Generic sniff treats the operations of an abstract or interface property, `{ get; set; }`, as two
statements on one line. [PER Coding Style 3.1, Section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) requires them on one line. This sniff skips a semicolon that
ends a `get` or `set` operation when the previous one does too, and leaves everything else to the Generic sniff.

It also skips the hooks of a promoted constructor parameter. Section 4.9 only allows a single short hook there, and
[`PERCS31.Classes.PropertyHooks`](#percs31classespropertyhooks) reports anything else, which a person has to move to the class body. Splitting the hooks
over lines first would only leave a layout nobody wants.

The Generic sniff only compares the lines of two semicolons. So this sniff also reports a statement that starts after a
semicolon on the same line and ends on a later one, as in `$a = 1; foo(`, or has no semicolon, as in
`$a = 1; if ($b) {`.

**Auto-fixable:** yes.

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

---

## PERCS31.Formatting.EmptyBody

Reports an empty class, interface, trait, enum, function, method, closure or anonymous class body that isn't written as
`{}` on the same line as the declaration, after a single space. It's a warning, except for a closure or anonymous class,
where it's an error.

**Why:** [PER Coding Style 3.1, Sections 4 and 4.4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says an empty class or function body SHOULD be abbreviated that way,
including a constructor that only promotes properties. [Section 7](https://www.php-fig.org/per/coding-style/#7-closures) says an empty closure body MUST be, and [section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says
an anonymous class MUST follow the same rules as a closure. No inherited sniff checks any of these. A body containing a
comment isn't empty.

Section 5 has no rule for a control structure's empty body, so it isn't checked. Both `catch (Exception $e) {}` and the
braces on separate lines pass.

Set `strict` to make every empty body that isn't `{}` an error, including a control structure's, as the [Jumbo standard](Jumbo/Index.md)
does.

Section 7 also says an empty closure SHOULD be replaced with an arrow function, "if possible", as in `fn() => null`. An
empty closure that could be one gets a warning, as `ClosureNotArrowFunction`, whatever `strict` is. It isn't possible
for a closure with a `void` or `never` return type, as an arrow function always returns a value, so that one is left
alone. So is a closure that returns by reference.

**Auto-fixable:** yes. After a block comment, the fix puts `{}` after it, as in `function a() /* Why. */ {}`. A body
after a `//` or `#` comment is reported but not fixed, as `{}` can't go on the comment's line.

The fix for `ClosureNotArrowFunction` replaces the closure, so `function (int $a) use ($b) {}` becomes
`fn(int $a) => null`. The `use` list is dropped, as an empty body doesn't use it. A closure with a comment anywhere in
it is reported but not fixed.

**Configuration:**

| Property | Type | Default | Description                                                         |
| -------- | ---- | ------- | ------------------------------------------------------------------- |
| `strict` | bool | false   | Report every empty body that isn't `{}` as an error, not a warning. |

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
```

---

## PERCS31.Formatting.ExpressionFormat

Lays out each expression: split only before its loosest operators. Its reports are warnings, as the line length is
soft.

- **Not strict (default):** an expression written on one line that's too long is reported, as `TooLong`, and split.
  Any split already written is left alone.
- **`strict`:** the one layout below is required: on one line if it fits, otherwise split only before its loosest
  operators. The [Jumbo standard](Jumbo/Index.md) sets it, and makes the reports errors.

**Why:** [PER Coding Style 3.1, section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) says a line SHOULD
NOT be longer than 80 characters, and longer lines SHOULD be split into multiple subsequent lines, and
[section 6.4](https://www.php-fig.org/per/coding-style/#64-operators-placement) lets a statement be split before any
operator. Splitting before the loosest operators first is a judgement call that never gives a layout PER forbids. A
split someone wrote is a layout PER allows, so only `strict` reports one, as an extra rule: without it, an expression
can be split anywhere, even inside a group while the operators around the group stay on one line.

**The layout:**

1. If the expression fits on one line within `maxLineLength`, it goes on one line.
2. Otherwise, it's split only before the operators that bind most loosely, outside any grouping parentheses, such as
   the `||` in `$a && $b || $c`. Each line holds as many operands as fit.
3. An operand too long for a line of its own is split the same way, at its own loosest operators. Without parentheses,
   its new lines keep the same indent. In grouping parentheses, the parentheses stay with its contents, and its new
   lines are indented once past the line with the `(`.

**Calls and arrays,** written on one line, are part of the expression they're in, and are split after its operators,
outermost first, only if still too long:

- **Chopped down,** one argument per line with a trailing comma, if that lets each argument fit on its own line.
- **Hugged,** if the call has only one argument, too long even on a line of its own, and it's an array, a call, a
  `match`, an operator expression, a ternary, a chain, or a string when `reflowStringExpressions` is on. The argument
  starts on the call's line and is split by its own rules, its new lines indented once, and the closing bracket follows
  its last line. A hugged call splits its own arguments the same way, so it may be chopped down or hug one of its own.
  Section 4.7 says "A single argument being split across multiple lines (as might be the case with a closure or array)
  does not constitute splitting the argument list itself." Hugging an argument among others, or a closure, makes the
  call harder to read, so PERCS31 hugs only these.
- **Otherwise chopped down,** including any call with two or more arguments, and a closure, arrow function or anonymous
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
`$ok = $value !== null && isStatement(`, and is split there, as a pair's value stays after `key =>`: breaking before
the operator would save nothing.

Without `strict`, a call already split over lines isn't changed, but each argument on its own line is checked as an
expression of its own. With `strict`, a call or array split over lines is checked too: one that fits on one line is
joined, and one split any other way than the layout above is laid out again. A closure's, `match`'s or anonymous
class's body isn't changed, only where it starts; PERCS31.WhiteSpace.ScopeIndent re-indents a body that moves. Empty
brackets split over lines are joined, and so is a destructuring list, unless it skips an element, as in `[$a, , $c]`.

**A chain** with two or more `->` or `?->`, as in `$query->where($a)->get()`, that's too long for its line puts each
arrow at the start of a line of its own, property accesses included, indented once past the line with the object, as
PER's own example does. Each link is then laid out in its own line's room, so a link's call can hug its argument. A `::`
never starts a line, so a static call stays with the object, as in `Foo::create()`. A single arrow is part of a call,
as in `$this->process(`, so only its arguments are split. A chain that's an expression's last operand doesn't stay
after its operator when it's too long for its own line: the operator starts a line first.

A line break before a call's opening bracket, as after `new` or before a `::`, is never a place to split, so with
`strict` it's joined, as in `new Order()`. An `echo` with several values is a call without brackets: joined if it
fits, and otherwise one value per line, the first after `echo`, each later one indented once, with no trailing comma.

**A ternary** too long for its line takes three lines: the condition, then `?` and its value, then `:` and its value,
each new line indented once, as section 6.4 says "ternaries MUST occupy 3 lines, never 2". A short ternary takes two,
with `?:` starting the second. Each part is then split in the room its own line leaves it, outermost first. After a
group split over lines, such as one holding a split ternary, the next operator starts a line.

**A `key => value` pair**, in an array, a `yield` or a `match` arm with one condition, is one expression, and so is an
assignment, `$target = $value`, its target as the key, with any assignment operator, a property's default or a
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

A `match` arm with several conditions is a pair too, with its conditions as the key. Conditions too long for their
line on their own go one per line, level with the first, with a trailing comma, and `=>` goes on a line of its own.
Conditions split that fit on one line are joined, without the trailing comma. There's never a line break after a `=>`.

An arrow function is a pair too, with its signature as the key, which must be on one line. As an argument, it's an
ordinary one: never hugged, so a call holding one is chopped down when it doesn't fit.

Nested arrow functions, as in `fn($a) => fn($b) => $a + $b`, break before the fewest `=>` that let every line fit with
the body on one line, the outer arrows first on a tie. Each `=>` that breaks starts a line indented once past the line
before it. If no such layout fits, every `=>` breaks, and the body is split in its own line's room.

An expression fits on its line if its own text, and any punctuation straight after it, such as a `;`, `,` or `)`, fit
within `maxLineLength`. What follows that, such as an array value after its key, or a comment, is never a reason to
split it.

Each new line starts with its operator, and is indented once past the line the expression starts on. In a control
structure's condition or a loop header, the lines split at `&&` or `||` are indented once past the line with the `(`,
and a line split at any other operator once past the line its operand starts on. These are the indents
[`PERCS31.Operators.OperatorPlacement`](#percs31operatorsoperatorplacement) checks, with Jumbo's
`requireExactConditionIndent`. This sniff only reports where the lines break. A wrong indent, or an operator at the end
of a line, is that sniff's to report.

It covers every binary operator, including `.`, `instanceof` and, on PHP 8.5, `|>`. `and`, `or` or `xor` ends
an expression, as they bind more loosely than assignment. So does a `,`, any other `=>`, an assignment inside a
ternary's branch, or the brackets of a call, array or control structure. Each argument of a call is its own expression.

These are left alone, and `RequireSingleLineStatement` still checks the first:

- An expression with a comment, a heredoc or nowdoc, a multi-line string, or a line break inside an operand it doesn't
  read, such as `$a` then `->b` on the next line, or an arrow function's signature split over lines.
- A `case` condition.
- An expression written on one line that's too long, unless it's a whole statement, a value after an assignment or
  `return`, a `key => value` pair that starts its line, a condition on its own line, or an argument or value on its own
  line in a call or array split over lines. Anywhere else, a split would clash with the layout around it.
- A ternary with another inside it that isn't in brackets.

**String expressions:** with `reflowStringExpressions` on, as it is in Jumbo, a string expression is rewritten as the
fewest strings it can be, then laid out. A string expression is a chain of `.` operations, a string literal, or an
argument of `echo`, `print` or `<?=`.

- Text is merged: `'cat ' . 'dog'` becomes `'cat dog'`.
- A variable, with any property reads, nullsafe property reads, method calls or array accesses, is interpolated:
  `'Age: ' . $user->age` becomes `"Age: $user->age"`. It gets braces where it needs them, as in `"{$d}km"`.
- `(string)` and `->__toString()` are dropped where the value is converted to a string anyway: in a concatenation,
  and around a whole argument of `echo`, `print` or `<?=`.
- A decimal integer is merged as text. Anything else stays an operand of `.`: a call, a constant, a static property,
  arithmetic, a float, a ternary and the like.
- Grouping parentheses are dropped around a concatenation inside a concatenation, and around anything that becomes one
  string, as in `(' ' . $type->name)`.
- Text from a single-quoted string is escaped when it goes into a double-quoted one, including every `$`.
- A string that's exactly one literal as written keeps its quotes, for `Squiz.Strings.DoubleQuoteUsage` to decide. Any
  other is single-quoted if it can be.
- Braces already around a variable are kept. [`InterpolatedVariables`](Jumbo_Custom_Sniffs.md#jumbostringsinterpolatedvariables)
  adds the rest, in Jumbo.

If the result doesn't fit, each line breaks before the last `.` that fits on it. A string too long for a line of its
own is split after the last space that fits, or, if there's none, after the last variable, or, if there's none, after
the last character. The new lines start with `.`, indented as above. A piece that's just a variable is written
without quotes, as in `. $user->name`, as the `.` converts it to a string anyway.

**Heredocs and nowdocs:** a string that becomes one string, with two or more line breaks, and doesn't fit on its line
with them written as `\n`, is written as a heredoc instead, or a nowdoc if it would be single-quoted, as php-cs-fixer's
`multiline_string_to_heredoc` does. That includes a string literal written over several lines. Its value never
changes: `\n` becomes a line break, `\"` a `"`, and in a nowdoc `\'` a `'` and `\\` a `\`; a trailing line break
keeps an empty line before the closing marker. The body and the marker are indented once past the line the `<<<` is
on, as [`HeredocLayout`](#percs31stringsheredoclayout) requires. The marker names the content's language only where
that's certain, with no escape or variable in it: `JSON` if it starts with `{` or `[` and is valid JSON, `XML` if it
starts with `<?xml` and parses, and `HTML` if it starts with `<!DOCTYPE html` or `<html`. Otherwise it's `TEXT`, then
`TEXT2` and so on, where a line of the content would end the heredoc early. A name straight after the string, as in
`"..."and $b`, gets a space after the closing marker. Whether a heredoc should be a nowdoc is left to
`Generic.Strings.UnnecessaryHeredoc`.

A string isn't written as a heredoc, but split as above, or left alone if it's written over several lines:

- Where a line of the heredoc would be too long, including its first line with the code before it, and its last line
  with the code after it.
- In a function's parameters, as PHP_CodeSniffer loses track of the function's body after a heredoc there.
- In a file whose line breaks aren't `\n`, as a heredoc's line breaks are the file's, so its value would change.
- Where a line starts with a tab, as PHP rejects a body indented with both.

A string expression is laid out like this where an expression on one line can be split, as above, where it starts its
own line, and where it's a whole ternary branch whose `?` or `:` starts a line. One that ExpressionFormat puts on its
own line, after a split before an outer operator, is laid out from there too. Anywhere else, it's only rewritten, and
only if the result fits on its line. A string with a comment, a heredoc or nowdoc, or `${` is left alone, as is one in
`declare()`, and one with a line break inside it, unless it's written as a heredoc or nowdoc.

| Code                          | Reported for                                                                    |
| ----------------------------- | ------------------------------------------------------------------------------- |
| `TooLong`                     | An expression written on one line that's too long                               |
| `ShouldBeSingleLine`          | A split expression that fits on one line, with `strict`                         |
| `IncorrectSplit`              | A longer expression that isn't laid out as above, with `strict`                 |
| `IncorrectStringFormat`       | A string expression that isn't written or laid out as above                     |
| `UseHeredoc`                  | A string with two or more line breaks that doesn't fit, not as a heredoc        |
| `UnnecessaryStringConversion` | A `(string)` or `->__toString()` around an argument of `echo`, `print` or `<?=` |

**Auto-fixable:** yes. Without `reflowStringExpressions`, only the whitespace around its operators and inside its
grouping parentheses changes.

**Good:**

```php
$isMatch = ($bestValue < 1.0 && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0 && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$message = 'Cannot convert ' . Units::format($quantity) . ' to ' . Units::format($targetUnit)
    . ' as their dimensions differ: ' . Units::dimensions($quantity) . ' and ' . Units::dimensions($targetUnit) . '.';

$message = "The distance from here to the Sun is {$earth->distSun}km, which takes light about {$minutes} minutes to "
    . 'cross.';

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

**Bad:**

```php
$isMatch = ($bestValue < 1.0
    && $prefixedValue > $bestValue)
    || ($prefixedValue >= 1.0
    && $prefixedValue < $bestValue && $prefixedValue !== $previousValue);

$total = $price
    + $tax;

$message = 'Cannot convert ' .
    Units::format($quantity);

$message = 'Hello, ' . $name . '!';

echo (string) $total;

$labels = [
    'description' => 'A long description that fits on a line of its own, so the line breaks before its => to put it '
        . 'there.',
];
```

**Configuration:**

| Property                  | Type | Default | Description                                                                 |
| ------------------------- | ---- | ------- | --------------------------------------------------------------------------- |
| `maxLineLength`           | int  | 120     | Maximum line length.                                                        |
| `reflowStringExpressions` | bool | false   | Rewrite and lay out string expressions. True in Jumbo.                      |
| `strict`                  | bool | false   | Require the one layout, not only a split of what's too long. True in Jumbo. |

To use a different limit, set every line-length property, as described in [Line Length](LineLength.md).

---

## PERCS31.Formatting.MethodChaining

Checks a method chain split across lines:

- The first method is on the next line, not on the line with the object. Property accesses before it, as in
  `$this->query`, can stay on that line. A blank line before the first method is reported as
  `BlankLineBeforeFirstMethod`. One before a later method is allowed.
- Each `->` or `?->` starts its line. One at the end of a line is reported as `OperatorAtEndOfLine`.
- Each of those lines is indented once past the line the chain starts on, reported as `Indent`.

A chain is one expression, so it ends at an operator, a comma or an enclosing bracket. In `$a->isValid()` then `&& $b`
then `->check()`, the first call is on one line, and isn't part of the chain that's split.

The indent is measured from the line with the chain's object. When the chain is a ternary's branch, or follows a wrapped
operator, that's a continuation line, and the chain's lines are indented once past it.

**Why:** [PER Coding Style 3.1, Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says method chaining MAY be put on separate lines, "where each subsequent
line is indented once", and that the first method MUST then be on the next line. Its example starts each wrapped line
with the `->`.

This replaces `PEAR.WhiteSpace.ObjectOperatorIndent`, which has no property for any of these:

- It takes every `->` in a statement as one chain, and measures the indent from the line the statement starts on. So it
  reported a chain in a ternary's branch that was indented past its object, and its fix lined the two up.
- It lets the first method stay on the object's line.
- Its `StartOfLine` code skips a statement's first operator, so `$user = $repository->` then `find($id);` passed, and
  its fix leaves a blank line when the operator is alone on its line.

**Auto-fixable:** yes. The fix moves the first method to the next line, indented once, and an operator at the end of a
line to the start of the next. An operator followed by a comment is left to a person.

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

---

## PERCS31.Formatting.TrailingComma

Requires a trailing comma after the last arm of a multi-line `match`, the last name in a multi-line compound namespace,
the last item in a multi-line `list()`, or the last argument in multi-line arguments to an anonymous class, `clone()`,
`exit()`, `die()` or a call through an expression, such as `$handlers[$name](`, and disallows one when the list is on a
single line. A `match` arm's conditions are a list too: no comma before the `=>` when they're on one line, so
`1, 2, => 'a'` is reported, and one when they're split over lines, as in `1,` then `2, => 'a'`. The list is split when
it doesn't start and end on the same line, which includes one with a condition that spans lines, such as an array.

**Why:** [PER Coding Style 3.1, Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas) says the last item of a list split across lines MUST have a trailing comma,
and the last item of a list on one line MUST NOT. Slevomat's trailing comma sniffs cover calls, declarations and closure
`use` lists, and Slevomat's array sniff covers arrays and short lists, but none covers `match`, compound namespace,
`new class (`, `list()`, `clone()`, `exit()` or `die()`. Slevomat's call sniffs also skip a call unless a name, a
variable or a `)` comes before its `(`, so they miss `$handlers[$name](`, `[$object, 'method'](`, `$object->{$method}(`
and `'strlen'(`. `PhpCollective.PHP.DisallowTrailingCommaInSingleLine` reports a comma in a single-line `list()`,
`new class (`, `clone()` or `exit()`, but it goes by the comma's line, not the list's, so it also reports a comma PER
requires in a split list. A single argument split over lines, as in `clone($a, [` ... `]);`, doesn't split the argument
list, so a comma after it is reported, as [`PERCS31.Functions.DisallowTrailingCommaInCall`](#percs31functionsdisallowtrailingcommaincall) does for a call.

It also reports a trailing comma with a comment after it, on one line, in a parameter list, a closure's `use` list, an
array and a short list, as in `[1, 2, /* Why. */]`. The sniffs that check those lists look for the comma straight before
the closing bracket, so the comment hides it from them. `Squiz.Arrays.ArrayDeclaration` also skips a short list after a
`foreach`'s `as`, so a comma in one on a single line, as in `foreach ($rows as [$a, $b,])`, is reported here.

**Auto-fixable:** yes. A missing comma goes after the last item, before any comment. A comma that isn't allowed is
removed, and a comment after it is kept.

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

---

## PERCS31.Functions.ArrowFunctionSpacing

Disallows a space or line break before the semicolon that ends an arrow function, a line break after `fn`, and a blank
line before a wrapped `=>`.

**Why:** [PER Coding Style 3.1, Section 7.1](https://www.php-fig.org/per/coding-style/#71-short-closures) says the semicolon at the end of the expression MUST NOT be preceded by a
space. `SlevomatCodingStandard.Functions.ArrowFunctionDeclaration` checks the spacing around `fn` and `=>`, but not
this. PER has no such rule for other statements, so `$a = 1 ;` isn't checked.

Section 7.1 also says the `fn` keyword MUST NOT be succeeded by a space. The Slevomat sniff reports a space there, but
not a line break, as `allowMultiLine`, which lets `=>` start the next line, turns that check off. So this sniff reports
a line break after `fn`, as `LineBreakAfterFn`.

Section 7.1 also says that when the expression is split to a subsequent line, the `=>` MUST be on the second line. So a
blank line before a wrapped `=>` is reported, as `BlankLineBeforeArrow`.

**Auto-fixable:** yes, unless a comment follows `fn` on its line.

**Good:**

```php
$double = fn(int $x): int => $x * 2;
```

**Bad:**

```php
$double = fn(int $x): int => $x * 2 ;

$triple = fn
(int $x): int => $x * 3;
```

---

## PERCS31.Functions.DisallowTrailingCommaInCall

Disallows a trailing comma after the last argument of a call, unless the argument list is split across lines. This
replaces `SlevomatCodingStandard.Functions.DisallowTrailingCommaInCall`, which it extends.

**Why:** [PER Coding Style 3.1, Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas) says the last item of a list MUST NOT have a trailing comma unless the list
is split across lines. [Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says a single argument split across lines, such as an array or a closure, doesn't
split the argument list. So in `foo([` ... `],);` the list isn't split, and the comma isn't allowed.

An argument list is split when its first argument starts on the line after the `(`, or its `)` is on a line of its own.

The Slevomat sniff checks every call, or with its `onlySingleLine` property, only one whose parentheses are on the same
line, which misses `],);`. This subclass skips a split list, and leaves the rest to the parent, with `onlySingleLine`
off. [`PERCS31.Formatting.TrailingComma`](#percs31formattingtrailingcomma) applies the same rule to the arguments of an anonymous class, `clone()`,
`exit()` and `die()`.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
$total = sum([
    1,
    2,
]);

$total = sum(
    [1, 2],
    $precision,
);
```

**Bad:**

```php
$total = sum([
    1,
    2,
],);

$total = sum($first, $second,);
```

---

## PERCS31.Functions.FunctionCallLayout

Checks the spacing and layout of a function call's argument list, including `clone()`'s. This replaces
`PSR2.Methods.FunctionCallSignature`, which it extends.

**Why:** [PER Coding Style 3.1, Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) sets the rules for a call: no space before or just inside the parentheses,
and when split, the first argument on the next line and one per line. The parent checks those, with these gaps:

- It doesn't check `clone()`, which section 4.7 calls a function. This sniff does. Parentheses that may only group the
  object, as in `clone ($a)->b`, aren't an argument list. A space before the parentheses, as in `clone ($a)`, is
  reported as `SpaceBeforeOpenBracket`, as for any other call.
- Its fix for a space before a call's parentheses deletes a comment there, as in `foo /* Why. */ ($a)`. This sniff
  reports that case with no fix, and leaves the call's other checks until the comment is moved.
- It reads a `set` hook's parameter list, as in `set (string $value)`, as a call to `set()`. That list is part of the
  hook's declaration, so this sniff skips it, and [`PERCS31.Classes.PropertyHooks`](#percs31classespropertyhooks) checks it instead.
- It reads the `...` of a first-class callable split over lines, as in `foo(` then `...` then `)`, as an argument on a
  line of its own, and its fixes fight those of `Universal.WhiteSpace.FirstClassCallableSpacing`, which reports the
  split, as [Section 4.8](https://www.php-fig.org/per/coding-style/#48-function-callable-references) says the `...` MUST NOT have whitespace before or after it. So this sniff skips such a call. On
  one line, the parent reports `foo( ... )` too, and the two fixes agree.
- It reads `require`, `include` and their `_once` forms as function names, so it reports the space in
  `include ($a ? 'x' : 'y') . '.php';`. They're language constructs, and the parentheses only group an expression. PER
  has no rule for them, so this sniff skips them.
- It reads a call as one line when a closure or a `match` split over lines is followed by an argument on a new line,
  as in `foo(function () {` ... `},` then `$b);`. It finds an argument's end at the closure's closing brace, not the
  comma after it. Section 4.7 only exempts "A single argument being split across multiple lines", so this sniff reads
  the call as split when an argument starts on a later line than the one before it ends.

It's named Layout, not Signature like its parent, as a function's signature is its declaration. PSR-12 turns off the
parent's `SpaceAfterCloseBracket` and `OpeningIndent` codes, so they're off here too.

The parent also reports every blank line in a multi-line argument list, as `EmptyLine`. [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows blank lines
"except where explicitly forbidden", and nothing forbids one between two arguments. So the ruleset excludes that code,
and this sniff reports only a blank line straight after the `(`, as `BlankLine`, as the first argument goes on the next
line. One straight before the `)` has its own code, `BlankLineBeforeCloseBracket`, which the ruleset excludes, as
section 4.7 has no rule for it.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
$copy = clone($original, [
    'name' => 'Copy',
]);

$length = strlen(...);
```

**Bad:**

```php
$copy = clone( $original );
$copy = clone ($original);
$copy = clone($original,
    ['name' => 'Copy'],
);
```

---

## PERCS31.Functions.MultiLineFunctionDeclaration

Checks the layout of function, closure and arrow function declarations, including the placement of the opening brace,
except in an empty body written as `{}` on one line, e.g. `function reset(): void {}`. This replaces
`Squiz.Functions.MultiLineFunctionDeclaration`.

**Why:** `Squiz.Functions.MultiLineFunctionDeclaration` rejects an empty body written as `{}` on one line, which
[PER Coding Style 3.1, Sections 4.4 and 7](https://www.php-fig.org/per/coding-style/#7-closures) requires for a closure and recommends for a function. This sniff skips that
case, and leaves everything else to the parent. For an empty body after a single-line signature, the parent's
`CloseBracketNewLine` check is skipped too, as it can't be run on its own. See [PERCS31.Formatting.EmptyBody](#percs31formattingemptybody).

The parent also reports every blank line in a multi-line parameter or `use` list. [Section 2.3](https://www.php-fig.org/per/coding-style/#23-lines) allows blank lines "except
where explicitly forbidden", and [section 12.4](https://www.php-fig.org/per/coding-style/#124-example)'s example has one between two parameters. So the ruleset excludes the
parent's `EmptyLine` code, and this sniff reports blank lines itself, as `BlankLine`. One between two parameters, or two
of a closure's `use` variables, is allowed. One straight after `(` is reported, and so is one after a parameter's
attributes, which section 12.2 forbids. One straight before `)` has its own code, `BlankLineBeforeCloseBracket`, which
the ruleset excludes, as sections 4.5 and 7 don't forbid it.

The parent also wants every line of a multi-line parameter or `use` list at the same indent, so it reports a default
value wrapped at an operator, as in `string $name = 'a'` then `. 'b',`. That line continues its parameter, so
[section 6.4](https://www.php-fig.org/per/coding-style/#64-operators-placement) indents it once more. The parent's check can't skip one kind of line, so the ruleset excludes its `Indent`
code, and this sniff checks the indent itself, as `ParameterIndent`: only a line that starts a parameter, a `use`
variable or their attributes, and each closing parenthesis. A continuation line is left to
[`PERCS31.Operators.OperatorPlacement`](#percs31operatorsoperatorplacement).

The parent reads a parameter list split only by an attribute, as in `function a(#[Sensitive]` then `$password)`, as a
single-line declaration, so the split wasn't reported. This sniff reads any list whose parentheses are on different
lines as multi-line, so the first parameter goes on the line after `(`, and `) {` on a line of their own, as [section 4.5](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters)
requires.

The parent doesn't check an arrow function. [Section 7.1](https://www.php-fig.org/per/coding-style/#71-short-closures) says an arrow function follows the same rules as a closure, so
this sniff checks its split parameter list too:

- The first parameter on the line after `fn(`.
- One parameter per line, each indented once.
- The closing parenthesis on a line of its own.
- Blank lines, as above.

An arrow function has no braces, so the brace checks don't apply.

The parent would also indent every line of a promoted parameter's multi-line hook list as a parameter, fighting
[`PERCS31.WhiteSpace.ScopeIndent`](#percs31whitespacescopeindent) until `phpcbf` fails. [`PERCS31.Classes.PropertyHooks`](#percs31classespropertyhooks) already reports that code, which
has to be rewritten, so this sniff leaves that parameter list alone.

The parent's fix for a closure's `use` on the line after the closing parenthesis never finished. One of its fixes added
a space before `use`, leaving it on its line, and another indented that line, each undoing the other until `phpcbf`
failed. This sniff reports that `use` itself, with the parent's `SpaceBeforeUse` code, and joins it to the parenthesis's
line, giving `) use ($var) {`. It's a workaround for a bug in `PEAR.Functions.FunctionDeclaration`, to remove once
that's fixed.

**Auto-fixable:** yes, as the parent.

---

## PERCS31.Functions.NullableTypeDeclaration

Disallows a space between the `?` of a nullable type and the type, wherever a type can appear. This replaces
`PSR12.Functions.NullableTypeDeclaration`, and the same check in `SlevomatCodingStandard.Classes.PropertyDeclaration`
(`WhitespaceAfterNullabilitySymbol`), which only covers a property.

**Why:** [PER Coding Style 3.1, Section 4.5](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters) says there MUST NOT be a space between the question mark and the type. The
PSR-12 sniff checks every position but one: PHP_CodeSniffer doesn't know about hooks, so the sniff doesn't see the `?`
in a `set` hook's parameter.

**Auto-fixable:** yes, unless a comment comes after the `?`.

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

---

## PERCS31.Functions.RequireTrailingCommaInCall

Requires a trailing comma after the last argument of a call split across lines, but not after the `...` of a first-class
callable. This replaces `SlevomatCodingStandard.Functions.RequireTrailingCommaInCall`, which it extends.

**Why:** [PER Coding Style 3.1, Section 2.6](https://www.php-fig.org/per/coding-style/#26-trailing-commas) says the last item of a list split across lines MUST have a trailing comma.
The Slevomat sniff checks that, but reads the `...` of a first-class callable as the last argument. So for one split
over lines, its fix adds a comma, giving `...,`, which is a parse error. It has no property to turn that off, so this
subclass skips a first-class callable, and leaves everything else to the parent.
`Universal.WhiteSpace.FirstClassCallableSpacing` reports the split, and fixes it to `foo(...)`.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
$largest = max(
    $first,
    $second,
);
```

**Bad:**

```php
$largest = max(
    $first,
    $second
);
```

---

## PERCS31.Namespaces.CompoundNamespaceLayout

Requires a compound namespace split across lines to have one name per line, indented once past the `use` line, with the
first on the line after the `{`, the `}` on a line of its own, and no blank line in it. In a compound namespace on one
line, it disallows a space after the `{` or before the `}`.

**Why:** [PER Coding Style 3.1, Section 3](https://www.php-fig.org/per/coding-style/#3-declare-statements-namespace-and-import-statements) shows a compound namespace on one line, and one split with a name on each line.
Its text sets no layout, so the two examples are read as the two allowed forms, as for a single-line and a multi-line
array. See [PER-CS 3.1 Judgement Calls](PERCS31/PER-CS_3.1_Judgement_Calls.md#a-compound-namespace-split-over-lines). No inherited sniff checks which line a name is on, its indent, or the space
inside the braces.

Section 3 also says a block of the file header MUST NOT contain a blank line, and a compound namespace is part of the
block of imports. So a blank line anywhere in one is reported, as `BlankLine`.

Every single-line example, in section 3 and in the overview, is written `{ClassA as A, ClassB}`, with no space inside
the braces. That's read as setting the spacing, as it's how the spec writes every list in brackets.

A name's indent is reported as `NameIndent`. [`PERCS31.Formatting.TrailingComma`](#percs31formattingtrailingcomma) checks the comma after the last name.
`Universal.WhiteSpace.CommaSpacing` checks the space around each comma, and `Universal.UseStatements.KeywordSpacing` the
space around `as`.

**Auto-fixable:** yes, unless a comment is in the way.

**Good:**

```php
use Vendor\Package\{ClassA, ClassB};
use Vendor\Other\{
    ClassC,
    ClassD,
};
```

**Bad:**

```php
use Vendor\Package\{ ClassA, ClassB };
use Vendor\Other\{ClassC,
    ClassD, };
```

---

## PERCS31.NamingConventions.AcronymCasing

Warns about an acronym in capitals in a name: a class, interface, trait, enum, enum case, enum constant, namespace,
function, method, property, parameter, variable, global constant, import alias or trait alias.

**Why:** [PER Coding Style 3.1, Section 2.7](https://www.php-fig.org/per/coding-style/#27-naming) RECOMMENDS treating acronyms like regular words.

The sniff splits a name into words, working back from its last character:

- Underscores separate parts, and each part is split on its own.
- If the last letter is lower-case, the word goes back to the first capital, which is included.
- If it's upper-case, the word goes back to the first character that isn't a capital, which isn't included.
- A run of digits is a word of its own. So `HTTP2Supported` is `HTTP`, `2` and `Supported`, and `B2B` is `B`, `2` and
  `B`.

An acronym is a word of two or more capitals. So `HTTPClient`, `HTTP2Client`, `parseURL`, `getID`, `getURLs` and
`IHeartAI` are all reported.

It doesn't report:

- A single capital, which is an initial, not an acronym, as in `ClassA`, `EDayOfWeek`, `getX` or `getTType`. So `getIDs`
  passes, as it's `get`, `I` and `Ds`.
- A constant with no lower-case letter, such as `HTTP_OK` or `ID`. That's UPPER_CASE, which is how a constant is
  written, not an acronym in a name. It covers a global constant, from `const` or `define()`, and a class, interface,
  trait or enum constant. Every other name in capitals is reported, such as `$ID`, `ID()` and `class HTTP`.
- A class constant outside an enum, as UPPER_CASE is required.
- PHP's reserved variables, such as `$_SERVER`.
- A property where it's used, such as `$this->userID` or `self::$userID`, as it may belong to a class you don't control.
  It's reported where it's declared.
- A class where it's used, such as `new HTTPClient()`, for the same reason.

A name you can't change, such as a method overriding a parent's, is reported too. A variable is reported at each use.

The `excludedNames` property allows whole names, as a comma-separated list. Matching is case-sensitive, and a variable's
`$` is optional. Each part of a namespace counts as a name of its own, so `PERCS31` allows `PERCS31\Sniffs`, but not
`PERCS31\HTTP`. It suits a name used in many files, such as a namespace:

```xml
<rule ref="PERCS31.NamingConventions.AcronymCasing">
    <properties>
        <property name="excludedNames" value="PERCS31,legacyID"/>
    </properties>
</rule>
```

For a name declared once, a `phpcs:ignore` comment on its line does the same job.

**Auto-fixable:** no, as references to the name elsewhere wouldn't change.

**Good:**

```php
class HttpClient
{
    private int $userId = 0;

    public function getId(): int {}
}
```

**Bad:**

```php
class HTTPClient
{
    private int $userID = 0;

    public function getID(): int {}
}
```

---

## PERCS31.NamingConventions.ValidClassName

Requires class, interface, trait and enum names to be in PascalCase: a capital first letter, only letters and digits,
and at least one lower-case letter. This replaces `Squiz.Classes.ValidClassName`.

**Why:** PSR-1 says class names MUST be in `StudlyCaps`, and [PER Coding Style 3.1, Section 2.1](https://www.php-fig.org/per/coding-style/#21-basic-coding-standard) reads that as PascalCase,
with the first letter of every word capitalized. [Section 4](https://www.php-fig.org/per/coding-style/#4-classes-properties-and-methods) says "class" covers classes, interfaces, traits and enums.
PascalCase mixes upper and lower case, so a name with no lower-case letter isn't in it. The Squiz sniff allows one, and
this sniff extends it to report one.

- **Passes:** `Client`, `HttpClient`, `HTTPClient`, `Http2`, `ClassA`, `Vector3D`, `X509Certificate` and `IAnimal`.
- **Fails:** `FOO`, `HTTP`, `A`, `C2`, `B2B`, `HTTP2`, `client` and `Foo_Bar`.

**Auto-fixable:** no. Renaming a class would break references to it in other files.

**Good:**

```php
class HttpClient {}

interface JsonParser {}
```

**Bad:**

```php
class http_client {}

interface JSON {}
```

---

## PERCS31.NamingConventions.ValidConstantName

Checks constant names: class constants in UPPER_CASE, except in an enum, where PascalCase is also allowed, and
recommended, and no constant name with a single leading underscore. This replaces
`Generic.NamingConventions.UpperCaseConstantName`.

**The case.** PSR-1, which PER Coding Style builds on, requires class constants in UPPER_CASE, and the Generic sniff
applies that to every constant. [PER Coding Style 3.1, Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations) says constants in an enum MAY use either PascalCase or
UPPER_CASE, and PascalCase is RECOMMENDED. So for an enum constant:

- PascalCase passes, as [`ValidClassName`](#percs31namingconventionsvalidclassname) defines it.
- UPPER_CASE gets an `EnumConstantNotPascalCase` warning. A name with no lower-case letter, such as `OK` or `A`, is
  UPPER_CASE.
- Anything else, such as camelCase or `Default_Colour`, gets an `EnumConstantInvalidCase` error.

Other class, interface and trait constants are left to the parent, as `ClassConstantNotUpperCase`.

**The underscore.** [PER Coding Style 3.1, Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says constant names MUST NOT be prefixed with a single underscore,
reported as `Underscore`. A double underscore, as in `__A`, passes, as section 4.3 says "a single underscore", and it
passes on a method.

**Global constants.** A global constant isn't checked by default, as neither PSR-1 nor PER has a rule for it, and the
underscore rule is about showing visibility, which only a class constant has. Set `checkGlobalConstants` to check one:
UPPER_CASE for a constant from `const` or `define()`, and for an alias of a constant, as in `use const Foo\BAR as BAZ;`,
reported as `ConstantNotUpperCase`, and no leading underscore on one from `const`. The [Jumbo standard](Jumbo/Index.md) turns it on.

**UPPER_SNAKE_CASE.** Set `requireUpperSnakeCase` to require strict UPPER_SNAKE_CASE of every constant in upper case
that the sniff checks: words of capitals and digits, separated by single underscores. So `__HIDDEN`, `TWO__WORDS` and
`TRAILING_` are reported, as `ConstantNotUpperSnakeCase`. A single leading underscore on a `const` is only reported as
`Underscore`. PER has no such rule, so it's off by default. The Jumbo standard turns it on.

**Auto-fixable:** no. Renaming a constant is a refactor, not a fix.

**Good:**

```php
const MAX_RETRIES = 3;

enum Suit: string
{
    case Hearts = 'h';

    public const string DefaultColour = 'red';
}
```

**Bad:**

```php
class Retry
{
    public const int maxRetries = 3;
    public const int _LIMIT = 10;
}

enum Suit: string
{
    case Hearts = 'h';

    public const string defaultColour = 'red';
}
```

**Configuration:**

| Property                | Type | Default | Description                                                  |
| ----------------------- | ---- | ------- | ------------------------------------------------------------ |
| `checkGlobalConstants`  | bool | false   | Check a global constant, and an alias of a constant, too.    |
| `requireUpperSnakeCase` | bool | false   | Require strict UPPER_SNAKE_CASE of a constant in upper case. |

---

## PERCS31.NamingConventions.ValidEnumCaseName

Requires enum case names to be in PascalCase: a capital first letter, only letters and digits, and at least one
lower-case letter.

**Why:** [PER Coding Style 3.1, Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations) says enum case declarations MUST use PascalCase. This replaces
`PhpCollective.Classes.EnumCaseCasing`, from php-collective/code-sniffer, which skips a name with no capitals, such as
`hearts`, and allows a single capital, such as `A`.

PascalCase is as [`ValidClassName`](#percs31namingconventionsvalidclassname) describes:

- **Passes:** `Hearts`, `BigJoker`, `Http2`, `ClassA`, `Vector3D` and `HTTPStatus`.
- **Fails:** `FOO`, `OK`, `A`, `C2`, `B2B`, `hearts`, `bigJoker` and `Foo_Bar`.

**Auto-fixable:** no. Renaming a case would break references to it in other files.

**Good:**

```php
enum Suit
{
    case Hearts;
    case BigJoker;
}
```

**Bad:**

```php
enum Suit
{
    case hearts;
    case BIG_JOKER;
}
```

---

## PERCS31.Operators.OperatorPlacement

Requires a binary operator to start the next line when a statement wraps at it, not end this one, and that line to be
indented once past the line its expression starts on. Operators within a line aren't affected.

The expression starts after the nearest `;`, `,`, opening bracket, or full ternary `?` or `:`. Where it is decides the
indent:

- **A statement or a list item:** exactly once past the line the expression starts on. A list item is a call argument,
  an array element or a `match` arm.
- **Grouping parentheses:** exactly once past the line with the `(`, as in `$x = $a && (`. So when the group's first
  value is on the line after the `(`, a wrapped operator lines up with it.
- **An arrow function's `=>`:** exactly once past the line its own `fn` starts on, in grouping parentheses or not, so a
  nested arrow function's wrapped `=>` is indented once more than the one before it, at each level. The same goes for an
  operator wrapped in its body.
- **A control structure's condition:** at least once past the line with the `(`. Set `requireExactConditionIndent` to
  require exactly once for a line starting with a boolean operator, and exactly once past its operand's line for any
  other operator, as the Jumbo standard does. An expression nested in the condition, such as a call's argument, follows
  the rule above.
- **A multi-line `case` condition:** not checked here. See [`PERCS31.ControlStructures.SwitchDeclaration`](#percs31controlstructuresswitchdeclaration).

**Why:** [PER Coding Style 3.1, Section 6.4](https://www.php-fig.org/per/coding-style/#64-operators-placement) says that when a statement is split at an operator, the operator MUST be at
the start of the new line, and each subsequent line is indented once. Section 7.1 says the same of an arrow function's
`=>`. That's read as applying wherever an expression is split, including a list item. Sections 5.1 to 5.4 say a split
condition is indented "at least once", which, being in section 5, applies to a control structure's parentheses only.
Section 5.2's `case` example lines the operators up with the first condition.

In grouping parentheses, each line is indented once past the line with the `(`, the layout section 5.1's example gives a
condition's parentheses. The lines in a group then read as one level, and the group's own line shows that it continues
the statement.

This sniff covers every binary operator: assignment, arithmetic, comparison, bitwise and logical operators, including
`&&` and `||` in a condition, `??`, `.`, `instanceof`, the short ternary `?:`, the arrow function's `=>`, and the pipe
operator `|>` (PHP 8.5). It replaces `Universal.Operators.ConcatPosition`, which only checks `.`, and
`PSR12.ControlStructures.BooleanOperatorPlacement`, which only checks `&&` and `||` in a condition, and whose fix splits
at every one of them in the condition, however deeply nested. Two more check part of it, but aren't used.
`PhpCollective.Operators.OperatorPosition` misses `=`, the comparison operators, `|`, `instanceof`, an arrow function's
`=>` and `|>`, and doesn't check the indent. `PEAR.Formatting.MultiLineAssignment` only checks `=`, and can't fix it.
Section 6.2 doesn't list `=>`, so one in an array or `match` arm
isn't checked. An assignment operator before a multi-line array's `[` on the next line is left to
[`PERCS31.Arrays.MultiLineArrayLayout`](#percs31arraysmultilinearraylayout), whose fix gives `$a = [`.

A short ternary with something between its `?` and `:`, such as `$a ? : $b`, is joined by
[`PERCS31.Operators.OperatorSpacing`](#percs31operatorsoperatorspacing) first, and checked here as `?:`.

**A full ternary.** Section 6.4 says a multi-line ternary MUST occupy three lines, never two. So a ternary split at its
`?` or `:` takes three lines, with `?` and `:` each starting a line, indented once, reported as `TernaryLayout`. Each is
followed by its value on the same line, so a `?` or `:` alone on a line is reported too. A blank line before the `?` or
`:` adds a line, so it's reported as `BlankLineInTernary`. Only a value or condition that wraps over lines of its own
may make a ternary longer than three lines.
`SlevomatCodingStandard.ControlStructures.DisallowTrailingMultiLineTernaryOperator` only reports a `?` at the end of a
line, so it isn't used. No inherited sniff reports a ternary on two lines, a trailing `:`, or the wrong indentation. The
`?` of a nullable type in a `set` hook's parameter, which PHP_CodeSniffer reads as a ternary's, is skipped.

A ternary is split if there's a line break right before or after its `?` or `:`. A value or condition split over lines
doesn't split it, so it's left alone, as other binary operators are.

A ternary nested in another's middle operand is checked as a ternary of its own, so it's indented once past the line it
starts on:

```php
$label = $isActive
    ? $isAdmin
        ? 'Admin'
        : 'User'
    : 'Inactive';
```

The indentation is always 4 spaces, as [PER Coding Style 3.1, Section 2.4](https://www.php-fig.org/per/coding-style/#24-indenting) requires. This sniff doesn't use the `indent`
property of `PERCS31.WhiteSpace.ScopeIndent`.

**Auto-fixable:** yes, unless a comment follows an operator at the end of a line, or is next to a full ternary's `?` or
`:`.

**Good:**

```php
$label = $isActive
    ? 'Active'
    : 'Inactive';

$options = $isActive ? [
    'active' => true,
] : [];

$total = $price * $quantity
    + $shipping
    - $discount;

$label
    = $isActive ? 'Active' : 'Inactive';

$this->expectOutputString(
    'first'
        . 'second',
);

if (
    $isActive
    && $prefix
        . $name === 'admin'
) {
    run();
}
```

**Bad:**

```php
$label = $isActive
    ? 'Active' : 'Inactive';

$label = $isActive ? 'Active' :
    'Inactive';

$options = $isActive ? [
    'active' => true,
]
    : [];

$total = $price * $quantity +
    $shipping -
    $discount;

$label =
    $isActive ? 'Active' : 'Inactive';

$sum = $a
        + $b;

$this->expectOutputString(
    'first'
    . 'second',
);
```

**Configuration:**

| Property                      | Type | Default | Description                                                      |
| ----------------------------- | ---- | ------- | ---------------------------------------------------------------- |
| `requireExactConditionIndent` | bool | false   | Require the exact indent in a condition, not just at least once. |

---

## PERCS31.Operators.OperatorSpacing

Requires at least one space around binary operators, including `&&`, `||`, `and`, `or`, `xor`, `.` and the pipe operator
`|>`. This replaces `PSR12.Operators.OperatorSpacing`.

**Why:** [PER Coding Style 3.1, Section 6.2](https://www.php-fig.org/per/coding-style/#62-binary-operators) says all binary operators MUST be preceded and followed by at least one
space, and section 6 allows more for readability. PSR-12's sniff checks that, but doesn't know `|>` (PHP 8.5).
PHP_CodeSniffer 4.0 doesn't define `T_PIPE` itself, but passes PHP's own token through on PHP 8.5, so this sniff
registers it when it's defined. On PHP 8.4, where `|>` is a parse error, PHP_CodeSniffer reads it as `|` and `>`, so
this sniff leaves a `|` directly before a `>` alone, and a fix doesn't split the operator.

The parent reads a `+` or `-` that starts a statement, as in `foo();` then `-$a->b();`, as binary, and reports the
missing space before it. A unary operator is left undefined by section 6, so this sniff skips it.

The parent skips an `=` directly followed by `&`, so this sniff checks it. PHP has no `=&` operator: it reads an `=` and
a reference `&`, so the `=` needs a space each side like any other. `$x=&$a` and `$x =&$a` are reported, and fixed to
`$x = &$a`. This sniff adds the space after the `=`, and [`PERCS31.Operators.UnaryOperatorSpacing`](#percs31operatorsunaryoperatorspacing) removes any after the
`&`, so `$x =& $a` is fixed to `$x = &$a` too.

Unlike the PSR-12 sniff, it doesn't check `=>`, which section 6.2 doesn't list. Each use of `=>` has its own sniff, such
as [`PERCS31.WhiteSpace.ArrowSpacing`](#percs31whitespacearrowspacing) for a `match` arm's and an array's.

It extends `Squiz.WhiteSpace.OperatorSpacing`, which requires exactly one space, and covers PSR-12's operators too. The
ruleset excludes the codes for more than one space, `SpacingBefore` and `SpacingAfter` and their `Amp` versions, so only
a missing space is reported. A standard that wants exactly one space turns them back on, as the [Jumbo standard](Jumbo/Index.md) does.

The `=` of a parameter's default value is a binary operator too, so `int $a    = 1` passes and `int $a=1` is reported.
`Squiz.Functions.FunctionDeclarationArgumentSpacing` wants exactly one space, so the ruleset excludes its
`SpaceBeforeEquals` and `SpaceAfterEquals` codes, and this sniff checks the `=` instead. Set `checkDefaultValues` to
`false` to leave it to that sniff, as the Jumbo standard does.

The `|` in a multi-catch, e.g. `catch (A|B $e)`, is a union type, not an operator, so it's skipped. [Section 2.5](https://www.php-fig.org/per/coding-style/#25-keywords-and-types) says the
union symbol MUST NOT have a space either side, which `PERCS31.TypeHints.CompoundType` checks. The parent would require
one.

The `&` of a by-reference hook, e.g. `&get => $this->items;`, isn't an operator either, so it's skipped, here and by
`PERCS31.Operators.OperatorPlacement`. So are the `|`, `&` and `?` of a `set` hook's parameter type, e.g.
`set(int|string $value)`, which `PERCS31.TypeHints.CompoundType` checks instead, and a partial function application's
placeholder, as in `foo(1, ?)` (PHP 8.6), which PHP_CodeSniffer reads as a ternary's `?`.

A short ternary must be written `?:`, with nothing between the `?` and `:`, as [section 6.3](https://www.php-fig.org/per/coding-style/#63-ternary-operators) says it follows the rules for
other binary operators, and its examples write it as one. Anything between them, such as `$a ? : $b`, is reported as
`SplitShortTernary`. That includes a line break. The fix joins them where the `:` is.

**Auto-fixable:** yes, as the parent, unless a comment is between a short ternary's `?` and `:`.

**Good:**

```php
$slug = $title |> trim(...) |> strtolower(...);
$name = $given ?: $default;
```

**Bad:**

```php
$slug = $title|>trim(...)|>strtolower(...);
$name = $given ? : $default;
```

**Configuration:**

| Property             | Type | Default | Description                                   |
| -------------------- | ---- | ------- | --------------------------------------------- |
| `checkDefaultValues` | bool | true    | Check the `=` of a parameter's default value. |

---

## PERCS31.Operators.UnaryOperatorSpacing

Disallows whitespace, including a line break, after a reference `&`. It can also check a prefix unary `+`, `-`, `!`, `~`
and `@`, which are off by default.

**Why:** [Section 4.5](https://www.php-fig.org/per/coding-style/#45-method-and-function-parameters) says "When using the reference operator `&` before an argument, there MUST NOT be a space after
it."

PERCS31 reads that as the rule for the operator, wherever it's used:

- A parameter, and a closure's `use` list.
- A reference assignment, as in `$x = &$a`.
- A `foreach` value.
- An array's values, and a destructuring list's.
- A function, closure or arrow function that returns by reference, as in `function &find()`.
- A by-reference hook, as in `&get`.

A bitwise `&` isn't a reference, so it's skipped, including in a parameter's default value.

[Section 6](https://www.php-fig.org/per/coding-style/#6-operators) leaves the other five operators undefined, so their checks are off. A standard that wants them, as [Jumbo](Jumbo/Index.md) does,
turns each on with its property. A binary `+` or `-` is skipped, as [`PERCS31.Operators.OperatorSpacing`](#percs31operatorsoperatorspacing) checks it. The
space in `- -$a` and `+ +$a` is left alone, as without it PHP reads `--` or `++`.

Section 4.5 has the same rule for the spread operator `...`, which `Generic.WhiteSpace.SpreadOperatorSpacingAfter`
checks. `Generic.WhiteSpace.IncrementDecrementSpacing` checks `++` and `--`. A cast keeps the single space after it that
section 6.1 requires.

It replaces `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpacingAfterReference`, which only checks a
parameter. `SlevomatCodingStandard.PHP.ReferenceSpacing` isn't used, as it reads a bitwise `&` in a parameter's default
value as a reference, and its fix then fights the one that puts the space back.

**Auto-fixable:** yes, unless a comment is between the operator and its operand.

**Good:**

```php
$total = &$totals[$key];

foreach ($items as &$item) {
    $item = trim($item);
}

function &find(array &$items, string $key): mixed
{
    return $items[$key];
}
```

**Bad:**

```php
$total = & $totals[$key];
$total =& $totals[$key];

foreach ($items as & $item) {
    $item = trim($item);
}

function & find(array & $items, string $key): mixed
{
    return $items[$key];
}
```

**Configuration:**

| Property                    | Type | Default | Description                                  |
| --------------------------- | ---- | ------- | -------------------------------------------- |
| `checkReferenceOperator`    | bool | true    | Check the reference operator, as in `&$a`.   |
| `checkPlusOperator`         | bool | false   | Check the unary plus operator, as in `+$a`.  |
| `checkNegationOperator`     | bool | false   | Check the negation operator, as in `-$a`.    |
| `checkNotOperator`          | bool | false   | Check the logical not operator, as in `!$a`. |
| `checkBitwiseNotOperator`   | bool | false   | Check the bitwise not operator, as in `~$a`. |
| `checkErrorControlOperator` | bool | false   | Check the error control operator, `@`.       |

---

## PERCS31.PHP.CanonicalTypes

Requires the canonical spelling of a type, wherever it's written. This replaces `Generic.PHP.LowerCaseType` and
`PSR12.Keywords.ShortFormTypeKeywords`, and, in Jumbo, `SlevomatCodingStandard.TypeHints.LongTypeHints`.

- **The short name** (`LongName`): `boolean`, `integer`, `double` and `binary` are fixed to `bool`, `int`, `float` and
  `string`, except in a declaration (see below).
- **Lower case** (`NotLowerCase`): PHP's own types, such as `INT`, `Bool` or `NULL`, are lowered. A class name is left
  alone. In a doc comment, `resource` and `scalar` count too, as in php-cs-fixer's `phpdoc_types`.

Both are checked in a cast, every native type declaration (a parameter, including a `set` hook's, a return type, a
property, a typed constant and a backed enum's type), and every type in a doc comment (`@param`, `@return`, `@var`,
`@property`, `@method` and the rest), including inside generics. A doc comment's types are all fixed at once, and only
the types change; the rest of the comment is kept as written.

In a type declaration, `integer $x` names a class called `integer`, so fixing it to `int` would change the code. Only
an import or a qualified name shows the class is meant, as PHP's own warning says, so an imported name, matched in any
case, and a qualified one such as `\integer` aren't reported. Any other long name in a declaration is reported, but not
fixed, as the class may be in another file of the same namespace, which needs no import. An enum's backing type can
only be `int` or `string`, so a long name there is fixed.

A type that PHP_CodeSniffer reads as a keyword, such as `SELF`, `STATIC` or `CALLABLE`, is left to
[`PERCS31.PHP.LowerCaseKeyword`](#percs31phplowercasekeyword), which reports it. A binary string's prefix, as in
`b'abc'`, isn't a cast.

**Why:** [PER Coding Style 3.1, Section 2.5](https://www.php-fig.org/per/coding-style/#25-keywords-and-types) says "Short form of type keywords MUST be used i.e. `bool` instead of
`boolean`, `int` instead of `integer` etc.", and "All PHP reserved keywords and types MUST be in lower case." Neither is
limited to native types, so doc types are checked too (see the Judgement Calls). PHP 8.5 deprecates all four long
names as casts. The inherited sniffs each cover part: the Generic sniff doesn't see a `set` hook's parameter or an
enum's type, the PSR-12 sniff only knows `(boolean)` and `(integer)`, Slevomat's TypeCast deletes a `(binary)` cast,
which is an alias of `(string)`, and its LongTypeHints only knows `integer` and `boolean` in doc comments.

**Auto-fixable:** yes, except a long name in a declaration.

**Good:**

```php
/**
 * @param array<string, bool>|null $flags The flags.
 */
public function count(?array $flags): int
{
    return (int) $this->total;
}
```

**Bad:**

```php
/**
 * @param array<string, boolean>|NULL $flags The flags.
 */
public function count(?ARRAY $flags): integer
{
    return (double) $this->total;
}
```

---

## PERCS31.PHP.LowerCaseKeyword

Requires PHP's keywords in lower case, including a property hook's name. This replaces `Generic.PHP.LowerCaseKeyword`,
which it extends.

**Why:** [PER Coding Style 3.1, Section 2.5](https://www.php-fig.org/per/coding-style/#25-keywords-and-types) says all PHP reserved keywords MUST be in lower case. The Generic sniff
checks them, but not a hook's `get` or `set`, as in `GET => 1;`. They aren't on PHP's list of reserved keywords, as
they're only keywords in a hook list, and PHP_CodeSniffer reads them as plain names. [Section 4.10](https://www.php-fig.org/per/coding-style/#410-interface-and-abstract-properties) calls one "the hook
keyword", and every example writes it in lower case, so this subclass passes a hook's name to the parent's check too.

A method named `get`, or a call to a function named `set`, isn't a hook, so it isn't checked.

**Auto-fixable:** yes, as the parent.

**Good:**

```php
class Counter
{
    public int $count {
        get => $this->count;
        set(int $value) => max(0, $value);
    }
}
```

**Bad:**

```php
class Counter
{
    public int $count {
        GET => $this->count;
        Set(int $value) => max(0, $value);
    }
}
```

---

## PERCS31.PHP.RequireCloneParentheses

Warns about `clone` without parentheses, such as `clone $a`, or with parentheses that hold only part of what is cloned,
such as `clone($a)->b`.

**Why:** [PER Coding Style 3.1, Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls) says `clone()` SHOULD always be called with parentheses, as it's a function
as of PHP 8.5. As it's a SHOULD, that's a warning. No inherited sniff checks it.

With the parentheses, `clone($a)` is a function call, so a space before them, as in `clone ($a)`, is reported by
[`PERCS31.Functions.FunctionCallLayout`](#percs31functionsfunctioncalllayout), as for any other call.

PHP reads `clone($a)->b` as a clone of `$a->b`, so those parentheses only group `$a`, and `clone` has none of its own.
That's reported as `PartOfOperand`. The fix makes the parentheses hold everything that is cloned: `clone($a->b)`. When
what's inside isn't a simple expression, it keeps its parentheses, so `clone($a + $b)->c` becomes `clone(($a + $b)->c)`.

**Auto-fixable:** yes, when the operand is a variable, variable variable, name or `new` expression, followed by any
`->`, `?->`, `::`, `[]` or call. A member's name may be in braces, as in `->{$name}`. It's left to a person when a
comment is between `clone` and what it clones.

**Good:**

```php
$copy = clone($original);
```

**Bad:**

```php
$copy = clone $original;
```

---

## PERCS31.Strings.HeredocLayout

Requires a heredoc or nowdoc to begin on the line of its context, and its body and closing marker to be indented once
past the line the `<<<` is on.

The `<<<` can't follow `=`, `=>`, or a keyword such as `return`, on an earlier line. `$x` followed by `= <<<` is
reported too. A `<<<` on its own line is allowed as a list item, after `(`, `[` or `,`. After a binary operator, that
operator's own sniff moves it to the start of the `<<<` line.

**Why:** [PER Coding Style 3.1, Section 10](https://www.php-fig.org/per/coding-style/#10-heredoc-and-nowdoc) says subsequent lines in a heredoc or nowdoc MUST be indented once past the
scope they're declared in, and its examples indent them once past the line holding `<<<`. No inherited sniff checks it.
PHP removes the closing marker's indentation from every body line, and rejects a body line indented less than the
marker, so this sniff checks the marker.

**Why the `=` rule:** section 10 says the heredoc MUST be on the same line as the variable it's set against. Section 6.4
only allows a split before `=`, so nothing requires one here.

**Auto-fixable:** yes, except a comment in the way of joining two lines. The indent fix moves the marker and every body
line by the same amount, keeping any extra indentation within the text.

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

---

## PERCS31.TypeHints.CompoundType

Checks a union, intersection or DNF type, in code and in doc comments. Its layout: no space around its `|` and `&`, and
when it's split across lines, one type per line, or for a DNF type, one union segment per line. And `null`: last in a
union, with `?T` recommended for a union of one type with `null`. Optionally, the types sorted, and no repeated or
redundant type.

**The spacing.** A space before or after a symbol, on its line, is reported as `SpaceAroundOperator`. A type may be
split before a symbol, so a line break there is allowed. A symbol at the end of a line is reported as
`OperatorAtEndOfLine`.

**The lines.** A type is split if any `|` or `&` outside parentheses starts a line. Then every one of them must, and a
`&` inside a DNF type's parentheses never can.

Each line that starts with a `|` or `&` must be indented as the type's first line requires:

- Level with it, when the type starts that line, as in a parameter list or a multi-catch.
- Once past it, when other code comes before the type, as in `public A`, `public const A` or `): A`.

**Why:** [PER Coding Style 3.1, Section 2.5](https://www.php-fig.org/per/coding-style/#25-keywords-and-types) says the union and intersection symbols MUST NOT have a leading or trailing
space, and that a compound type MAY be split across lines, with the symbol at the start of each line. Then each line of
a split union or intersection MUST have a single type, and each line of a split DNF type MUST have a single union
segment, with all of its intersections on that line. No inherited sniff checks the lines.

For the spacing, this replaces the `DisallowedWhitespaceAroundOperator` check of
`SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`, which counts the line break as a space, so it rejects every split
type, including PER's own examples.

It also checks the `|` between a multi-catch's types, e.g. `catch (A|B $e)`, which is read as a union type's, so the
types may be split before a `|` too. `PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing` reports that split, and can't
fix a `|` at the end of a line, so the ruleset doesn't use it.

It also checks a `set` hook's parameter type, e.g. `set(int|string $value)`, and the space inside a DNF type's
parentheses there, as `SpaceInsideParentheses`. PHP_CodeSniffer reads that type as an expression, so the Slevomat sniff
doesn't see it.

Section 2.5 doesn't set the indent. See [The Indent of a Split Type](PERCS31/PER-CS_3.1_Judgement_Calls.md#the-indent-of-a-split-type).

**`null`.** `null` must be the last type in a union, reported as `NullPosition`, and a union of one type with `null`
should be written `?T`, reported as `ShortNullable`, a warning. Both are checked wherever a type can appear, doc
comments included. `nullPosition` can put `null` first instead, or allow it anywhere, and `checkShortNullable` can turn
the `?T` check off.

Section 2.5 says `null` MUST be the last item, and that a union of a single simple type with `null` SHOULD be written
`?T`. This replaces the `NullTypeHintNotOnLastPosition` and `RequiredShortNullable` checks of
`SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`, which gets some cases wrong:

- It skips the `null` position in a type with an intersection, such as `null|(A&B)`.
- For `null|int`, it only reports the missing `?T`, not the position. `?T` is a SHOULD, so with that code set to a
  warning, the MUST is lost below warning level.
- It doesn't check a typed constant, or a `set` hook's parameter, which PHP_CodeSniffer reads as an expression.
- Its `?T` fix deletes `static` from a return type, so `static|null` becomes `?`, which is a parse error.

So this sniff makes both checks everywhere. `?T` is a SHOULD, so a warning.

**Doc comments.** A compound type in `@param`, `@return`, `@var` or any other tag follows the same rules, including
inside generics, as in `array<string, int|null>` (see
[Compound Types in Doc Comments](PERCS31/PER-CS_3.1_Judgement_Calls.md#compound-types-in-doc-comments)). A doc type split over
lines is reported, but not fixed. All of a doc comment's types are fixed at once, and the rest of it is kept as
written. In Jumbo, this replaces `SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition`.

**Sorting** (`sortTypes`, off by default, on in Jumbo): the types in each union and intersection, a DNF type's groups
and a multi-catch included, in alphabetical order, ignoring case and a leading `\`, as php-cs-fixer's `ordered_types`
does. `null` isn't sorted, as `nullPosition` places it. Reported as `NotSorted`.

**Joining** (`joinSplitTypes`, off by default, on in Jumbo): a type split across lines is joined when the line it then
makes fits within `maxLineLength`, as in `public Customer` then `|Guest $buyer;`. PER allows the split, so this is an
extra rule. Reported as `ShouldBeSingleLine`, and its lines aren't checked. A doc type is joined onto its tag's line
the same way, as in `@param Card` then `* |Cash $method`. So is any type in a `@param`, `@return`, `@var`, `@property`
or `@throws` tag split after a `|`, `&` or `,`, or inside brackets, as in `@param array<int,` then `* string> $map`,
which becomes `@param array<int, string> $map`, with a space after each comma.

**Repeated and redundant types** (`checkRedundantTypes`, off by default, on in Jumbo), in doc types only, as PHP
rejects both in a native type:

- A repeated type, as in `int|int`, is reported as `DuplicateType`, and the repeat removed.
- In a union, a type another member covers, going by
  [PHPStan's types](https://phpstan.org/writing-php-code/phpdoc-types), is reported as `RedundantType`, but not fixed,
  as the more specific type may be the one meant: `positive-int|int`, `list<float>|array`, `true|bool`,
  `array<Foo>|array`. A class is only compared with itself, as subclassing can't be known without loading code.

**Auto-fixable:** yes, unless a comment comes before a `&` that starts a line inside parentheses. A symbol at the end of
a line is moved to the start of the next. A `null` or sorting fix isn't made in a type split across lines, or with a
comment in it, and a redundant type isn't fixed.

**Good:**

```php
function reflect(
    \ReflectionObject
    |\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function iterate(
    array
    |(ArrayAccess&Traversable)
    |(Traversable&Countable) $input,
) {}

class Reflector
{
    public \ReflectionObject
        |\ReflectionClass $reflect;
}

function find((A&B)|null $a): int|string|null
{
    // ...
}

class Limits
{
    public const ?int MAX = null;
}
```

**Bad:**

```php
function reflect(
    \ReflectionObject|\ReflectionClass
    |\ReflectionMethod $reflect,
) {}

function iterate(
    array
    |(ArrayAccess
    &Traversable) $input,
) {}

function indent(
    array
        |string $input,
) {}

class Reflector
{
    public \ReflectionObject
    |\ReflectionClass $reflect;
}
function spaced(
    \ReflectionObject |
    \ReflectionClass $reflect,
): int | string {}

function find(null|(A&B) $a): int|null|string
{
    // ...
}

class Limits
{
    public const int|null MAX = null;
}
```

**Configuration:**

| Property              | Type   | Default | Description                                                                |
| --------------------- | ------ | ------- | -------------------------------------------------------------------------- |
| `checkShortNullable`  | bool   | true    | Report a union of one simple type with `null`, which should be `?T`.       |
| `nullPosition`        | string | `last`  | Where `null` goes in a union: `first` or `last`, or empty for anywhere.    |
| `sortTypes`           | bool   | false   | Sort the types in each union and intersection. True in Jumbo.              |
| `checkRedundantTypes` | bool   | false   | Report repeated and redundant types in doc comments. True in Jumbo.        |
| `joinSplitTypes`      | bool   | false   | Join a type split across lines that fits on one line. True in Jumbo.       |
| `maxLineLength`       | int    | 120     | The longest line a split type is joined onto, with `joinSplitTypes`.       |

Any other `nullPosition` stops the run with an error.

---

## PERCS31.WhiteSpace.ArrowSpacing

Requires at least one space before and after the `=>` in a `match` arm, an array element and a `yield`, so arrows can be
lined up.

**Why:** [PER Coding Style 3.1, Section 5.2](https://www.php-fig.org/per/coding-style/#52-switch-case-match) shows a `match` expression with one space each side of `=>`, and says to
"note the placement of parentheses, spaces, and braces". [Section 11](https://www.php-fig.org/per/coding-style/#11-arrays)'s example, which "shows correct array usage", has
one space each side of an array's `=>` too. So a space each side is required.

Neither example lines its arrows up, but each has too few arrows to rule that out, and [Section 6](https://www.php-fig.org/per/coding-style/#6-operators) says "multiple spaces
MAY be used for readability purposes" wherever space is permitted around an operator. So more than one space is allowed.
The [Jumbo standard](Jumbo/Index.md) turns `allowSeveralSpaces` off, to require exactly one.

PER says nothing about a `yield`'s `=>`, so it's treated as an array's is, for consistency. A `foreach`'s, an arrow
function's and a property hook's `=>` have their own sniffs.

No inherited sniff checks a `match` arm, which has its own token. A line break before or after the arrow is allowed, for
wrapping a long arm, element or value.

**Auto-fixable:** yes.

**Good:**

```php
$label = match ($size) {
    1 => 'one',
    default => 'many',
};

$label = match ($size) {
    1       => 'one',
    default => 'many',
};
```

**Bad:**

```php
$label = match ($size) {
    1=>'one',
    default =>'many',
};
```

**Configuration:**

| Property             | Type | Default | Description                                                           |
| -------------------- | ---- | ------- | --------------------------------------------------------------------- |
| `allowSeveralSpaces` | bool | true    | Allow more than one space each side of a `=>`, so arrows can line up. |

---

## PERCS31.WhiteSpace.ConsistentIndent

Reports a line indented further than its scope, when the line before it ends a statement. This extends
`PhpCollective.WhiteSpace.ConsistentIndent`, from [php-collective/code-sniffer](https://github.com/php-collective/code-sniffer).

**Why:** [PER Coding Style 3.1, Section 2.4](https://www.php-fig.org/per/coding-style/#24-indenting) sets an indent of 4 spaces for each level, and section 5 says a structure's
body is indented once. `PERCS31.WhiteSpace.ScopeIndent` reports too little indentation, and too much on a body's first
line. The php-collective sniff reports a later line indented too far after a complete statement, including inside a
property hook. It skips continuation lines and arrays, which it can't judge safely. It skips closures, anonymous classes
and `switch` bodies too, as it counts levels from column 0, so this sniff checks those itself, measuring from the line
each one opens on.

This sniff also adds to the operators that may start a continuation line, which are skipped: every binary operator
section 6.4 allows a statement to be split at. The original's list predates the pipe operator `|>`, so it reported
section 6.4's own example. It also missed `%`, `**`, `instanceof`, bitwise, comparison and assignment operators, `::`,
and the `=>` of an arrow function or a `match` arm.

It also skips the lines under a PHP opening tag that isn't at the start of its line, as in a template. The original
measures from column 1, so it reported PHP indented to match the markup around it. So in a block, either 0 or 1 levels
past the tags is allowed, as PER doesn't say, and its example in section 3 uses 1. `PERCS31.WhiteSpace.ScopeIndent`
accepts both too, and doesn't check the indent of `?>`, as PER has no rule on it. The [Jumbo standard](Jumbo/Index.md) requires 0 levels,
and `?>` level with `<?php`.

The original counts whole levels, rounding down, so a line indented 1 to 3 spaces too far passed, and its message gave
the indent as a number of levels. So this sniff makes the original's check itself, copied from php-collective 0.6.10,
counting spaces. Any extra space is reported, with the real number. It still extends the original, for the methods that
decide which lines can be judged.

The original skips a line that starts with a comment, and PER has no rule for a comment's indent, so that's the default
here. Set `checkComments` to report a comment indented further than its scope after a complete statement, as the
[Jumbo standard](Jumbo/Index.md) does. It's reported as `Comment`. A comment at the top level isn't checked, and a comment over several
lines isn't fixed.

Two more lines are checked, each indented exactly, as section 2.4 sets:

- **A value wrapped after an array's `=>`:** once past the key's line. A heredoc or nowdoc is left to
  [`PERCS31.Strings.HeredocLayout`](#percs31stringsheredoclayout).
- **Dead code in a `switch`, after the `break`, `return` or other statement that ends a case:** level with that
  statement, as there's no `case` to measure from.

**Auto-fixable:** yes.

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

**Configuration:**

| Property        | Type | Default | Description                                                          |
| --------------- | ---- | ------- | -------------------------------------------------------------------- |
| `checkComments` | bool | false   | Report a comment indented further than its scope, after a statement. |

---

## PERCS31.WhiteSpace.LanguageConstructSpacing

Requires a single space after a language construct, with no line break: `new`, `echo`, `print`, `return`, `include`,
`include_once`, `require`, `require_once`, `yield`, `yield from`, `throw`, `namespace`, `use` and `goto`. This replaces
`Generic.WhiteSpace.LanguageConstructSpacing`, which it extends.

**Why:** Every example in PER Coding Style 3.1 writes one space after these, as in `new Foo();`, `return 'foo';` and
`namespace Vendor\Package;`, and nobody means to write `new  Foo()`. See "Spacing Shown by Example" in the Judgement
Calls. The Generic sniff also reports `new` at the end of its line before an anonymous class's attributes, where
[Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) says "If an anonymous class has attributes, they MUST be placed starting on the next line after the `new`
keyword", and its fix turns `(yield)` into `(yield )`. This sniff skips both, and leaves everything else to the parent.
A comment after a construct isn't reported, as the parent leaves it alone.

**Auto-fixable:** yes, as the parent.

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

---

## PERCS31.WhiteSpace.ObjectOperatorSpacing

Disallows white space around `->`, `?->` and `::`, except a line break before `->` or `?->` that starts a line in a
split chain. A line break around `::` is reported. This replaces `Squiz.WhiteSpace.ObjectOperatorSpacing`, which it
extends.

**Why:** [Section 6](https://www.php-fig.org/per/coding-style/#6-operators) doesn't list these, and says "All operators not described here are left undefined". That means
section 6 has no rule for them, not that no other section may. Two sections present examples as templates, which makes
each one a rule:

- [Section 4.7](https://www.php-fig.org/per/coding-style/#47-method-and-function-calls)'s "lines [that] show correct calls" have `$foo->bar($arg1);` and `Foo::bar($arg2, $arg3);`.
- [Section 4.2](https://www.php-fig.org/per/coding-style/#42-using-traits) says `insteadof` and `as` "MUST be used as follows taking note of indentation, spacing, and new lines",
  with `A::smallTalk insteadof B;`.

Every other example agrees, such as `self::Spades` in [Section 9](https://www.php-fig.org/per/coding-style/#9-enumerations). See "Operators Not Listed" in
[PER-CS 3.1 Judgement Calls](PERCS31/PER-CS_3.1_Judgement_Calls.md#operators-not-listed).

The Squiz sniff's `ignoreNewlines` property allows a line break around all three, or none. A split chain needs one
before `->` and `?->`, but `::` takes none, so this sniff turns the property on by default, and off for `::`. A `->` at
the end of a line is reported by [`PERCS31.Formatting.MethodChaining`](#percs31formattingmethodchaining).

**Auto-fixable:** yes, as the parent.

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

---

## PERCS31.WhiteSpace.ScopeClosingBrace

Checks that a scope's closing brace is on a line by itself, except in an empty body written as `{}` on one line, e.g.
`class Foo {}` or `function () {}`. This replaces `Squiz.WhiteSpace.ScopeClosingBrace`.

**Why:** `Squiz.WhiteSpace.ScopeClosingBrace` rejects an empty body written as `{}` on one line, which
[PER Coding Style 3.1, Sections 4, 4.4 and 7](https://www.php-fig.org/per/coding-style/#7-closures) requires for a closure and recommends for a class or function. This sniff
skips that case, and leaves everything else to the parent. See [PERCS31.Formatting.EmptyBody](#percs31formattingemptybody). It skips a control
structure's empty body written as `{}` too, which [PERCS31.ControlStructures.BodyOnNextLine](#percs31controlstructuresbodyonnextline) allows.

It also skips `case` and `default`, which have no braces. The parent treats a case's terminating statement, such as
`break`, as its closing brace, and reported it as a "closing brace" that isn't on its own line. Where that statement
goes is checked by [`PERCS31.ControlStructures.SwitchDeclaration`](#percs31controlstructuresswitchdeclaration), [`PERCS31.Formatting.DisallowMultipleStatements`](#percs31formattingdisallowmultiplestatements) and
[`PERCS31.Formatting.AfterClosingBrace`](#percs31formattingafterclosingbrace).

It skips the closing brace of a class, interface, trait, enum or anonymous class, and of a trait's conflict block, as
code before one of those is already reported, by [`PERCS31.Classes.ClassDeclaration`](#percs31classesclassdeclaration),
`PSR12.Classes.AnonClassDeclaration` or [`PERCS31.Classes.TraitUseBlock`](#percs31classestraituseblock). The parent's
`Indent` code is excluded in the ruleset, as [`PERCS31.WhiteSpace.ScopeIndent`](#percs31whitespacescopeindent) reports
the same brace, and doesn't take a brace inside a PHP block in markup for an indented one.

**Auto-fixable:** yes, as the parent.

---

## PERCS31.WhiteSpace.ScopeIndent

Checks that code is indented correctly, including property hooks (PHP 8.4+), and an anonymous class with attributes.
This is a fork of `Generic.WhiteSpace.ScopeIndent` from PHP_CodeSniffer 4.0.4. It isn't a subclass, as every change is
inside `process()`, which is one long method with no smaller one to override.

**Why:** the original gets these wrong for PER Coding Style 3.1, so the fork changes them:

- **Property hooks:** PHP_CodeSniffer's tokenizer doesn't treat property hook braces as scopes, so the original doesn't
  check the indentation inside a hook.
- **An anonymous class with attributes:** [Section 8](https://www.php-fig.org/per/coding-style/#8-anonymous-classes) indents it once from the line with `new`, and its body from `class`.
  The original expects `class` at the statement's indent. See [PERCS31.Attributes.AttributeLayout](#percs31attributesattributelayout).
- **A `match` arm:** a line starting an arm must be indented exactly once past the line the `match`'s `{` is on, as
  section 5.2 shows. PER says nothing about a later condition in an arm, split over lines, so that isn't checked. The
  original only reports indentation that's too small, so nothing else reports an arm indented too far.
- **A body's first line:** it must be indented exactly once, past the line its `{` is on, or past the line a `)` before
  the `{` opens on. After a return type, that's the parameter or `use` list's `(`, as the type may be split over lines.
  This includes closures, `case` bodies and property hooks.
- **PHP in markup:** the code in a PHP block may be level with its opening tag, or indented once past it, and the indent
  of `?>` isn't checked, as PER has no rule on either. The original reports a `?>` that isn't level with its `<?php`.
- **`phpcs:set`:** a `phpcs:set` comment for this sniff's own code sets its `exact` property, as one for the original's
  code does there.
- **A braced `case` body:** after one, the original never finished on `} default:`, as its jump over a scope on one line
  could move back. The fork's jump never does.
- **A fall-through into a braced `case` body:** the original wanted the braced `case`, its body and its `}` indented
  once more, and its fix never finished. The fork places that label as it places any label after a fall-through.
- **A block comment's later lines:** a line inside a block comment, after its first, isn't checked. Only the comment's
  first line is placed like code.

A comment's indent isn't checked in PERCS31, as PER has no rule for it. The sniff's `ignoreIndentationTokens` property
defaults to `T_COMMENT` and `T_DOC_COMMENT_OPEN_TAG`, which PSR-12 sets in its ruleset.

Every change is marked with a `PERCS31:` comment in the source, so a diff against the original shows only these.

**Auto-fixable:** yes.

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

**Configuration:**

These are the original's properties. The ruleset leaves them all at their defaults, which PER Coding Style 3.1 needs.
Only the default of `ignoreIndentationTokens` differs from the original's, which is empty.

| Property                  | Type  | Default | Description                                                              |
| ------------------------- | ----- | ------- | ------------------------------------------------------------------------ |
| `indent`                  | int   | 4       | Number of spaces per indentation level.                                  |
| `exact`                   | bool  | false   | Require exactly the expected indent on every line, not at least it.      |
| `tabIndent`               | bool  | false   | Fix with tabs, not spaces. PER requires spaces.                          |
| `ignoreIndentationTokens` | array | Two     | Tokens whose indent isn't checked: by default, a comment and a docblock. |

```xml
<rule ref="PERCS31.WhiteSpace.ScopeIndent">
    <properties>
        <property name="indent" value="2"/>
    </properties>
</rule>
```
