# PERCS31 Coding Standard

A PHP_CodeSniffer standard for [PER Coding Style 3.1](https://www.php-fig.org/per/coding-style/), and nothing more. It's built on PSR-12, which PER Coding Style
extends, and so includes [PSR-1](https://www.php-fig.org/psr/psr-1/), which PER Coding Style requires.

No complete PHP_CodeSniffer standard for PER Coding Style exists at the time of development. PSR-12's sniffs get some
PER rules wrong, such as rejecting an empty body written as `{}`, and don't yet support PHP 8.4 and 8.5 features such as
property hooks and the pipe operator. This standard fixes both, using sniffs from PHP_CodeSniffer, Slevomat, PHPCSExtra,
and php-collective where they fit, and custom sniffs where nothing did.

> [!IMPORTANT]
> The PER-CS 3.1 specification is untidy at best. There are many ambiguities, inconsistencies, apparent omissions, and
> outright errors. Where the spec is unclear, contradicts itself, or says nothing,
> [PER-CS 3.1 Judgement Calls](JudgementCalls.md) gives the reading this coding standard takes, and why.

**Contents:**

- [Usage](#usage)
- [Sniffs](#sniffs)
- [PSR-12](#psr-12)
- [Not Checked](#not-checked)
- [Known Issues](#known-issues)

---

## Usage

PERCS31 is installed with the `mossy2100/phpcs-jumbo` package, and registered with PHP_CodeSniffer the same way. See
[Installation](../../README.md#installation). Then reference it in your `phpcs.xml`:

```xml
<?xml version="1.0"?>
<ruleset name="My Project">
    <file>src</file>
    <file>tests</file>

    <rule ref="PERCS31"/>
</ruleset>
```

To turn off a sniff or one of its checks, change a sniff's settings, or report something as a warning instead of an
error, see [Customising](../../README.md#customising).

---

## Sniffs

The sniffs are grouped as they are in PHP_CodeSniffer, by the second part of their name, so
`SlevomatCodingStandard.Arrays.TrailingArrayComma` is in Arrays. Each page covers one group:

1. **Inherited sniffs** first, from the most fundamental standards: PSR-1, PSR-2, PSR-12, and Generic, then Squiz,
   PHPCSExtra, Slevomat, and php-collective.
2. **Custom sniffs** after them, each saying whether it's new, or a subclass or fork of an inherited sniff.

Each sniff links to the section of PER Coding Style 3.1 it applies, with examples, and its error codes and settings.

| Page                                       | Covers                                                                                        |
| ------------------------------------------ | --------------------------------------------------------------------------------------------- |
| [Arrays](Arrays.md)                        | Short array syntax, and a multi-line array's layout, indent, and trailing comma               |
| [Attributes](Attributes.md)                | An attribute's brackets, parentheses, and placement                                           |
| [Classes](Classes.md)                      | Classes, interfaces, traits, and enums: declarations, members, properties, and property hooks |
| [Constants](Constants.md)                  | `::class` in lower case, and the order of a constant's modifiers                              |
| [Control Structures](ControlStructures.md) | `if`, `switch`, `match`, loops, and `try`: braces, spacing, and split conditions              |
| [Files](Files.md)                          | Encoding, line endings, line length, the file header, and `declare`                           |
| [Formatting](Formatting.md)                | One statement per line, empty bodies, closing braces, trailing commas, and long expressions   |
| [Functions and Methods](Functions.md)      | Declarations, method names, parameters, calls, closures, and arrow functions                  |
| [Namespaces](Namespaces.md)                | `namespace` and import `use` statements                                                       |
| [Naming Conventions](NamingConventions.md) | Class, constant, and enum case names, and acronyms                                            |
| [Operators](Operators.md)                  | Spacing around operators, and where a split expression's operators go                         |
| [PHP](PHP.md)                              | Keywords and types in lower case, canonical type names, PHP tags, `exit()`, and `clone()`     |
| [Strings](Strings.md)                      | Heredoc and nowdoc                                                                            |
| [Type Hints](TypeHints.md)                 | Union, intersection, and DNF types                                                            |
| [White Space](WhiteSpace.md)               | Indentation, and the spacing around commas, `=>`, `->`, `::`, `;`, and language constructs    |

---

## PSR-12

The complete [PSR-12](https://www.php-fig.org/psr/psr-12/) standard is included. These PSR-12 sniffs are replaced by PERCS31 versions:

- **Generic.Formatting.DisallowMultipleStatements**, by [`PERCS31.Formatting.DisallowMultipleStatements`](Formatting.md#percs31formattingdisallowmultiplestatements), which allows `{
  get; set; }` on an abstract or interface property.
- **Generic.Files.LineEndings**, by [`PERCS31.Files.LineEndings`](Files.md#percs31fileslineendings), which checks every line, not only the first.
- **Generic.PHP.LowerCaseKeyword**, by [`PERCS31.PHP.LowerCaseKeyword`](PHP.md#percs31phplowercasekeyword), which also checks a property hook's name.
  **Squiz.ControlStructures.LowercaseDeclaration** and **Squiz.Functions.LowercaseFunctionKeywords** are excluded, as it
  reports every keyword they do, so an upper-case `IF` or `FUNCTION` was reported twice.
- **Generic.PHP.LowerCaseType**, by [`PERCS31.PHP.CanonicalTypes`](PHP.md#percs31phpcanonicaltypes), which also checks a `set` hook's parameter type, an
  enum's type, and doc types.
- **Generic.NamingConventions.UpperCaseConstantName**, from PSR-1, by [`PERCS31.NamingConventions.ValidConstantName`](NamingConventions.md#percs31namingconventionsvalidconstantname),
  which allows PascalCase for an enum constant.
- **PSR12.Classes.ClosingBrace**, by [`PERCS31.Formatting.AfterClosingBrace`](Formatting.md#percs31formattingafterclosingbrace), which checks every closing brace.
- **PSR12.Classes.OpeningBraceSpace**, by [`PERCS31.Classes.ClassDeclaration`](Classes.md#percs31classesclassdeclaration), which doesn't report a blank line after an
  anonymous class's opening brace.
- **PSR12.ControlStructures.BooleanOperatorPlacement**, by [`PERCS31.Operators.OperatorPlacement`](Operators.md#percs31operatorsoperatorplacement), which puts a wrapped
  `&&` or `||` in a condition at the start of the line, like every other operator (5.1, 6.4). The PSR12 sniff's fix also
  split every `&&` and `||` in the condition, however deeply nested.
- **PSR12.ControlStructures.ControlStructureSpacing**, by [`PERCS31.ControlStructures.ControlStructureSpacing`](ControlStructures.md#percs31controlstructurescontrolstructurespacing), which
  drops its rules for a multi-line `foreach` or `match`.
- **PSR12.Files.DeclareStatement**, by [`PERCS31.Files.DeclareStatement`](Files.md#percs31filesdeclarestatement), which accepts a declare statement with several
  directives, such as `declare(ticks=1,strict_types=1);`, or a string value, such as `declare(encoding='UTF-8');`.
- **PSR12.Files.FileHeader**, by [`PERCS31.Files.FileHeader`](Files.md#percs31filesfileheader), which allows `<?php declare(strict_types=1) ?>` on the
  first line of a file with markup.
- **PSR12.Files.ImportStatement**, by [`Universal.UseStatements.NoLeadingBackslash`](Namespaces.md#universalusestatementsnoleadingbackslash), which checks every
  name in an import, not only the first, wherever the statement is.
- **PSR12.Functions.NullableTypeDeclaration**, by [`PERCS31.Functions.NullableTypeDeclaration`](Functions.md#percs31functionsnullabletypedeclaration), which also checks a `set`
  hook's parameter.
- **PSR12.Operators.OperatorSpacing**, by [`PERCS31.Operators.OperatorSpacing`](Operators.md#percs31operatorsoperatorspacing), which also covers the pipe operator `|>`.
- **PSR12.Traits.UseDeclaration** is kept. Its `NoBlankLineAfterUse` code is replaced by
  [`PERCS31.Classes.TraitUseLayout`](Classes.md#percs31classestraituselayout), as it takes a comment at the end of the last `use` statement's line for something
  after it. A blank line between two `use` statements, and more than one after the last, are allowed, as section 4.2
  forbids neither. Its `BlankLineAfterLastUse` code is excluded, as [`PERCS31.Classes.ClassDeclaration`](Classes.md#percs31classesclassdeclaration) reports the same
  blank line before the class's closing brace. Its `MultipleImport` code is replaced by
  `SlevomatCodingStandard.Classes.TraitUseDeclaration`, which also reports several traits in a `use` statement with a `{
  }` block. Its `SpaceAfterOpeningBrace` and `SpaceBeforeClosingBrace` codes are replaced by
  [`PERCS31.Classes.TraitUseLayout`](Classes.md#percs31classestraituselayout), as they also report a blank line in the block. Its `ConflictSameLine` code is
  excluded, as [`PERCS31.Formatting.DisallowMultipleStatements`](Formatting.md#percs31formattingdisallowmultiplestatements) reports the same two statements on a line.
- **PSR12.Classes.AnonClassDeclaration** is kept, but its three comma spacing codes are replaced by
  `Universal.WhiteSpace.CommaSpacing`, which reports the same. Its six codes for the layout of the argument list are
  excluded, as [`PERCS31.Functions.FunctionCallLayout`](Functions.md#percs31functionsfunctioncalllayout) reports the same problems.
- **Squiz.Functions.FunctionDeclaration** is excluded, as [`PERCS31.Functions.MultiLineFunctionDeclaration`](Functions.md#percs31functionsmultilinefunctiondeclaration) reports the
  space after `function` and before the opening parenthesis, with a fix.
- **PSR12.Properties.ConstantVisibility**, by [`PERCS31.Classes.MemberVisibility`](Classes.md#percs31classesmembervisibility), which reports a constant with no
  visibility as an error, not a warning, as [Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says MUST, and adds `public`.
- **PSR2.Classes.ClassDeclaration**, **Squiz.Functions.MultiLineFunctionDeclaration** and
  **Squiz.WhiteSpace.ScopeClosingBrace**, by versions that allow an empty body as `{}`. See
  [`PERCS31.Formatting.EmptyBody`](Formatting.md#percs31formattingemptybody).
- **Squiz.Scope.MethodScope**, by [`PERCS31.Classes.MemberVisibility`](Classes.md#percs31classesmembervisibility), which adds the missing `public`.
- **PSR2.Classes.PropertyDeclaration** and **Generic.WhiteSpace.ScopeIndent**, by [`PERCS31.NamingConventions.ValidPropertyName`](NamingConventions.md#percs31namingconventionsvalidpropertyname)
  and [`PERCS31.WhiteSpace.ScopeIndent`](WhiteSpace.md#percs31whitespacescopeindent), which support property hooks (PHP 8.4).
- **Squiz.ControlStructures.ControlSignature** is kept, but its `NewlineAfterOpenBrace` code is replaced by
  [`PERCS31.ControlStructures.BodyOnNextLine`](ControlStructures.md#percs31controlstructuresbodyonnextline), which allows an empty body as `{}`.
- **PSR2.ControlStructures.SwitchDeclaration**, by [`PERCS31.ControlStructures.SwitchDeclaration`](ControlStructures.md#percs31controlstructuresswitchdeclaration), which adds PER's
  `switch` rules.
- **Squiz.ControlStructures.ForEachLoopDeclaration**, by [`PERCS31.ControlStructures.ForEachSpacing`](ControlStructures.md#percs31controlstructuresforeachspacing), which allows a line
  break before or after `as` and `=>`.
- **Generic.Functions.FunctionCallArgumentSpacing**, by `Universal.WhiteSpace.CommaSpacing`'s codes for a call, which
  also report a comma on the line after a heredoc's closing marker, and one in an array or a `match` inside a call's
  parentheses.
- **PSR2.Methods.FunctionCallSignature**, by [`PERCS31.Functions.FunctionCallLayout`](Functions.md#percs31functionsfunctioncalllayout), which also checks `clone()`, and
  skips a `set` hook's parameter list, which isn't a call.
- **Squiz.Classes.ValidClassName**, from PSR-1, by [`PERCS31.NamingConventions.ValidClassName`](NamingConventions.md#percs31namingconventionsvalidclassname), which also reports a name
  with no lower-case letter.
- **PSR1.Methods.CamelCapsMethodName**, from PSR-1, and **PSR2.Methods.MethodDeclaration**'s `Underscore` code, by
  [`PERCS31.NamingConventions.ValidFunctionName`](NamingConventions.md#percs31namingconventionsvalidfunctionname), which doesn't strip leading underscores before checking, so
  `___a()` is reported. `MethodDeclaration` is kept, for the order of a method's modifiers.
- **PSR12.Keywords.ShortFormTypeKeywords**, by [`PERCS31.PHP.CanonicalTypes`](PHP.md#percs31phpcanonicaltypes), which also reports `(double)` and
  `(binary)`, and long names in declarations and doc types.

`Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpaceBeforeEquals` and `SpaceAfterEquals` are excluded, as a
default value's `=` is a binary operator, which section 6.2 allows more than one space around.
[`PERCS31.Operators.OperatorSpacing`](Operators.md#percs31operatorsoperatorspacing) checks it instead.

Its `SpacingAfterVisibility`, `SpacingAfterSetVisibility`, and `SpacingAfterReadonly` are excluded, as
`Squiz.WhiteSpace.ScopeKeywordSpacing` reports the same space after a promoted parameter's modifier.

Its `SpacingAfterReference` and `SpacingAfterVariadic` are excluded too. [`PERCS31.Operators.UnaryOperatorSpacing`](Operators.md#percs31operatorsunaryoperatorspacing)
reports a space after every reference `&`, and `Generic.WhiteSpace.SpreadOperatorSpacingAfter` after every spread `...`,
a parameter's included.

---

## Not Checked

- **Whitespace after a unary `+`, `-`, `!`, `~`, or `@`.** The spec leaves these operators undefined, as
  [Operators Not Listed](JudgementCalls.md#operators-not-listed) explains. Each has a property on [`PERCS31.Operators.UnaryOperatorSpacing`](Operators.md#percs31operatorsunaryoperatorspacing) to check it, as the
  [Jumbo standard](../Jumbo/Index.md) does.
- **Whether a fall-through comment is clear.** Any comment just before the next `case` or `default` passes, as the spec
  doesn't set any wording.
- **Avoiding abbreviations.** Whether a name could avoid an abbreviation can't be judged by a sniff.
- **Short open tags, with `short_open_tag` off.** PHP then reads `<?` as text, so it's only reported as a possible short
  tag, with a warning. With the setting on, it's an error.
- **Autoloading.** Whether a class's namespace matches its file's path depends on the project's autoload roots, which a
  standard doesn't know. One class per file, in a namespace, is checked.
- **Consistent property names.** Which naming convention a scope uses can't be judged by a sniff.
- **A comment after an anonymous class's, closure's, `match`'s, or control structure's closing brace.** The spec says
  "Any closing brace MUST NOT be followed by any comment or statement on the same line", but each of these is part of a
  larger expression or statement, so a comment is allowed there. A statement is reported after any closing brace. See
  ["Any Closing Brace"](JudgementCalls.md#any-closing-brace).
- **The case of a magic constant.** The spec says "All PHP reserved keywords and types MUST be in lower case", and PHP's
  reserved keywords include the magic constants, such as `__DIR__`. They're conventionally upper case, so their case
  isn't checked. See [Magic Constants](JudgementCalls.md#magic-constants).
- **The pipe operator `|>` on PHP 8.4.** It's only checked when PHP_CodeSniffer runs on PHP 8.5. On PHP 8.4, where `|>`
  is a parse error, PHP_CodeSniffer reads it as `|` and `>`. `PERCS31.Operators.OperatorSpacing` leaves the two alone,
  and `PERCS31.Formatting.ExpressionFormat` skips an expression with one, so a fix doesn't split the operator.

---

## Known Issues

- **An arrow function with a `throw` or `exit` in a `case` body.** PHP_CodeSniffer 4.0.4 never finishes on `$b = fn() =>
  throw new Exception();` directly inside a `case` or `default`, under any standard, as it hangs before any sniff runs.
  Wrap the body in a closure, or move the arrow function out of the `switch`.
- **A backed enum after a partial function application (PHP 8.6).** PHP_CodeSniffer 4.0.4 reads the placeholder in
  `foo(1, ?)` as a ternary's `?`, and pairs it with the next `:` it can't place. In a file with a placeholder before
  `enum Status: string`, that's the enum's colon, so the enum is misread, as in "Enum name "Status:" is not in
  PascalCase". Put the enum in a file of its own, as PSR-1 requires anyway.
