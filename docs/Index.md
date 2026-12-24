# Jumbo Sniffs

Every sniff in the [Jumbo coding standard](../README.md), by group, and how Jumbo uses PSR-12.

**Contents:**

- [Sniffs](#sniffs)
- [PSR-12](#psr-12)

---

## Sniffs

The sniffs are grouped as they are in PHP_CodeSniffer, by the second part of their name, so
`SlevomatCodingStandard.Arrays.TrailingArrayComma` is in Arrays. A group with no page of its own is on the page for what
its sniffs check:

- **Classes:** `Squiz.Scope`.
- **Code Analysis:** `Generic.Metrics` and `SlevomatCodingStandard.Variables`.
- **Files:** `Generic.VersionControl`.
- **Functions:** `PSR2.Methods`, `Modernize.FunctionCalls`, and `Universal.FunctionDeclarations`.
- **Namespaces:** `Universal.UseStatements`.
- **Testing:** `Jumbo.PhpUnit`.

Each page covers one group:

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
  reports every keyword they do.
- **Generic.PHP.LowerCaseType**, by [`Jumbo.PHP.CanonicalTypes`](PHP.md#jumbophpcanonicaltypes), which also checks a `set` hook's parameter type, an
  enum's type, and doc types.
- **Generic.NamingConventions.UpperCaseConstantName**, from PSR-1, by [`Jumbo.NamingConventions.ValidConstantName`](NamingConventions.md#jumbonamingconventionsvalidconstantname), which
  allows PascalCase for an enum constant.
- **PSR12.Classes.ClosingBrace**, by [`Jumbo.Formatting.AfterClosingBrace`](Formatting.md#jumboformattingafterclosingbrace), which checks every closing brace.
- **PSR12.Classes.OpeningBraceSpace**, **PSR2.Methods.FunctionClosingBrace**, and
  **Squiz.WhiteSpace.ControlStructureSpacing**, by [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody), which checks the blank lines just
  inside every block's braces, and an empty body.
- **PSR12.ControlStructures.BooleanOperatorPlacement**, by [`Jumbo.Operators.OperatorPlacement`](Operators.md#jumbooperatorsoperatorplacement), which puts a wrapped
  `&&` or `||` in a condition at the start of the line, like every other operator (5.1, 6.4).
- **PSR12.ControlStructures.ControlStructureSpacing**, by [`Jumbo.ControlStructures.HeaderLayout`](ControlStructures.md#jumbocontrolstructuresheaderlayout), which drops its rules
  for a multi-line `foreach` or `match`, and also joins or splits a header.
- **PSR12.Files.DeclareStatement**, by [`Jumbo.Files.DeclareStatement`](Files.md#jumbofilesdeclarestatement), which accepts a declare statement with several
  directives, such as `declare(ticks=1,strict_types=1);`, or a string value, such as `declare(encoding='UTF-8');`.
- **PSR12.Files.FileHeader**, by [`Jumbo.Files.FileHeader`](Files.md#jumbofilesfileheader), which allows `<?php declare(strict_types=1) ?>` on the first
  line of a file with markup.
- **PSR12.Files.ImportStatement**, by [`Universal.UseStatements.NoLeadingBackslash`](Namespaces.md#universalusestatementsnoleadingbackslash), which checks every name in an
  import, not only the first, wherever the statement is.
- **Generic.ControlStructures.InlineControlStructure**, by [`Jumbo.ControlStructures.InlineControlStructure`](ControlStructures.md#jumbocontrolstructuresinlinecontrolstructure), whose fix
  puts the closing brace after the whole statement.
- **PSR12.Functions.NullableTypeDeclaration**, by [`Jumbo.Functions.NullableTypeDeclaration`](Functions.md#jumbofunctionsnullabletypedeclaration), which also checks a `set`
  hook's parameter.
- **PEAR.Functions.ValidDefaultValue**, by [`Jumbo.Functions.DefaultValuesLast`](Functions.md#jumbofunctionsdefaultvalueslast), which also reports a `null` default on a
  type that allows null, such as `?string` or `int|null`, before a required parameter.
- **PSR12.Operators.OperatorSpacing**, by [`Jumbo.Operators.OperatorSpacing`](Operators.md#jumbooperatorsoperatorspacing), which also covers the pipe operator `|>`.
- **PSR12.Traits.UseDeclaration**, by [`Jumbo.Classes.TraitUseLayout`](Classes.md#jumboclassestraituselayout), as it takes a closure's `use` in a property hook
  for a trait's.
- **PSR12.Classes.AnonClassDeclaration**, by [`Jumbo.Classes.AnonClassDeclaration`](Classes.md#jumboclassesanonclassdeclaration), which also checks the brace and the
  header's line breaks. Some of the parent's codes are replaced or excluded:
  - Its four codes for the space or line break before `extends` and `implements` are replaced by the sniff's own
    `HeaderKeywordSpacing`, which keeps a comment there.
  - Its four comma spacing codes are replaced by `Universal.WhiteSpace.CommaSpacing`, which reports the same.
  - Its six codes for the layout of the argument list are excluded, as [`Jumbo.Functions.FunctionCallLayout`](Functions.md#jumbofunctionsfunctioncalllayout) reports the
    same problems.
- **Squiz.Functions.FunctionDeclaration** is excluded, as [`Jumbo.Functions.FunctionDeclaration`](Functions.md#jumbofunctionsfunctiondeclaration) reports the space after
  `function` and before the opening parenthesis, with a fix.
- **PSR12.Properties.ConstantVisibility**, by [`Jumbo.Classes.MemberModifiers`](Classes.md#jumboclassesmembermodifiers), which reports a constant with no
  visibility as an error, not a warning, as [Section 4.3](https://www.php-fig.org/per/coding-style/#43-properties-and-constants) says MUST, and adds `public`.
- **PSR2.Classes.ClassDeclaration**, **Squiz.Functions.MultiLineFunctionDeclaration**, and
  **Squiz.WhiteSpace.ScopeClosingBrace**, by versions that allow an empty body as `{}`. See
  [`Jumbo.WhiteSpace.BlockBody`](WhiteSpace.md#jumbowhitespaceblockbody).
- **Squiz.Scope.MethodScope**, by [`Jumbo.Classes.MemberModifiers`](Classes.md#jumboclassesmembermodifiers), which adds the missing `public`.
- **PSR2.Classes.PropertyDeclaration** and **Generic.WhiteSpace.ScopeIndent**, by
  [`Jumbo.NamingConventions.ValidPropertyName`](NamingConventions.md#jumbonamingconventionsvalidpropertyname) and [`Jumbo.WhiteSpace.ScopeIndent`](WhiteSpace.md#jumbowhitespacescopeindent), which support property hooks (PHP
  8.4).
- **Squiz.ControlStructures.ControlSignature**, by [`Jumbo.ControlStructures.ControlSignature`](ControlStructures.md#jumbocontrolstructurescontrolsignature), which allows an empty
  body as `{}`, and sees a `{` on the line after `else` and a comment.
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
space around a default value's `=`. That's an extra rule, as the `=` is a binary operator, which section 6.2 allows more
than one space around. [`Jumbo.Operators.OperatorSpacing`](Operators.md#jumbooperatorsoperatorspacing) leaves it to them (`checkDefaultValues` set to `false`).

Its `SpacingAfterVisibility`, `SpacingAfterSetVisibility`, and `SpacingAfterReadonly` are excluded, as
`Jumbo.WhiteSpace.ScopeKeywordSpacing` reports the same space after a promoted parameter's modifier.

Its `SpacingAfterReference` and `SpacingAfterVariadic` are excluded too. [`Jumbo.Operators.UnaryOperatorSpacing`](Operators.md#jumbooperatorsunaryoperatorspacing) reports
a space after every reference `&`, and `Generic.WhiteSpace.SpreadOperatorSpacingAfter` after every spread `...`, a
parameter's included.
