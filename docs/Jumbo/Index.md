# Jumbo Coding Standard

A PHP_CodeSniffer standard for PHP 8.4 and later: [PERCS31](../PERCS31/Index.md), for PER Coding Style 3.1, plus extra rules reflecting my
preferences and habits developed coding PHP for over 20 years. These add consistent naming, modern PHP, and stricter
choices where PER allows more than one layout.

Everything PERCS31 checks, Jumbo checks too, apart from the changes listed under [PERCS31](#percs31). This page documents what Jumbo
adds. For the PER rules, see [PERCS31](../PERCS31/Index.md).

**Contents:**

- [Usage](#usage)
- [PERCS31](#percs31)
- [Sniffs](#sniffs)
- [Not Checked](#not-checked)

---

## Usage

Jumbo is installed with the `mossy2100/phpcs-jumbo` package, and registered with PHP_CodeSniffer the same way. See
[Installation](../../README.md#installation). Then reference it in your `phpcs.xml`:

```xml
<?xml version="1.0"?>
<ruleset name="My Project">
    <file>src</file>
    <file>tests</file>

    <rule ref="Jumbo"/>
</ruleset>
```

The line length is 120, and the indent 4 spaces. To change them, see [Changing the Line Length](../../README.md#changing-the-line-length) and
[Changing the Indent](../../README.md#changing-the-indent).

To turn off a sniff or one of its checks, change a sniff's settings, or report something as a warning instead of an
error, see [Customising](../../README.md#customising).

---

## PERCS31

The complete [PERCS31](../PERCS31/Index.md) standard is included, which is built on PSR-12. These are Jumbo's changes to it:

- `Jumbo.WhiteSpace.ArrowSpacing` requires exactly one space around a `match` arm's, an array's, or a `yield`'s `=>`,
  where PERCS31 allows more (`allowSeveralSpaces` set to `false`). A `=>` that starts a wrapped line is still allowed.
  It replaces Squiz `ArrayDeclaration`'s arrow spacing checks.
- `Jumbo.WhiteSpace.ScopeIndent` checks the indent of a comment or docblock on its own line, as it does a statement's
  (`ignoreIndentationTokens` set to an empty list). PERCS31 doesn't check either's indent, as PER has no rule for it.
- `Jumbo.WhiteSpace.ConsistentIndent` also reports a comment or docblock indented further than its scope, when the line
  before it ends a statement (`checkComments` set to `true`).
- No multi-line list starts or ends with a blank line. PERCS31 only reports one at the start, and at the end of an
  array, as PER forbids no other. Jumbo turns on the codes it excludes:
  `Jumbo.Functions.MultiLineFunctionDeclaration.BlankLineBeforeCloseBracket`, for a parameter list and a closure's
  `use` list, and `Jumbo.Functions.FunctionCallLayout.BlankLineBeforeCloseBracket`, for an argument list. See
  [Blank Lines in a List](../PERCS31/JudgementCalls.md#blank-lines-in-a-list). The same goes for a split control structure header, with
  `Jumbo.ControlStructures.ControlStructureSpacing.BlankLineBeforeCloseParenthesis`.
- No blank line in a trait's conflict block, with `Jumbo.Classes.TraitUseLayout.BlankLine`. PERCS31 excludes it, as
  only PER's example shows the block with none.
- No blank line between two trait `use` statements, with `Jumbo.Classes.TraitUseLayout.BlankLineBetweenUses`, and so
  exactly one after the last, with `PhpCollective.WhiteSpace.EmptyLines`. PERCS31 excludes the first, and allows any
  number after the last, as section 4.2 only says there MUST be a blank line there. See [Blank Lines Around `use`](../PERCS31/JudgementCalls.md#blank-lines-around-use).
- One constant per `const` statement at file scope too, and one space after its `const` keyword. PERCS31 only checks a
  class's constants, as section 4 is about classes (`checkGlobalConstants` set to `true` on
  `Jumbo.Classes.ConstantDeclaration`). A `define()` call can only declare one constant.
- No blank line after a `case` or `default` label, which PERCS31 allows. Jumbo turns on
  `Jumbo.ControlStructures.SwitchDeclaration`'s `BodyOnNextLineCase` and `BodyOnNextLineDefault` codes, which report
  that and code on the label's line, and turns off `StatementOnLabelLine`, which reports the second alone.
- `Jumbo.Formatting.EmptyBody` requires every empty body as `{}`, as an error (`strict` set to `true`). PERCS31 only
  warns for a class or a function, where PER says SHOULD, and doesn't check a control structure, where PER says nothing.
- `Jumbo.Functions.RequireArrowFunction` requires an arrow function for a closure whose body is only a `return` too,
  where that keeps its meaning, as an error (`checkEmptyOnly` set to `false`). PERCS31 only warns about an empty
  closure, as PER has no rule for the other.
- `Jumbo.Formatting.ExpressionFormat` requires every expression on one line if it fits, otherwise split only before
  its loosest operators, and rewrites string expressions as the fewest strings, as errors (`strict` and
  `reflowStringExpressions` set to `true`). PERCS31 only warns about an expression written on one line that's too long,
  as PER allows a split before any operator. That one, `TooLong`, is a warning in Jumbo too, as the line length is a
  soft limit.
- `Jumbo.ControlStructures.ControlStructureSpacing` gives a `foreach` or `match` header that's split over lines the
  layout the other control structures have: the first expression on the line after `(`, and `) {` on a line of their
  own. A `foreach`'s `as` starts a line too, with its variables after it. PER has no rule for either, so PERCS31 leaves
  them alone (`splitForeachAndMatch` set to `true`). A header that fits on one line is still joined, by [`HeaderLayout`](ControlStructures.md#jumbocontrolstructuresheaderlayout).
- `Jumbo.Arrays.MultiLineArrayLayout` lets an array that starts such a header start a line, where PERCS31 requires
  `foreach ([` and `match ([` (`splitForeachAndMatch` set to `true`).
- `Jumbo.Operators.OperatorPlacement` requires a line in a control structure's condition to be indented exactly once
  past the `(` line if it starts with `&&` or `||`, and exactly once past its operand's line if it starts with any other
  operator. PERCS31 allows at least once (`requireExactConditionIndent` set to `true`).
- `Jumbo.TypeHints.CompoundType` reports `T|null`, which should be `?T`, as an error, not a warning. It also sorts the
  types in each union and intersection (`sortTypes`), reports repeated and redundant doc types (`checkRedundantTypes`),
  and joins a type split across lines that fits on one (`joinSplitTypes`).
- `Jumbo.Operators.OperatorSpacing` also reports more than one space around an operator, with `ignoreNewlines` on and
  `ignoreSpacingBeforeAssignments` off. See [its settings](../PERCS31/Operators.md#jumbooperatorsoperatorspacing).
- `Squiz.Functions.FunctionDeclarationArgumentSpacing` requires exactly one space around a default value's `=`, using
  the `SpaceBeforeEquals` and `SpaceAfterEquals` codes PERCS31 excludes (`Jumbo.Operators.OperatorSpacing` has
  `checkDefaultValues` set to `false`).
- `Jumbo.Files.ClosingTag` also reports a `?>` at the end of a file with markup, which PER allows
  (`checkFilesWithMarkup` set to `true`). A file that ends in markup has no `?>` at its end, so it passes.
- `Jumbo.Operators.UnaryOperatorSpacing` also disallows whitespace after a prefix unary `+`, `-`, `!`, `~`, and `@`,
  as in `- $a` and `! $a`. PERCS31 only checks the reference `&` with it, as PER leaves the others undefined. Each has
  its own property, such as `checkNotOperator`, and Jumbo sets them all to `true`.
- `Jumbo.NamingConventions.ValidConstantName` has `checkGlobalConstants` set to `true`, so a global constant, from
  `const` or `define()`, and an alias of a constant, must be in UPPER_CASE, with no leading, trailing, or doubled
  underscores, as a class constant must. PERCS31 doesn't check these, as PER doesn't require them.
- `Jumbo.NamingConventions.ValidConstantName`'s `EnumConstantNotPascalCase` warning has a severity of 4, not 5, so
  it's hidden by default, as Jumbo mandates UPPER_CASE for every constant, including enum constants. Run `phpcs --warning-severity=4` to see it.
- `Jumbo.NamingConventions.ValidFunctionName` has `checkGlobalFunctions` set to `true`, so a function's name must be
  in camelCase, with no underscores, as a method's must. PERCS31 doesn't check it, as PER has no rule for function
  names.
- `Jumbo.NamingConventions.ValidFunctionName` has `checkFunctionAlias` and `checkTraitAlias` set to `true`, so a
  function import's alias and a trait method's alias must also be in camelCase.
- `Jumbo.NamingConventions.ValidPropertyName` has `checkCamelCase` set to `true`, so a property's name must be in
  camelCase where it's declared. PERCS31 doesn't check it, as PER has no case rule for properties.
- `Jumbo.NamingConventions.ValidClassName` has `checkImportAlias` set to `true`, so an import's alias, as in
  `use Foo\Bar as Baz;`, must be in PascalCase. PERCS31 doesn't check aliases, as PER has no rule for them.
- `Jumbo.Files.DeclareStatement` has `requireStrictTypes` set to `true`, so every file must declare
  `strict_types=1`. PERCS31 doesn't require it, as PER doesn't.
- `Jumbo.Attributes.AttributeLayout` puts two or more attribute blocks after code, before a closure that doesn't fit on
  one line, in parentheses, each block and the closure on a line of its own (`parenthesiseClosure` set to `true`).
  PERCS31 lets the blocks continue the statement, as PER does.

---

## Sniffs

These pages list only the sniffs Jumbo adds. Each starts with a link to the PERCS31 page for the same group, as every
PERCS31 sniff runs in Jumbo too. The pages follow the [PERCS31](../PERCS31/Index.md#sniffs) layout: inherited sniffs first, then custom ones.

| Page                                       | Adds                                                                                            |
| ------------------------------------------ | ----------------------------------------------------------------------------------------------- |
| [Arrays](Arrays.md)                        | No duplicate keys, partly keyed arrays, or implicit creation, and where an element's comma goes |
| [Attributes](Attributes.md)                | Attributes in alphabetical order                                                                |
| [Classes](Classes.md)                      | Member spacing, single-line headers, constructor promotion, `self`, and class length            |
| [Code Analysis](CodeAnalysis.md)           | Empty statements, useless code, variable variables, and deep nesting                            |
| [Commenting](Commenting.md)                | When a docblock is required, its structure and tags, and the style of other comments            |
| [Constants](Constants.md)                  | Magic constants in upper case                                                                   |
| [Control Structures](ControlStructures.md) | Shorter forms where they fit, such as `??=` and `?->`, and a header's layout                    |
| [Files](Files.md)                          | No executable bit or merge conflict markers, and functions apart from classes                   |
| [Formatting](Formatting.md)                | A statement that fits on one line is written on one                                             |
| [Functions](Functions.md)                  | Static closures where they fit, signature layout, and length                                    |
| [Namespaces](Namespaces.md)                | One import per statement, sorted and used, and no fully qualified names in code                 |
| [Naming Conventions](NamingConventions.md) | camelCase for variables, properties, functions, and methods, and ASCII names                    |
| [Operators](Operators.md)                  | Combined assignment operators, `&&` and `\|\|` over `and` and `or`, and increment style         |
| [PHP](PHP.md)                              | Forbidden and deprecated functions, `eval`, `goto`, `global`, and the case of built-in names    |
| [Strings](Strings.md)                      | Single quotes unless interpolating, and how variables are interpolated                          |
| [Testing](Testing.md)                      | PHPUnit test classes, and dedicated assertions                                                  |
| [Type Hints](TypeHints.md)                 | Type hints for parameters, properties, and return values                                        |
| [White Space](WhiteSpace.md)               | Blank lines, duplicate spaces, and the space inside parentheses                                 |

---

## Not Checked

Jumbo adds no gaps of its own. Everything listed under [Not Checked in PERCS31](../PERCS31/Index.md#not-checked) applies here too.
