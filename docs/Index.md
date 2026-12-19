# Jumbo Coding Standard

A PHP_CodeSniffer standard for PHP 8.4 and later: [PER Coding Style 3.1](https://www.php-fig.org/per/coding-style/),
plus extra rules reflecting my preferences and habits developed coding PHP for over 20 years. These add consistent
naming, modern PHP, and stricter choices where PER allows more than one layout.

Jumbo is PER compliant: code it accepts, and code its fixers produce, conforms to PER Coding Style 3.1. It doesn't
accept every layout PER allows. Each sniff's entry says which rules are PER's, with a **PER-CS** bullet quoting the
rule, and which are extra rules, with an **Extra rule** bullet saying why.

It's built on PSR-12, which PER Coding Style extends, and so includes [PSR-1](https://www.php-fig.org/psr/psr-1/),
which PER Coding Style requires. No complete PHP_CodeSniffer standard for PER Coding Style exists at the time of
development. PSR-12's sniffs get some PER rules wrong, such as rejecting an empty body written as `{}`, and don't yet
support PHP 8.4 and 8.5 features such as property hooks and the pipe operator. Jumbo fixes both, using sniffs from
PHP_CodeSniffer, Slevomat, PHPCSExtra, and php-collective where they fit, and custom sniffs where nothing did.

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

Jumbo is installed with the `mossy2100/phpcs-jumbo` package, and registered with PHP_CodeSniffer the same way. See
[Installation](../README.md#installation). Then reference it in your `phpcs.xml`:

```xml
<?xml version="1.0"?>
<ruleset name="My Project">
    <file>src</file>
    <file>tests</file>

    <rule ref="Jumbo"/>
</ruleset>
```

The line length is 120, and the indent 4 spaces. To change them, see
[Changing the Line Length](../README.md#changing-the-line-length) and
[Changing the Indent](../README.md#changing-the-indent).

To turn off a sniff or one of its checks, change a sniff's settings, or report something as a warning instead of an
error, see [Customising](../README.md#customising).

---

## Sniffs

The sniffs are grouped as they are in PHP_CodeSniffer, by the second part of their name, so
`SlevomatCodingStandard.Arrays.TrailingArrayComma` is in Arrays. A few are on the page where a reader looks for their
construct instead: `PSR12.Traits.UseDeclaration` in Classes, `PSR2.Methods.FunctionClosingBrace` and
`PSR2.Methods.MethodDeclaration` in Functions, and `Universal.UseStatements.KeywordSpacing` and
`Universal.UseStatements.LowercaseFunctionConst` in Namespaces. Each page covers one group:

1. **Inherited sniffs** first, from the most fundamental standards: PSR-1, PSR-2, PSR-12, Generic, and PEAR, then Squiz,
   PHPCSExtra, Slevomat, and php-collective.
2. **Custom sniffs** after them, each saying whether it's new, or a subclass or fork of an inherited sniff. Their codes
   start with `Jumbo.`.

Each sniff links to the section of PER Coding Style 3.1 it applies, or says why it's an extra rule, with examples, and
its error codes and settings.

| Page                                       | Covers                                                                                                    |
| ------------------------------------------ | --------------------------------------------------------------------------------------------------------- |
| [Arrays](Arrays.md)                        | Short array syntax, a multi-line array's layout and trailing comma, and keys                              |
| [Attributes](Attributes.md)                | An attribute's brackets, parentheses, placement, and order                                                |
| [Classes](Classes.md)                      | Declarations, members, properties, property hooks, single-line headers, and class length                  |
| [Code Analysis](CodeAnalysis.md)           | Empty statements, useless code, variable variables, and deep nesting                                      |
| [Commenting](Commenting.md)                | When a docblock is required, its structure and tags, and the style of other comments                      |
| [Constants](Constants.md)                  | `::class` in lower case, the order of a constant's modifiers, and magic constants in upper case           |
| [Control Structures](ControlStructures.md) | `if`, `switch`, `match`, loops, and `try`: braces, spacing, split conditions, and shorter forms           |
| [Files](Files.md)                          | Encoding, line endings, line length, closing tags, the file header, `declare`, and what a file holds      |
| [Formatting](Formatting.md)                | One statement per line, empty bodies, closing braces, trailing commas, and expression layout              |
| [Functions](Functions.md)                  | Declarations, method names, parameters, calls, closures, arrow functions, signature layout, and length    |
| [Namespaces](Namespaces.md)                | `namespace` and import `use` statements: one import per statement, sorted and used                        |
| [Naming Conventions](NamingConventions.md) | Class, constant, enum case, variable, property, function, and method names, acronyms, and ASCII names     |
| [Operators](Operators.md)                  | Spacing around operators, where a split expression's operators go, and simpler forms                      |
| [PHP](PHP.md)                              | Keywords and types, PHP tags, `exit()`, `clone()`, forbidden and deprecated functions, and built-in names |
| [Strings](Strings.md)                      | Heredoc and nowdoc, quotes, and how variables are interpolated                                            |
| [Testing](Testing.md)                      | PHPUnit test classes, and dedicated assertions                                                            |
| [Type Hints](TypeHints.md)                 | Union, intersection, and DNF types, and type hints for parameters, properties, and return values          |
| [White Space](WhiteSpace.md)               | Indentation, blank lines, and the spacing around commas, `=>`, `->`, `::`, `;`, and language constructs   |

---

## PSR-12

The complete [PSR-12](https://www.php-fig.org/psr/psr-12/) standard is included. These PSR-12 sniffs are replaced by Jumbo's versions:

- **Generic.Formatting.DisallowMultipleStatements**, by [`Jumbo.Formatting.DisallowMultipleStatements`](Formatting.md#jumboformattingdisallowmultiplestatements), which allows
  `{ get; set; }` on an abstract or interface property.
- **Generic.Files.LineEndings**, by [`Jumbo.Files.LineEndings`](Files.md#jumbofileslineendings), which checks every line, not only the first.
- **PSR2.Files.EndFileNewline**, by [`Jumbo.Files.EndFileNewline`](Files.md#jumbofilesendfilenewline), which also checks a file with markup.
- **PSR2.Files.ClosingTag**, by [`Jumbo.Files.ClosingTag`](Files.md#jumbofilesclosingtag), which checks every closing tag, not only the file's last.
- **Generic.Files.LineLength**, by [`Jumbo.Files.LineLength`](Files.md#jumbofileslinelength), which calls the line length `maxLineLength`, as every other
  sniff that checks or wraps long lines does.
- **Generic.PHP.LowerCaseKeyword**, by [`Jumbo.PHP.LowerCaseKeyword`](PHP.md#jumbophplowercasekeyword), which also checks a property hook's name.
  **Squiz.ControlStructures.LowercaseDeclaration** and **Squiz.Functions.LowercaseFunctionKeywords** are excluded, as it
  reports every keyword they do, so an upper-case `IF` or `FUNCTION` was reported twice.
- **Generic.PHP.LowerCaseType**, by [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes), which also checks a `set` hook's parameter type, an
  enum's type, and doc types.
- **Generic.NamingConventions.UpperCaseConstantName**, from PSR-1, by [`Jumbo.NamingConventions.ValidConstantName`](NamingConventions.md#jumbonamingconventionsvalidconstantname), which
  allows PascalCase for an enum constant.
- **PSR12.Classes.ClosingBrace**, by [`Jumbo.Formatting.AfterClosingBrace`](Formatting.md#jumboformattingafterclosingbrace), which checks every closing brace.
- **PSR12.Classes.OpeningBraceSpace**, by [`Jumbo.Classes.ClassDeclaration`](Classes.md#jumboclassesclassdeclaration), which doesn't report a blank line after an
  anonymous class's opening brace.
- **PSR12.ControlStructures.BooleanOperatorPlacement**, by [`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement), which puts a wrapped
  `&&` or `||` in a condition at the start of the line, like every other operator (5.1, 6.4). The PSR12 sniff's fix also
  split every `&&` and `||` in the condition, however deeply nested.
- **PSR12.ControlStructures.ControlStructureSpacing**, by [`Jumbo.ControlStructures.ControlStructureSpacing`](ControlStructures.md#jumbocontrolstructurescontrolstructurespacing), which drops
  its rules for a multi-line `foreach` or `match`.
- **PSR12.Files.DeclareStatement**, by [`Jumbo.Files.DeclareStatement`](Files.md#jumbofilesdeclarestatement), which accepts a declare statement with several
  directives, such as `declare(ticks=1,strict_types=1);`, or a string value, such as `declare(encoding='UTF-8');`.
- **PSR12.Files.FileHeader**, by [`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader), which allows `<?php declare(strict_types=1) ?>` on the first
  line of a file with markup.
- **PSR12.Files.ImportStatement**, by [`Universal.UseStatements.NoLeadingBackslash`](Namespaces.md#universalusestatementsnoleadingbackslash), which checks every name in an
  import, not only the first, wherever the statement is.
- **Generic.ControlStructures.InlineControlStructure**, by
  [`Jumbo.ControlStructures.InlineControlStructure`](ControlStructures.md#jumbocontrolstructuresinlinecontrolstructure), whose fix puts the closing brace after
  the whole statement.
- **PSR12.Functions.NullableTypeDeclaration**, by [`Jumbo.Functions.NullableTypeDeclaration`](Functions.md#jumbofunctionsnullabletypedeclaration), which also checks a `set`
  hook's parameter.
- **PEAR.Functions.ValidDefaultValue**, by [`Jumbo.Functions.DefaultValuesLast`](Functions.md#jumbofunctionsdefaultvalueslast), which also reports a `null` default
  on a type that allows null, such as `?string` or `int|null`, before a required parameter.
- **PSR12.Operators.OperatorSpacing**, by [`Jumbo.Operators.OperatorSpacing`](Operators.md#jumbooperatorsoperatorspacing), which also covers the pipe operator `|>`.
- **PSR12.Traits.UseDeclaration** is kept, but some of its codes are replaced or excluded:
  - `NoBlankLineAfterUse` is replaced by [`Jumbo.Classes.TraitUseLayout`](Classes.md#jumboclassestraituselayout), as it takes a comment at the end of the last
    `use` statement's line for something after it.
  - `BlankLineAfterLastUse` is excluded, as [`Jumbo.Classes.ClassDeclaration`](Classes.md#jumboclassesclassdeclaration) reports the same blank line before the
    class's closing brace.
  - `MultipleImport` is replaced by `SlevomatCodingStandard.Classes.TraitUseDeclaration`, which also reports several
    traits in a `use` statement with a `{ }` block.
  - `SpaceAfterOpeningBrace` and `SpaceBeforeClosingBrace` are replaced by [`Jumbo.Classes.TraitUseLayout`](Classes.md#jumboclassestraituselayout), as they also
    report a blank line in the block.
  - `ConflictSameLine` is excluded, as [`Jumbo.Formatting.DisallowMultipleStatements`](Formatting.md#jumboformattingdisallowmultiplestatements) reports the same two statements on
    a line.
- **PSR12.Classes.AnonClassDeclaration** is kept, but its three comma spacing codes are replaced by
  `Universal.WhiteSpace.CommaSpacing`, which reports the same. Its six codes for the layout of the argument list are
  excluded, as [`Jumbo.Functions.FunctionCallLayout`](Functions.md#jumbofunctionsfunctioncalllayout) reports the same problems.
- **Squiz.Functions.FunctionDeclaration** is excluded, as [`Jumbo.Functions.MultiLineFunctionDeclaration`](Functions.md#jumbofunctionsmultilinefunctiondeclaration) reports the
  space after `function` and before the opening parenthesis, with a fix.
- **PSR12.Properties.ConstantVisibility**, by [`Jumbo.Classes.MemberVisibility`](Classes.md#jumboclassesmembervisibility), which reports a constant with no
  visibility as an error, not a warning, as [Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says MUST, and adds `public`.
- **PSR2.Classes.ClassDeclaration**, **Squiz.Functions.MultiLineFunctionDeclaration**, and
  **Squiz.WhiteSpace.ScopeClosingBrace**, by versions that allow an empty body as `{}`. See
  [`Jumbo.Formatting.EmptyBody`](Formatting.md#jumboformattingemptybody).
- **Squiz.Scope.MethodScope**, by [`Jumbo.Classes.MemberVisibility`](Classes.md#jumboclassesmembervisibility), which adds the missing `public`.
- **PSR2.Classes.PropertyDeclaration** and **Generic.WhiteSpace.ScopeIndent**, by
  [`Jumbo.NamingConventions.ValidPropertyName`](NamingConventions.md#jumbonamingconventionsvalidpropertyname) and [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), which support property hooks (PHP
  8.4).
- **Squiz.ControlStructures.ControlSignature** is kept, but its `NewlineAfterOpenBrace` code is replaced by
  [`Jumbo.ControlStructures.BodyOnNextLine`](ControlStructures.md#jumbocontrolstructuresbodyonnextline), which allows an empty body as `{}`.
- **PSR2.ControlStructures.SwitchDeclaration**, by [`Jumbo.ControlStructures.SwitchDeclaration`](ControlStructures.md#jumbocontrolstructuresswitchdeclaration), which adds PER's
  `switch` rules.
- **Squiz.ControlStructures.ForEachLoopDeclaration**, by [`Jumbo.ControlStructures.ForEachSpacing`](ControlStructures.md#jumbocontrolstructuresforeachspacing), which allows a line
  break before or after `as` and `=>`.
- **Generic.Functions.FunctionCallArgumentSpacing**, by `Universal.WhiteSpace.CommaSpacing`'s codes for a call, which
  also report a comma on the line after a heredoc's closing marker, and one in an array or a `match` inside a call's
  parentheses.
- **PSR2.Methods.FunctionCallSignature**, by [`Jumbo.Functions.FunctionCallLayout`](Functions.md#jumbofunctionsfunctioncalllayout), which also checks `clone()`, and
  skips a `set` hook's parameter list, which isn't a call.
- **Squiz.Classes.ValidClassName**, from PSR-1, by [`Jumbo.NamingConventions.ValidClassName`](NamingConventions.md#jumbonamingconventionsvalidclassname), which also reports a name
  with no lower-case letter.
- **PSR1.Methods.CamelCapsMethodName**, from PSR-1, and **PSR2.Methods.MethodDeclaration**'s `Underscore` code, by
  [`Jumbo.NamingConventions.ValidFunctionName`](NamingConventions.md#jumbonamingconventionsvalidfunctionname), which doesn't strip leading underscores before checking, so `___a()` is
  reported. `MethodDeclaration` is kept, for the order of a method's modifiers.
- **PSR12.Keywords.ShortFormTypeKeywords**, by [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes), which also reports `(double)` and `(binary)`,
  and long names in declarations and doc types.

`Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpaceBeforeEquals` and `SpaceAfterEquals` require exactly one
space around a default value's `=`. That's an extra rule, as the `=` is a binary operator, which section 6.2 allows
more than one space around. [`Jumbo.Operators.OperatorSpacing`](Operators.md#jumbooperatorsoperatorspacing) leaves it
to them (`checkDefaultValues` set to `false`).

Its `SpacingAfterVisibility`, `SpacingAfterSetVisibility`, and `SpacingAfterReadonly` are excluded, as
`Squiz.WhiteSpace.ScopeKeywordSpacing` reports the same space after a promoted parameter's modifier.

Its `SpacingAfterReference` and `SpacingAfterVariadic` are excluded too. [`Jumbo.Operators.UnaryOperatorSpacing`](Operators.md#jumbooperatorsunaryoperatorspacing) reports
a space after every reference `&`, and `Generic.WhiteSpace.SpreadOperatorSpacingAfter` after every spread `...`, a
parameter's included.

---

## Not Checked

These PER rules can't be checked by a sniff, or are read as not applying. See
[PER-CS 3.1 Judgement Calls](JudgementCalls.md) for the reasons.

- **Whether a fall-through comment is clear.** Any comment just before the next `case` or `default` passes, as the spec
  doesn't set any wording.
- **Avoiding abbreviations.** Whether a name could avoid an abbreviation can't be judged by a sniff.
- **Short open tags, with `short_open_tag` off.** PHP then reads `<?` as text, so it's only reported as a possible short
  tag, with a warning. With the setting on, it's an error.
- **Autoloading.** Whether a class's namespace matches its file's path depends on the project's autoload roots, which a
  standard doesn't know. One class per file, in a namespace, in a file named after it, is checked.
- **Consistent property names.** Which naming convention a scope uses can't be judged by a sniff.
- **A comment after an anonymous class's, closure's, `match`'s, or control structure's closing brace.** The spec says
  "Any closing brace MUST NOT be followed by any comment or statement on the same line", but each of these is part of a
  larger expression or statement, so a comment is allowed there. A statement is reported after any closing brace. See
  ["Any Closing Brace"](JudgementCalls.md#any-closing-brace).
- **The pipe operator `|>` on PHP 8.4.** It's only checked when PHP_CodeSniffer runs on PHP 8.5. On PHP 8.4, where `|>`
  is a parse error, PHP_CodeSniffer reads it as `|` and `>`. `Jumbo.Operators.OperatorSpacing` leaves the two alone, and
  `Jumbo.Formatting.ExpressionFormat` skips an expression with one, so a fix doesn't split the operator.

---

## Known Issues

- **A closure in a parameter list (PHP 8.5).** PHP_CodeSniffer 4.0.4 finds no body for a function with a closure as a
  parameter's default value, or in a parameter's attribute, so its `{` isn't checked, and the code in its body is
  misread, as in "Line indented incorrectly". Put the closure in a constant, and use that as the default value.
- **An arrow function with a `throw` or `exit` in a `case` body.** PHP_CodeSniffer 4.0.4 never finishes on
  `$b = fn() => throw new Exception();` directly inside a `case` or `default`, under any standard, as it hangs before
  any sniff runs. Wrap the body in a closure, or move the arrow function out of the `switch`.
- **A backed enum after a partial function application (PHP 8.6).** PHP_CodeSniffer 4.0.4 reads the placeholder in
  `foo(1, ?)` as a ternary's `?`, and pairs it with the next `:` it can't place. In a file with a placeholder before
  `enum Status: string`, that's the enum's colon, so the enum is misread, as in "Enum name "Status:" is not in
  PascalCase". Put the enum in a file of its own, as PSR-1 requires anyway.
