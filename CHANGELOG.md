# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Added

- **`Jumbo.Commenting.LineComment` (breaking).** Replaces `Jumbo.Commenting.TrailingComment` and
  `Squiz.Commenting.InlineComment`, for the space on each side of `//`. The Squiz sniff's fix deleted a line of slashes,
  and it skipped a comment after a `}`. `///Text` is now fixed to `// /Text`.
- **`Jumbo.Commenting.EmptyComment` (breaking).** Replaces the Slevomat sniff of the same name, whose fix deleted a line
  of stars, and turned `return/**/9` into `return9`. Its code now starts with `Jumbo.Commenting`.
- **`Jumbo.Commenting.DocBlock` checks a docblock's markers and stars (breaking).** It replaces
  `Squiz.Commenting.DocCommentAlignment`, which skipped a docblock before an attribute, a trait, or a global constant,
  and `PhpCollective.Commenting.DocBlockStructure`, which made a heading in a box of stars, `/*** ... ***/`, part of the
  next function's docblock. New codes: `StarAlignment`, `InvalidOpening`, `InvalidClosing`, and `ContentAfterOpen`.
- **`Jumbo.Commenting.BlockComment` lines up stars.** In a comment with a star on each line, the stars and the `*/` line
  up under the first, as `StarNotAligned`. Other lines move together when one is indented too little, so commented-out
  code keeps its own indent. A comment at the end of a line of code needs a space before it, as `NoSpaceBefore`.
- **`Jumbo.Classes.ModernClassNameReference` and `RequireSelfReference` (breaking).** Replace the Slevomat sniffs of the
  same names. `get_parent_class()` is left alone in a trait, or a class with no parent, as is `__CLASS__` outside a
  class, where the fix was a fatal error. So is a class's own name in an attribute, where `#[self]` isn't a class. Their
  codes now start with `Jumbo.Classes`. `Jumbo.Namespaces.ReferenceUsedNamesOnly` no longer imports a name such as
  `namespace\Base`, which gave a parse error.
- **`Jumbo.Classes.RequireConstructorPropertyPromotion` (breaking).** Replaces the Slevomat sniff of the same name,
  whose fix declared a property twice if it had a comment at the end of its line, a fatal error, and deleted a comment
  beside the assignment. A property with a comment in the way, a `@var` type that would be lost, or a `return` before
  its assignment is now reported without a fix. The parameter no longer gets the property's default value, which could
  put an optional parameter before a required one. Its code now starts with `Jumbo.Classes`.
- **`Jumbo.ControlStructures.InlineControlStructure` (breaking).** Replaces the Generic sniff of the same name, whose
  fix put the closing brace before the `;` of a statement that ends with a `match` or an anonymous class, as in
  `if ($a) $b = match ($c) { ... };`, a parse error. One with an arrow function in an array stopped `phpcbf` from fixing
  the file. Its codes now start with `Jumbo.ControlStructures`.
- **`Jumbo.Classes.TraitUseOrder` (breaking).** Replaces the Slevomat sniff of the same name, which took a closure's
  `use` in a property hook for a trait's, so `phpcbf` stopped with a fatal error, or broke the code. Each statement now
  moves with its comments, where one at the end of a line was left on the wrong trait. The error is on the first
  statement out of order, not on the class, and its code now starts with `Jumbo.Classes`.
- **`Jumbo.Functions.RequireTrailingCommaInClosureUse` (breaking).** Replaces the Slevomat sniff of the same name, which
  took a comment after the last variable for the last item. So it reported `$b, // Why.`, and its fix added a second
  comma, a parse error. Its code now starts with `Jumbo.Functions`.
- **`Jumbo.Classes.DisallowMultiPropertyDefinition` (breaking).** Replaces the Slevomat sniff of the same name, whose
  fix lost attributes and comments. Its code now starts with `Jumbo.Classes`.
- **The end of a file with markup (breaking).** The new `Jumbo.Files.EndFileNewline` replaces
  `PSR2.Files.EndFileNewline`, which skipped any file with markup. A file that ends in markup with no line break, or
  with blank lines, is now reported, without a fix, as PHP outputs what's there. The message for blank lines no longer
  asks for "1 blank line". Its codes now start with `Jumbo.Files`.
- **`Jumbo.TypeHints.PropertyTypeHint` (breaking).** Replaces the Slevomat sniff of the same name, which added the
  native type from a `@var` where PHP then can't load the class, or the property can't be read before it's set. A
  property that isn't private, in a class that extends another, uses a trait, or isn't final, isn't fixed, nor is one
  with no default, or a `null` one, unless its `@var` allows `null`. Its codes now start with `Jumbo.TypeHints`.
- **`Jumbo.TypeHints.ClassConstantTypeHint` (breaking).** Replaces the Slevomat sniff of the same name, which typed a
  constant by the first token of its value, so `1 / 3` became `int`, and typed `false` as `false`, so a child class
  couldn't set it to `true`. A type is only added where the value is one literal, one array, or a negative number,
  `true` and `false` are typed as `bool`, and a `null` that a child class could override isn't fixed. Its codes now
  start with `Jumbo.TypeHints`.
- **`Jumbo.ControlStructures.RequireNonCapturingCatch` (breaking).** Replaces
  `SlevomatCodingStandard.Exceptions.RequireNonCapturingCatch`, which dropped `$e` from a `catch` whose body includes a
  template that reads it. A `catch` whose function or file has an `include` or `require`, `compact()`,
  `get_defined_vars()`, `extract()`, or a variable variable isn't reported, nor is one in a loop that reads the
  variable. Its code now starts with `Jumbo.ControlStructures`.
- **`Jumbo.PHP.DisallowDirectMagicInvokeCall` (breaking).** Replaces the Slevomat sniff of the same name, which fixed
  `$this->handler->__invoke(1)` to `$this->handler(1)`, a method call. An object that ends with a property, a constant,
  or a property named by an expression is put in parentheses: `($this->handler)(1)`. One after `?->`, or with a comment
  before `__invoke`, is reported without a fix. Its code now starts with `Jumbo.PHP`.
- **`Jumbo.Operators.RequireCombinedAssignmentOperator` (breaking).** Replaces the Slevomat sniff of the same name,
  which fixed `$a = $a + $b |> abs(...)` to `$a += $b |> abs(...)`, piping only `$b`. A value with a looser operator
  after the first one, such as a `.`, a comparison, `&&`, `||`, a ternary, or `|>`, isn't reported. Its code now starts
  with `Jumbo.Operators`.
- **`Jumbo.ControlStructures.UnneededElse` (breaking).** Replaces `PhpCollective.ControlStructures.UnneededElse`,
  which took `$b = $c ?: exit(1);` as a branch that exits, and removed the `else` after it, so its body always ran. A
  branch now exits only when its last statement starts with `return`, `throw`, `exit`, `die`, `continue`, or `break`.
  Its code now starts with `Jumbo.ControlStructures`.
- **`Jumbo.PHP.NoIsNull` (breaking).** Replaces `PhpCollective.PHP.NoIsNull`, which fixed `is_null($a ?? $b)` to
  `$a ?? $b === null`, comparing only `$b` with `null`. An argument with an operator that binds as loosely as `===` or
  more is put in parentheses: `($a ?? $b) === null`. A named argument, a spread, a trailing comma, or a comment in the
  call is reported without a fix. Its codes now start with `Jumbo.PHP.NoIsNull`.
- **`Jumbo.ControlStructures.RequireNullCoalesceEqualOperator` (breaking).** Replaces the Slevomat sniff of the same
  name, which fixed `$a = $a ?? $b ? 'yes' : 'no'` to `$a ??= $b ? 'yes' : 'no'`, leaving a set `$a` as it was. It
  skips that, `?:` after the `??`, a variable variable such as `$$a = $a ?? 1`, and a call in the variable, which
  `??=` makes once, not twice. Its code now starts with `Jumbo.ControlStructures`.
- **`Jumbo.ControlStructures.UselessTernaryOperator` and `Jumbo.ControlStructures.UselessIfConditionWithReturn`
  (breaking).** Replace the Slevomat sniffs of the same names, whose fixes could change what code does. A condition
  that can't be safely returned or negated, such as `!$a === $b`, which means `(!$a) === $b`, or `$a ?? $b > 1`, is
  reported without a fix. So is a ternary after `echo`, `yield`, or a compound assignment, whose fix negated the
  statement before too, one before a `match` arm's `=>`, which the fix deleted, and an `if` with code after its
  `return`. A ternary or `if` that gives the same value either way, as in `?: true`, isn't reported, nor is an `if`
  straight after `else` with no braces. Their codes now start with `Jumbo.ControlStructures`.
- **`Jumbo.ControlStructures.RequireTernaryOperator` (breaking).** Replaces the Slevomat sniff of the same name, whose
  fix could change what code does, or delete it. An `if` whose condition has an assignment or a ternary, as in
  `if (!$a = foo())`, or with a comment before its `{` or the `else`'s, is reported without a fix. One with `return;` in
  a branch, whose fix deleted everything before it, a branch with a loose operator such as `and`, or a function that
  returns by reference isn't reported. Its code is now
  `Jumbo.ControlStructures.RequireTernaryOperator.TernaryOperatorNotUsed`.
- **`Jumbo.Functions.DefaultValuesLast` (breaking).** Reports each default value before a required parameter, as
  `NotAtEnd`, as PER Coding Style 3.1 puts parameters with default values at the end of the list (4.5). It replaces
  `PEAR.Functions.ValidDefaultValue`, and also reports a `null` default on a type that allows null, such as `?string`,
  `int|null`, or `mixed`, which PHP warns about too. A `null` default that makes a type nullable, as in `string $name =
  null`, is left to `SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue`. Not auto-fixable, as whether to
  remove the default or reorder the parameters is the author's call.
- **A docblock's indent is checked (breaking).** `Jumbo.WhiteSpace.ScopeIndent` now reports a docblock indented too
  little, or wrongly on a body's first line, as it does a comment (`ignoreIndentationTokens` set to an empty list).
  `Jumbo.WhiteSpace.ConsistentIndent` already reported one indented too far after a statement, as `Comment`, and now
  fixes it. Both fixes move every line of the docblock. A comment or docblock indented at the top level, such as a
  docblock before a class, is reported too.
- **`Jumbo.TypeHints.ReturnTypeHint` (breaking).** Replaces the Slevomat sniff of the same name, whose fix gave a
  constructor or destructor a `void` return type when its name wasn't in lower case, as in `__Construct()`. That's a
  fatal error. It skips such a method, whose name `Jumbo.PHP.BuiltInNameCase` fixes, and checks everything else as
  before. Its codes now start with `Jumbo.TypeHints.ReturnTypeHint`, apart from a missing `void` on a function or
  method, which the parent reports as `SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint`.
- **Long docblock lines wrapped, and broken text refilled (breaking).** `Jumbo.Commenting.DocBlock` has three new codes,
  all fixable:
  - `TooLongForOneLine`, a warning: a docblock on one line too long for `maxLineLength` goes over three lines.
  - `TagLineTooLong`, a warning: a tag's description too long for its line is wrapped onto the next lines, not indented
    further. Only tags whose layout is known are wrapped, such as `@param`, `@return`, and `@see`.
  - `Refill`: where a line ends in a lower-case letter or `,`, and the next is `*`, one space, and a letter, in either
    case, as many words move up as fit, in the summary, the description, and tags' descriptions. Code blocks are left
    alone.
- **An `@throws` for each exception a function throws (breaking).** `Squiz.Commenting.FunctionCommentThrowTag`'s
  `Missing` code reports a function that throws an exception with `throw new`, or rethrows one it catches, with no
  `@throws` tag for it. Its `WrongNumber` code isn't used, so an exception passed up from a call can be documented too.
  Not auto-fixable.
- **One `indent` setting for the whole standard.** Every sniff that measures an indent now has an `indent` property,
  default 4, so setting it on the standard, as in `<rule ref="Jumbo">` with `<property name="indent" value="2"/>`,
  changes the indent throughout. Thirteen sniffs used a fixed indent of 4: `HeredocLayout`, `OperatorPlacement`,
  `PropertyHooks`, `TraitUseLayout`, `CompoundNamespaceLayout`, `AttributeLayout`, `MethodChaining`, `ConsistentIndent`,
  `ExpressionFormat`, `MultiLineArrayLayout`, `HeaderLayout`, `CompoundType`, and `EmbeddedPhp`. `ClassDeclaration` used
  it once, besides its own `indent`.
- **One `maxLineLength` setting for the whole standard.** Every sniff that checks or wraps long lines now takes the line
  length as `maxLineLength`, default 120, so setting it on the standard, as in `<rule ref="Jumbo">` with
  `<property name="maxLineLength" value="100"/>`, changes it throughout. See
  [Changing the Line Length](README.md#changing-the-line-length).
- **A closure's attributes go on lines of their own (breaking).** A closure or an arrow function is a function, so PER
  Coding Style 3.1, section 12.2, puts each of its attribute blocks "on their own line, immediately prior" to it,
  however short it is. `Jumbo.Attributes.AttributeLayout` reports one after other code on its line, as in
  `array_map(#[Pure] fn($x) => $x * 2, $items)` or `$f = #[Pure] fn($x) => $x;`, as `NotOnOwnLine`. The fix splits an
  argument list or a list array. After anything else, such as a named argument's `name:`, `=`, `return`, or a pair's
  `=>`, it puts the blocks and the closure in parentheses, as in `$f = (`, `#[Pure]`, `fn($x) => $x`, `);`. See
  [Closures and Arrow Functions](docs/JudgementCalls.md#closures-and-arrow-functions).
- **A named argument's closure doesn't start on the call's line (breaking).** `Jumbo.Formatting.ExpressionFormat` now
  reads a closure after `name:`, and one with attributes, so a call such as `$items->each(callback: function ($item) {`
  is split one argument per line, as a call with a positional closure is.
- **Tested on PHP 8.4, 8.5, and 8.6.** Both standards now pass their tests on each, and check PHP 8.6's partial
  function application, as in `foo(1, ?)`.
- **No backtick operator (breaking).** `Generic.PHP.BacktickOperator` reports the backtick operator, as in `` `ls -la`
  ``, which PHP 8.5 deprecates. Call `shell_exec()` instead. Not auto-fixable.
- **Where an assignment is (breaking).** The new `Jumbo.PHP.AssignmentPlacement` warns about an assignment in a
  condition (`InCondition`) or a `while` condition (`InWhileCondition`), and reports one after `return`, `echo`,
  `print`, `throw` or `yield` (`InStatement`), or inside any other expression, as in `$a = $b = foo();`
  (`InExpression`). Each can be turned off, with `checkInCondition`, `checkInWhileCondition`, `checkInStatement` and
  `checkInExpression`. An assignment to a plain variable that's the whole condition, or its leftmost operand, of an
  `if`, `switch` or `match` is moved to a statement before it, so is one to a plain variable after a keyword that starts
  its statement, as in `return $total = 5;`, and a chain that's a whole statement is split, where every target but the
  first is a plain variable. It replaces `Generic.CodeAnalysis.AssignmentInCondition` and
  `Squiz.PHP.DisallowMultipleAssignments`, which have no fix, and both reported an assignment in an `if` condition.
  Change any reference to them, or to their codes, to the new sniff and codes.
- **One import per `use` statement is fixed.** The new `Jumbo.Namespaces.OneImportPerStatement` splits a compound
  namespace (`CompoundNamespace`) or a list (`MultipleImports`) into one `use` statement per import, unless a comment is
  in it. It replaces `SlevomatCodingStandard.Namespaces.DisallowGroupUse` and `MultipleUsesPerLine`, which have no fix.
  Change any reference to them to the new sniff.
- **A docblock on every declaration (breaking).** The new `Jumbo.Commenting.RequireDocBlock` requires a docblock on
  every class, interface, trait, enum, property, constant, method and function (`Missing`). A method or property that
  overrides one in the same file, or has `#[Override]`, gets an `@inheritDoc` docblock, auto-fixed. Enum cases, promoted
  properties, constants after the first in a run, closures, arrow functions, anonymous classes and property hooks are
  exempt, and so is a declaration with a comment that `Jumbo.Commenting.DocBlock` makes its docblock.
- **Docblock layout and text (breaking).** The new `Jumbo.Commenting.DocBlock` puts a declaration's docblock over
  several lines (`MultiLine`) and one tag before a statement on one (`OneLine`), checks a docblock's markers
  (`ContentBeforeClose`, `ContentAfterClose`, `BlankLineAtStart`, `OneLineStars`) and the space after each star
  (`StarSpacing`), makes a docblock with no tag in a function's body a block comment (`TextOnlyInBody`) and a comment
  straight before a declaration a docblock (`CommentBeforeDeclaration`), merges a second docblock into the first
  (`Multiple`), and checks the blank line before the tags (`SpacingBeforeTags`). It reports a missing summary
  (`MissingSummary`) and a summary that doesn't start with a capital, end with a full stop and a blank line, or that
  holds an inline tag (`SummaryFormat`, fixed only with a blank line after its full stop), fixes a property's docblock
  that starts with `@var` (`VarBeforeSummary`), and makes code examples fenced blocks (`CodeBlock`, `UntaggedFence`). It
  replaces `SlevomatCodingStandard.Commenting.RequireOneLineDocComment` and `RequireOneDocComment`,
  `Generic.Commenting.DocComment.SpacingBeforeTags` and `Squiz.Commenting.DocCommentAlignment.SpaceAfterStar`.
- **The order of a function's tags (breaking).** The new `Jumbo.Commenting.PhpDocTagOrder` takes over the order checks
  from `Jumbo.Commenting.PhpDocTags` (`ParamOrder`, `ParamsNotTogether`, `ReturnNotAfterParams` and
  `ThrowsNotAfterReturn`, now `Jumbo.Commenting.PhpDocTagOrder.*`), and fixes them. It adds the `@template` group first
  (`TemplateNotFirst`), keeps the `@return` and `@throws` groups together (`ReturnNotTogether`, `ThrowsNotTogether`) and
  the block whole (`BlockNotTogether`), with no blank line inside a group (`BlankLineInGroup`) and one between it and
  any other tag (`BlankLineAroundBlock`). A line among the tags that isn't blank, a tag or a continuation is reported
  (`StrayText`).
- **Each parameter's tags together (breaking).** `Jumbo.Commenting.PhpDocTagOrder` now puts `@param-out`,
  `@param-closure-this`, `@param-immediately-invoked-callable` and `@param-later-invoked-callable`, with their
  `phpstan-` and `psalm-` forms, in the `@param` group. Each parameter's tags go together, in the order of the
  parameters (`ParamOrder`), with its `@param` first (`ParamTagOrder`), so a parameter whose redundant `@param` is
  removed keeps its place. `Jumbo.Commenting.PhpDocTags.UnknownParam` now reports a name that matches no parameter in
  any of these tags, and while a docblock has one, its tags aren't moved.
- **`@see` and `@link` targets (breaking).** `Jumbo.Commenting.PhpDocTags` now keeps a web page's URL in an `@link` and
  anything else in an `@see` (`SeeUrl`, `LinkNotUrl`), shortens a fully qualified name in an `@see`, importing it
  (`SeeQualifiedName`), names a member of the same class with `self::` (`SeeSelf`), adds `()` after a method, function
  or hook (`SeeParentheses`), and makes an `@see` or `@link` straight after the description inline
  (`SeeAfterDescription`). The same rules apply to `{@see ...}` and `{@link ...}`. All are auto-fixable where the target
  is clear.
- **More docblock tag checks (breaking).** `Jumbo.Commenting.PhpDocTags` now reports a tag in the docblock of something
  it can't describe, such as a `@param` on a property (`VarMisplaced`, `ParamMisplaced`, `ThrowsMisplaced` and
  `ClassTagMisplaced`), a docblock holding only `{@inheritDoc}`, fixed to the `@inheritDoc` tag (`InheritDocAlone`), and
  `{@inheritDoc}` among the tags (`InheritDocInTags`). An element with a `#[\Deprecated]` attribute gets a `@deprecated`
  tag, built from the attribute (`MissingDeprecated`), and an `@example` that points to neither a file nor a URL is a
  warning (`ExampleTarget`).
- **To-do notes (breaking).** The new `Jumbo.Commenting.Todo` requires `@todo` and `@fixme`, in lower case, with a note
  after them, in any comment. `TODO:`, `FIXME -` and `@TODO` are fixed (`Format`), a marker with no note is reported
  (`MissingNote`), and one in a docblock's summary or description moves to the start of its tags (`NotInTags`).
- **Lined-up comments after code.** The new `Jumbo.WhiteSpace.DuplicateSpaces` replaces
  `SlevomatCodingStandard.Whitespaces.DuplicateSpaces`, adding an `ignoreSpacesBeforeComment` property, on in Jumbo. The
  spaces that line up comments after lines of different lengths are no longer reported.
- **Region markers (breaking).** The new `Jumbo.Commenting.Region` checks `#region` and `#endregion` comments. `//
  region`, `#Region` and `# region` become `#region` (`Marker`). Every `#region` needs an `#endregion` (`Unmatched`).
  Both go directly in the file, a namespace, or a named class, interface, trait or enum, never in a function, closure,
  hook, anonymous class or array (`Placement`). Exactly one blank line comes before and after each, except next to a
  brace (`BlankLines`). The form and the blank lines are auto-fixable.
- **Long multi-line strings as heredocs and nowdocs (breaking).** With `reflowStringExpressions`,
  `Jumbo.Formatting.ExpressionFormat` writes a string with two or more line breaks that doesn't fit on its line as a
  heredoc, or a nowdoc if it would be single-quoted, as php-cs-fixer's `multiline_string_to_heredoc` does, without
  changing its value. That includes a string literal written over several lines. The marker is `JSON`, `XML` or `HTML`
  where the content is certainly that, and `TEXT` otherwise. It isn't done where a line of the heredoc would be too
  long, in a function's parameters, or in a file whose line breaks aren't `\n`. Reported as `UseHeredoc`. Auto-fixable.
- **Joining a split compound type (breaking).** `Jumbo.TypeHints.CompoundType` has a new `joinSplitTypes` property, on
  in Jumbo, with `maxLineLength`: a type split across lines that fits on one, as in `public Customer` then `|Guest
  $buyer;`, is joined, reported as `ShouldBeSingleLine`, and so is a doc type, onto its tag's line, including a generic
  or array shape split after a comma, as in `@param array<int,` then `string> $map`.
  `Jumbo.Formatting.RequireSingleLineStatement`, which joined a native type before, now leaves it to that sniff.
  Auto-fixable.
- **A blank line inside the file docblock (breaking).** `Jumbo.Files.FileHeader` now reports a line inside the file
  docblock that's empty, or only spaces, as `SpacingInsideDocblockBlock`, as PER Coding Style 3.1 says a header block
  MUST NOT contain a blank line. A line with only a `*` is fine. Auto-fixable, to a `*` line.
- **A blank line in a split ternary (breaking).** `Jumbo.Operators.OperatorPlacement` now reports a blank line
  before a split ternary's `?` or `:`, as `BlankLineInTernary`, as PER Coding Style 3.1 says a split ternary MUST occupy
  three lines. Auto-fixable.
- **A blank line before a split chain's first method (breaking).** `Jumbo.Formatting.MethodChaining` now reports one,
  as `BlankLineBeforeFirstMethod`, as PER Coding Style 3.1 puts the first method on the next line. A blank line before
  a later method is still allowed. Auto-fixable.
- **A blank line before an arrow function's wrapped `=>` (breaking).** `Jumbo.Functions.ArrowFunctionSpacing` now
  reports one, as `BlankLineBeforeArrow`, as PER Coding Style 3.1 puts a wrapped `=>` on the second line.
  Auto-fixable.
- **No blank line at the start or end of a block (breaking).** The new `Jumbo.WhiteSpace.BlockBody` reports a blank line
  straight after the opening brace, or straight before the closing brace, of every block: a class, interface, trait,
  enum, anonymous class, function, method, closure, control structure, block `declare`, property's hook list, and hook's
  body, as `BlankLineAfterOpeningBrace` and `BlankLineBeforeClosingBrace`. It replaces
  `PSR2.Methods.FunctionClosingBrace`, `PSR12.Classes.OpeningBraceSpace`, and
  `Squiz.WhiteSpace.ControlStructureSpacing`, so a `phpcs:ignore` for their codes needs updating. Auto-fixable.
- **No more than one blank line in a row (breaking).** Jumbo now includes `PhpCollective.WhiteSpace.EmptyLines`, which
  reports a second blank line in a row anywhere in PHP code, as `EmptyLines`. A blank line inside a heredoc, a nowdoc or
  a block comment is left alone, as is HTML outside the PHP tags. Auto-fixable.
- **A `match` arm's conditions split over lines (breaking).** PER Coding Style 3.1's trailing comma rule is now applied
  to an arm's conditions as written. When they're split over lines, `Jumbo.Formatting.TrailingComma` requires a comma
  after the last, before the `=>`, as `Missing`, and `Jumbo.ControlStructures.MatchArmPlacement` requires each
  condition to start a line, as `ConditionNotOnOwnLine`. So `1,` then `2 => 'a',` is fixed to `1,` then `2, => 'a',`. A
  split list passed before, with or without the comma. Both are auto-fixable. The list is split when it doesn't start
  and end on the same line, which includes one with a condition that spans lines, such as an array.
- **A wrapped `match` arm (breaking).** When an arm's conditions are split over lines,
  `Jumbo.ControlStructures.MatchArmWrapIndent` now requires each condition level with the first, as `ConditionIndent`,
  and the `=>` on the next line, indented once, as `ArrowNotOnOwnLine`. Later conditions had to be indented once, and
  the `=>` could follow the last one. Auto-fixable.
- **A split `foreach` or `match` header (breaking).** A `foreach` or `match` header that spans lines now takes the
  layout the other control structures have: the first expression on the line after `(`, and `) {` on a line of their
  own. A `foreach`'s `as` starts a line too, level with the expression, with the loop's variables after it. So `foreach
  (array_filter($items, function ($item) {` is reported, as is `match ($this->lookup([`. An array that starts the
  header goes on the line after `(` if it fits there; if it doesn't, the header hugs it, as in `foreach ([` ... `] as
  $value) {`, as PER Coding Style 3.1 forbids a split array's `[` on a line of its own. Reported by
  `Jumbo.ControlStructures.ControlStructureSpacing` as `ArrayNotHugged` and `HuggedArrayNotEnded`, and split that way
  by `Jumbo.ControlStructures.HeaderLayout`. Auto-fixable, unless a comment sits before a line break after `as` or
  after the hugged `]`. A header that fits on one line is still joined.
- **A reference `&` and a spread `...` (breaking).** `Jumbo.Operators.UnaryOperatorSpacing` disallows whitespace
  after a reference `&`, and `Generic.WhiteSpace.SpreadOperatorSpacingAfter` after a spread `...`, wherever each is
  used. PER Coding Style 3.1 states both rules for a parameter, and each is read as the rule for
  the operator. Auto-fixable, unless a comment is in the way.
  - A reference `&`: a parameter, a closure's `use` list, an assignment, a `foreach`, an array, a function that returns
    by reference and a by-reference hook. So `$x = & $a` and `$x =& $a` are both fixed to `$x = &$a`, where the second
    was fixed to `$x = & $a`.
  - A spread `...`: a variadic parameter, a call's arguments, as in `foo(... $args)`, and an array, as in `[... $a]`.
    Only a parameter's was checked before. A first-class callable's `...`, as in `foo(...)`, isn't a spread, and is
    never checked.

  The sniff is `Jumbo.Operators.UnaryOperatorSpacing`, moved and extended, with a property for each operator:
  `checkReferenceOperator`, on by default, and `checkPlusOperator`, `checkNegationOperator`, `checkNotOperator`,
  `checkBitwiseNotOperator` and `checkErrorControlOperator`, which Jumbo turns on. The two replace these, so a
  `phpcs:ignore` or an `<exclude>` that names one needs the new code,
  `Jumbo.Operators.UnaryOperatorSpacing.WhitespaceAfter`, or for a spread,
  `Generic.WhiteSpace.SpreadOperatorSpacingAfter.TooMuchSpace`:
  - `Jumbo.Operators.UnaryOperatorSpacing`, for `+`, `~` and `@`.
  - `Generic.Formatting.SpaceAfterNot`, for `!`, in Jumbo.
  - `SlevomatCodingStandard.Operators.NegationOperatorSpacing`, for `-`, in Jumbo.
  - `SlevomatCodingStandard.PHP.ReferenceSpacing`, for `&`, in Jumbo.
  - `SlevomatCodingStandard.Operators.SpreadOperatorSpacing`, for `...`, in Jumbo.
  - `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpacingAfterReference` and `SpacingAfterVariadic`, for a
    parameter's `&` and `...`.
  - `Jumbo.Classes.PropertyHooks.SpaceAfterReference`, for a by-reference hook's `&`.
- **`strict_types` after a shebang line (breaking).** In a file with markup that starts with a shebang line,
  `Jumbo.Files.FileHeader` now reports a `declare(strict_types=1);` that isn't on the second line as
  `<?php declare(strict_types=1) ?>`, as `StrictTypesNotOnFirstLine`. Such a file wasn't checked before. PHP skips a
  shebang line, so the second line is the first one it reads. Auto-fixable. `Jumbo.TypeHints.DeclareStrictTypes` now
  adds a missing declaration there too, where a shebang file with markup before its first `<?php` had no fix.
- **`strict_types=0` in a file with markup (breaking).** `Jumbo.Files.FileHeader` now reports a
  `declare(strict_types=0);` that isn't on the first line of a file with markup, as `StrictTypesNotOnFirstLine`. Only
  `strict_types=1` was reported before. Auto-fixable.
- **An empty closure that could be an arrow function (breaking).** `Jumbo.WhiteSpace.BlockBody` now gives a warning
  for an empty closure, as `ClosureNotArrowFunction`, as PER Coding Style 3.1 says one SHOULD be replaced with an arrow
  function. `function () {}` becomes `fn() => null`. A closure with a `void` or `never` return type, or one that returns
  by reference, can't be replaced, so it's left alone. Auto-fixable.
- **A comment between attribute blocks (breaking).** `Jumbo.Attributes.AttributeLayout` now reports a comment between
  two attribute blocks, as `CommentBeforeTarget`, as it's between the first attribute and its target. It also reports a
  comment between an attribute and a target on the same line, as in `#[A] /* Why. */ int $a`. Only a comment on its own
  line before the target was reported. A comment at the end of an attribute's line still passes. Not auto-fixable.
- **`Jumbo.WhiteSpace.ObjectOperatorSpacing` (breaking).** Disallows white space around `->`, `?->` and `::`, as
  every example in PER Coding Style 3.1 writes them, so `$foo -> bar()`, `Foo :: bar()` and `self :: Spades` are
  reported, as `Before` or `After`. A line break is allowed before `->`, `?->`, or `::` in a split chain, but never
  after a `::`. Auto-fixable.
- **A blank line after an anonymous class's `new` (breaking).** `Jumbo.Attributes.AttributeLayout` now reports an
  anonymous class's first attribute that comes after a blank line following `new`, as `AnonClass`. PER Coding Style 3.1
  starts the attributes "on the next line after the `new` keyword", and a blank line there passed. A comment there is
  still allowed. Auto-fixable, unless a comment is in the way.
- **An attribute after other code on its line (breaking).** `Jumbo.Attributes.AttributeLayout` now reports an
  attribute that follows other code on its line, as in `public int $a = 1; #[Deprecated]` with its target on the next
  line, as `NotOnOwnLine`. PER Coding Style 3.1 puts an attribute on its own line, and only one that shared a line with
  its target was reported. It covers a class, function, method, constant, property, enum case, and a hook with a body in
  braces. Auto-fixable.
- **A space after an anonymous class's arguments (breaking).** `new class ($a)extends Foo` is now reported, by
  `Jumbo.Classes.AnonClassLayout`, as `SpaceAfterArguments`, and so is `new class ($a)implements Foo`. More than one
  space there was already an error, but none passed. Auto-fixable.
- **The indent of a split type's lines (breaking).** `Jumbo.TypeHints.CompoundType` now reports a line of a
  split compound type that's indented wrongly, as `Indent`. A line starting with `|` or `&` must be level with the
  type's first line when the type starts that line, as in a parameter list or a multi-catch, and indented once past it
  when other code comes first, as in `public A`, `public const A` or `): A`. It wasn't checked. Auto-fixable.
- **`Jumbo.Classes.TraitUseLayout` (breaking).** Requires a single space after a visibility or `final` in a trait's
  `as` clause. `sayBye as private  myBye;` passed, though PER Coding Style 3.1 sets the spacing there by its example.
  Auto-fixable, unless a comment is in the way.
- **A blank line just inside a multi-line array, or anywhere in a compound namespace (breaking).** A blank line after a
  multi-line array's `[` is now reported, by `Jumbo.Arrays.MultiLineArrayLayout`, as `BlankLineAfterOpener`. PER Coding
  Style 3.1 puts the first value on the next line, and only a blank line before the `]` was reported. A blank line
  between values is still allowed. A blank line anywhere in a compound namespace is reported too, by
  `Jumbo.Namespaces.CompoundNamespaceLayout`, as `BlankLine`, as section 3 says a block of the file header MUST NOT
  contain one. Both are auto-fixable.
- **Spacing in an import (breaking).** A space just inside the braces of a compound namespace on one line is now
  reported, by `Jumbo.Namespaces.CompoundNamespaceLayout`, as `SpaceAfterOpenBrace` or `SpaceBeforeCloseBrace`, so
  `use Foo\{ A, B };` must be `use Foo\{A, B};`. And `Universal.UseStatements.KeywordSpacing` now requires one space
  after `use`, `function` and `const`, and each side of `as`, in any import. `use Foo\Bar  as  Baz;` passed. Both are
  auto-fixable.
- **`Jumbo.Files.Encoding` (breaking).** A file that isn't valid UTF-8 is now reported, as `NotUtf8`, at its first
  invalid line. PSR-1 requires UTF-8, and only the byte-order mark was checked. Not auto-fixable.
- **No stray underscores in a constant's name (breaking).** PSR-1 says class constants use "underscore separators", so
  `Jumbo.NamingConventions.ValidConstantName` reports one at the start (`LeadingUnderscore`, which replaces
  `Underscore`), two or more in a row (`DoubleUnderscore`), and one at the end (`TrailingUnderscore`), in a name of any
  case. So `__HIDDEN`, `TWO__WORDS` and `TRAILING_` are reported. In Jumbo, `checkGlobalConstants` applies the same to
  global constants, from `const` or `define()`, and aliases. A `define()` name with a namespace, as in
  `define('App\\MAX_SIZE', 1)`, has only its own name checked, after the last `\`.
- **Constant name case, in `Jumbo.NamingConventions.ValidConstantName` (breaking).** The sniff no longer extends
  `Generic.NamingConventions.UpperCaseConstantName`, so every name in `const A = 1, b = 2;` is checked, not only the
  first, and only ASCII letters count as capitals, so `IS_CAFé` is reported. A name that's only wrong in its
  underscores, such as `__HIDDEN` or `_`, gets no case error. The messages are now `Class constant name "%s" must be in
  UPPER_CASE`, `Global constant name "%s" must be in UPPER_CASE`, `Enum constant name "%s" should be in PascalCase` and
  `Enum constant name "%s" must be in PascalCase or UPPER_CASE`, with no suggested name.
- **`Jumbo.Namespaces.CompoundNamespaceLayout` (breaking).** A compound namespace split across lines must have one
  name per line, with the first on the line after the `{`, and the `}` on a line of its own, and each name indented once
  past the `use` line, as `NameIndent`, as PER Coding Style 3.1's example shows. `use A\{B,` then `C,` then `};` passed.
  Auto-fixable, unless a comment is in the way.
- **`Jumbo.Classes.ConstantDeclaration` (breaking).** Requires a single space after a class constant's `const`
  keyword, and between its type and its name. `public const  int  A = 1;` passed. PER Coding Style 3.1 sets this spacing
  for keywords and for a property's type, and it's read as covering a constant too. Auto-fixable.
- **A line indented 1 to 3 spaces too far (breaking).** `Jumbo.WhiteSpace.ConsistentIndent` now reports a statement
  indented 5, 6 or 7 spaces in a body indented 4, and the like. Only a whole extra level was reported. Auto-fixable.
- **A comment indented too far (breaking).** `Jumbo.WhiteSpace.ConsistentIndent` has a new `checkComments` property,
  which Jumbo turns on. A comment indented further than its scope after a statement is reported as `Comment`.
  Auto-fixable for a comment on one line.
- **Comment rules (breaking).** A `//` comment must have one space after the slashes, as in `// Text`, reported by
  `Squiz.Commenting.InlineComment`. A `//` or `#` comment after code must have one space before it, reported by the new
  `Jumbo.Commenting.TrailingComment`. The new `Jumbo.Commenting.BlockComment` checks a block comment: each line indented
  at least as far as its `/*`, a `*/` on its own line under the `/*`, and one space inside the markers of a comment on
  one line, as in `/* text */`. A docblock isn't checked. All are auto-fixable.
- **Several traits in a `use` statement with a block (breaking).** `use A, B { ... }` in a class is now reported, as PER
  Coding Style 3.1 gives each trait its own `use` statement. `SlevomatCodingStandard.Classes.TraitUseDeclaration` makes
  the check, so `PSR12.Traits.UseDeclaration.MultipleImport` is now
  `SlevomatCodingStandard.Classes.TraitUseDeclaration.MultipleTraitsPerDeclaration`. `use A, B;` is still fixed.
- **A short hook on the opening brace's line (breaking).** `Jumbo.Classes.PropertyHooks` now reports a hook that
  shares the `{`'s line in a list over several lines, as in `{ get => 1;` then `set => $value;`, as `HookNotOnOwnLine`.
  PER Coding Style 3.1 only lets a single short hook that doesn't wrap be inline. The fix for
  `{ get => 1; set => $value; }` used to leave that layout. Auto-fixable.
- **A parameter list split only by an attribute (breaking).** `function a(#[Foo]` then `$b)` is now reported by
  `Jumbo.Functions.MultiLineFunctionDeclaration`, and fixed to one parameter per line, with `) {` on a line of their
  own. It was read as a single-line declaration, so it passed. Auto-fixable.
- **No trailing comma after a single argument split over lines (breaking).** `foo([` ... `],);` is now reported, as PER
  Coding Style 3.1 says a single argument split across lines doesn't split the argument list, and only a split list
  takes a trailing comma. A list is split when its first argument starts on the line after the `(`, its `)` is on a line
  of its own, or an argument starts on a later line than the one before it ends. The new
  `Jumbo.Functions.DisallowTrailingCommaInCall` replaces `SlevomatCodingStandard.Functions.DisallowTrailingCommaInCall`,
  so a `phpcs:ignore` for the Slevomat code needs updating. `Jumbo.Formatting.TrailingComma` applies the same rule to an
  anonymous class's arguments, `clone()`, `exit()` and `die()`. Auto-fixable.
- **An empty control structure body as `{}`.** `catch (Exception $e) {}`, `while (next($a)) {}` and the like now pass,
  where they were errors. The new `Jumbo.ControlStructures.BodyOnNextLine` replaces
  `Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace`, so a `phpcs:ignore` for that code needs updating.
- **`{}` for an empty control structure body (breaking).** An empty `catch`, `while`, `if` or other body with the braces
  on separate lines is now an error, from `Jumbo.WhiteSpace.BlockBody`, and so is an empty block `declare` or hook body,
  and an empty class or function body that isn't `{}`. `declare(ticks=1) {}` now passes. Auto-fixable.
- **A property hook's name in lower case (breaking).** `GET => 1;` and `Set(int $value) => $value;` are now reported, as
  PER Coding Style 3.1 requires keywords in lower case, and calls a hook's name "the hook keyword". The new
  `Jumbo.PHP.LowerCaseKeyword` replaces `Generic.PHP.LowerCaseKeyword`, and checks it too, so a `phpcs:ignore` for
  `Generic.PHP.LowerCaseKeyword.Found` needs updating. Auto-fixable.
- **`Jumbo.Classes.AnonClassLayout` (breaking).** Requires one space before an anonymous class's opening brace when
  it's on the declaration's line, and nothing after the brace on its line, as PER Coding Style 3.1's examples show.
  `new class extends Foo{` and `new class { public int $a;` passed. Auto-fixable.
- **`Universal.Constants.UppercaseMagicConstants` (breaking).** A magic constant must be in upper case, as in `__DIR__`.
  PHP ignores their case. Auto-fixable.
- **At most one blank line between hooks (breaking).** `Jumbo.Classes.PropertyHooks` now reports two or more blank
  lines between the hooks of a list over several lines, as `TooManyBlankLinesBetweenHooks`, as PER Coding Style 3.1
  allows no blank line or one. Auto-fixable, unless a comment is between the hooks.
- **An import after the rest of the code (breaking).** `Jumbo.Files.FileHeader` now reports a `use` import after the
  file's code, as `ImportAfterCode`, as PER Coding Style 3.1 puts imports in the header. A file with more than one
  namespace is skipped. Not auto-fixable.
- **`Jumbo.Functions.FunctionCallLayout` replaces `PSR2.Methods.FunctionCallSignature` (breaking).** Its codes are now
  `Jumbo.Functions.FunctionCallLayout.*`, so a `phpcs:ignore` for the old ones needs updating. It also checks
  `clone()`'s argument list, as PER Coding Style 3.1 calls it a function, skipping parentheses that only group the
  object, as in `clone ($a)->b`. A space before `clone`'s parentheses, as in `clone ($a)`, is an error, as
  `SpaceBeforeOpenBracket`, as for any other call. And it no longer reads a `set` hook's parameter list as a call.
  Auto-fixable, except a space before the parentheses with a comment in it, which the PSR-2 sniff's fix deleted.
- **A `set` hook's parameter list spaced like a method's (breaking).** `Jumbo.Classes.PropertyHooks` reports
  `set (string $value)` and `set( string $value )`, as `SpaceBeforeHookParameters` and `SpaceInsideHookParameters`, as
  PER Coding Style 3.1's examples show `set(string $value)`. Auto-fixable.
- **A backed enum's type in lower case (breaking).** `Jumbo.PHP.LowerCaseType` now reports `enum Suit: STRING`, as
  `BackingTypeFound`, as PER Coding Style 3.1 requires types in lower case, and `Generic.PHP.LowerCaseType` doesn't
  check a backing type. Auto-fixable.
- **`null` last in a union (breaking).** `Jumbo.TypeHints.CompoundType` reports it as `NullNotLast`. `null` must be the
  last type in a union everywhere a type can appear, as PER Coding Style 3.1 requires: a type with an intersection, such
  as `null|(A&B)`, a typed constant, and a `set` hook's parameter are now checked, and `null|int` is an error, not just
  the `?T` warning. `?T` is now required in a typed constant or a `set` hook's parameter too, as an error. Auto-fixable,
  except a split type.
- **Single-line rules for statements and class headers (breaking).** New `Jumbo.Formatting.RequireSingleLineStatement`
  and `Jumbo.Classes.RequireSingleLineClassHeader` require code split across lines to be on one line, if it fits. With a
  closure, `match` or anonymous class body, or a call or array too long for one line, the lines around it are joined. A
  chain of two or more methods is left alone, and so is a comment or a heredoc. Auto-fixable.
- **`Jumbo.WhiteSpace.LanguageConstructSpacing` (breaking).** A language construct such as `new`, `return`, `echo`
  or `throw` must be followed by a single space, so no line break, as every example in PER Coding Style 3.1 shows. `new`
  before an anonymous class's attributes on the next line, and a `yield` with no value, are left out. Auto-fixable.
- **`Jumbo.PHP.EmbeddedPhp` (breaking).** A multi-line PHP block in a file with markup must have nothing after `<?php`
  on its line, and nothing before `?>` on its line, with `?>` level with the line `<?php` is on. The code is level with
  that line, or one level past it if markup comes before `<?php`. A short echo tag must be on one line. A tag on one
  line is exempt. Auto-fixable, except a short echo tag.
- **`Jumbo.WhiteSpace.ConsistentIndent` (breaking).** Reports a line indented further than its scope after a complete
  statement, as PER Coding Style 3.1 requires an indent of 4 spaces per level. It extends php-collective's
  `ConsistentIndent`, adding the pipe operator and the other binary operators to the lines it treats as continuation
  lines. `php-collective/code-sniffer` is now a dependency. It also checks dead code in a `switch`, indented exactly.
  Auto-fixable.
- **`Squiz.PHP.NonExecutableCode`.** A warning for code that can never run, such as code after a `return`.
- **`Universal.ControlStructures.DisallowAlternativeSyntax` (breaking).** The alternative syntax for a control
  structure, such as `if ($a): ... endif;`, is now reported directly, as PER Coding Style 3.1 says a structure's body
  MUST be in braces. It was only reported as a spacing error before. Auto-fixable, including in a file that mixes PHP
  and HTML.
- **`Jumbo.NamingConventions.AcronymCasing`.** A warning for an acronym in capitals in a name, e.g. `getID()` or
  `$userID`, as PER Coding Style 3.1 recommends writing acronyms like words. It covers classes, interfaces, traits,
  enums, enum cases, namespaces, functions, methods, properties, parameters, variables, import aliases, trait aliases,
  and enum and global constants with a lower-case letter. An acronym is a word with no lower-case letter and at least
  two capitals, with digits in the word before them, so `HTTP2`, `B2B` and `W3C` are acronyms, and a single capital,
  as in `ClassA`, `getX` or `sizeA1`, isn't reported. Set `excludedNames`, a comma-separated list, to allow whole names.
- **`Jumbo.NamingConventions.ValidClassName` (breaking).** Replaces `Squiz.Classes.ValidClassName`. Class, interface,
  trait and enum names must be in PascalCase: a capital first, only letters and digits, and at least one lower-case
  letter. So `FOO`, `A` and `B2B` are now errors, as `Class name "%s" must be in PascalCase`, or `Interface`, `Trait`
  or `Enum`. An acronym in capitals, as in `HTTPClient`, gets the `AcronymCasing` warning instead. Not auto-fixable.
- **`Jumbo.TypeHints.DeclareStrictTypes` writes `strict_types=1`.** Its fix wrote `strict_types = 1`, which PER Coding
  Style 3.1 forbids. For a file starting with a block `declare`, it adds a separate statement on the line above, as
  `strict_types` in one is a fatal error.
- **`Jumbo.ControlStructures.MatchArmWrapIndent` (breaking).** In the Jumbo standard, a `match` arm must be on one line
  up to its value if it fits, and otherwise indented one level past its first line. A comma before an arm's `=>` is also
  an error there, even with its conditions split over lines (new `Jumbo.Formatting.TrailingComma` property
  `disallowInSplitMatchConditions`). Auto-fixable.
- **Braces on a control structure with no body (breaking).** `while (next($items));` is now reported, and fixed to an
  empty body in braces, as PER Coding Style 3.1, section 5, says each structure's body MUST be enclosed by braces. This
  covers `if`, `elseif`, `else`, `for`, `foreach` and `while`.
  `Jumbo.ControlStructures.ControlStructureEmptyStatement` extends a php-collective sniff to add `else`.
- **`Jumbo.Formatting.AfterClosingBrace` (breaking).** Replaces `PSR12.Classes.ClosingBrace`, and checks every
  closing brace, as PER Coding Style 3.1, section 4, says "any closing brace". A statement after one on the same line is
  reported as `StatementAfter`, so `} stop();` after an `if` or a loop is an error, and so is `} public int $b = 1;`
  after a property's hook list. What continues the statement is allowed, such as `} else {`. A comment after the closing
  brace of a class, method, function or property hook is reported as `CommentAfter`. A comment after any other brace,
  such as `} // for $i`, is allowed, and so is a phpcs annotation. A statement is auto-fixable, unless a comment is in
  the way. A comment isn't.
- **`Jumbo.ControlStructures.MatchArmPlacement` (breaking).** Each `match` arm must start on a new line, as PER Coding
  Style 3.1, section 5.2, shows. Auto-fixable.
- **Comma spacing in every list (breaking).** As PER Coding Style 3.1's examples show, a comma has no space before it
  and one after, in any list: an array, including one nested in a multi-line array, a short list, a compound namespace,
  `match` conditions, `clone()` arguments, and others such as `echo 1, 2;`. Uses the general codes of
  `Universal.WhiteSpace.CommaSpacing`. Auto-fixable.
- **A one-line ternary is no longer read as spanning lines.** `Jumbo.Operators.OperatorPlacement` reported and split
  one after `+=`, `.=`, `echo`, `print` or `yield`, as a statement, or in a `match` arm.
- **A multi-line array can go in a `foreach` header.** `foreach ([` ... `] as $x) {` was reported, and `phpcbf` rewrote
  it into a form that breaks PER Coding Style 3.1, section 11. `Jumbo.ControlStructures.ControlStructureSpacing`
  replaces `PSR12.ControlStructures.ControlStructureSpacing`, so update any `phpcs:ignore` comments or `<exclude>` rules
  that name it.
- **A comment on its own line between an attribute and its parameter is an error (breaking).** Reported by
  `Jumbo.Attributes.AttributeLayout`. Not auto-fixable.
- **An attribute can be on a short property hook's line.** Section 12.2 of PER Coding Style 3.1 doesn't list a hook, and
  a short hook, as in `#[A] get => 1;`, fits on a line. An attribute on a hook's parameter now follows the parameter
  rule, instead of being reported.
- **An attribute on a value in a multi-line array is allowed.** `#[Pure] static fn() => 1,` on a line of its own was
  reported as two values on one line, as `Squiz.Arrays.ArrayDeclaration`'s `ValueNoNewline` check read the attribute as
  an earlier value. The new `Jumbo.Arrays.MultiLineArrayLayout` replaces that check.
- **Two or more attribute blocks put their target on the next line (breaking).** As each block must be on its own line,
  `#[A] #[B] case X;` is now an error in both standards, as is `#[A] #[B]` on a property hook, which was missed. In a
  single-line parameter or argument list, blocks stay inline, each followed by a single space. One block holding several
  attributes can stay inline on a short hook, as in `#[A, B] get => 1;`. Uses
  `Jumbo.Attributes.DisallowMultipleAttributesPerLine`, which replaces the Slevomat sniff of the same name.
  Auto-fixable.
- **One space after an attribute on its target's line (breaking).** On a short property hook,
  `Jumbo.Attributes.AttributeLayout` requires a single space, as PER Coding Style 3.1 does for a parameter in a
  single-line list. An enum case is treated as a constant, and a hook with a body in braces, as in `get {`, as a method,
  so the attribute on either must be on the line before. Auto-fixable.
- **A default value's `=` is checked by `Jumbo.Operators.OperatorSpacing`.** Its new property `checkDefaultValues`, on
  in Jumbo, takes over from `Squiz.Functions.FunctionDeclarationArgumentSpacing`. Exactly one space each side is still
  required.
- **A hook's own `{` must be one space after its name (breaking).** `get{`, `get  {` and `{` on the next line are errors
  in `Jumbo.Classes.PropertyHooks`, as PER Coding Style 3.1's examples show `get {`. Auto-fixable, unless a comment is
  in the way.
- **A multi-line `case` condition must start on the next line and be indented (breaking).**
  `Jumbo.ControlStructures.SwitchDeclaration` reports `case ($a`, and a line not indented past the `case`, as PER
  Coding Style 3.1, section 5.2, requires. Auto-fixable, unless a comment is in the way.
- **One blank line is allowed between parameters.** PER Coding Style 3.1, section 12.4's example has one, so
  `Jumbo.Functions.MultiLineFunctionDeclaration` reports any other blank line in a parameter or closure `use` list as
  `BlankLine`, not every one, as `EmptyLine` did. A blank line between call arguments is still reported, as 4.7's
  examples have none.
- **A body's first line indented too far is an error (breaking).** `Jumbo.WhiteSpace.ScopeIndent` now reports it,
  including in a closure, a `case` or a property hook. Auto-fixable.
- **A `match` arm indented too far is an error (breaking).** `Jumbo.WhiteSpace.ScopeIndent` requires a line starting
  an arm to be indented exactly once, as PER Coding Style 3.1, section 5.2, shows. It only reported too little before.
  Auto-fixable.
- **`Jumbo.Classes.ConstantSpacing`, `EnumCaseSpacing` and `PropertySpacing`.** Replace Slevomat's sniffs of the same
  names, which end the whole run with a fatal error on a member on a file's last line, e.g. `public int $a = 1; }`.
  Update any `phpcs:ignore` comments or `<exclude>` rules that name them.
- **A blank line before a multi-line array's closing bracket (breaking).** It's an error, as PER Coding Style 3.1
  requires the bracket on the next line after the last value. `Jumbo.Arrays.MultiLineArrayLayout` reports it, as
  `BlankLineBeforeCloser`, skipping a destructuring assignment. Auto-fixable.
- **`Jumbo.Files.DeclareStatement` (breaking).** Replaces `PSR12.Files.DeclareStatement`, which rejected a declare
  statement with several directives, such as `declare(ticks=1,strict_types=1);`, or a string value, such as
  `declare(encoding='UTF-8');`, however it was spaced. As PER Coding Style 3.1 requires, there must be no spaces inside
  the parentheses, including after a comma. Its codes change prefix from `PSR12.Files.DeclareStatement` to
  `Jumbo.Files.DeclareStatement`. It also fixes `declare(...){`, with no space before the brace, which ran `phpcbf`
  out of memory. Auto-fixable.
- **`Jumbo.Files.ClosingTag` (breaking).** Reports every `?>` in a file containing only PHP, as `NotAllowed`, where
  `PSR2.Files.ClosingTag`, which it replaces, only reported the file's last. So a file that's only `<?= $a ?>` lines is
  now reported, and phpcbf makes it one PHP block: each `?>` becomes a line break, with a `;` where one is needed, and
  `<?=` becomes `echo`. In the Jumbo standard, a file with markup must not end in a `?>` either
  (`checkFilesWithMarkup`, code `EndsFileWithMarkup`), which `Zend.Files.ClosingTag` checked before.
- **White space outside PHP tags is markup (breaking).** A file with white space before its first opening tag, between a
  `?>` and a later opening tag, or after its last `?>`, is now a file with markup, as PHP outputs that white space. So
  it may keep its closing tags, and it declares strict types on its first line, as `<?php declare(strict_types=1) ?>`.
  Jumbo still reports a `?>` with a blank line after it at the end of a file, as `EndsFileWithMarkup`. A file with a
  blank line before `<?php` and no declaration is now fixed, where phpcbf failed.
- **The comma after an array's element (breaking).** In a multi-line array or destructuring list, the comma after an
  element must be on the element's last line, keyed or not, as `Universal.WhiteSpace.CommaSpacing` reports. Squiz
  `ArrayDeclaration`'s `NoComma` is excluded, as it only checked a keyed element, and reported a heredoc element written
  `EOT,`, as PHP 7.3 and later allow. Auto-fixable.
- **`SlevomatCodingStandard.Arrays.TrailingArrayComma`.** Requires the trailing comma after a multi-line array's last
  element, keyed or not, as PER Coding Style 3.1 requires, including after a heredoc. It replaces Squiz
  `ArrayDeclaration`'s `NoCommaAfterLast` and `NoComma`, between which the trailing comma was checked before.
- **`Jumbo.TypeHints.CompoundType` (breaking).** As PER Coding Style 3.1 requires, a compound type split across
  lines has one type per line, or for a DNF type, one union segment per line with its intersections kept together.
  Auto-fixable.
- **Continuation line indent (breaking).** As PER Coding Style 3.1 requires, a line starting with a wrapped operator,
  including `.` and an arrow function's `=>`, must be indented once past the line its expression starts on. That
  includes a list item, such as a call's argument, array element or `match` arm, and grouping parentheses. In a control
  structure's condition, a line must be indented at least once past the line with the `(`. Jumbo requires exactly once
  for `&&` and `||`, and once past the operand's line for any other operator (new property
  `requireExactConditionIndent`). A `case` condition isn't checked. New code
  `Jumbo.Operators.OperatorPlacement.Indent`. Auto-fixable.
- **A short ternary must be written `?:` (breaking).** A space, line break or comment between a short ternary's `?` and
  `:`, as in `$a ? : $b`, is an error (new code `Jumbo.Operators.OperatorSpacing.SplitShortTernary`), as PER Coding
  Style 3.1 treats `?:` as a binary operator, and its examples write it as one. Auto-fixable, unless there's a comment
  between them.
- **`Jumbo.Functions.ArrowFunctionSpacing` (breaking).** No line break between `fn` and its `(`, as PER Coding Style
  3.1 requires. A space after `fn` on the same line was already reported, but a line break passed. Auto-fixable,
  unless a comment follows `fn`.
- **Arrow function parameter lists (breaking).** `Jumbo.Functions.MultiLineFunctionDeclaration` now checks an arrow
  function's split parameter list, as PER Coding Style 3.1 requires: the first parameter on the next line, one parameter
  per line, each indented once, and the closing parenthesis on a line of its own. Auto-fixable.
- **Method chain layout (breaking).** As PER Coding Style 3.1 requires, in a method chain split across lines, each `->`
  or `?->` must start its line, indented once, and the first property access or method call must be on the next line,
  not the object's line. A `::` can stay with its class, and one that starts a line is indented once too. Adds
  `PEAR.WhiteSpace.ObjectOperatorIndent` and the new `Jumbo.Formatting.MethodChaining`. Auto-fixable.
- **`Jumbo.Formatting.TrailingComma` (breaking).** As PER Coding Style 3.1 requires, the last arm of a multi-line
  `match`, the last name in a multi-line compound namespace, the last item in a multi-line `list()`, and the last
  argument in multi-line arguments to an anonymous class, `clone()`, `exit()` or `die()` must have a trailing comma, and
  one on a single line is an error, including in a `match` arm's conditions. Auto-fixable.
- **`Universal.Attributes.TrailingComma` (breaking).** A trailing comma in an attribute block is an error, including
  after one attribute whose arguments span lines, as in `#[Foo(` ... `),]`. PER Coding Style 3.1 never lets an attribute
  block be split, so its list never takes one. Auto-fixable.
- **Blank lines and spacing around attributes (breaking).** As PER Coding Style 3.1 requires,
  `Jumbo.Attributes.AttributeLayout` now reports a blank line between a docblock and the attributes after it, or
  between two attribute blocks, and anything but a single space between an attribute and its parameter on the same line.
  Auto-fixable.
- **Spacing inside attribute blocks (breaking).** As PER Coding Style 3.1 requires, there's no space after `#[` or
  before `]`, and attributes in one block are separated by a comma with a space after it and none before, e.g.
  `#[Foo, Bar]`. Adds PHPCSExtra's `Universal.Attributes.BracketSpacing`, and the attribute block codes of
  `Universal.WhiteSpace.CommaSpacing`. Auto-fixable.
- **`Jumbo.Strings.HeredocLayout` (breaking).** A heredoc's or nowdoc's body and closing marker must be indented once
  past the line it starts on, as PER Coding Style 3.1 requires. Auto-fixable, keeping any extra indentation within the
  text. A heredoc or nowdoc must also begin on the line of its context, so `return` or `$x =` followed by `<<<` on the
  next line is an error, and so is `$x` followed by `= <<<`. Auto-fixable, except a comment in the way.
- **`Jumbo.Classes.PropertyHooks` (breaking).** Checks the layout of a property's hooks, as PER Coding Style 3.1
  requires: the opening brace on the property's line after a single space, the closing brace of a multi-line list on its
  own line with no comment after it, a single space either side of a short hook's `=>` with its body on the same line,
  and a single space inside the braces of an inline hook. In a list with a `{}` body, each hook starts on its own line,
  so `get { return $this->a; }` must be split over three lines. A list with no bodies, as on an interface or abstract
  property, must be on one line as `{ get; set; }`, and a bodiless hook has no space before its `;`, as section 4.10
  requires. Auto-fixable, except a comment after the closing brace, or a comment in the way. It also reports a space in
  a by-reference hook, `& get`, as for a by-reference parameter.
- **No blank line between declare statements, including a block `declare` (breaking).** As PER Coding Style 3.1
  requires, `declare(strict_types=1);` then a blank line then `declare(ticks=1) {` is now an error. Auto-fixable. Jumbo
  no longer wants a blank line after `strict_types` when another declare statement follows.
- **`<?php declare(strict_types=1) ?>` above markup is allowed.** As PER Coding Style 3.1 says, a file with markup
  outside PHP tags declares strict types on its first line, between its own tags, with or without the `;`.
  `Jumbo.Files.FileHeader` and `Jumbo.TypeHints.DeclareStrictTypes` replace `PSR12.Files.FileHeader` and
  `SlevomatCodingStandard.TypeHints.DeclareStrictTypes`, which required blank lines around it. Update any `phpcs:ignore`
  comments or `<exclude>` rules that name the old codes. In a file with markup, a `strict_types` declaration anywhere
  else is now an error, as PER requires, and Jumbo's fix for a missing one adds the first-line form. Auto-fixable. A
  file with markup before its first `<?php`, such as a template, isn't checked for a file header, as it has none.
- **`Jumbo.TypeHints.CompoundType`.** A union, intersection or DNF type can now be split across lines, with the
  `|` or `&` starting each line, as PER Coding Style 3.1 allows. It replaces
  `SlevomatCodingStandard.TypeHints.DNFTypeHintFormat.DisallowedWhitespaceAroundOperator`, which counted the line break
  as a space. Spaces around the symbol on one line, or the symbol at the end of a line, are still errors. Auto-fixable.
- **One blank line before a parameter's attributes is allowed.** As PER Coding Style 3.1 allows, a multi-line parameter
  list can have a blank line between a parameter and the attributes of the next.
  `Jumbo.Functions.MultiLineFunctionDeclaration` now reports other blank lines in the list itself, as `BlankLine`, in
  place of the parent's `EmptyLine`, which reported them all. Update any `phpcs:ignore` comments or `<exclude>` rules
  that name `EmptyLine`.
- **`Jumbo.NamingConventions.UpperCaseConstantName`.** Replaces `Generic.NamingConventions.UpperCaseConstantName`, which
  required an enum constant in UPPER_CASE. As PER Coding Style 3.1 allows, an enum constant can now be in PascalCase,
  and an UPPER_CASE one gets a warning, as PascalCase is recommended. Jumbo hides that warning, at a severity of 4, as
  it prefers UPPER_CASE. Any other class constant still must be in UPPER_CASE. A global constant, from `const` or
  `define()`, must still be in UPPER_CASE too, through the new `checkGlobalConstants` property, which Jumbo turns on,
  and so must an alias of a constant now. A global `const` is reported with the `GlobalConstantNotUpperCase` code, as a
  `define()` constant is, not as a class constant.
- **A warning for a line over 80 characters (breaking).** PER Coding Style 3.1 says lines SHOULD NOT be longer than 80.
  A line over 80 now gets a `Generic.Files.LineLength.TooLong` warning with a severity of 4. It's hidden by default; run
  `phpcs --warning-severity=4` to see it. A line over 120 characters is still a warning, but its code is now
  `Generic.Files.LineLength.MaxExceeded`, so update any `phpcs:ignore` comments or `<exclude>` rules that name
  `TooLong`. The soft limit is now the sniff's `absoluteLineLimit` property (see [Changing the Line Length](README.md#changing-the-line-length)).
- **`Jumbo.Operators.OperatorSpacing` (breaking).** Replaces `PSR12.Operators.OperatorSpacing` and
  `Squiz.WhiteSpace.OperatorSpacing`. It requires at least one space around a binary operator, and adds the pipe
  operator `|>`. The Jumbo standard requires exactly one, as before, and now also around `&&`, `||`, `and`, `or`, `xor`
  and `.`, e.g. `$a  &&  $b` is now an error. Auto-fixable. The `|` in a multi-catch is a union type, so it must have no
  spaces, e.g. `catch (A|B $e)`, as PER Coding Style 3.1 requires; PSR-12's sniff required them. That's checked by
  `PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing`. `$x=&$a`, which PSR-12's sniff skips, is also an error now.
- **A multi-line array's opening bracket (breaking).** It must not be on a line of its own, as PER Coding Style 3.1
  requires, e.g. `return [`, not `return` then `[` on the next line. An array that's an element of a multi-line array is
  allowed, and so is one that's an argument in an argument list, or a condition of a `match` arm.
  `Jumbo.Arrays.MultiLineArrayLayout` reports it, as `OwnLine`. Auto-fixable.
- **A value wrapped after its `=>` in an array (breaking).** It must be indented once past the line the `=>` is on, as
  PER Coding Style 3.1 says each subsequent line of an array is indented once. `Jumbo.Arrays.MultiLineArrayLayout`
  reports it, as `ValueIndent`. Auto-fixable.
- **The pipe operator `|>` (PHP 8.5) (breaking).** As PER Coding Style 3.1 requires, `|>` needs a space either side, and
  starts the line when a statement wraps at it. `Jumbo.Operators.OperatorSpacing` checks the spacing, and
  `Jumbo.Operators.OperatorPlacement` now covers `|>`. Only checked when PHPCS runs on PHP 8.5. Auto-fixable.
- **`Jumbo.ControlStructures.SwitchDeclaration` (breaking).** Replaces `PSR2.ControlStructures.SwitchDeclaration`,
  adding two rules from PER Coding Style 3.1: the last non-empty case must end with `break`, `return` or similar, and a
  multi-line case condition must be wrapped in parentheses, with `):` on a line of their own. Auto-fixable. A non-empty
  `default` that falls through into another case now needs a comment, as a `case` does. That part isn't auto-fixable.
- **`Jumbo.PHP.RequireCloneParentheses`.** A warning for `clone $a`, which should be `clone($a)`, as PER Coding Style
  3.1 says `clone()` SHOULD be called with parentheses. Auto-fixable.
- **`Generic.Strings.UnnecessaryHeredoc`.** A warning for a heredoc with no interpolation or escape sequences, which
  could be a nowdoc, as PER Coding Style 3.1 says a nowdoc SHOULD be used wherever possible. Auto-fixable.
- **One attribute per block in a block split over lines (breaking).** An attribute block split over several lines must
  have one attribute per block, as PER Coding Style 3.1 requires. A joined block on one line, such as
  `#[Attribute, Deprecated]`, is still allowed. `Jumbo.Attributes.AttributeLayout` reports it, as `Joined`.
  Auto-fixable.
- **`Jumbo.Classes.MemberVisibility` (breaking).** Requires a visibility on every method (`MethodMissing`), property
  or promoted constructor parameter (`PropertyMissing`) and constant (`ConstantMissing`), and adds `public`, after
  `final` or `abstract` and before any other modifier. Replaces `var` with `public` (`VarUsed`). Requires a non-public
  method or constant in an enum to be `private`, not `protected` (`EnumProtected`). It replaces
  `Squiz.Scope.MethodScope`, `PSR12.Properties.ConstantVisibility` (a warning), and
  `Jumbo.NamingConventions.ValidPropertyName`'s `ScopeMissing` and `VarUsed`, none of which had a fix, so change any
  reference to them. Auto-fixable, apart from a property with no modifier at all.
- **`Jumbo.NamingConventions.ValidEnumCaseName` (breaking).** Requires enum case names to be in PascalCase, as PER
  Coding Style 3.1 requires, e.g. `case BigJoker;`, not `case BIG_JOKER;`, `case bigJoker;` or `case A;`. An enum
  constant must be in PascalCase, by the same rule, or UPPER_CASE. Not auto-fixable.
- **`Jumbo.NamingConventions.ValidFunctionName` (breaking).** Requires a method's name to be in camelCase: a
  lower-case first letter, then only letters and digits, so no underscores anywhere. Magic methods are skipped. It
  replaces `PSR1.Methods.CamelCapsMethodName` and `PSR2.Methods.MethodDeclaration.Underscore`, which strip leading
  underscores, so `__get2()`, `___get()` and `HTTPGet()` are now reported, as `MethodNotCamelCase`. In Jumbo,
  `checkGlobalFunctions` applies the same rule to a function's name, as `FunctionNotCamelCase`. Update any reference to
  the old codes. Not auto-fixable.
- **No whitespace after a prefix unary operator (breaking).** A space or line break between a prefix operator and its
  operand is now an error for `!` (`Generic.Formatting.SpaceAfterNot`, with `spacing` set to 0), and for `+`, `~` and
  `@` (`Jumbo.Operators.UnaryOperatorSpacing`, a new sniff). `-`, `++`, `--`, `&` and `...` were already checked.
  Auto-fixable.
- **A wrapped operator must start the next line (breaking).** As PER Coding Style 3.1 requires, a statement that wraps
  at an operator has the operator at the start of the new line, not the end of the previous one, e.g. `$total = $a` then
  `+ $b` on the next line. `Jumbo.Operators.OperatorPlacement`, a new sniff, checks this for every binary operator,
  including `.`, and `&&` and `||` in a condition, as well as `??`, `instanceof`, `?:` and an arrow function's `=>`.
  Auto-fixable.
- **`Jumbo.Namespaces.UnusedUses`.** Replaces `SlevomatCodingStandard.Namespaces.UnusedUses`, which reads
  `use Function Vendor\helper;` as a class import, and deletes it as unused. This sniff skips a file while its `use`
  keyword is miscased, until `Universal.UseStatements.LowercaseFunctionConst` has fixed it.
- **PHPCSExtra as a base standard (breaking).** `phpcsstandards/phpcsextra` is now required, and six of its sniffs are
  used, each for a PER Coding Style 3.1 rule:
  - `Universal.Attributes.DisallowAttributeParentheses`: no `()` on an attribute with no arguments.
  - `Universal.Classes.DisallowAnonClassParentheses`: no `()` on an anonymous class with no arguments.
  - `Universal.Constants.LowercaseClassResolutionKeyword`: `::class` in lower case.
  - `Universal.PHP.LowercasePHPTag`: `<?php` in lower case.
  - `Universal.PHP.RequireExitDieParentheses`: a warning for `exit` or `die` without parentheses.
  - `Universal.UseStatements.LowercaseFunctionConst`: `function` and `const` in lower case in a `use` statement.
- **A ternary split at `?` or `:` takes three lines (breaking).** `Jumbo.Operators.OperatorPlacement` requires a
  ternary that spans lines to take three, with `?` and `:` each starting a line, indented once, as `TernaryLayout`, as
  PER Coding Style 3.1 requires. Replaces
  `SlevomatCodingStandard.ControlStructures.DisallowTrailingMultiLineTernaryOperator`, which only reported a trailing
  `?`. Auto-fixable.
- **`Jumbo.NamingConventions.ValidConstantName` (breaking).** Disallows a constant name that starts with an
  underscore, e.g. `public const int _LIMIT = 10;`, as PER Coding Style 3.1 requires. Not auto-fixable.
- **`SlevomatCodingStandard.Classes.ClassKeywordOrder` (breaking).** Requires `abstract` or `final` before `readonly` on
  a class, e.g. `final readonly class`, not `readonly final class`, as PER Coding Style 3.1 requires. Auto-fixable.
- **`Jumbo.WhiteSpace.BlockBody` (breaking).** Reports an empty body that isn't written as `{}` on the same line as the
  declaration, as `EmptyNotAbbreviated`, e.g. `public function reset(): void {}` or `new class {}`. A body with only
  blank lines in it gets this one report. Auto-fixable.
- **`Jumbo.Formatting.DisallowMultipleStatements`.** Replaces `Generic.Formatting.DisallowMultipleStatements`, which
  reported `{ get; set; }` on an abstract or interface property as two statements on one line. PER Coding Style 3.1
  requires them on one line. Update any `phpcs:ignore` comments or `<exclude>` rules that name the Generic code.
- **`Jumbo.Attributes.AttributeLayout` (breaking).** Requires an attribute to be on the line before its target, except
  on a parameter in a single-line parameter list, where it must be inline, as PER Coding Style 3.1 requires. It also
  reports a blank line, or a comment on a line of its own, between an attribute and its target, replacing
  `SlevomatCodingStandard.Attributes.AttributeAndTargetSpacing`, whose fix deleted such a comment. Attributes on an
  anonymous class follow PER Coding Style 3.1 instead: starting on the line after `new`, indented once, with `class` on
  the line after them. `Jumbo.WhiteSpace.ScopeIndent` indents the class body to match. Auto-fixable.
- **`Jumbo.NamingConventions.ValidVariableName` (breaking).** Requires variables and parameters, including a property
  hook's, in camelCase, and warns about a variable or parameter that starts with an underscore inside a class, enum,
  trait or interface, which Squiz allows there. A name must start with a lower-case letter, so `$HTTPCode`, which Squiz
  allows, is reported. It replaces `Squiz.NamingConventions.ValidVariableName`, which has no fix, with the codes
  `NotCamelCase` and `StringNotCamelCase`, and the message `Variable name "%s" must be in camelCase`. A property's name
  is `Jumbo.NamingConventions.ValidPropertyName`'s, with `checkCamelCase` on, reported as `NotCamelCase` with
  `Property name "%s" must be in camelCase` where it's declared, but not where it's only used. A local variable is
  renamed throughout its function where that's safe: not a parameter, global or static, no `compact()`, `extract()`,
  `eval()` or variable variable in the function, no closure or arrow function using the name, and the new name not
  taken. Superglobals such as `$_GET` are exempt.
- **`Jumbo.ControlStructures.HeaderLayout` (breaking).** Requires a control structure's header on one line if it fits,
  and split over lines if it doesn't, with its condition on its own line after the `(`, a `for` header's expressions on
  a line each, and a multi-catch's types on a line each. It covers `if`, `elseif`, `while`, `foreach`, `for`, `switch`,
  `match` and `catch`. Auto-fixable.
- **`Jumbo.WhiteSpace.ArrowSpacing` (breaking).** Requires one space before and after `=>` in a `match` arm, so arms
  aren't aligned, and at least one in an array. No stock sniff checks these. Jumbo requires exactly one in an array too,
  so array arrows are never aligned, and in a `yield`, which PER Coding Style 3.1 leaves undefined. Auto-fixable.
- **A hook on a promoted constructor parameter (breaking).** It must be a single hook with a short `=>` body, on one
  line, as PER Coding Style 3.1 requires, e.g.
  `public function __construct(public string $name { set => trim($value); })`. Otherwise, declare the property in the
  class body. `Jumbo.Classes.PropertyHooks` reports it as `TooComplex`. Not auto-fixable.
- **`Jumbo.TypeHints.ParameterTypeHint`.** Replaces the Slevomat sniff of the same name, which misread a hook on a
  promoted constructor parameter. It skips a function with one, and checks everything else as before.
- **Function signature layout (breaking).** The new `Jumbo.Functions.FunctionSignatureLayout` puts the signature of a
  function, method, closure or arrow function on one line if it fits (`ShouldBeSingleLine`), and splits one that
  doesn't, one parameter per line with a trailing comma (`ShouldBeMultiLine`). A closure with parameters and a `use`
  list splits only the wider list if every line then fits. It replaces
  `SlevomatCodingStandard.Classes.RequireSingleLineMethodSignature` and `RequireMultiLineMethodSignature`, which checked
  only methods, and broke a signature with a promoted property's hook or a comment. Change any reference to them, or to
  their codes, to the new sniff and codes. Auto-fixable, unless a comment or a hook is in the way.
- **`Universal.Constants.ModifierKeywordOrder` (breaking).** `final` must come before the visibility on a constant, as
  in `final public const A`, the order PER Coding Style 3.1, section 4.6, sets for modifier keywords. Auto-fixable.
- **`Jumbo.Formatting.ExpressionFormat` (breaking).** Lays out each expression: split only before its loosest operators,
  outside any grouping parentheses, with as many operands on each line as fit. An operand too long for a line of its own
  is split the same way. It covers every binary operator, including `.`. By default, it warns about an expression
  written on one line that's too long, as `TooLong`, and leaves any split someone wrote alone, as PER Coding Style 3.1
  allows a split before any operator. Jumbo sets `strict`, and reports as errors: a split expression that fits, as
  `ShouldBeSingleLine`, and any other wrong layout, as `IncorrectSplit`, so `($a` then `&& $b)` then `|| ($c` then `&&
  $d)` becomes `($a && $b)` then `|| ($c && $d)`. Auto-fixable.
- **Calls and arrays over the line length (breaking).** `Jumbo.Formatting.ExpressionFormat` now splits a call or an
  array written on one line that's too long, as part of the expression it's in, outermost first: the expression's
  operators, then its calls and arrays. A call is chopped down, one argument per line with a trailing comma, if that
  lets every argument fit; otherwise a call's only argument, too long even on a line of its own, is hugged, starting on
  the call's line with its new lines indented once, as in `merge([`, `foo(bar(` or `sqrt($a + $b`, when it's an array, a
  call, a `match`, an operator expression, a ternary, a chain or a string. A closure, arrow function or anonymous class
  is never hugged, and nor is an argument with others. An array's values go one per line. A last operand that's a call
  or array too long even on its own line stays after its operator. A ternary too long for its line takes three lines,
  `?` and `:` starting the second and third, or two for `?:`, and each part is then split in its own line's room. After
  a group split over lines, the next operator starts a line. A `yield $key => $value`, and an arrow function, its
  signature as the key, are laid out as pairs, with `=>` after a split signature's `)` or return type if the body fits
  there. An expression with a closure or arrow function whose one-line signature is too long is left for the signature
  to be split first. Nested arrow functions break before the fewest `=>` that let each line fit, the outer ones first.
  Empty brackets and destructuring lists split over lines are joined. An assignment, `$target = $value`, with any
  assignment operator, and a property's default or a constant's value, is laid out as a pair too: the value is split
  after the `=`, and only if that doesn't make every line fit does the `=` start a line. A chain with two or more `->`
  or `?->` that doesn't fit puts each arrow on a line of its own, property accesses included. A `::` stays with its
  class, unless a line is still too long. Then as few as it takes to fit start a line. A line break before a call's
  opening bracket, as after `new`, is joined, and an `echo` with several values is laid out like a call's arguments.
  Reported as `TooLong`. With `strict`, as in Jumbo, a call or array split over lines is checked too: joined if it fits,
  and laid out again if split any other way. Auto-fixable.
- **String expressions (breaking).** `Jumbo.Formatting.ExpressionFormat` has a new `reflowStringExpressions` property,
  on in Jumbo. It rewrites a chain of `.` operations as the fewest strings it can be, interpolating variables, property
  reads and method calls, so `'Hello, ' . $name . '!'` becomes `"Hello, {$name}!"`. It drops `(string)` and
  `->__toString()` in a concatenation, and grouping parentheses around what becomes one string. A string too long for
  its line is split after the last run of spaces, run of other characters, or variable that fits, and a piece that's
  just a variable is written without quotes. A line break is written as `\n`, so a string written over several lines
  goes on one line, unless it becomes a heredoc. Any other invisible character is left to
  `Jumbo.PHP.DisallowInvisibleCharacters`, and a string with a carriage return to `Jumbo.Files.LineEndings`. Reported as
  `IncorrectStringFormat`. Auto-fixable.
- **Variables in strings (breaking).** `Jumbo.Formatting.ExpressionFormat` checks variables interpolated in double-quoted
  strings and heredocs. Requires braces around each one, so `"Hi $name"` becomes `"Hi {$name}"`, and `"$row[id]"`
  becomes `"{$row['id']}"` (`MissingBraces`). With `requireBracesForInterpolatedVariables` off, it removes braces that
  aren't needed instead (`UnnecessaryBraces`), and with `checkInterpolatedVariablesBraces` off, it leaves the variables
  already in a string alone. Removes the quotes around a string that's just one variable where it's converted to a
  string anyway, after `.=`, or in `echo`, `print` or `<?=`, so `$a .= "{$name}"` becomes `$a .= $name`
  (`UnnecessaryQuotes`), unless `removeUnnecessaryQuotes` is off. Fixes `${name}`, which PHP 8.2 deprecated, to
  `{$name}` (`DollarBraces`), replacing `SlevomatCodingStandard.Strings.DisallowVariableParsing`, which has no fix.
  Auto-fixable.
- **More extra rules (breaking).** Jumbo now includes 12 more sniffs from PHP_CodeSniffer, Slevomat and PHPCSExtra:
  - `Generic.Metrics.NestingLevel`: blocks nested no more than 5 deep.
  - `Generic.WhiteSpace.ArbitraryParenthesesSpacing`: no space inside grouping parentheses. Auto-fixable.
  - `SlevomatCodingStandard.Classes.ClassLength`: a class of no more than 1000 lines of code.
  - `SlevomatCodingStandard.Classes.ReadonlyClass`: `readonly class` when every property is readonly. Auto-fixable.
  - `SlevomatCodingStandard.Classes.RequireConstructorPropertyPromotion`: a promoted constructor parameter where
    possible. Auto-fixable.
  - `SlevomatCodingStandard.TypeHints.DisallowArrayTypeHintSyntax`: `array<int>`, not `int[]`, in a doc comment.
    Auto-fixable.
  - `SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition`: `null` last in a doc comment's union type.
    Auto-fixable.
  - `SlevomatCodingStandard.Whitespaces.DuplicateSpaces`: no run of spaces in code. Auto-fixable.
  - `Squiz.Classes.ClassFileName`: a file named after its class.
  - `Squiz.Operators.ValidLogicalOperators`: `&&` and `||`, not `and` and `or`.
  - `Squiz.WhiteSpace.SemicolonSpacing`: no white space before a semicolon. Auto-fixable.
  - `Universal.CodeAnalysis.StaticInFinalClass`: `self`, not `static`, in a final class. Auto-fixable.
- **Docblock tag names (breaking).** The new `Jumbo.Commenting.PhpDocTags` reports a known tag name in the wrong case,
  such as `@Return` or `@inheritdoc`, as `Casing`, and an alias, such as `@returns`, `@inheritDocs`, `@type` or `@link`,
  as `Alias`. It also reports an inline tag that isn't written `{@name description}`, such as `@{see Foo}` or `{ @see
  Foo }`, as `InlineFormat`. Both block and inline tags are checked. All are auto-fixable.
- **`@param` and `@return` tags (breaking).** `Jumbo.Commenting.PhpDocTags` now also checks a function's `@param` and
  `@return` tags: a name that matches no parameter (`UnknownParam`) or repeats one (`DuplicateParam`), a type that
  doesn't match the native type, allowing PHPStan's more specific types (`ParamTypeMismatch` and `ReturnTypeMismatch`),
  and a missing type (`MissingType`), none of them fixed. Exactly one space between a tag's parts (`Spacing`), and
  `$this` or `self` in a `@return` written as `this`, `@this`, `$self` or `@self` (`SelfReference`), are fixed.
- **`@var` tags (breaking).** `Jumbo.Commenting.PhpDocTags` now also checks every `@var`: a property's or constant's
  type that doesn't match its native type (`VarTypeMismatch`, not fixed), a missing type, one space between the parts,
  and around a one-line doc comment's text (`Spacing`), a redundant variable name on a property or constant (`VarName`),
  an inline `@var` with its name first (`VarNameOrder`), and one in a `/* */` comment (`VarInBlockComment`), all but the
  type fixed. It replaces `PhpCollective.Commenting.InlineDocBlock`.
- **Four more extra rules (breaking).** Jumbo now includes:
  - `Generic.PHP.DeprecatedFunctions`: no call to a native function that PHP marks deprecated.
  - `Generic.PHP.DisallowRequestSuperglobal`: no `$_REQUEST`.
  - `Generic.PHP.DiscourageGoto`: a warning for `goto`.
  - `Generic.WhiteSpace.HereNowdocIdentifierSpacing`: no space in `<<< END`. Auto-fixable.
- **Two more Squiz rules (breaking).** Jumbo now includes:
  - `Squiz.Commenting.DocCommentAlignment`: a docblock's stars lined up, with one space after each. Auto-fixable.
  - `Squiz.PHP.Eval`: a warning for `eval()`.
- **Compound types: doc comments, sorting, and repeated and redundant types (breaking).**
  `Jumbo.TypeHints.CompoundType` now checks doc comment types too, including inside generics: no space around `|`
  and `&`, `null` last, and `?T` for a union of one type with `null`. New properties: `nullPosition` (`last` by
  default, or `first`, or empty for anywhere), `checkShortNullable` (`true` by default), `sortTypes`, which sorts the
  types in each union and intersection, as `NotSorted`, and `checkRedundantTypes`, which reports a repeated doc type,
  as `DuplicateType`, fixed by removing it, and one another member covers, such as `true` beside `bool`, as
  `RedundantType`. Jumbo turns on `sortTypes` and `checkRedundantTypes`. The `NullNotLast` code is renamed
  `NullPosition`.
- **`Jumbo.PHP.CanonicalTypes` (breaking).** A new sniff for the canonical spelling of a type, wherever it's written: a
  cast, every native type declaration, and every type in a doc comment, including inside generics. `boolean`, `integer`,
  `double` and `binary` are reported as `LongName`, and fixed to `bool`, `int`, `float` and `string`. PHP's own types in
  another case, such as `INT` or `Mixed`, are reported as `NotLowerCase`, and lowered. Both are new for doc types, and
  long names are new in declarations. There, `integer $x` names a class, so a long name is reported but not fixed, and
  one that's imported, or qualified as in `\integer`, isn't reported. It replaces `Jumbo.PHP.LowerCaseType` and
  `Jumbo.PHP.TypeCast` (see Removed).
- **Invisible characters (breaking).** The new `Jumbo.PHP.DisallowInvisibleCharacters` reports any invisible or
  non-printable character except a space, a line feed and a carriage return, which `Jumbo.Files.LineEndings` checks,
  such as a tab, a no-break or zero-width space, or a bidirectional control, as `InvisibleCharacter`. In a string's
  value it's fixed to an escape, such as `\u{00A0}`, and a single-quoted string becomes double-quoted, or a nowdoc a
  heredoc, to hold it. In code or a comment, a heredoc's indent included, it's fixed to a space, or removed if it has no
  width. In a name or inline HTML it's reported only. Set `allowTabs` to allow a tab outside a string's value.
- **Short echo tags (breaking).** `Jumbo.PHP.EmbeddedPhp` now reports a semicolon before a short echo tag's `?>`, as
  `ShortEchoSemicolon`, and a tag on one line that only echoes, as `ShortEchoTag`, so `<?php echo $x; ?>` becomes `<?=
  $x ?>`. Both are auto-fixable.
- **ASCII names (breaking).** The new `Jumbo.NamingConventions.RequireAsciiNames` reports a declared name with a
  non-ASCII character, such as a look-alike letter, as `NonAscii`, with a message naming its kind, as in `Function name
  "prixCafé" must be in ASCII`. It covers namespaces, class-likes, enum cases, functions, methods, properties,
  parameters, variables, constants, `define()` names, import and trait method aliases, and goto labels. A variable is
  reported once in its scope. Not fixable.
- **Alias case (breaking).** New settings, on in Jumbo: `ValidClassName`'s `checkImportAlias` reports an import's alias
  not in PascalCase, as `ImportAliasNotPascalCase`, and `ValidFunctionName`'s `checkFunctionAlias` and `checkTraitAlias`
  report a function import's alias or a trait method's alias not in camelCase, as `FunctionAliasNotCamelCase` and
  `TraitAliasNotCamelCase`. Not fixable.
- **`$i++`, not `++$i` or `$i += 1` (breaking).** The new `Jumbo.Operators.IncrementStyle` reports a standalone
  increment or decrement written before its variable, as `PreIncrement`, as a statement or a `for` loop's step.
  Auto-fixable. It also reports adding or subtracting 1, as in `$i += 1` or `$i -= 1`, as `IncrementAssignment`, fixed
  when standalone and `$i` is certainly a number, and an increment used for its value, as in `$items[$i++] = $value;`,
  as `NotStandalone`, moved to a statement of its own where that's safe. `$i = $i + 1` is left to the combined
  assignment rule, whose fix makes it `$i += 1`. They replace `Squiz.Operators.IncrementDecrementUsage` and
  `SlevomatCodingStandard.Operators.RequireOnlyStandaloneIncrementAndDecrementOperators`, which have no fix.
- **Integer literals (breaking).** The new `Jumbo.PHP.IntegerLiteral` reports a prefix not in lower case, or hex digits
  not in upper case, as `LiteralCase`, so `0xff` becomes `0xFF`, and, when `php_version` is 8.1 or later, a legacy octal
  literal, as `OctalPrefix`, so `0755` becomes `0o755`. Both are auto-fixable.
- **Tag order.** `Jumbo.Commenting.PhpDocTags` now checks where a doc comment's tags are, in place of
  `Generic.Commenting.DocComment`'s `ParamNotFirst`, `ParamGroup` and `TagsNotGrouped`. No tag has to be in any place,
  so `@see`, `@todo` and the rest can go anywhere, except that the `@param` tags must be together (`ParamsNotTogether`)
  and in the order of the parameters (`ParamOrder`), then `@return` (`ReturnNotAfterParams`), then `@throws`
  (`ThrowsNotAfterReturn`). None is fixed.
- **Member modifiers (breaking).** The new `Jumbo.Classes.MemberModifiers` reports `protected` where nothing else can
  see the member, in a final class that extends no class and uses no trait (`ProtectedToPrivate`), and a private method
  that doesn't use `$this` (`StaticPrivateMethod`), and fixes them to `private`, and to `static` with its calls changed
  to `self::`. It warns about `final` in a final class (`UnnecessaryFinal`), and removes it, replacing
  `Generic.CodeAnalysis.UnnecessaryFinalModifier`, which has no fix.
- **Magic methods (breaking).** The new `Jumbo.Classes.MagicMethods` reports a class with `__toString()` and no other
  parent or interface that doesn't say `implements \Stringable` (`MissingStringable`), and fixes it, and warns about
  `__sleep()` and `__wakeup()` (`SleepWakeup`).
- **Built-in names in their own case (breaking).** The new `Jumbo.PHP.BuiltInNameCase` reports a built-in class,
  interface or enum not in its own case, as in `new \datetime()`, as `ClassNameCase`, and a magic method, as in
  `__tostring()`, as `MagicMethodCase`, where it's declared or called. Both are auto-fixable.
- **`while`, not `for` with only a condition (breaking).** The new `Jumbo.ControlStructures.SimplifyForLoop` reports a
  `for` loop with only a condition, as `CanSimplify`, and `for (;;)`, as `Infinite`, and fixes them to `while ($a)` and
  `while (true)`. It replaces `Generic.CodeAnalysis.ForLoopShouldBeWhileLoop`, which only warned.
- **Code that does nothing (breaking).** The new `Jumbo.PHP.RemoveUnnecessaryCode` reports `$this?->` (`NullsafeThis`),
  the `b` prefix on a string (`BinaryString`), braces around a block on its own (`UnnecessaryBraces`), `return;` at the
  end of a function (`UnnecessaryReturn`), and a `(string)` or `->__toString()` around an argument of `echo`, `print` or
  `<?=` (`UnnecessaryStringConversion`), all auto-fixable, unless a comment is in the way.
- **No masked catch (breaking).** The new `Jumbo.ControlStructures.MaskedCatch` reports a type in a `catch` that an
  earlier `catch` already catches, as `MaskedType`, not fixed: after `Throwable`, the same class twice, or a subclass
  after one of PHP's own parent classes, alone or in a union. It replaces `SlevomatCodingStandard.Exceptions.DeadCatch`,
  which only finds a `catch` after one for `Throwable`.
- **No parentheses around a whole value (breaking).** `Jumbo.PHP.RemoveUnnecessaryCode` also reports grouping
  parentheses that hold a whole value, as `UnnecessaryParentheses`, and removes them: `$x = ($a + $b);`, `return ($a);`,
  `foo(($a + 1))`, `$list[($i + 1)]`, `if (($a > $b))`, and `echo('x')`, and those around an array key, a `match` arm's
  condition, or a `foreach` subject. It goes by where the parentheses are, never by precedence, so those beside an
  operator, as in `($a + $b) * $c`, are left alone. So are those around a closure with attributes, those with `and`,
  `or`, or `xor` straight inside, a split `case` condition's, and those of `exit()` and `die()`. It replaces
  `SlevomatCodingStandard.ControlStructures.LanguageConstructWithParentheses`, which only checked the parentheses after
  a keyword, and removed them from `die()`, against PER Coding Style 3.1.
- **Language constructs with a better form (breaking).** The new `Jumbo.PHP.LanguageConstructs` reports `die`
  (`DieAlias`), `print` as a statement (`PrintStatement`), `isset()` calls joined by `&&` (`ConsecutiveIssets`) and
  `unset()` statements in a row (`ConsecutiveUnsets`), and fixes them to `exit`, `echo`, one `isset()` and one
  `unset()`.
- **PHPUnit's dedicated assertions (breaking).** The new `Jumbo.PhpUnit.RequireDedicatedAssertions` reports
  `assertSame()` with `null`, `true` or `false`, as `InvalidAssert`, and `assertTrue()` or `assertFalse()` of a check
  with its own assertion, such as `is_int()` for `assertIsInt()` or `array_key_exists()` for `assertArrayHasKey()`, as
  `DedicatedAssertion`. Both are fixed. It checks any class that extends `PHPUnit\Framework\TestCase`.
- **Function calls with a better form (breaking).** The new `Jumbo.PHP.FunctionCalls` reports, each with its own code,
  and fixes where the fix keeps what the code does: `intval()` and the like, for a cast (`CastFunction`), `settype()` as
  a statement (`SetType`), a function's alias, such as `sizeof()` (`FunctionAlias`), `ini_set()` for a setting with its
  own function, such as `set_time_limit()` (`DedicatedIniFunction`), `strpos()` and similar comparisons for
  `str_contains()`, `str_starts_with()` and `str_ends_with()` (`ModernStringFunction`), `$a[array_key_first($a)]` for
  `array_first($a)`, when `php_version` is 8.5 or later (`ArrayFirstLast`), `strlen($a) === 0` for `$a === ''`
  (`StringLength`), and simpler calls: `array_push()` with one value (`ArrayPush`), `implode()` without a separator
  (`ImplodeSeparator`), `sprintf()` and `printf()` of a plain string (`UnnecessarySprintf` and `UnnecessaryPrintf`),
  `pow()` (`Pow`), and `call_user_func()` (`CallUserFunc`). It warns about `t` in an `fopen()` mode (`FopenTextMode`).
- **No blank line after any doc comment (breaking).** The new `Jumbo.WhiteSpace.DocBlockSpacing` replaces
  `PhpCollective.WhiteSpace.DocBlockSpacing`, and also reports a blank line between a doc comment and a property, a
  constant, an enum or an enum case, as `InvalidSpacing`. Auto-fixable.
- **PHPUnit test classes (breaking).** The new `Jumbo.PhpUnit.TestClass` reports a PHPUnit annotation, which PHPUnit 12
  ignores, and fixes it to its attribute, or `@test` to a `test` prefix on the method's name, as `Annotation` and
  `TestAnnotation`. It also reports `setUp()`, `tearDown()`, `setUpBeforeClass()` and `tearDownAfterClass()` declared
  `public`, as `HookVisibility`, and fixes them to `protected`. Only a class that extends `PHPUnit\Framework\TestCase`
  is checked.
- **`#` comments (breaking).** The new `Jumbo.Commenting.DisallowHashComments` reports a `#` comment as `HashComment`,
  and fixes it to `//`. `#region` and `#endregion` are allowed; set its `exceptions` property to change the list.
- **37 more extra rules (breaking).** Jumbo now includes:
  - Bugs and dead code: `Generic.Classes.DuplicateClassName` (a warning),
    `Generic.CodeAnalysis.UnconditionalIfStatement` (a warning), `Generic.CodeAnalysis.UselessOverridingMethod` (a
    warning), `Generic.VersionControl.GitMergeConflict`,
    `Squiz.PHP.InnerFunctions`, `Squiz.Scope.StaticThisUsage`, `Universal.Arrays.DuplicateArrayKey`,
    `Universal.CodeAnalysis.ConstructorDestructorReturn` (`ReturnValueFound` only, a warning) and
    `Universal.CodeAnalysis.ForeachUniqueAssignment`.
  - Code: `Jumbo.Operators.BooleanOperatorPrecedence` (parentheses where `&&` and `||` are mixed, partly fixed),
    `Generic.Files.ExecutableFile`, `Generic.PHP.ForbiddenFunctions` (`extract()` only), `Squiz.PHP.GlobalKeyword`,
    `Squiz.PHP.LowercasePHPFunctions`, `Universal.Files.SeparateFunctionsFromOO`,
    `Universal.FunctionDeclarations.NoLongClosures` (a warning over 10 lines of code, an error over 20) and
    `Universal.PHP.OneStatementInShortEchoTag`.
  - Simpler forms, all auto-fixable: `Modernize.FunctionCalls.Dirname`, `PhpCollective.ControlStructures.UnneededElse`,
    `PhpCollective.PHP.NoIsNull`, `PhpCollective.PHP.NotEqual`,
    `SlevomatCodingStandard.ControlStructures.UselessTernaryOperator` (partly),
    `SlevomatCodingStandard.Functions.RequireArrowFunction`, `Universal.CodeAnalysis.NoDoubleNegative`,
    `Universal.CodeAnalysis.NoEchoSprintf` and `Universal.PHP.NoFQNTrueFalseNull`.
  - Order: `SlevomatCodingStandard.Classes.TraitUseOrder` and `Universal.OOStructures.AlphabeticExtendsImplements`, both
    auto-fixable.
  - Empty bodies: `Generic.CodeAnalysis.EmptyStatement`, except a `catch`, where `Squiz.Commenting.EmptyCatchComment`
    requires a comment saying why.
  - Doc comments: nine `Generic.Commenting.DocComment` codes (capitals, blank lines, and `@param` tags first and
    together), `PhpCollective.Commenting.DocBlockReturnSelf` (`@return $this`, as `SelfVsThis` and `ClassVsThis`),
    `PhpCollective.Commenting.DocBlockStructure`, `PhpCollective.Commenting.DocBlockTagIterable`,
    `SlevomatCodingStandard.Commenting.RequireOneDocComment` and `SlevomatCodingStandard.PHP.RequireExplicitAssertion`
    (an `assert()`, not an inline `@var`). Most are auto-fixable.

### Changed

- **Requires PHP_CodeSniffer 4.0.5 and Slevomat 8.32.1 (breaking).** PHP_CodeSniffer 4.0.5 reads the `b` prefix on every
  kind of string correctly, which `Jumbo.PHP.RemoveUnnecessaryCode.BinaryString` now relies on. Run `composer update`.
- **An arrow function that's too long breaks before its `=>` first (breaking).** `Jumbo.Formatting.ExpressionFormat`
  used to split a body too long for a line of its own after the `=>`, as in `fn($value) => $value` then `* $rate + $fee`.
  Now the `=>` starts a line, and the body is split there. A call, an array, or a `match` still stays after the `=>`.
  An arrow function that's a named argument is laid out the same way.
- **`Jumbo.PHP.DisallowInvisibleCharacters`** has an `indent` setting, so the one set on the whole standard reaches it.
  Its fix turns a tab into spaces up to the next tab stop, every `indent` columns, or every `tab-width` columns if
  PHP_CodeSniffer's tab width is set. `Jumbo.WhiteSpace.ScopeIndent` measures a tab the same way.

- `Jumbo.Files.DeclareStatement`'s `requireStrictTypes` defaults to `false`, as strict types can make working code
  throw a `TypeError`. With it on, phpcbf adds a missing `declare(strict_types=1)` and sets `strict_types=0` to 1,
  apart from in a file that starts with a byte order mark.
- `Jumbo.Classes.MemberModifiers`' `MethodMissing`, `PropertyMissing`, and `ConstantMissing` are now
  `MissingMethodVisibility`, `MissingPropertyVisibility`, and `MissingConstantVisibility`, which say what's missing.
- `Jumbo.Classes.RequireSingleLineClassHeader` is merged into `Jumbo.Classes.ClassDeclaration`, which now owns a
  class header's whole layout. `ShouldBeSingleLine` and the `maxLineLength` setting keep their names. A split header
  that fits on one line gets only that report until it's joined. A header on one line that's too long now has its list
  of interfaces split, one per line (`ShouldBeMultiLine`, a warning).
- `Jumbo.Operators.OperatorPlacement`'s `requireExactConditionIndent` now wants every line in a control structure's
  parentheses indented once past the line with the `(`, whatever operator starts it, as in grouping parentheses. A line
  starting with an operator other than `&&` or `||` was indented once past the line its operand started on.
  `Jumbo.Formatting.ExpressionFormat` splits a condition the same way.
- `Jumbo.Operators.OperatorPlacement` now wants a line wrapped in the value of an `=` or `=>` that starts a line
  indented once past that line, so once more than the `=` or `=>`. It was level with it, which
  `Jumbo.Formatting.ExpressionFormat` disagreed with, so `phpcbf` could fail to fix a file with a long string there.
- `Jumbo.Files.EndFileNewline` now fixes the end of a file that ends in markup: blank lines after the last `?>` or the
  last line of markup are removed, and a missing line break is added, though PHP outputs them. Output that needs
  either is an edge case. A last `?>` with blank lines after it is then removed by `Jumbo.Files.ClosingTag`.
- `Jumbo.ControlStructures.ControlStructureSpacing` is merged into `Jumbo.ControlStructures.HeaderLayout`, which now
  owns a control structure header's whole layout, and is a subclass of `PSR12.ControlStructures.ControlStructureSpacing`.
  The codes keep their names under `HeaderLayout`. A split header that fits on one line gets only `ShouldBeSingleLine`
  until it's joined, and a split `foreach` gets its `as` on its own line in the same run.
- `Jumbo.Functions.FunctionSignatureLayout` is merged into `Jumbo.Functions.FunctionDeclaration`, which now owns a
  signature's whole layout. `ShouldBeSingleLine`, `ShouldBeMultiLine`, and the `maxLineLength` setting keep their
  names. A split signature that fits on one line gets only that report until it's joined, and its `{` then goes on the
  next line.
- `Jumbo.Classes.AnonClassLayout` is now `Jumbo.Classes.AnonClassDeclaration`, a subclass of
  `PSR12.Classes.AnonClassDeclaration`, which it replaces, so an anonymous class's header has one sniff. The PSR-12
  sniff's codes keep their names under the new one. It joins a split header that fits (`ShouldBeSingleLine`), and
  splits a header on one line that's too long (`ShouldBeMultiLine`, a warning), with its `{` on its own line.
- `Jumbo.Classes.MemberVisibility` is merged into `Jumbo.Classes.MemberModifiers`, which now checks a member's
  visibility as well as its other modifiers. The codes keep their names.
- `Jumbo.Commenting.DisallowHashComments` and `Jumbo.Commenting.LineComment` are merged as
  `Jumbo.Commenting.SingleLineComment`, as both check a one-line comment's marker. The codes and the `exceptions`
  setting keep their names.
- `Jumbo.ControlStructures.MatchArmPlacement` and `Jumbo.ControlStructures.MatchArmWrapIndent` are merged as
  `Jumbo.ControlStructures.MatchArmLayout`, as both lay out the lines of one `match` arm. Their codes keep their names,
  apart from `Indent`, which is now `WrapIndent`.
- `Jumbo.Attributes.AttributeLayout`'s `NotOnOwnLine` message says when a closure and its attributes must go in
  parentheses.
- `Jumbo.WhiteSpace.ScopeIndent` reports a comment between a multi-line array's elements that isn't indented once past
  the line the array opens on, as the elements are.
- `Jumbo.WhiteSpace.ScopeIndent`'s `ignoreIndentationTokens` is empty by default, as in the original and in Jumbo, so a
  comment's and a docblock's indent are checked.
- `Jumbo.WhiteSpace.ArrowSpacing`'s `allowSeveralSpaces` defaults to `false`, as Jumbo sets it.
- `Jumbo.Operators.OperatorPlacement`'s `requireExactConditionIndent` defaults to `true`, as Jumbo sets it.
- `Jumbo.Operators.UnaryOperatorSpacing` checks the space after `+`, `-`, `!`, `~`, and `@` by default, as Jumbo sets
  it.
- `Jumbo.Operators.OperatorSpacing`'s `ignoreNewlines` defaults to `true`, and `ignoreSpacingBeforeAssignments` and
  `checkDefaultValues` to `false`, as Jumbo sets them.
- `Jumbo.Functions.MultiLineFunctionDeclaration` is now `Jumbo.Functions.FunctionDeclaration`, as it checks every
  declaration, not only a split one.
- `Jumbo.Files.ClosingTag`'s `checkFilesWithMarkup` and `Jumbo.Files.DeclareStatement`'s `requireStrictTypes` default to
  `true`, and `minLinesCountBeforeWithoutComment` to `1` in `Jumbo.Classes.EnumCaseSpacing` and
  `Jumbo.Classes.PropertySpacing`, as Jumbo sets them.
- **`Jumbo.WhiteSpace.DuplicateSpaces` allows lined-up comments by default.** `ignoreSpacesBeforeComment` and
  `ignoreSpacesInComment` are now `true` without the ruleset setting them, so Jumbo reports the same as before.
- **The message for a class or enum case name such as `A` or `HTTP` says what's wrong.** It now ends "which needs a
  lower-case letter".
- **`Jumbo.NamingConventions.ValidClassName` allows an import's alias in all capitals,** as in Doctrine's `use
  Doctrine\ORM\Mapping as ORM;`, which was an `ImportAliasNotPascalCase` error. `Jumbo.NamingConventions.AcronymCasing`
  still warns about it.
- **`Jumbo.Formatting.ExpressionFormat`**: the `=` after a destructuring list split over lines goes on the line of its
  `]`, as in `] = $value;`, not on the next line.
- **`php_version` is set to 8.4 (breaking).** A legacy octal literal, such as `0755`, is now reported without a project
  setting it. An array key that's only repeated before PHP 8.0, and a method with its class's name that returns a value,
  no longer are. A project's own `php_version` overrides it, as the README's new "Setting the PHP Version" section
  shows.
- **The judgement call "A `match`'s Subject Split Over Lines"** now says that Jumbo gives a `match` the layout of every
  other split header, as an extra rule, which is what it already did.
- **`Jumbo.Classes.PropertyDeclaration` replaces `SlevomatCodingStandard.Classes.PropertyDeclaration` (breaking):** it
  no longer deletes a comment between modifiers out of order, which are reported without a fix.
- **`Jumbo.WhiteSpace.ScopeKeywordSpacing` replaces `Squiz.WhiteSpace.ScopeKeywordSpacing` (breaking):** it also reports
  modifiers on different lines with a comment between them, without a fix.
- **Every comma in a parameter list or a closure's `use` list is checked by `Universal.WhiteSpace.CommaSpacing`
  (breaking),** including one in a default array or an attribute block, which wasn't checked. Its codes ending in
  `InFunctionDeclaration` and `InClosureUse` replace `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s codes for a
  comma.
- **The checks of a class's header and opening brace never delete or move a comment (breaking):**
  `Jumbo.Classes.ClassDeclaration` reports `HeaderKeywordSpacing`, `ContentAfterOpenBrace`, and `SpaceBeforeEnumColon`,
  and `Jumbo.Classes.AnonClassLayout` reports `HeaderKeywordSpacing`, in place of the codes they inherited.
  `SlevomatCodingStandard.Classes.BackedEnumTypeSpacing` is no longer used. `phpcbf` no longer crashes on a comment
  before `extends` on a file's last line, and an interface with a comment before it on its line is no longer reported. -
  **`Jumbo.Classes.AnonClassLayout` checks an opening brace on its own line:** it must line up with the declaration
  (`BraceIndent`), and can't go on the line after split arguments (`BraceAfterSplitArguments`). Auto-fixable.
- **`Jumbo.Classes.InterfaceOrder` replaces `Universal.OOStructures.AlphabeticExtendsImplements` (breaking):** its fix
  keeps a split `implements` or `extends` list split, where the other joined it into one line, however long. The code is
  `WrongOrder`.
- **`Jumbo.Classes.TraitUseLayout` replaces `PSR12.Traits.UseDeclaration` and
  `SlevomatCodingStandard.Classes.TraitUseDeclaration` (breaking):** the codes are `UseAfterBrace`, `NotGrouped`,
  `MultipleTraits`, `SpaceBeforeOpenBrace`, and `SpaceBefore` and `SpaceAfter` for `as` and `insteadof`. It no longer
  reports a closure's `use` in a property hook, or several traits after `insteadof`. Splitting `use A, B;` keeps its
  comments, and a comment before a conflict block's `{` doesn't stop `phpcbf`.
- **A string whose only problem is its length is now a warning,** as `Jumbo.Formatting.ExpressionFormat.TooLong`, not an
  error. PER Coding Style 3.1 says "There MUST NOT be a hard limit on line length". Still auto-fixable.
- **`Jumbo.PHP.LowerCaseKeyword` checks two more keywords (breaking):** `__HALT_COMPILER()`, and the `namespace` that
  starts a name, as in `NAMESPACE\helper()`. Auto-fixable.
- **An empty loop passes.** Jumbo excludes `Generic.CodeAnalysis.EmptyStatement`'s `DetectedWhile`, `DetectedDo`,
  `DetectedFor`, and `DetectedForeach`, as a loop's header can do the work, as in `while (next($items)) {}`. That's the
  form `Jumbo.ControlStructures.ControlStructureEmptyStatement` fixes `while (next($items));` to, which was then
  reported. An empty `if`, `else`, `try`, or `switch` is still reported.
- **`Jumbo.Functions.RequireArrowFunction` checks an empty closure (breaking).** The warning for an empty closure that
  could be an arrow function moves there from `Jumbo.WhiteSpace.BlockBody`, so its code is now
  `Jumbo.Functions.RequireArrowFunction.EmptyClosure`. Its check of a closure that only returns is behind a new setting,
  `checkEmptyOnly`, which is on by default and off in Jumbo.
- **A converted closure beside an operator goes in parentheses.** `$a ?? function () {}` becomes
  `$a ?? (fn() => null)`, and a ternary's branches become `$c ? (fn() => 1) : (fn() => 2)`. A closure that only returns
  wasn't reported before an operator, and now is.
- **A line that can be split is a warning, not an error (breaking).** `Jumbo.Formatting.ExpressionFormat.TooLong`,
  `Jumbo.ControlStructures.HeaderLayout.ShouldBeMultiLine`, and
  `Jumbo.Functions.FunctionSignatureLayout.ShouldBeMultiLine` reported an expression, a header, or a signature over 120
  characters as an error, though PER says "There MUST NOT be a hard limit on line length". Each is now a warning, and
  `phpcbf` still splits the line.
- **Four `SwitchDeclaration` codes are in PascalCase (breaking).** `SpaceBeforeColonCASE`, `SpaceBeforeColonDEFAULT`,
  `BodyOnNextLineCASE`, and `BodyOnNextLineDEFAULT` are now `SpaceBeforeColonCase`, `SpaceBeforeColonDefault`,
  `BodyOnNextLineCase`, and `BodyOnNextLineDefault`, and their messages name the keyword in lower case. Change any
  `phpcs:ignore` comments or `<exclude>` rules that name the old codes.
- **`strict_types` is checked by `Jumbo.Files.DeclareStatement` (breaking).** `Jumbo.TypeHints.DeclareStrictTypes` is
  removed. `Jumbo.Files.DeclareStatement` has a new `requireStrictTypes` setting, off by default and on in Jumbo, which
  requires `declare(strict_types=1)` in every file. Its codes are `MissingStrictTypes` and `DisabledStrictTypes`, in
  place of `DeclareStrictTypesMissing` and `DeclareStrictTypesDisabled`. Change any `phpcs:ignore` comments or
  `<exclude>` rules that name the old sniff.
- **A missing or disabled `strict_types=1` isn't fixed.** `phpcbf` no longer adds `declare(strict_types=1)`, or sets
  `strict_types=0` to 1, as strict types stop PHP coercing scalars in calls and returns, so code that worked could
  throw a `TypeError`. Both are still reported.
- **One `strict_types` declaration in a file (breaking).** PHP accepts several in the declare statements that start a
  file, and turns strict types on if any sets 1. `Jumbo.Files.DeclareStatement` now reports any after the first: as
  `DuplicateStrictTypes`, with the first's value, or as `ConflictingStrictTypes`, with a different one. The fix removes
  it, and for a conflict, sets the first to 1. From a statement with other directives, only the directive is removed.
  Auto-fixable, unless a comment is inside its parentheses.
- **Moving `strict_types` to the first line keeps the rest of its statement.** In a file with markup,
  `Jumbo.Files.FileHeader`'s fix for `StrictTypesNotOnFirstLine` moved the whole statement, so
  `declare(ticks=1,strict_types=1);` took its `ticks` directive above any other. Only `strict_types` moves now, and
  `declare(ticks=1);` stays where it was.
- **`Generic.Files.LineLength` is replaced by a subclass (breaking).** `Jumbo.Files.LineLength` takes the line length
  as `maxLineLength`, in place of `absoluteLineLimit`, which is now set from it. Change any reference to the old sniff
  or its codes, as in `phpcs:ignore` comments or `<exclude>` rules, to the new one.
- **`DocBlock`'s `lineLength` is renamed `maxLineLength` (breaking).** Change any ruleset that sets it.
- **Jumbo's ruleset no longer has the `lineLength` and `lineLengthPlusOne` XML entities**, or sets a line length on each
  sniff, as every default is 120.

- **The space after `global` is checked.** `Jumbo.WhiteSpace.LanguageConstructSpacing` requires a single space after
  it, with no line break, as after `return` or `echo`.

- **`DisallowMultipleAttributesPerLine` is folded into `AttributeLayout` (breaking).** Two attribute blocks on one line
  are reported as `Jumbo.Attributes.AttributeLayout.BlocksOnOneLine`, and no longer where the blocks and their target
  are all on one line, in a single-line parameter list or before a short property hook. Change any reference to
  `Jumbo.Attributes.DisallowMultipleAttributesPerLine` to the new code.
- **`ExpressionFormat` leaves an expression alone while a closure's attributes aren't on lines of their own**, where it
  split before `=`, leaving a layout `AttributeLayout` then rejected.

- **The sniff docs are reorganised.** Each group of sniffs, such as Arrays or Classes, now has a page in `docs/`,
  linked from `docs/Index.md`. Each sniff's entry gives the PER Coding Style section it applies, or says why it's an
  extra rule, whether it's fixable, good and bad examples checked with `phpcs`, its codes, and its settings. A custom
  sniff's entry says whether it's new, a subclass, or a fork. `docs/CustomSniffs.md` and `docs/InheritedSniffs.md` are
  gone. Their content is on the new pages, and in the README's
  [Changing the Line Length](README.md#changing-the-line-length).

- **`Jumbo.NamingConventions.ValidPropertyName` checks less (breaking).** A property's visibility and `var` moved to
  `Jumbo.Classes.MemberVisibility`, so its `ScopeMissing` and `VarUsed` codes are gone. The sniff no longer extends
  `PSR2.Classes.PropertyDeclaration`, so the codes the ruleset excluded from it are gone too: `Multiple`, `Underscore`,
  `StaticBeforeVisibility`, `ReadonlyBeforeVisibility`, `FinalAfterVisibility`, `AbstractAfterVisibility` and
  `AvizKeywordOrder`. Remove any `<exclude>` or `phpcs:ignore` that names them.
- **`Jumbo.Commenting.PhpDocTags` fixes more (breaking).** A `@param` or `@return` with no type gets the native type,
  or `mixed` (`MissingType`), including a `@return` whose first word starts its description, as in
  `@return The total.` A `@param` identical to one before it is removed (`DuplicateParam`). A `@return` description
  that starts with a variable, as in `@return int $count The count.`, loses the variable when the rest reads as a
  sentence (`ReturnVariable`), replacing `PhpCollective.Commenting.DocBlockReturnTag`, which has no fix. `Spacing` now
  covers every tag. `@deprec`, `@exception`, `@throw`, `@licence` and `@examples` are new aliases, and `@link` is no
  longer one, as it's for a URL. The lines of a `{ ... }` block, such as WordPress's hash notation, are left alone.
- **`Jumbo.Commenting.TrailingComment` only requires a space (breaking).** More than one space before a comment after
  code is now allowed, so comments can be lined up in a column. The code is renamed from `SpacingBefore` to
  `NoSpaceBefore`.
- **`Jumbo.Commenting.DisallowHashComments` matches region markers in any case.** `#Region` and `# region` are no
  longer turned into `//` comments, as `Jumbo.Commenting.Region` fixes them to `#region`.
- **Class names in docblocks are imported (breaking).** `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` now
  has `searchAnnotations` on, so a fully qualified name in a docblock, as in `@throws \App\Errors\NotFound`, is
  reported, and fixed to the short name with a `use` import.
- **More than one space after `//`.** `Squiz.Commenting.InlineComment.SpacingBefore` is no longer included, so `//   -
  recount the items.`, for an indented list, passes.
- **`Jumbo.NamingConventions.UpperCaseConstantName` merged into `ValidConstantName` (breaking).**
  `Jumbo.NamingConventions.ValidConstantName` now makes both checks: the case, with the old sniff's codes
  (`EnumConstantNotPascalCase` and `EnumConstantInvalidCase`, and `GlobalConstantNotUpperCase`) and its
  `checkGlobalConstants` property, and the underscores.
  Change any reference to `Jumbo.NamingConventions.UpperCaseConstantName`, in a ruleset or a `phpcs:ignore`, to
  `Jumbo.NamingConventions.ValidConstantName`.
- **`key => value` pairs (breaking).** `Jumbo.Formatting.ExpressionFormat` now lays out an array element or a `match`
  arm with one condition as one expression. The value is split after `key =>`, at its operators, as a call or array, or
  as a string, and only if that doesn't make every line fit does the `=>` start a line. A key too long for a line of its
  own is split, and the `=>` follows its last line. A pair that fits on one line is joined, and a line break after `=>`
  is moved before it. A `match` arm with several conditions is laid out the same way, its conditions one per line with a
  trailing comma when too long for their line, so Jumbo excludes `Jumbo.ControlStructures.MatchArmWrapIndent`'s
  `ShouldBeSingleLine` and `ArrowNotOnOwnLine`.
- **Redundant doc tags (breaking).** Jumbo now reports a `@param`, `@return` or `@var` that only repeats the native
  type, with no description, and removes it: the `UselessAnnotation` codes of `Jumbo.TypeHints.ParameterTypeHint`,
  `SlevomatCodingStandard.TypeHints.PropertyTypeHint` and `SlevomatCodingStandard.TypeHints.ReturnTypeHint`, and the
  `UselessVarAnnotation` code of `SlevomatCodingStandard.TypeHints.ClassConstantTypeHint`. A tag with a description, or
  a more specific type such as `list<int>`, is kept.
- **One-line doc comments (breaking).** `SlevomatCodingStandard.Commenting.RequireOneLineDocComment` replaces
  `SlevomatCodingStandard.Commenting.RequireOneLinePropertyDocComment`, so a doc comment with one tag and no description
  goes on one line for every declaration and inline `@var`, not only for a property. Auto-fixable. A `phpcs:ignore` for
  the old sniff's code needs the new one.
- **`Jumbo.TypeHints.DeclareStrictTypes` no longer extends Slevomat's sniff (breaking).** It accepts `strict_types=1` in
  any declare statement at the top of the file, in any case, as in `declare(ticks=1);` then `declare(strict_types=1);`,
  and checks a template with only `<?=` tags. Its fix adds `declare(strict_types=1);` as a statement of its own, before
  any other declare statements or after the file docblock, never as a directive in another statement. The
  `IncorrectWhitespaceBeforeDeclare`, `IncorrectWhitespaceAfterDeclare` and `IncorrectStrictTypesFormat` codes are gone,
  as `Jumbo.Files.FileHeader` and `Jumbo.Files.DeclareStatement` report the same problems. `strict_types=0` is now
  reported as `DeclareStrictTypesDisabled`.

- **One constant per statement, checked by `Jumbo.Classes.ConstantDeclaration` (breaking).** The check moves from
  `SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition` in the ruleset into
  `Jumbo.Classes.ConstantDeclaration`, which calls it, so its code is now
  `Jumbo.Classes.ConstantDeclaration.DisallowedMultiConstantDefinition`. Its new property `checkGlobalConstants`, which
  Jumbo turns on, checks a global `const` too, for one constant per statement and one space after `const`, so `const  A
  = 1;` at file scope is now reported. Auto-fixable, as before.
- **One space after an enum case's `case` keyword (breaking).** `case  Hearts`, and `case` then a line break, are now
  reported by `Jumbo.Classes.ConstantDeclaration`, as `SpaceAfterCase`. Auto-fixable.
- **New codes for some blank lines.** Each of these is still reported, now as follows.
  - A blank line before the closing parenthesis of a parameter list, a closure's `use` list or an argument list. It has
    a new code, `BlankLineBeforeCloseBracket`, in `Jumbo.Functions.MultiLineFunctionDeclaration` and
    `Jumbo.Functions.FunctionCallLayout`. One after the opening parenthesis is still `BlankLine`, in both.
  - A blank line in a trait's conflict block, the `{ ... }` after `use A, B`. `Jumbo.Classes.TraitUseLayout` now reports
    a statement on the opening brace's line, as `StatementOnOpenBraceLine`, and a closing brace on a statement's line,
    as `CloseBraceNotOnOwnLine`, and a blank line as `BlankLine`. They replace `PSR12.Traits.UseDeclaration`'s
    `SpaceAfterOpeningBrace` and `SpaceBeforeClosingBrace`, so a `phpcs:ignore` for those codes needs updating.
  - A blank line after an anonymous class's opening brace, as section 8 gives it the closure rules.
    `Jumbo.WhiteSpace.BlockBody` now reports a blank line just inside any class's braces, and replaces
    `PSR12.Classes.OpeningBraceSpace`, so a `phpcs:ignore` for that code needs updating.
  - A blank line before the closing parenthesis of a split control structure header, as in `if (`, a condition, a blank
    line and `) {`. `Jumbo.ControlStructures.ControlStructureSpacing` reports it as `BlankLineBeforeCloseParenthesis`,
    and a `)` on the last condition's line as `CloseParenthesisNotOnOwnLine`. They replace the parent's
    `CloseParenthesisLine`, so a `phpcs:ignore` for that code needs updating.
  - A blank line between two trait `use` statements, and more than one after the last. The first is reported as
    `Jumbo.Classes.TraitUseLayout.BlankLineBetweenUses`, and the second by `PhpCollective.WhiteSpace.EmptyLines`. They
    replace `SlevomatCodingStandard.Classes.TraitUseSpacing`, whose fix deleted a comment at the end of the last `use`
    statement's line, so a `phpcs:ignore` that names it needs updating.
- **A blank line between two items of a list (breaking).** PER Coding Style 3.1 allows blank lines "except where
  explicitly forbidden", so one between two items is now allowed in every list. These passed already in parameters,
  arrays and `match` arms. They now pass in a call's or an attribute's arguments, a closure's `use`
  list and a list of interfaces, and more than one in a row passes between parameters. A blank line straight after a
  list's opening bracket, straight before its closing one, or after a parameter's attributes is still an error. Three
  codes changed, so a `phpcs:ignore` or an `<exclude>` that names one needs the new code:
  - `Jumbo.Functions.FunctionCallLayout.EmptyLine` is now `BlankLine`.
  - `Jumbo.Classes.ClassDeclaration.InterfaceSameLine` and `ExtendsInterfaceSameLine` are now
    `InterfaceNotOnOwnLine`, which no longer reports an interface after a blank line.
- **A nested arrow function's `=>` (breaking).** `Jumbo.Operators.OperatorPlacement` now wants a wrapped `=>` indented
  once past the line with its own `fn`, so a nested arrow function's `=>` goes one level deeper than the outer one's. It
  had to be level with the outer `=>`. Auto-fixable.
- **A wrapped operator in grouping parentheses lines up with the group's first line (breaking).** In `$a && (` with `$b`
  and `|| $c` on the lines after it, `Jumbo.Operators.OperatorPlacement` wanted `|| $c` indented once past `$b`. Every
  line in grouping parentheses is now indented once past the line with the `(`, so `|| $c` lines up with `$b`, in a
  condition or any other expression. Auto-fixable.
- **A multi-catch's types may be split across lines (breaking).** `catch (` then `A` then `|B $e` then `) {` now passes,
  as PER Coding Style 3.1 lets a union type be split before `|`. It was reported twice, with no fix.
  `Jumbo.TypeHints.CompoundType` now checks the `|`, and `PhpCollective.WhiteSpace.CatchTypeSeparatorSpacing` is no
  longer used, so `catch (A | B $e)` is reported as `Jumbo.TypeHints.CompoundType.SpaceAroundOperator`. A `|` at the end
  of a line is now fixed.
- **`checkGlobalConstants` on `Jumbo.NamingConventions.ValidConstantName`.** A new property, which Jumbo turns on, for
  the checks of a global constant, such as a leading underscore in `const _FOO = 1;`.
- **`Jumbo.PHP.TypeCast` (breaking).** PER Coding Style 3.1 requires the short form of a type keyword, and PHP 8.5
  deprecates `(double)` and `(binary)` just as it does `(boolean)` and `(integer)`. Jumbo now reports all four with this
  sniff's `InvalidCastUsed` code. It replaces `PSR12.Keywords.ShortFormTypeKeywords` and
  `SlevomatCodingStandard.PHP.TypeCast`, which it extends, so update any `phpcs:ignore` comments or `<exclude>` rules
  that name them. Auto-fixable.
- **A `(binary)` cast is fixed to `(string)`, not deleted.** `SlevomatCodingStandard.PHP.TypeCast`'s fix removed it, as
  that sniff says it has no effect. It's an alias of `(string)`, so `(binary) 5` is `'5'`, and removing it could change
  what the code does.
- **Comma spacing in a call is reported by `Universal.WhiteSpace.CommaSpacing` (breaking).** The codes are now
  `SpaceBeforeInFunctionCall`, `NoSpaceAfterInFunctionCall` and `TooMuchSpaceAfterInFunctionCall`. They replace
  `SpaceBeforeComma`, `NoSpaceAfterComma` and `TooMuchSpaceAfterComma`, from both
  `Generic.Functions.FunctionCallArgumentSpacing` and `PSR12.Classes.AnonClassDeclaration`, so update any `phpcs:ignore`
  comments or `<exclude>` rules that name them. They also report two cases those missed: a comma on the line after a
  heredoc's closing marker, and the spacing around a comma in an array or a `match` inside a call's parentheses, as in
  `foo([1,2])`. Auto-fixable.
- **Renamed the standard from `OceanMoon` to the Jumbo Coding Standard, and the package from `oceanmoon/coding-standard`
  to `mossy2100/phpcs-jumbo` (breaking).** The vendor name matches the author's GitHub and Packagist name. Use `<rule
  ref="Jumbo"/>` in `phpcs.xml`. Sniff codes and class namespaces change to match, e.g.
  `OceanMoon.WhiteSpace.ScopeIndent` is now `Jumbo.WhiteSpace.ScopeIndent`, and `OceanMoon\Sniffs\...` is now
  `Jumbo\Sniffs\...`. Update any `phpcs:ignore` comments or `<exclude>` rules that name them.
- **`Jumbo.Classes.ClassInstantiationParentheses` is now a warning, and safer.** Renamed from
  `OceanMoon.Classes.ClassInstantiationNoBrackets`. As PER Coding Style 3.1 says SHOULD, `(new Foo())->bar()` is now a
  warning, not an error, fixed to `new Foo()->bar()`. It now covers `::` as well as `->` and `?->`, and only reports
  parentheses holding exactly one `new` expression, so `(new Foo() ?: $default)->bar()` and `new self(new Foo())->bar()`
  are no longer changed.
- **Trailing commas follow PER Coding Style 3.1 (breaking).** A multi-line function call, function declaration or
  closure `use` list now requires a trailing comma, and a single-line one still disallows it. Adds
  `SlevomatCodingStandard.Functions.RequireTrailingCommaInCall`, `...InDeclaration` and `...InClosureUse`. Run `phpcbf`
  to add the commas.
- **Line length is a soft limit (breaking).** A line over 120 characters is now a warning from
  `Generic.Files.LineLength`, PSR-12's own sniff, not an error from `SlevomatCodingStandard.Files.LineLength`, as PER
  Coding Style 3.1 says there must be no hard limit. `phpcs` still exits with a non-zero code on warnings by default. To
  change the limit, set `lineLimit` on the Generic sniff (see [Changing the Line Length](README.md#changing-the-line-length)). Update any `phpcs:ignore`
  comments or `<exclude>` rules that name `SlevomatCodingStandard.Files.LineLength.LineTooLong`.
- **An empty class or function body can be `{}` (breaking).** `PSR2.Classes.ClassDeclaration`,
  `Squiz.Functions.MultiLineFunctionDeclaration`, `Squiz.WhiteSpace.ScopeClosingBrace` and
  `SlevomatCodingStandard.Classes.EmptyLinesAroundClassBraces` rejected it. Each is replaced by a version that allows
  it, e.g. `Jumbo.Classes.ClassDeclaration`, or removed, as the Slevomat one is (see Removed), so their error codes
  change prefix. Update any `phpcs:ignore` comments or `<exclude>` rules that name them.
- **No space after `fn` (breaking).** Arrow functions are now written `fn($x) => $x`, not `fn ($x) => $x`, as PER Coding
  Style 3.1 requires. Run `phpcbf` to reformat.
- **`null` must be last in a union type (breaking).** `int|null` and `null|int|string` are now errors, as PER Coding
  Style 3.1 requires `null` last. Set by `nullPosition` on `SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`.
  Auto-fixable.
- **`Jumbo.Classes.PropertyHooks` checks `get` before `set` (breaking).** When a property has both hooks, `set` before
  `get` is now an error (`HookOrder`), in every hook list. PER Coding Style 3.1 requires `{ get; set; }` on an abstract
  or interface property, and every example in its section 4.9 has `get` first too. Auto-fixable, unless there's a
  comment between the hooks.
- **An arrow function may span lines.** Its expression can go on the next line, as PER Coding Style 3.1 allows.
  `SlevomatCodingStandard.Functions.ArrowFunctionDeclaration` previously required it on one line.
- **Array formatting follows PER Coding Style, with no alignment (breaking).** `OceanMoon.Arrays.ArrayDeclaration` is
  removed. `Jumbo.Formatting.ExpressionFormat` joins a multi-line array that fits on one line, and splits one that
  doesn't. Stock sniffs handle the rest:
  - An array is single-line if it fits, otherwise one element per line. Grid layout is gone, and a single-line
    associative array is now allowed.
  - Trailing commas are required on multi-line arrays and disallowed on single-line ones, as before.
  - Arrows and assignments aren't aligned. A single space is required before `=>` and `=`, since alignment makes noisy
    diffs.

  The added stock sniffs are `Generic.Arrays.ArrayIndent`, `Squiz.Arrays.ArrayDeclaration` (alignment checks excluded),
  `Squiz.WhiteSpace.OperatorSpacing` and `SlevomatCodingStandard.Arrays.MultiLineArrayEndBracketPlacement`. Run
  `phpcbf` to reformat existing code. Update any `phpcs:ignore` comments or `<exclude>` rules that name one of the old
  sniff's codes, such as `ListShouldBeSingleLine`.
- **`Jumbo.NamingConventions.ValidPropertyName.LeadingUnderscore` replaces the `Underscore` warning, as an error, and covers
  promoted constructor parameters (breaking).** A property named like `$_name` was a warning, and a promoted one wasn't
  reported at all. A double one, as in `$__name`, is reported too, as a judgement call on PER Coding Style 3.1's "an
  underscore prefix explicitly has no meaning". The message is `Property name "%s" must not start with an underscore`.
  Every property in a statement that declares several is checked, as in `public $a, $_b;`, where only the first was.
- **Requires `slevomat/coding-standard` 8.27 or later** (was 8.25). Earlier versions report
  `SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingTraversableTypeHintSpecification` on `#[Override]` methods
  that inherit their array shape from the parent's docblock, and 8.25.0 also misreports hooked properties as multiple
  property definitions.
- **`Jumbo.Formatting.RequireSingleLineStatement` leaves expressions to `ExpressionFormat`.** A line break in an
  expression `Jumbo.Formatting.ExpressionFormat` reads is no longer reported by it, as that sniff lays the expression
  out: at an operator, an assignment, a ternary's `?` or `:`, grouping parentheses, a call's bracket, a chain, an `echo`
  list, an arrow function's `=>`, or beside a closure, `match` or anonymous class body. So `$a = $b` then `+ $c;` is now
  reported as `Jumbo.Formatting.ExpressionFormat.ShouldBeSingleLine`. Nor is a break beside `++` or `--`, which
  `Generic.WhiteSpace.IncrementDecrementSpacing` reports. It stays the catch-all for the rest, such as a break after
  `return` or in a `global` list. It also no longer joins `$a = $b && (` onto one line before a multi-line group.

### Removed

- The codes `ShouldBeSingleLine` and `ArrowNotOnOwnLine` of `Jumbo.ControlStructures.MatchArmWrapIndent`, with its
  `maxLineLength` setting, and `StatementOnLabelLine` of `Jumbo.ControlStructures.SwitchDeclaration`. Jumbo excluded all
  three, as other sniffs report the same problems.
- **The naming settings (breaking).** `checkImportAlias`, `checkGlobalConstants`, `checkMethods`,
  `checkGlobalFunctions`, `checkFunctionAlias`, `checkTraitAlias`, and `checkCamelCase` are gone from the
  `Jumbo.NamingConventions` sniffs, and each check always runs, as it did in Jumbo. Exclude a check's code instead, such
  as `Jumbo.NamingConventions.ValidPropertyName.NotCamelCase` for snake_case properties.
  `Jumbo.Classes.ConstantDeclaration` keeps its `checkGlobalConstants`.
- **`Generic.WhiteSpace.DisallowTabIndent`, from Jumbo.** Its fix turned a tab in markup into spaces, which changes the
  page's output. `Jumbo.PHP.DisallowInvisibleCharacters` already reports every tab, and now checks PER's rule against
  tabs for indenting: it fixes a tab in code or a comment, and reports one in markup without a fix. Its `allowTabs`
  setting now turns off the PER check too. Update any `phpcs:ignore` comments or `<exclude>` rules that name the
  excluded sniff.
- **`SlevomatCodingStandard.Functions.StaticClosure`, from Jumbo.** Its fix made a closure `static`, which breaks one
  that's bound to an object later, as Pest and Laravel macros do, and one that uses `$this` only in a heredoc. A
  closure no longer has to be `static`. Update any `phpcs:ignore` comments that name it.
- **`Squiz.Commenting.InlineComment.TabBefore`, from Jumbo.** PHP_CodeSniffer turns tabs into spaces before the sniffs
  run, so the code only ever reported a tab after `//` with `--tab-width=0`. `Jumbo.PHP.DisallowInvisibleCharacters`
  reports that tab either way.
- **`SlevomatCodingStandard.Classes.EmptyLinesAroundClassBraces`.** `Jumbo.WhiteSpace.BlockBody` reports the same
  blank lines inside a class's or anonymous class's braces. Update any `phpcs:ignore` comments or `<exclude>` rules
  that name it.
- **`PEAR.Functions.ValidDefaultValue`, from Jumbo.** Replaced by `Jumbo.Functions.DefaultValuesLast`. Update any
  `phpcs:ignore` comments or `<exclude>` rules that name it.
- **`SlevomatCodingStandard.TypeHints.ReturnTypeHintSpacing`.** `PSR12.Functions.ReturnTypeDeclaration` reports the
  same spaces around a return type's `:`, and `Jumbo.Functions.NullableTypeDeclaration` a space after its `?`. Update
  any `phpcs:ignore` comments or `<exclude>` rules that name it.

- **`SlevomatCodingStandard.Commenting.DeprecatedAnnotationDeclaration`, from Jumbo.** A `@deprecated` tag no longer
  needs a description.
- **`SlevomatCodingStandard.Commenting.UselessInheritDocComment`, from Jumbo.** It deleted a docblock holding only
  `@inheritDoc`, which is how an overriding method documents itself.
- **`Generic.Commenting.DocComment`'s `ShortNotCapital` and `LongNotCapital` codes, from Jumbo.** The case of the first
  letter of a summary or description isn't checked.
- **`SlevomatCodingStandard.ControlStructures.RequireMultiLineTernaryOperator`, from Jumbo.**
  `Jumbo.Formatting.ExpressionFormat` now splits a long ternary into its three lines, with the expression around it.
- **`SlevomatCodingStandard.Functions.RequireSingleLineCall`, from Jumbo.** `Jumbo.Formatting.ExpressionFormat` now
  joins a call that fits, with the expression around it, and chops down one with an anonymous class or `match` argument
  rather than putting its body on one line.
- **`SlevomatCodingStandard.Functions.RequireMultiLineCall`, from Jumbo.** `Jumbo.Formatting.ExpressionFormat` now
  splits a long call, outermost first. The Slevomat sniff split the innermost call it found, even when splitting what
  was around it, such as a ternary, would have been enough.
- **`SlevomatCodingStandard.TypeHints.NullTypeHintOnLastPosition`, from Jumbo.** `Jumbo.TypeHints.CompoundType` now
  reports `null` that isn't last in a doc type.
- **`Jumbo.PHP.LowerCaseType` and `Jumbo.PHP.TypeCast`.** `Jumbo.PHP.CanonicalTypes` replaces both. A
  `phpcs:ignore` for their codes, such as `ParamTypeFound` or `InvalidCastUsed`, needs the new sniff's `LongName` or
  `NotLowerCase`.
- **`SlevomatCodingStandard.TypeHints.LongTypeHints`, from Jumbo.** `Jumbo.PHP.CanonicalTypes` reports the same long
  doc types, and more.
- **`SlevomatCodingStandard.Commenting.AnnotationName`, from Jumbo.** `Jumbo.Commenting.PhpDocTags` replaces
  it, as its block tag check skipped every tag in a namespaced file. A `phpcs:ignore` for its `AnnotationNameIncorrect`
  code can be removed.
- **`Squiz.PHP.NonExecutableCode`, from Jumbo.** It doesn't understand property hooks: a `return` in a long-form `get`
  hook made it warn that everything after it in the class "cannot be executed", including later properties and
  methods. Jumbo no longer warns about unreachable code.
- **`disallowInSplitMatchConditions` (breaking).** The property is gone from `Jumbo.Formatting.TrailingComma`, and
  Jumbo no longer sets it. It disallowed the comma before `=>` after split conditions, which is now required. Remove it
  from any ruleset that sets it.
- **`SlevomatCodingStandard.Variables.UselessVariable` from Jumbo.** A variable that's assigned and then returned on the
  next line is no longer reported.
- **`SlevomatCodingStandard.Arrays.MultiLineArrayEndBracketPlacement`.** It only looks at a nested array that starts on
  its parent's first line, and `Jumbo.Arrays.MultiLineArrayLayout` and `Squiz.Arrays.ArrayDeclaration.IndexNoNewline`
  now put every multi-line array's first value on a new line, so it had nothing left to report.
- **Four duplicate messages.** Each of these was reported twice. The second report is gone, so a `phpcs:ignore` for it
  can be removed:
  - `Jumbo.Classes.PropertyHooks.CommentAfterCloser`, as `Jumbo.Formatting.AfterClosingBrace` reports a comment
    after a hook list's closing brace.
  - `SlevomatCodingStandard.Classes.BackedEnumTypeSpacing.IncorrectSpacesBeforeType`, as
    `Jumbo.Classes.ClassDeclaration` reports the space after an enum's colon.
  - `Squiz.Arrays.ArrayDeclaration.CloseBraceNewLine`, as `Generic.Arrays.ArrayIndent` reports a closing bracket that
    isn't on a new line.
  - `SlevomatCodingStandard.Classes.PropertyDeclaration.WhitespaceAfterNullabilitySymbol`, as
    `Jumbo.Functions.NullableTypeDeclaration` reports a space after a nullable type's `?`.
- **Four Slevomat checks that PSR-12's sniffs already cover.** `SlevomatCodingStandard.Classes.TraitUseDeclaration`,
  `SlevomatCodingStandard.Namespaces.NamespaceSpacing`,
  `SlevomatCodingStandard.Namespaces.UseDoesNotStartWithBackslash`, and the before-first check of
  `SlevomatCodingStandard.Classes.TraitUseSpacing`. The same cases are reported by PSR-12's
  `PSR12.Traits.UseDeclaration`, `PSR12.Files.FileHeader` and `PSR12.Files.ImportStatement`. Update any `phpcs:ignore`
  comments or `<exclude>` rules that name the old codes.
- **`SlevomatCodingStandard.Namespaces.UseSpacing`.** `PSR12.Files.FileHeader` already reports, and fixes, the same
  blank lines before, between and after `use` statements. Update any `phpcs:ignore` comments or `<exclude>` rules that
  name a `UseSpacing` code.
- **`SlevomatCodingStandard.Attributes.DisallowAttributesJoining`.** Several attributes in one block, e.g.
  `#[Attribute, Deprecated]`, are now allowed, as PER Coding Style 3.1 allows them.
- **`SlevomatCodingStandard.Functions.DisallowEmptyFunction`.** It required a comment in an empty function body, so PER
  Coding Style 3.1's recommended `public function reset(): void {}` was an error.
- **Seven `Jumbo.NamingConventions.ValidPropertyName` error codes, which duplicated Slevomat sniffs already in the standard.**
  Each case is still reported, and fixed, by the Slevomat sniff. Remove any references to the old codes:
  - `Multiple`, now reported by `SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition`.
  - `SpacingAfterType`, `AvizKeywordOrder`, `StaticBeforeVisibility`, `ReadonlyBeforeVisibility`, `FinalAfterVisibility`
    and `AbstractAfterVisibility`, now reported by `SlevomatCodingStandard.Classes.PropertyDeclaration`.
- **`SlevomatCodingStandard.Functions.RequireArrowFunction` from Jumbo.** Its fix rewrote a closure in a constant
  expression, such as `const A = static function () { return 1; };`, as an arrow function, which PHP 8.5 doesn't allow
  there, so the result was a fatal error. A simple closure is no longer required to be an arrow function.
- **`Universal.Operators.ConcatPosition` and `PSR12.ControlStructures.BooleanOperatorPlacement`.**
  `Jumbo.Operators.OperatorPlacement` now reports a `.`, and an `&&` or `||` in a condition, at the end of a line, as it
  does every other operator, as `AtEndOfLine`. The PSR12 sniff's fix also split at every `&&` and `||` in a condition,
  however deeply nested.
- **`SlevomatCodingStandard.ControlStructures.RequireSingleLineCondition` and `RequireMultiLineCondition`, from Jumbo.**
  `Jumbo.ControlStructures.HeaderLayout` joins and splits every control structure's header, and
  `Jumbo.Formatting.ExpressionFormat` splits a condition that's still too long. The Slevomat sniffs put each part of a
  long condition on its own line, which `ExpressionFormat` then joined again, and the first joined a condition with no
  `&&` or `||` however long the line.

### Fixed

- **A ternary after an arrow function's wrapped `=>`.** `Jumbo.Operators.OperatorPlacement` wanted its `?` and `:` level
  with the `=>`, not indented once past it, as other values are.
- `Jumbo.PHP.CanonicalTypes` reports a property's type once, not twice, in an anonymous class inside a property hook.
- `Jumbo.PHP.RequireCloneParentheses` fixes `clone clone $a` and `clone match (...) {...}`, which kept a warning with no
  fix.
- `Jumbo.ControlStructures.ForEachSpacing` accepts a line break that ends a `//` comment before `as` or `=>`, in place
  of fixing it to one space.
- An over-indented class member, control structure, or statement in a block of PHP in markup is reported once, not by
  two or three of `Jumbo.WhiteSpace.ScopeIndent`, `Jumbo.WhiteSpace.ConsistentIndent`, and `Jumbo.PHP.EmbeddedPhp`.
- A blank line between a docblock and an attribute on its declaration's line is reported once, by
  `Jumbo.Attributes.AttributeLayout`, not also by `Jumbo.WhiteSpace.DocBlockSpacing`.
- The new `Jumbo.PHP.BacktickOperator` replaces `Generic.PHP.BacktickOperator`, and reports each command once, with a
  message that says to use `shell_exec()`.
- The new `Jumbo.CodeAnalysis.DisallowVariableVariable` replaces
  `SlevomatCodingStandard.Variables.DisallowVariableVariable`, and also reports a variable variable in a string, as in
  `"{$$name}"`.
- `Jumbo.NamingConventions.ValidVariableName` gives a variable in a string, in a class, the same `Underscore` warning as
  in code, not a `StringNotCamelCase` error.
- `Jumbo.NamingConventions.RequireAsciiNames` calls a property hook's parameter a parameter, and a variable in a hook a
  variable, not a property.
- `Jumbo.Functions.RequireTrailingCommaInCall` and `DisallowTrailingCommaInCall` no longer check the parameters of a
  function that returns by reference, or of a `set` hook, as a call's arguments. `Jumbo.Formatting.TrailingComma` checks
  a `set` hook's parameters, and both call sniffs' messages are worded as its are.
- `Jumbo.Functions.RequireArrowFunction` no longer takes a static property, as in `self::$items`, for an outer variable,
  and its message for a closure that only returns gives an example.
- The new `Jumbo.Functions.StrictCall` replaces `SlevomatCodingStandard.Functions.StrictCall`, and reports `strict:
  false`, and a call with a `match` in an argument.
- `Jumbo.Formatting.AfterClosingBrace` reports a statement after the `}` of a block on its own, in a `case` or anywhere
  else.
- `Jumbo.ControlStructures.SwitchDeclaration` no longer takes a nested `switch`'s own `break` or `continue` for the end
  of the outer case, so a fall-through after one is reported, unless its level, as in `break 2;`, leaves the outer
  switch too.
- `Jumbo.ControlStructures.ControlStructureEmptyStatement` reports `else;` as `EmptyElse`, and its fix removes it,
  rather than writing `else {}`, which `Generic.CodeAnalysis.EmptyStatement` then reported. Its message for the other
  structures says that they need braces.
- The new `Jumbo.Classes.ClassKeywordOrder` replaces `SlevomatCodingStandard.Classes.ClassKeywordOrder`, whose fix moved
  a comment between a class's keywords.
- `Jumbo.Classes.RequireSingleLineClassHeader` counts the ` {}` or ` {` that goes after a header, so joining one no
  longer makes a line that's too long.
- `Jumbo.Classes.MagicMethods` says that PHP never calls `__sleep()` or `__wakeup()` in a class that also has the method
  that supersedes it, in place of asking for that method.
- `Jumbo.Files.LineLength`'s `MaxExceeded` message calls the limit a soft one, not a maximum.
- `Jumbo.Files.DeclareStatement` and `Jumbo.Files.ClosingTag` no longer take a file that starts with a byte order mark
  for one with markup.
- `Jumbo.Classes.PropertyHooks` reports a list of several hooks on one line when any has a body, in place of
  `Jumbo.Formatting.DisallowMultipleStatements`.
- `Jumbo.Classes.ClassInstantiationParentheses` also reports `(new $this->handler())->run()`, `(new ($class)())->run()`,
  and one that starts a short array, as in `[(new Foo())->bar()]`.
- The message for `new (expression)` with no argument list says where the list goes.
- A space before a `do`-`while`'s `;` is no longer reported twice, as
  `Jumbo.ControlStructures.ControlSignature.SpaceBeforeSemicolon` is excluded.
- An empty class or function body over several lines only gets the `Jumbo.WhiteSpace.BlockBody` error, not one that asks
  for its `{` on a new line.
- Code after a class's closing brace is no longer reported twice, as `Jumbo.Classes.ClassDeclaration.CloseBraceSameLine`
  is excluded.
- `Jumbo.Files.DeclareStatement` reports a block declare's body with no braces as `BodyNotInBraces`, not as a space
  before a semicolon.
- `Jumbo.Files.SideEffects` replaces `PSR1.Files.SideEffects`, and also warns about a file with a `const` and a side
  effect.
- **`Jumbo.Formatting.ExpressionFormat` reads every arrow function.** One whose body ends in a bracket, such as
  `fn($row) => $row['id']`, wasn't read as an arrow function, so a call that hugs one over two lines wasn't reported.
- **`Jumbo.Files.LineEndings` fixes a CR in a string in a file whose first line ends in a CR.** It was reported as one
  that can't be fixed, as each line of the string was read as a string of its own.
- **`Jumbo.NamingConventions.ValidConstantName` only checks PHP's own `define()`.** A function of that name imported
  with `use function` had its first argument checked as a constant's name.
- **`Jumbo.Formatting.ExpressionFormat.IncorrectSplit` has its own message.** It said the expression was too long, even
  for a short call that hugs a closure. It now says how a split expression must be laid out.
- **`Jumbo.Commenting.DocBlock` no longer starts a line with a dash.** Refilling or wrapping a docblock could leave a
  word such as `-`, `1.`, `#`, or `@var` at the start of a line, where it reads as a list item, a heading, or a tag. It
  now stays with the words around it.
- **`@TODO` in a docblock is reported once**, by `Jumbo.Commenting.Todo`. `Jumbo.Commenting.PhpDocTags` reported its
  case too.
- **A space after `namespace` or `use` is reported once.** `Jumbo.WhiteSpace.LanguageConstructSpacing` reports it after
  `namespace` and an import's `use`, so `Jumbo.Namespaces.NamespaceDeclaration.InvalidWhitespaceAfterNamespace` and
  `Universal.UseStatements.KeywordSpacing.SpaceAfterUse` are excluded. `Jumbo.Functions.MultiLineFunctionDeclaration`
  reports it after a closure's `use`.
- **`Jumbo.WhiteSpace.IncrementDecrementSpacing`** is new, and replaces the Generic sniff. It also checks an operand
  such as `$order->{$name}`, `self::$count`, or one in parentheses.
- **`Jumbo.WhiteSpace.LanguageConstructSpacing`** reports `new($class)()`, with no space after `new`.
- **`Jumbo.WhiteSpace.ObjectOperatorSpacing`** reports white space around a comment beside a `::` without a fix.
- **`Jumbo.WhiteSpace.EmptyLines`** is new, and replaces the PhpCollective sniff. It also reports more than one blank
  line after a `//` or `#` comment.
- **`Jumbo.WhiteSpace.BlockBody`** also reports a blank line at the start or end of a control structure whose body
  starts or ends with a function or a class, or starts with a docblock, which `Squiz.WhiteSpace.ControlStructureSpacing`
  skipped.
- **`Jumbo.WhiteSpace.DocBlockSpacing`** also checks a promoted property's docblock.
- **`Jumbo.Namespaces.AlphabeticallySortedUses`** is new, and replaces the Slevomat sniff. It reports the order without
  a fix where sorting would lose or move a comment, or delete code.
- **`Jumbo.Namespaces.NamespaceDeclaration`** is new, and replaces the Slevomat sniff. It reports a global `namespace {
  ... }` block, and a comment between a namespace's name and its `;`, without a fix.
- **`Jumbo.Namespaces.UnusedUses`** and **`UseFromSameNamespace`** report an import with a comment in it without a fix.
- **`Jumbo.Namespaces.CompoundNamespaceLayout`** reports a space or line break before the `{`, as
  `SpaceBeforeOpenBrace`.
- **`Jumbo.TypeHints.CompoundType`** reports a space just inside a DNF type's parentheses wherever a type can appear,
  doc types included. It replaces `SlevomatCodingStandard.TypeHints.DNFTypeHintFormat`, which stopped the run on a
  heredoc default.
- **`Jumbo.TypeHints.DisallowArrayTypeHintSyntax`** is new, and replaces the Slevomat sniff. It always writes
  `array<T>`, also for a `T[]` inside another type.
- **`Jumbo.TypeHints.NullableTypeForNullDefaultValue`** is new, and replaces the Slevomat sniff. It writes `(A&B)|null`
  for an intersection, not `?A&B`.
- **`Jumbo.TypeHints.ParameterTypeHint`**, **`PropertyTypeHint`**, and **`ReturnTypeHint`** report a missing native type
  without a fix where the doc type isn't one that PHP accepts, such as `value-of<Status>`, `object|Order`, or
  `true|false`.
- **`Jumbo.TypeHints.ReturnTypeHint`** no longer stops the run on a function with a heredoc or nowdoc as a parameter's
  default.
- **`Jumbo.TypeHints.ClassConstantTypeHint`** keeps the `@var` of a constant with no native type.
- **`Jumbo.PHP.BuiltInNameCase`** checks an attribute with arguments, several in one `#[ ]`, and a short echo tag before
  the first `<?php`.
- **`Jumbo.PHP.IntegerLiteral`** fixes `0_755` to `0o755`, not `0o_755`, which PHP rejects.
- **`Jumbo.PHP.LanguageConstructs`** leaves `print $a or exit();`, whose value is used.
- **`Jumbo.PHP.NoIsNull`** puts the comparison in parentheses beside a `.`, `+`, `<`, or any other operator that binds
  as tightly as `===`, and leaves a first-class callable, `is_null(...)`.
- **`Jumbo.PHP.RequireExplicitAssertion`** is new, and replaces the Slevomat sniff. It reports a `@var` with a
  description without a fix, as the fix deleted it.
- **`Jumbo.WhiteSpace.SemicolonSpacing`** is new, and replaces the Squiz sniff. It reports a semicolon after a comment
  without a fix, as the fix moved the comment.
- **`PhpCollective.PHP.Exit.Alias`** replaces `Jumbo.PHP.LanguageConstructs.DieAlias`, which did the same.
- **`Jumbo.PHP.EmbeddedPhp`** leaves the indent of a chain after `$a->{$b}`, or after a closure, alone. It leaves the
  semicolons in a short echo tag with several statements to `Universal.PHP.OneStatementInShortEchoTag`, as
  `Jumbo.Formatting.DisallowMultipleStatements` now does too.
- **`Jumbo.PHP.DisallowInvisibleCharacters`** allows a zero-width joiner or non-joiner, or a tag character, in a
  comment, a string, and markup, as emoji, flags, and some languages need them. It reads a named argument, a label, and
  a shell command in backticks too. With `allowTabs`, a tab in markup is allowed. It no longer fixes a character
  straight after a heredoc's marker at the start of a line, as the fix ended the heredoc there.
- **`Jumbo.Formatting.DisallowMultipleStatements`** keeps a comment between two statements on the first one's line, and
  leaves `;;` to `SlevomatCodingStandard.PHP.UselessSemicolon`.
- **`Jumbo.Operators.IncrementStyle`** doesn't fix `$n -= 1` for a parameter that's null by default, a variable that
  `[$a, $b] = ...` writes to, an increment with a comment in it, or one in the body of an `if` or loop without braces.
  Its messages name a static property in full, and read the sign of a `-1`.
- **`Jumbo.Operators.RequireCombinedAssignmentOperator`** doesn't fix an assignment with a comment before its operator.
- **`Jumbo.Formatting.ExpressionFormat`** leaves `$a = $a . 'b'` to become `$a .= 'b'`, not `$a = "{$a}b"`.
- **`Jumbo.CodeAnalysis.ForeachUniqueAssignment`** is new, and replaces the PHPCSExtra sniff. It reports the same
  variable as a `foreach` loop's key and value, but doesn't fix it, as the fix hid a likely typo.
- **`Jumbo.CodeAnalysis.NoEchoSprintf`** is new, and replaces the PHPCSExtra sniff. It leaves a `sprintf()` that the
  file imports or declares.
- **`Jumbo.CodeAnalysis.UselessOverridingMethod`** is new, and replaces the PHP_CodeSniffer sniff. It leaves a
  constructor that promotes a parameter.
- **`Jumbo.PHP.AssignmentPlacement`** doesn't split a chain that assigns to one variable twice, as in `$total = $total =
  1;`.
- **`Jumbo.PhpUnit.TestClass`** reports an annotation with a description without a fix, and keeps `@coversDefaultClass`
  while a `@covers ::name` or `@uses ::name` still needs it. Its message for `@coversDefaultClass` says what to write
  instead.
- **`Jumbo.PhpUnit.RequireDedicatedAssertions`** doesn't fix `assertTrue(is_int /* Why. */ ($a))`, or an `assertSame()`
  with a comment after its first comma.
- **`Jumbo.NamingConventions.AcronymCasing`** doesn't check a global constant, or the alias of one, as
  `ValidConstantName` reports its case.
- **`Jumbo.Functions.NamedArgumentSpacing`** is new, and replaces the Slevomat sniff. A comment before a named
  argument's `:` is reported without a fix, as the fix deleted it.
- **`Jumbo.Functions.RequireArrowFunction`** leaves a closure with an outer variable in a string, as in `"Hello,
  $name"`, or with code after its `return`.
- **`Jumbo.Functions.MultiLineFunctionDeclaration`** allows a comment after the `{`, and a parameter list or `use` list
  on one line beside a split one.
- **`Jumbo.WhiteSpace.ConsistentIndent`** checks the indent of a comment or docblock after a property's hook list, or
  after a hook in one.
- **`Jumbo.PHP.RemoveUnnecessaryCode`** only reads a `b` as a prefix before a string's quote, so it no longer deletes
  one that starts a later line of a split string.
- **`Jumbo.Formatting.DisallowMultipleStatements`** reports a `for` loop after a statement on its line, as in `$a = 1;
  for (...) {`.
- **`Jumbo.Formatting.RequireSingleLineStatement`** checks the statements and `case` labels in a closure that's an
  argument.
- **`Jumbo.ControlStructures.ControlSignature`** is new, and replaces `Squiz.ControlStructures.ControlSignature` and
  `Jumbo.ControlStructures.BodyOnNextLine`. It reports a `{` on the line after `else // Why.`, and no longer stops on an
  unbraced `while` after a block on its own. Its `requiredSpacesBeforeColon` is `0`, so `if ($a):` passes where a
  ruleset allows the alternative syntax.
- **`Jumbo.ControlStructures.SwitchContinue`** is new, and replaces
  `SlevomatCodingStandard.ControlStructures.DisallowContinueWithoutIntegerOperandInSwitch`. It also reports a `continue`
  in an `if`, a `catch`, or the like inside a `switch`, and one whose level counts out to a `switch`.
- **`Jumbo.ControlStructures.RequireNullCoalesceOperator`** is new, and replaces the Slevomat sniff. It skips `'x' .
  isset($a) ? $a : 1`, a cast, and a call, whose fix changed the result, and reports `null !== $a->b ? $a->b : 1` too.
- **`Jumbo.ControlStructures.RequireShortTernaryOperator`** doesn't fix `foo() ? foo() : 1`, as `foo() ?: 1` calls it
  once.
- **Comments:** `Jumbo.ControlStructures`' `RequireNonCapturingCatch`, `RequireNullCoalesceEqualOperator`,
  `RequireNullSafeObjectOperator`, `UnneededElse`, and `UselessTernaryOperator` report code without a fix where the fix
  would delete a comment.
- **`Jumbo.ControlStructures.ControlStructureSpacing`** doesn't check the indent of a line in a `for` header that starts
  with `;`, which stopped `phpcbf` from fixing the file.
- **`Jumbo.Commenting.ThrowsTag`** is new, and replaces `Squiz.Commenting.FunctionCommentThrowTag`. Each exception a
  function throws itself needs an `@throws` tag that names it, alone or in a union, unless the function catches it.
- **`Jumbo.Commenting.PhpDocTags`** has two new codes. `ReturnThis` replaces
  `PhpCollective.Commenting.DocBlockReturnSelf`, and finds the class's short name too. `TypeSpacing` replaces
  `PhpCollective.Commenting.DocBlockTagIterable`, checks every generic type in any tag, and leaves descriptions alone.
- **`Jumbo.TypeHints.ReturnTypeHint`** no longer deletes a `@return self` that should be `@return $this`.
- **`Jumbo.Commenting.Region`** no longer adds blank lines around a marker in an array or a call, or before a trait's
  `use`, which stopped `phpcbf` from fixing the file. The last is now reported as `Placement`. A `//` comment with no
  match, such as `// region names are in the settings.`, is an ordinary comment.
- **Code examples in a docblock:** `Jumbo.Commenting.Todo` doesn't read one indented by four or more spaces, and
  `Jumbo.Commenting.PhpDocTagOrder` no longer reports the text after a blank line in a fenced one, under a tag, as
  `StrayText`.
- **`Jumbo.Commenting.RequireDocBlock`** adds an override's docblock before any comments and phpcs annotations above it,
  as a `phpcs:ignore` applies to the line after it, and before an attribute with a comment after it. A private member
  with the name of its parent's needs a summary, not `@inheritDoc`.
- **Arrays.** A space inside the brackets of an array nested in a multi-line one is now reported, by
  `Jumbo.Arrays.SingleLineArrayWhitespace`, which replaces the Slevomat sniff. `Jumbo.Arrays.MultiLineArrayLayout` now
  checks keyed arrays, in place of `Squiz.Arrays.ArrayDeclaration`'s `IndexNoNewline`, so a comment before a key is
  allowed, and a split destructuring list in a `foreach`. An array may start a line as an argument of an anonymous
  class.
- **Two closures with attributes joined by an operator**, as in `$a |> (#[Pure] fn($b) => $b) |> (#[Pure] fn($c) =>
  $c)`. `phpcbf` failed on the file. Each `|>` now starts a line.
- **Comments in and around attributes.** `Jumbo.Attributes.AttributeLayout` reports a comment just inside a block's
  brackets, as `CommentInsideBrackets`, and a blank line that follows a comment after an attribute. A comment between an
  attribute and its target is no longer moved above the attribute as a docblock.
- **Attribute fixes that moved or deleted code and comments.** `Jumbo.Attributes.RequireAttributeAfterDocComment`,
  `Jumbo.Attributes.AttributesOrder`, and `Jumbo.Attributes.DisallowAttributeParentheses` replace the Slevomat and
  PHPCSExtra sniffs of the same names. Moving a docblock above an attribute could delete code on the docblock's line,
  and sorting attributes left a comment beside the wrong one. Both also missed an attribute with a comment after it.
- **A `protected` member of an enum** is reported once, by `Jumbo.Classes.MemberVisibility`.
  `Jumbo.Classes.MemberModifiers` reported it too, and fixing a `final protected` constant left `final private`, which
  is a fatal error.
- **A comment before an arrow function's wrapped `=>`.** It was reported as a wrong space before the `=>`, and `phpcbf`
  failed on the file. `Jumbo.Functions.ArrowFunctionSpacing` now checks that space, as `SpaceBeforeArrow`, in place of
  `SlevomatCodingStandard.Functions.ArrowFunctionDeclaration`'s `IncorrectSpacesBeforeArrow`.
- **`Jumbo.ControlStructures.HeaderLayout` no longer counts a comment after the `{`** when it measures a header on one
  line, so `phpcbf` no longer joins and splits it forever.
- **A `case` condition that can't go on one line,** as it holds a closure, a `match`, or a comment, is no longer joined
  by `Jumbo.Formatting.RequireSingleLineStatement`, which made `phpcbf` fail. -
  **`Jumbo.ControlStructures.SwitchDeclaration`** checks a label whose condition holds a `match`, and reports a case
  that falls through after a `throw` or `exit` in an expression, as in `$a ?? throw $b;`.
- **A comment after the `(` of a split control structure header,** as in `if ( // Both must be ready.`, is no longer
  reported by `Jumbo.ControlStructures.ControlStructureSpacing`, or moved.
- **`Jumbo.Classes.MemberModifiers` no longer breaks code it fixes.** It doesn't make a private method static in a class
  that uses a trait, or one that calls a method by a class's name that could be its parent's, or by a name in a
  variable, as in `self::$name()`. A `final` that's a property's only modifier becomes `public`.
- **The properties of an anonymous class that's an argument,** as in `add(new class { ... })`, are no longer taken for
  promoted constructor parameters. `Jumbo.Classes.MemberVisibility` now reports each with no visibility, and `var`,
  including in an anonymous class inside a property hook. `Jumbo.Classes.PropertyHooks` no longer reports their hooks as
  `TooComplex`. - **A union type on a `set` hook with no body,** as in `{ get; set(string|int $value); }`, is no longer
  reported by `Jumbo.Operators.OperatorSpacing`, which made `phpcbf` fail. - **`Jumbo.Classes.PropertyHooks`** puts a
  list with no bodies on one line even when an attribute is on its own line, and moves a closing brace after a comment
  to its own line.
- **`Jumbo.Namespaces.UnusedUses` removed the import of a class named `integer` or `boolean`,** taking its name in a
  declaration for a type, so the name then meant a class in the file's own namespace.
- **A file that ends with `__halt_compiler();` and its data isn't treated as one with markup.** `Jumbo.Files.FileHeader`
  moved its `strict_types` declaration to the first line, and `Generic.WhiteSpace.ArbitraryParenthesesSpacing` reported
  its parentheses as `FoundEmpty`, a code that Jumbo no longer uses.
- **`Jumbo.TypeHints.CompoundType` reports more redundant doc types:** a generic form beside its own base type, as in
  `list|list<int>` and `class-string|class-string<Foo>`, a non-empty list beside `non-empty-array`, and `callable-array`
  beside `array`.
- **A `readonly` anonymous class, or one with attributes, is now read as a `new` expression.**
  `Jumbo.Classes.ClassInstantiationParentheses` reports the parentheses in `(new readonly class { ... })->name`, and
  `Jumbo.PHP.RequireCloneParentheses` fixes `clone new readonly class { ... }`.
- **`Jumbo.Formatting.ExpressionFormat` dropped a string conversion that matters.** In `(string) $price + $tax . ' in
  total'`, the cast applies only to `$price`, so it's now kept, as is `->__toString()` in `$a + $b->__toString() . 'x'`.
- **`Jumbo.Functions.FunctionSignatureLayout` joined a signature into a line that's too long,** where the function's
  body is empty, as it didn't count the ` {}`.
- **`Jumbo.Commenting.PhpDocTags` reported `@param callable-array`** on a `callable` or an `iterable` parameter as a
  mismatch.
- **A promoted property is now a member of its class.** `Jumbo.Commenting.PhpDocTags` reports an `@see` to one without
  `self::`, and `Jumbo.Commenting.RequireDocBlock` gives a property that redeclares one an `@inheritDoc` docblock.
- **One `{` in a docblock's text turned off checks for the rest of it,** as in "Find the `{` that opens the body."
  `Jumbo.Commenting.PhpDocTagOrder`, `PhpDocTags`, and `DocBlock` took every later line for part of a `{ ... }` block. A
  block now starts at a line that ends with `{`, and ends at one that starts with `}`.
- **`Jumbo.TypeHints.ReturnTypeHint`:** an empty closure that could be an arrow function is no longer also asked for a
  `void` return type. If that fix came first, the closure was never changed to `fn() => null`.
- **`Jumbo.ControlStructures.MatchArmPlacement`:** `phpcbf` failed on a file with a `match` arm whose conditions were
  split, but not one per line, if they fit on one line. They're now joined.
- **`Jumbo.Functions.FunctionCallLayout` and a comment before an argument.** One before the first argument of a split
  call, as in `/* level: */ 3,`, was reported as a wrong indent, and its fix never finished, so `phpcbf` fixed nothing
  in the file. Splitting two arguments on one line now moves a comment between them with the second.
- **`Jumbo.Strings.HeredocLayout`'s fix turned the tabs in a heredoc's or nowdoc's text into spaces.** The fix now only
  replaces the closing marker's indent, so the text stays the same, tabs and lines of only white space too.
- **phpcs stopped with a fatal error when `indent` was set in a ruleset,** on the first control structure whose header
  is split over lines, in `Jumbo.ControlStructures.ControlStructureSpacing`.
- **`Jumbo.Formatting.ExpressionFormat` split or joined what it shouldn't.** A short call or array with an empty closure
  or class, `{}`, is no longer too long for its line. A `goto` label stays on its own line, which
  `Jumbo.Formatting.RequireSingleLineStatement` also joined. A promoted property's hook is never split. A long
  `?? throw` is split outside the `throw` first.
- **`Jumbo.PHP.AssignmentPlacement` reported assignments that are statements of their own:** after a braceless `else` or
  `do`, and after a function with a heredoc as a parameter's default value.
- **phpcs never finished on `isset()` or `empty()` compared with a string function's result,** as in
  `isset($a) === strlen($b)`, in `Jumbo.PHP.FunctionCalls`.
- **`Jumbo.TypeHints.CompoundType` fixes that changed or broke a doc type.** Types that differ only in case or namespace,
  such as `'asc'|'ASC'`, aren't repeated. Joining a split type leaves one with a `//` comment in it alone, and drops a
  comma before a closing bracket. The parentheses in `(callable(int): string)|null` are kept. `mixed|null` and
  `void|null` aren't made `?mixed` and `?void`, and `?mixed` is reported as `RedundantType`.
- **`Jumbo.TypeHints.CompoundType` checks the lines of a split doc type,** as it does a native one's: one type on each,
  and no `|` at the end of one. A `|` at the end of a line is reported once, and not fixed when a comment follows it,
  which phpcbf never finished. A DNF group is sorted the same way in code and in docs. A quoted bracket, as in
  `'>'|'>='`, isn't read as one.
- **`Jumbo.Commenting.PhpDocTags` fixes that never finished or changed the text.** `@return User The user.` is no longer
  reported where the native type is `User`, and a word that may be a class isn't given a type. Braces in pairs in an
  inline tag, as in `{@example {"a": 1}}`, are kept. An `@see` over two lines, straight after the description, isn't
  fixed, as its brace went in the middle of the sentence.
- **A line that starts with `@` in a docblock's fenced code block isn't taken for a tag.** The fixes added a blank line
  before one, renamed `@returns` in a JavaScript example, changed its types, and fenced a `<code>` line again.
  `Jumbo.Commenting.DocBlock.SpacingBetweenTags` replaces `Generic.Commenting.DocComment.SpacingAfterTagGroup`.
- **`Jumbo.Commenting.DocBlock` fixes that broke code or lost text.** A `//` comment with `*/` in it, such as a cron
  time, is no longer made a docblock, which it would end. A `@phpcs:ignore` is no longer dropped when a docblock is
  joined onto one line, nor are the stars of bold text at its start. A type such as `Closure(int): string` in a `@var`
  stays whole. A block comment with no star on its lines gets one on each.
- **`Jumbo.Commenting.DocBlock` no longer reports** the docblock of a function or class inside a function, which stopped
  `phpcbf` from finishing, a comment for a tool, such as `// language=SQL`, or one in a property's array. A summary may
  be in a script with no capital letters, and may start with a number or code.
- **`checkGlobalConstants` of `Jumbo.Classes.ConstantDeclaration` is on by default,** as Jumbo already set it.
- **A constant or property statement lost its attributes when it was split.** `#[Deprecated] const A = 1, B = 2;` left
  `B` with no attribute, and a comment after a comma was deleted. Each new statement now gets the attributes, a comment
  at the end of a comma's line is kept, and a statement with a comment anywhere else isn't fixed. A comma in a closure
  no longer makes one constant or property look like two, which broke the code.
- **A comment between a constant's type and its name is allowed,** with one space each side, as one after `const` is.
- **A `match` arm with one condition over lines needed a trailing comma before its `=>`.** One condition is now never a
  split list, as PER says of one argument, so `Jumbo.Formatting.TrailingComma` reports the comma, and no longer asks for
  one. `Jumbo.Formatting.ExpressionFormat` then lays the arm out, which the comma had stopped.
- **`'Cannot read ' . $class . '->size'` became `"Cannot read {$class->size}"`, which reads a property.**
  `Jumbo.Formatting.ExpressionFormat` now puts braces round a variable before text that starts with `->` or `?->`.
- **`Jumbo.PHP.AssignmentPlacement` says what's wrong.** The messages for `InStatement` and `InExpression` now name the
  variable, and say where the assignment is, where they only said it must come first on its line. A chain after a `case`
  label is now split too.
- **`Jumbo.PHP.AssignmentPlacement` missed some assignments, and misread others.** It now reports an assignment to a
  property in a condition, as in `if ($this->user = find($id))`, and one in a property hook's body. A closure's
  statements, a parameter's default value, and an anonymous class's property inside a condition are no longer reported as
  `InCondition`.
- **`Jumbo.PHP.AssignmentPlacement` moved assignments where that changed what the code does.** In
  `if ($user = find($id) and $user->isActive())`, the second half was lost from the condition. An assignment followed by
  `and`, `or`, or `xor`, one in a `match` that may be skipped, as in `$ready && $this->label = match ($a = foo())`, one
  in a `yield`'s key, and one whose variable the rest of the condition writes to are now reported without a fix. So is
  one with a comment before it in its own parentheses, which the fix deleted.
- **The fix for `strlen(getenv('DEBUG')) > 0` gave the wrong result for a value that isn't a string.**
  `Jumbo.PHP.FunctionCalls` wrote `getenv('DEBUG') !== ''`, which is true where `getenv()` returns `false`. It's now
  only fixed for what's certain to be a string, such as a `(string)` cast, a concatenation, `trim($a)`, or a parameter
  typed `string`, and is otherwise reported without a fix.
- **`unset($list[array_key_first($list)])` became `unset(array_first($list))`, a fatal error.**
  `Jumbo.PHP.FunctionCalls` now reports `ArrayFirstLast` only where the element is read. As an argument of a method, or
  of a function that isn't PHP's, it's reported without a fix, as the parameter may be by reference.
- **`Jumbo.PHP.FunctionCalls` deleted the comments in a call.** A comment inside an argument, such as one beside an
  array's item, is now kept, and a call with a comment elsewhere is reported without a fix.
- **The fix for `array_push($flags, $a and $b)` added only `$a`.** `Jumbo.PHP.FunctionCalls` now puts a value with
  `and`, `or`, or `xor` in parentheses.
- **`str_contains()` was required on PHP 7.4.** `Jumbo.PHP.FunctionCalls` no longer reports `ModernStringFunction` if
  phpcs's `php_version` is set below 8.0.
- **A `str_contains()` polyfill was made to call itself.** `Jumbo.PHP.FunctionCalls` now leaves a call alone in a
  function named after the one it would become. Where the file declares or imports another function by the new name, the
  fix writes it with a leading `\`, so with `use function App\count;`, `sizeof($a)` becomes `\count($a)`.
- **The fix for `ini_set('max_execution_time', 3_600)` set a limit of 3 seconds.** `Jumbo.PHP.FunctionCalls` read only
  the digits before the `_`, and took `0x7FFF` as 0. A number is now kept as it's written, and a string with a leading
  0, such as `'030'`, which PHP reads as octal for some settings, is reported without a fix.
- **The fix for `call_user_func([$class, 'create'])` broke a static call.** `Jumbo.PHP.FunctionCalls` wrote
  `$class->create()`, which fails if `$class` holds a class's name. Only `$this` gets a `->` now. Any other variable
  becomes `[$class, 'create']()`, which works for both.
- **The fix for `strval($number)[0]` cast the wrong value.** `Jumbo.PHP.FunctionCalls` wrote `(string) $number[0]`,
  and `(int) $size ** 2` for `intval($size) ** 2`. A cast before a `[`, `->`, `::`, `(`, `**`, or `instanceof` is now
  put in parentheses.
- **A call straight after a `case` label wasn't reported.** `Jumbo.PHP.FunctionCalls` and
  `Jumbo.PHP.LanguageConstructs` now take what follows a `case`, a `default`, or a `goto` label as a statement, so an
  `array_push()`, `settype()`, `print`, or `unset()` there is reported and fixed.
- **A template that ends in `<?= $a; ?>` became a parse error.** `Jumbo.PHP.EmbeddedPhp` removed the `;` in the same
  pass as `Jumbo.Files.ClosingTag` removed the `?>`, which left `<?= $a`. A `;` before a `?>` that ends the file is now
  allowed, and stays.
- **An opening tag in markup was indented.** `Jumbo.WhiteSpace.ScopeIndent` moved a `<?php` inside a structure that an
  earlier tag opened, which added spaces to the output, and made a `switch` whose first `case` is in its own tag a parse
  error. An opening tag is no longer checked or moved.
- **A closing brace after markup added a line break to the output.** `Jumbo.WhiteSpace.ScopeClosingBrace` fixed
  `<hr><?php } ?>` by breaking the line after `<hr>`. It's now reported without a fix.
- **A blank line of output after a file's last `?>` was dropped.** `Jumbo.Files.ClosingTag` now reports a `?>` with
  blank lines after it, at the end of a file with markup, without a fix.
- **An import used only in an inline `{@see}` was deleted.** `Jumbo.Namespaces.UnusedUses` now counts a class named
  in an inline `{@see Order::total()}` or `{@link Order}` as used, where it only read a docblock's block tags.
- **Deleting an unused import deleted what came straight after it.** `Jumbo.Namespaces.UnusedUses` removed the token
  after the import's `;`, so `use Vendor\A;use Vendor\B;` lost its second `use`, and a `?>` or a comment there was
  lost too. Now only the import goes, and the whitespace after it.
- **An import used only in a string was deleted.** `Jumbo.Namespaces.UnusedUses` reported
  `use const Vendor\Database\COLUMN_NAME;` as unused where the file uses it only in `"{$row[COLUMN_NAME]}"`, and
  phpcbf deleted it. A name in a double-quoted string's or a heredoc's embedded expression now counts as a use.
- **`@covers Vendor\Calculator` became a class in the test's namespace.** `Jumbo.PhpUnit.TestClass` copied a class
  name from an annotation as written, so in `namespace Vendor\Tests;` the attribute covered
  `Vendor\Tests\Vendor\Calculator`. A class name from `@covers`, `@uses`, `@coversDefaultClass`, `@dataProvider`,
  `@depends`, or `@requires function` is now written with a leading `\`, and one that isn't a valid name, such as
  `Vendor\Provider\::cases`, is reported without a fix.
- **An import used in a `set` hook's type was deleted.** `Jumbo.Namespaces.UnusedUses` reported `use Stringable;` as
  unused where it's named before a `|` in `set(Stringable|string $value)`, and phpcbf deleted it. A name in a hook's
  parameter type now counts as a use.
- **An `@see` import that took over a class the code used.** `Jumbo.Commenting.PhpDocTags` shortened
  `@see \Vendor\Log\Logger` by importing it, though the code used `new Logger()` for a class in its own namespace, which
  then made a `Vendor\Log\Logger`. A short name the code or a doc type already uses is now a clash, reported without a
  fix.
- **A `use` statement with several names was deleted.** In a file with no namespace,
  `SlevomatCodingStandard.Namespaces.UseFromSameNamespace` read `use Vendor\Package\{Request, Response};` as an import
  of the global `Request`, and deleted it, comments and all. It's replaced by `Jumbo.Namespaces.UseFromSameNamespace`,
  which skips a statement with several names until `Jumbo.Namespaces.OneImportPerStatement` splits it.
- **Imports that changed which name the code used.** `SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly` is
  replaced by `Jumbo.Namespaces.ReferenceUsedNamesOnly`, which waits while the file has a compound namespace, where it
  imported `Vendor\Package\Request` for `Http\Request`; fixes `#[\Override]` in a file with no namespace, where it
  dropped the `#`; and reports without a fix a function or constant such as `\Safe\file_get_contents()` whose short
  name the file uses for PHP's own, which the import would have replaced.
- **Native types that broke an override or a `return`.** `Jumbo.TypeHints.ParameterTypeHint` added a parameter type
  to a method that may override one with none, and `Jumbo.TypeHints.ReturnTypeHint` added a return type to a method
  that may be overridden, both fatal errors, as the other class may be in another file. It also gave `void` to a
  function with a bare `return;` that returns a value further down. Each is now reported without a fix, and a function
  with both kinds of `return` and no `@return` is reported as `MissingAnyTypeHint`.
- **`@var $count The number` became an `assert()` that always fails.** `Jumbo.Commenting.PhpDocTags` took `The`
  for the type and moved it before the variable. A word that isn't a type now starts the description, so the type is
  reported as missing. A type with a space, as in `@var $map array<int, string>`, is moved whole, where its second half
  was left behind.
- **`@return True on success` changed a `bool` return type to `true`.** `Jumbo.TypeHints.ReturnTypeHint` no longer
  fixes `LessSpecificNativeTypeHint`, so a native `bool` or `void` is never changed because of a `@return`, and it
  waits while `Jumbo.Commenting.PhpDocTags` reads the first word as the start of the description. `True`, `False`,
  `Null`, or `Array` with a capital, followed by a lower-case word, now counts as a missing type, which the fix
  completes as `@return bool True on success, false on failure.`, and `Jumbo.PHP.CanonicalTypes` leaves it alone.
- **A long doc type copied into a declaration.** `@param double $price` gave `double $price`, which PHP reads as a
  class name, as the type hint sniffs copied the type in the same pass that `Jumbo.PHP.CanonicalTypes` shortened it.
  `Jumbo.TypeHints.ParameterTypeHint`, `ReturnTypeHint`, and `PropertyTypeHint` now wait while a doc comment has a type
  that `CanonicalTypes` fixes, so the fix gives `float $price`.
- **A class named like a type, in a doc comment.** `Jumbo.PHP.CanonicalTypes` changed `@param Resource $a` to
  `resource`, and an imported `Integer` to `int`, so the import could then be removed as unused. An imported name,
  matched in any case, is left alone, as in a declaration, and so is `Resource` or `Scalar` in PascalCase.
- **Fixes that broke code reading variables by name.** `Jumbo.Functions.RequireArrowFunction` no longer converts a
  closure whose expression calls `compact()`, `extract()`, `get_defined_vars()`, `eval()`, `include`, or `require`,
  which an arrow function can't see the `use` variables through. `Jumbo.NamingConventions.ValidVariableName` no longer
  renames a variable in a function that calls `\compact()`, `\extract()`, or `\get_defined_vars()` fully qualified.
  `Jumbo.Classes.MemberModifiers` no longer makes a private method static when it has an `include`, a `require`, or
  `eval()`, whose code can use `$this`.
- **`?->` fixes that changed what code does.** `Jumbo.ControlStructures.RequireNullSafeObjectOperator` fixed
  `$a !== null ? $a->name : 'none'` to `$a?->name ?? 'none'`, which gives `'none'` where `$a->name` is `null`, and
  `$c->find() !== null ? $c->find()->id : null` to `$c->find()?->id`, which calls `find()` once, not twice. It now
  skips a ternary whose default isn't `null`, and a tested expression with a call.
- **An empty closure converted where an arrow function breaks the code.** The fix turned one in a constant expression,
  such as a constant's value, into an arrow function, which is a fatal error, and one before an operator, as in
  `function () {} instanceof Closure`, into `fn() => null instanceof Closure`, which returns `false`. The first is now
  left alone, and the second goes in parentheses. One with a variable by reference in its `use` list is left alone too,
  as binding it creates the variable.
- **A closure on the right of `|>`.** `Jumbo.Functions.RequireArrowFunction` made `$x |> function ($v) { return $v; }`
  into `$x |> fn($v) => $v`, which is a fatal error. It now adds the parentheses PHP requires.
- **A closure with an attribute.** `Jumbo.Functions.RequireArrowFunction` read any closure with an attribute, or after
  one in the same expression, as an attribute's argument, and left it alone. It's now checked like any other.
- **`Jumbo.PHP.EmbeddedPhp` with an `indent` other than 4.** `OpenTagIndent` let an opening tag be indented 4 spaces
  past the line before it whatever the `indent` property was. It now allows one indent.
- **Code after a file's first opening tag, when the tag is indented by 1 to 3 spaces.** `Jumbo.WhiteSpace.ScopeIndent`
  rounded a tag's indent up to a whole level for every opening tag but the file's first, so code level with a first tag
  indented by one space passed, and the same code in a later block was reported. It now rounds for the first tag too, in
  both standards.
- **Code after an opening tag indented by 1 to 3 spaces.** `Jumbo.PHP.EmbeddedPhp` wanted it level with the tag,
  `Jumbo.WhiteSpace.ScopeIndent` wanted it indented by 4, and phpcbf failed. `EmbeddedPhp` now puts the code at a whole
  number of indents: the tag's indent rounded up, or with markup before the tag, the next whole indent past the line's
  indent. So both give 4 after a tag, or a line of markup, indented by 1 to 3 spaces.
- **`assertSame(null, $a)` was only reported for a `$this->` call.** `Jumbo.PhpUnit.RequireDedicatedAssertions` now
  reports `InvalidAssert` for `self::` and `static::` calls too, as `DedicatedAssertion` already did. The value must be
  the whole first argument, where `assertSame(null ?? $a, $b)` was fixed to code PHP rejects. A call with a comment
  before its second argument is reported but not fixed. The sniff no longer extends
  `PhpCollective.Testing.AssertPrimitives`.
- **A concatenation with a `match` over several lines was reported, and couldn't be fixed.** For `$a . '...' . match
  ($type) {`, with an arm on each line, `Jumbo.Formatting.ExpressionFormat` reported `IncorrectStringFormat`, though
  nothing could be joined. Its fix wrote the `match` on one line, other sniffs split it again, and `phpcbf` failed to
  finish. The same went for a closure or an anonymous class. A string expression with such an operand is now left alone.
- **Two blank lines after a header block broke the file, or couldn't be fixed.** The fixes of `Jumbo.Files.FileHeader`
  and `PhpCollective.WhiteSpace.EmptyLines` together removed every line break. After the opening tag, that left
  `<?phpdeclare(strict_types=1);`, which PHP prints as text. After any other block, the two went round until `phpcbf`
  failed, so a file's only import, when unused, was never removed either. `FileHeader` now removes the blank lines after
  the first itself, in one pass.
- **In a file with markup, every import was reported as unused, and deleted.** With `<?php declare(strict_types=1) ?>`
  on the first line, as PER requires for a file with markup, and the imports in the next PHP block,
  `Jumbo.Namespaces.UnusedUses` reported each import, though it was used, and `phpcbf` removed it. The Slevomat sniff it
  extends loses track of an import after a second `<?php` tag with no `namespace` before it. Such a file is now skipped,
  so an unused import isn't reported there.
- **An anonymous class with attributes was reported, and couldn't be fixed.** For `$a = new`, then `#[Attribute]` and
  `class {` on the next two lines, as PER requires, `Jumbo.Formatting.RequireSingleLineStatement` reported
  `ShouldBeSingleLine`. Its fix joined the lines, `Jumbo.Attributes.AttributeLayout` split them again, and `phpcbf`
  failed to finish, for a wrongly laid out one too. The lines from `new` to `class` are now left to `AttributeLayout`,
  and only the lines before `new` are joined.
- **An attribute with a split argument list crashed `phpcs`.** For an attribute on a class, interface, trait, or enum,
  with its arguments over several lines and one of them too long for its line, `Jumbo.Formatting.ExpressionFormat` read
  on past the attribute to the end of the file, and `phpcs` reported `Internal.Exception`. An expression inside an
  attribute now ends at its comma, or at the attribute's `]`. In Jumbo, a string too long for its line is now split
  there, as it is in a call.
- **A blank line after a comment on the opening brace's line passed.** After `get { // Why.`, or the same on a hook list
  or a block `declare`, `Jumbo.WhiteSpace.BlockBody` didn't report a blank line, though it reported one straight
  after the brace. It now takes a comment that ends the brace's line as part of that line. The fix removes the blank
  line, and keeps the comment.
- **A comment after `case` gave a badly laid out fix.** For `case // Why.` with the condition on the next line,
  `Jumbo.ControlStructures.SwitchDeclaration` added parentheses after the comment, and `Jumbo.WhiteSpace.ScopeIndent`
  indented the body twice. `MultiLineConditionParentheses` now has no fix when a comment is between `case` and the
  condition, and a case's body is indented once past the `case`, not past the line its colon is on.
- **A blank line after a comment on the opening bracket's line passed.** After `foo( // Why.`, a blank line before the
  first argument wasn't reported, though one straight after `foo(` was. The same went for a parameter list, a closure's
  `use` list, and an array. `Jumbo.Functions.FunctionCallLayout`, `Jumbo.Functions.MultiLineFunctionDeclaration`, and
  `Jumbo.Arrays.MultiLineArrayLayout` now take a comment that ends the bracket's line as part of that line, and report
  the blank line, with their usual codes. The fix removes it, and keeps the comment.
- **A one-line `case` condition on the next line was wrapped in parentheses.** For `case`, a line break, then `0:`,
  `Jumbo.ControlStructures.SwitchDeclaration` reported `MultiLineConditionParentheses`, and its fix gave `case (`, `0`,
  and `):` on three lines. A condition on one line that fits on the `case` line is no longer taken for a multi-line
  one. The line break is still reported, as `SpacingAfterCase` or `SpaceBeforeColonCase`, and fixed to `case 0:`. The
  sniff has a new `maxLineLength` setting, default 120, for the fit.
- **A blank line after a call's `(` was reported twice.** `Jumbo.Functions.FunctionCallLayout` reported it as
  `BlankLine`, and the first argument after it as `FirstArgumentPosition`. Jumbo now excludes `FirstArgumentPosition`,
  so it's reported once, as a blank line after a declaration's `(` is.
- **`Jumbo.Formatting.ExpressionFormat` broke before `=` when the value still didn't fit.** `$a = '...';` with a string
  too long for any line was reported as `TooLong`, and the fix moved `= '...';` to the next line, which was still too
  long. The fix no longer moves it, and Jumbo splits the string instead.
- **The header after `<?php declare(strict_types=1) ?>` wasn't checked (breaking).** In a file with markup that starts
  with the first-line declaration, the rest of the header is in the next PHP block, and `Jumbo.Files.FileHeader` only
  checked it for imports after code. It now checks that block's order and blank lines as a PHP file's, so a `declare`
  before the file docblock, or a header with no blank lines between its blocks, is reported. A block with only code
  isn't checked.
- **`strict_types` below the first line, after a PHP block with only a comment.** In a file with markup,
  `<?php /* A template. */ ?>` then `<?php declare(strict_types=1) ?>` passed, as `Jumbo.Files.FileHeader` only looked
  for the declaration in the first PHP block. It's now reported as `StrictTypesNotOnFirstLine`, and fixed. Jumbo also
  reported the same file as having no declaration, and added a second one.
- **`Jumbo.WhiteSpace.ScopeIndent` reported a `match` arm after a split subject.** In `match ($a` then `+ $b) {`, the
  arms were expected two levels in, with the closing brace at none, as an arm was measured from the opening brace's
  line. It's now measured from the line with the `match`'s `(`, so the arms are one level in.

- **`Jumbo.Formatting.RequireSingleLineStatement` joined a ternary's `?` and `:` around a body.** In `$a = $b` then
  `? function () {` and, after the body, `: null;`, the lines around the closure were joined, leaving `?` and `:` inside
  lines, against PER-CS section 6.4. `Jumbo.Formatting.ExpressionFormat` then split them again, so phpcbf never
  finished. A `?`, `?:`, or `:` that starts a line now keeps it, and the code on each side is still joined.

- **`Jumbo.Files.LineLength` skipped long comments.** The Generic sniff it extends skips a line holding only a comment
  whose last word wouldn't fit on a line of its own, meant for a long URL, so no long one-line docblock was reported, as
  its last word is the `*/`. Every long comment line is now reported, as code is, so files may get new reports. A
  `phpcs:` annotation on a line of its own is still skipped.

- **`Jumbo.Classes.ConstantSpacing` reported nothing (breaking).** The Jumbo ruleset excluded its only code, so two
  class constants with no blank line between them passed, where two properties or enum cases are reported. It now
  requires one blank line before a constant with a docblock. A constant without its own docblock may still follow the
  one before it, so related constants can share a docblock, with the new `allowGroups` setting, on by default.

- **`Jumbo.Classes.PropertySpacing` checked nothing in a file ending with a final, readonly or abstract class.** It
  skipped the rest of the file there, as those keywords are property modifiers too. Now it skips only the member on the
  file's last line, so files may get new reports. `EnumCaseSpacing` and `ConstantSpacing` had the same fix.

- **Two spaces after a trait's `use` are reported once.** `PSR12.Traits.UseDeclaration.SpaceAfterUse` is excluded, as
  `Jumbo.WhiteSpace.LanguageConstructSpacing` reports the same space.

- **`ConsistentIndent` no longer reports a line starting with `)` after a closure's `}`**, as in a closure in
  parentheses as an array value.

- **A partly keyed array was reported twice.** `SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed` and
  `Squiz.Arrays.ArrayDeclaration`'s `KeySpecified` or `NoKeySpecified` both reported a multi-line array that mixes keyed
  and unkeyed values. The Squiz codes are excluded again, as they only check a multi-line array.
- **A space after `array` in `array ()` was reported twice.** `Squiz.Arrays.ArrayDeclaration.SpaceAfterKeyword` reported
  the same `array` keyword as `Generic.Arrays.DisallowLongArraySyntax`, which reports every long array. The Squiz code
  is now excluded.
- **Sorting a multi-catch with no variable broke it.** `Jumbo.TypeHints.CompoundType` took the catch's closing
  parenthesis for part of its types, so with `sortTypes` on, `catch (B|A) {` became `catch (A)|B {`, which PHP rejects.
  phpcbf could then crash in `Jumbo.Formatting.ExpressionFormat`, as when Slevomat's `RequireNonCapturingCatch` had
  removed the variable first. The types now end at the parenthesis.
- **A line break between a `catch`'s type and its variable passed.** `Jumbo.ControlStructures.CatchVariableSpacing`
  now reports it, as it reports two spaces, and fixes it to one space. A split multi-catch keeps its line breaks before
  each `|`, with the variable on the last type's line.
- **A leading backslash on a later name in a `use` statement passed (breaking).** `PSR12.Files.ImportStatement` only
  checks a statement's first name, so `use A, \B;` passed. It's replaced by
  `Universal.UseStatements.NoLeadingBackslash`, which reports every name, wherever the statement is in the file, as
  `LeadingBackslashFound`, and removes the backslash. `PSR12.Files.ImportStatement.LeadingSlash` is no longer reported.
- **A trailing comma in a one-line short list in a `foreach` passed.** `Squiz.Arrays.ArrayDeclaration` skips a short
  list after a `foreach`'s `as`, so `foreach ($rows as [$a, $b,])` wasn't reported. `Jumbo.Formatting.TrailingComma`
  now reports it as `Disallowed`, and removes the comma.
- **An argument on a new line after a split closure passed.** `Jumbo.Functions.FunctionCallLayout` read
  `foo(function () {` ... `},` then `$b);` as a call on one line, as did the PSR-2 sniff it extends, so the first
  argument stayed on the call's line. The same went for a `match`. Section 4.7 only exempts a single argument split
  over lines, so the call is now read as split, and fixed to one argument per line.
- **Partial function application (PHP 8.6) crashed checking, and broke code when fixed.** PHP_CodeSniffer reads the
  placeholder in `foo(1, ?)` as a ternary's `?`. `Jumbo.ControlStructures.RequireShortTernaryOperator` then stopped the
  file being checked, and phpcbf failed. `Jumbo.Operators.OperatorSpacing` wanted a space either side of it.
  `Jumbo.Formatting.ExpressionFormat` didn't split a call with one that was too long, or join one that fit.
  `Jumbo.PHP.FunctionCalls` fixed `intval(?)` to `(int) (?)`, which PHP rejects. A placeholder is now read as an
  argument, and `Jumbo.PHP.FunctionCalls` leaves a partial function application alone.
- **phpcbf split the pipe operator on PHP 8.4.** PHP 8.4 reads `|>` as `|` and `>`, so
  `Jumbo.Operators.OperatorSpacing` and `Jumbo.Formatting.ExpressionFormat` fixed `$a |> f(...)` to `$a | > f(...)`,
  which PHP 8.5 rejects. On PHP 8.4, OperatorSpacing now leaves the two alone, and ExpressionFormat skips an expression
  with one. The pipe operator is still only checked when PHP_CodeSniffer runs on PHP 8.5.
- **A nullsafe fix made a closure, which PHP rejects.**
  `SlevomatCodingStandard.ControlStructures.RequireNullSafeObjectOperator` fixed `$a !== null ? $a->b(...) : null` to
  `$a?->b(...)`, and the same with a partial function application, `$a->b(?)`. It's replaced by
  `Jumbo.ControlStructures.RequireNullSafeObjectOperator`, which skips a method call that makes a closure. Update any
  `phpcs:ignore` comments or `<exclude>` rules that name the old codes.
- **A global constant's docblock was read as the file docblock.** `Jumbo.Files.FileHeader` reported a docblock
  before a global `const` as a misplaced file docblock. In Jumbo, which requires that docblock, phpcbf then failed to
  fix the file. A docblock directly before `const`, past any attributes, is now the constant's. So is one before a
  variable, and a docblock with only a tool's annotations, such as PHPStan's or Psalm's, now goes with the line after
  it, as a comment does. The fix no longer puts a blank line between such a docblock and its statement.
- **A closure in a constant expression became an arrow function, which PHP rejects.** PHP 8.5 allows a closure in a
  constant's value, a property's or parameter's default, an attribute's argument, or a static variable's value, but not
  an arrow function. `Jumbo.Functions.RequireArrowFunction` now leaves a closure there alone.
- **An import used only as a typed constant's type was removed.** `Jumbo.Namespaces.UnusedUses` reported the `use` for
  `Handler` in `public const ?Handler NONE = null;` as unused, and its fix broke the constant. Fixed in
  `slevomat/coding-standard` 8.32.0, which is now the minimum version.
- **A line break before a closure, `match` or anonymous class wasn't joined.**
  `Jumbo.Formatting.RequireSingleLineStatement` left `return` then `function () {` on the next line as it was, though
  `return function () {` fits. The body's head now joins the line before it, unless the head is split itself, as a
  signature can be, which its own sniff joins first.
- **A closure converted to an arrow function changed its meaning.**
  `SlevomatCodingStandard.Functions.RequireArrowFunction` converted any closure that only returns, so `function () {
  return 1; } ?? null` became `fn() => 1 ?? null`, a closure using an outer variable it didn't see started capturing it,
  and a bare `return;` became `fn() =>`, which PHP rejects. It's replaced by `Jumbo.Functions.RequireArrowFunction`,
  which only converts a closure where that keeps its meaning, and reports one with a comment the fix would remove
  without fixing it.
- **Strings split because of what followed them.** `Jumbo.Formatting.ExpressionFormat` counted everything after a string
  or expression on its line as text it had to fit, so on a long line it split a short array key, or a string with a
  comment after it, and phpcbf then failed to fix the file. Now only its own text, and punctuation straight after it
  such as `,` or `;`, count.
- **An empty PHP tag on one line.** `Jumbo.PHP.EmbeddedPhp` now reports `<?php ?>` on one line in a file with markup, as
  `Empty`, as it already did for an empty block over several lines. Auto-fixable, by removing it.
- **A comment in `<?php declare(strict_types=1) ?>`.** `Jumbo.Files.FileHeader` reported
  `<?php /* Why. */ declare(strict_types=1) ?>` on the first line of a file with markup as not on the first line.
- **`strict_types` after another declare statement, in a file with markup (breaking).** `Jumbo.Files.FileHeader` only
  read the first declare statement, so it missed `declare(ticks=1);` then `declare(strict_types=1);`.
- **A block declare in the alternative syntax.** `Jumbo.Files.DeclareStatement` reported the `:` of
  `declare(ticks=1):` as a space before the semicolon.

- **A comment at the end of a file header line.** `Jumbo.Files.FileHeader` reported `use A; // Why.`, or a comment
  after a `declare` or `namespace` statement, as missing the blank line after its block, even with one there. Its fix
  moved the comment onto a line of its own, where a `// phpcs:ignore` stopped applying. The comment now counts as part
  of the line it ends.
- **A CRLF line ending after the first line.** `Generic.Files.LineEndings` only checked the file's first line ending,
  so a CRLF after it in a string, a heredoc or markup wasn't reported or fixed, only warned about as mixed line endings.
  The new `Jumbo.Files.LineEndings` replaces it. A file that's all CR or all CRLF is still reported once and
  converted whole. In a file with a mix, each CR is reported: in code it's fixed to LF, in a string's value it becomes
  a `\r` escape, so the value doesn't change, and in markup it isn't fixed. Reference its `InvalidEOLChar` code
  instead of `Generic.Files.LineEndings.InvalidEOLChar`. It has no `eolChar` property, as LF is the only line ending
  PER allows, so a ruleset that sets one gets an error.
- **A comment after the last trait `use`.** `use A; // Why.` as the last thing in a class was reported as missing a
  blank line after it, and `phpcbf` failed, as two fixes undid each other. A comment at the end of the line now belongs
  to the `use`. The check moves from `PSR12.Traits.UseDeclaration.NoBlankLineAfterUse` to
  `Jumbo.Classes.TraitUseLayout.NoBlankLineAfterUse`, so update any reference to the old code.
- **A block that's only part of a `case` body.** `Jumbo.ControlStructures.SwitchDeclaration` reported any block
  straight after a `case` or `default` label, even one followed by more of the body, such as `break`. Now it's only
  reported when the block is the whole body: its `}` is followed by the next label or the switch's `}`. A switch with
  such a block also got no other check from the sniff. It's now a fork of `PSR2.ControlStructures.SwitchDeclaration`, so
  every switch gets every check, and a fall-through into a case that starts with a block is handled too. Two of the
  original's codes are renamed for clarity: `WrongOpener`, for a body wrapped in braces, is now `CaseBodyInBraces`, and
  `WrongOpenercase` and `WrongOpenerdefault`, for a label that ends in `;` instead of `:`, are now `MissingColon`.
- **Problems reported twice.** The space after `function` and before a declaration's `(`, and the layout of an anonymous
  class's argument list, each got a second message, from `Squiz.Functions.FunctionDeclaration` and
  `PSR12.Classes.AnonClassDeclaration`. Those codes are now excluded, as Jumbo's own sniffs report the same problems. So
  are these, each of which another sniff reports. Update any `phpcs:ignore` comments or `<exclude>` rules that name
  them:
  - The space after a modifier: `SlevomatCodingStandard.Classes.PropertyDeclaration`'s `MultipleSpacesBeforeTypeHint`,
    `NoSpaceBeforeNullabilitySymbol` and `MultipleSpacesBeforeNullabilitySymbol`,
    `Squiz.Functions.FunctionDeclarationArgumentSpacing`'s `SpacingAfterVisibility`, `SpacingAfterSetVisibility` and
    `SpacingAfterReadonly`, and `Jumbo.Classes.ClassDeclaration`'s `SpaceBeforeKeyword` and `NewlineBeforeKeyword`.
    `Squiz.WhiteSpace.ScopeKeywordSpacing` reports each.
  - A closing brace indented wrongly: `Jumbo.WhiteSpace.ScopeClosingBrace.Indent` and
    `Jumbo.Files.DeclareStatement.CloseBracketNotAligned`. `Jumbo.WhiteSpace.ScopeIndent` reports each.
  - Two trait conflict statements on a line: `PSR12.Traits.UseDeclaration.ConflictSameLine`.
  - Code before the closing brace of a class or a trait's conflict block, a type written as a keyword, such as `SELF`,
    and code after the first line's opening tag are each reported once, with no code renamed.
- **The `)` that ends a multi-line `case` condition (breaking).** On a line of its own, it passed with any indent.
  `Jumbo.ControlStructures.SwitchDeclaration` now reports it indented further than the `case`, as
  `MultiLineConditionCloserIndent`, as section 5.2's example has it level. Too little was already reported, by
  `Jumbo.WhiteSpace.ScopeIndent`. Auto-fixable.
- **A block in a `case`, with statements after it.** `Jumbo.WhiteSpace.ScopeIndent` reported the block's closing
  brace, and `phpcbf` then left the brace and the statement after it indented wrongly. The brace is no longer checked.
  `Jumbo.ControlStructures.SwitchDeclaration` reports a block only when it's the whole body.
- **A trailing comma with a comment after it, on one line (breaking).** `function a($b, /* Why. */) {}` passed, as did
  the same in a closure's `use` list, an array and a short list, as the comment hid the comma from the sniffs that check
  those lists. `Jumbo.Formatting.TrailingComma` now reports it, as `Disallowed`, and its fix keeps the comment.
- **A comment after a call's trailing comma.** The fix for `foo($a, /* Why. */);` deleted the comment with the comma.
  `Jumbo.Functions.DisallowTrailingCommaInCall` now removes only the comma.
- **An import after markup, in a file that starts with `<?php declare(strict_types=1) ?>` (breaking).**
  `Jumbo.Files.FileHeader` skipped the whole file, so the import passed. It's now reported, as `ImportAfterCode`. When
  no markup or `<?=` block comes first, the header may carry on in the next PHP block, and an import after that block's
  header is reported too, as in any PHP file.
- **A split ternary with `?` or `:` alone on a line (breaking).** A ternary on four or five lines passed, though
  section 6.4 says it takes three. `Jumbo.Operators.OperatorPlacement` now reports it, as `TernaryLayout`, and its
  fix joins the value to its operator's line.
- **Two statements on a line, when the second ends on a later line (breaking).** `$a = 1; foo(` and
  `$a = 1; if ($b) {` passed, as the inherited check only compares the lines of two semicolons.
  `Jumbo.Formatting.DisallowMultipleStatements` now reports the second statement, as `SameLine`, and its fix puts it
  on a new line. A comment after the first statement stays on its line.
- **A file's first statement indented too far.** `Jumbo.WhiteSpace.ConsistentIndent` never checked the first
  statement after the opening tag, so ` $a = 1;` passed with any indent. When that statement was split over lines, the
  correctly indented statement after it was reported instead, and `phpcbf` failed to fix the file. The first statement
  is now reported, as `Incorrect`, and fixed.
- **A heredoc or nowdoc argument indented too little.** In a call split over lines, the fix for an argument's indent
  moved a heredoc's closing marker with its `<<<` line, but not its body, which is a parse error.
  `Jumbo.Functions.FunctionCallLayout` now moves only the `<<<` line, and `Jumbo.Strings.HeredocLayout` moves the
  body and the marker together.
- A bitwise `&` in a parameter's default value, as in `function a(int $flags = A & B)`. In Jumbo,
  `SlevomatCodingStandard.PHP.ReferenceSpacing` read it as a reference and reported the space after it, and `phpcbf`
  then failed to fix the file. `Jumbo.Operators.UnaryOperatorSpacing` replaces that sniff, and skips it.
- A binary `-` after a `--`, as in `$a-- - 1`. In Jumbo, `SlevomatCodingStandard.Operators.NegationOperatorSpacing`
  read it as a negation, and reported the space after it. It's no longer reported.
- **A `do` loop with no braces.** `Jumbo.ControlStructures.ControlStructureEmptyStatement` took the `while` that ends
  `do $i++; while ($i < 10);` for a loop with no body, and its fix replaced the `;` with `{}`, which is a parse error.
  That `while` is now left alone, and `phpcbf` gives `do {`, `$i++;`, `} while ($i < 10);`.
- **An attribute with no space before its target.** `#[Foo]class Demo` was reported by
  `Jumbo.Attributes.AttributeLayout`, but not fixed. It's now moved to its own line, as `#[Foo] class Demo` is.
- **A function body after a split return type.** After a split parameter list, a return type split over lines is
  reported, and can't be fixed. `Jumbo.WhiteSpace.ScopeIndent` also reported the body's first line, though it was
  indented correctly, and its fix indented the body further.
- **A destructuring assignment after a comment.** `Jumbo.Arrays.MultiLineArrayLayout` reported a multi-line
  `[$a, $b] = $c;` that started a statement, when a comment or a docblock was on the line before it.
- **A `case` that falls through to one with a braced body.** `Jumbo.WhiteSpace.ScopeIndent` reported the braced
  `case`, its body and its closing brace as indented too little, when they were right, and `phpcbf` then failed on the
  file. The braces are still reported, by `Jumbo.ControlStructures.SwitchDeclaration`.
- **`phpcs` never finished on some arrays.** An array with a closure, an arrow function, `array()` or a `match` in one
  element, and a value wrapped onto the line after `=>` in a later one, made `phpcs` and `phpcbf` run until killed. With
  Jumbo, so did a condition with an arrow function before a wrapped operator.
- **The fix for `return(new Foo())->bar()` broke the code.** `Jumbo.Classes.ClassInstantiationParentheses` removed the
  parentheses and left `returnnew Foo()->bar()`, a parse error. The same went for `echo`, `print`, `throw` and `yield`.
  The fix now leaves a space. `clone(new Foo())->bar` is no longer reported, as those parentheses hold `clone()`'s
  arguments.
- **A closure as a property's default value.** PHP 8.5 allows `public Closure $handler = static function () { ... };`.
  It was reported as a badly laid out hook list, by `Jumbo.Classes.PropertyHooks`, and `phpcbf` failed on it. It now
  passes.
- **An upper-case `Array(` was reported twice for its case.** `Squiz.Arrays.ArrayDeclaration.NotLowerCase` is no longer
  used, as `Jumbo.PHP.LowerCaseKeyword` reports the same.
- **A chain on a continuation line is indented once past it (breaking).** A split method chain's indent is now
  measured from the line the chain starts on, not the statement's. So a chain in a ternary's branch, as in `? $a` then
  `->b()`, is indented once past `? $a`, where it had to be level with it. `Jumbo.Formatting.MethodChaining` makes
  the check, as `Indent`, and `PEAR.WhiteSpace.ObjectOperatorIndent` is no longer used, so
  `PEAR.WhiteSpace.ObjectOperatorIndent.Incorrect` is now `Jumbo.Formatting.MethodChaining.Indent`. Auto-fixable.
- **A default value wrapped at an operator can be written (breaking).** In a multi-line parameter list,
  `string $name = 'a'` then `. 'b',` was reported whichever way the second line was indented, and `phpcbf` failed on
  it. It's now indented once past its parameter, as any wrapped operator is. A parameter's own indent is still
  checked, with the code `Jumbo.Functions.MultiLineFunctionDeclaration.ParameterIndent`, which replaces `Indent`.
- **`require (...)` and `include (...)` aren't read as calls (breaking).** `Jumbo.Functions.FunctionCallLayout` reported
  the space in `include ($a ? 'x' : 'y') . '.php';`, and the fix removed it. They're language constructs, and Jumbo
  still requires `require $file;`, with no parentheses and one space, through its own sniffs.
- **A call on one line beside a split chain is left alone.** `Jumbo.Formatting.MethodChaining` took every `->` in a
  statement as one chain, so in `$a->isValid()` then `&& $b` then `->check()`, it reported `->isValid()` as the first
  method of a split chain, and the fix moved it. A chain now ends at an operator, a comma or an enclosing bracket.
- **A braced `case` body before a `default` no longer stops the run.** `Jumbo.ControlStructures.SwitchDeclaration`
  crashed on some `switch` statements with a `case` body wrapped in braces, so the rest of the file wasn't checked,
  and `phpcbf` could end with a fatal error. The braces are now reported, as `CaseBodyInBraces`, without the crash,
  and fixed by removing them.
- **A braced `case` body before another label no longer hangs.** `phpcs` never finished on a `switch` whose braced
  `case` body's `}` shared a line with the next `case` or `default`, as in `} default:`, and `phpcbf` could reach
  that state from other code. `Jumbo.WhiteSpace.ScopeIndent` now gets through it, so the braces are reported.
- **An acronym check for every name but an upper-case constant (breaking).** `Jumbo.NamingConventions.AcronymCasing`
  skipped a class, interface, trait, enum or enum case with no lower-case letter, such as `class HTTP`. It's now
  reported, as a warning, alongside the PascalCase error. Only a constant in upper case is skipped.
- **Two hooks on a promoted parameter are left alone.** `phpcbf` split `{ get => 'a'; set => ucfirst($value); }` on a
  promoted constructor parameter over lines, though `Jumbo.Classes.PropertyHooks` still said to move the property to
  the class body. `Jumbo.Formatting.DisallowMultipleStatements` now skips a promoted parameter's hooks.
- **An upper-case keyword is reported once (breaking).** `IF`, `FUNCTION`, `PUBLIC` and the like got a second error,
  from `Squiz.ControlStructures.LowercaseDeclaration` or `Squiz.Functions.LowercaseFunctionKeywords`. Both are now
  excluded, as `Jumbo.PHP.LowerCaseKeyword` reports the same keywords, so update any `phpcs:ignore` comments or
  `<exclude>` rules that name them.
- **A `->` at the end of a line (breaking).** `$user = $repository->` then `find($id);` passed, as
  `PEAR.WhiteSpace.ObjectOperatorIndent.StartOfLine` skips a statement's first `->`. It's now reported by
  `Jumbo.Formatting.MethodChaining`, as `OperatorAtEndOfLine`, for every `->` and `?->`, and the PEAR code is
  excluded, so update any `phpcs:ignore` comments or `<exclude>` rules that name it. The fix no longer leaves a blank
  line when the operator is alone on its line. Auto-fixable, unless a comment follows the operator.
- **`Jumbo.ControlStructures.CatchVariableSpacing` (breaking).** `catch (Exception  $e)` and `catch (Exception$e)`
  passed. It requires one space between the type and the variable, as `SpaceBeforeVariable`, as PER Coding Style 3.1's
  example shows. Auto-fixable.
- **A hook's closing brace indented too far (breaking).** `Jumbo.WhiteSpace.ScopeIndent` only reported a property
  hook's `}`, or a hook list's, when it was indented too little. One indented too far is now reported, and fixed.
- **A trailing comma in a call through an expression (breaking).** `$handlers[$name](`, `[$object, 'method'](`,
  `$object->{$method}(` and `'strlen'(` weren't checked, so a split argument list with no trailing comma passed, as did
  a comma on one line. `Jumbo.Formatting.TrailingComma` now checks them. Auto-fixable.
- **`new (expression)` with no argument list (breaking).** `new (className())` passed, though PER Coding Style 3.1
  requires the parentheses of an argument list on every instantiation. `Jumbo.Classes.ClassInstantiationParentheses`
  reports it, as `MissingParentheses`, and fixes it to `new (className())()`.
- **A `match` whose subject spans lines.** `match ($this->lookup([` then the argument's lines then `])) {` was reported
  by `Jumbo.ControlStructures.ControlStructureSpacing`, and the fix moved the call onto a line of its own. PER Coding
  Style 3.1 only gives that rule to `if`, `switch`, `while` and `for`, so a multi-line `match` now only has the spaces
  just inside its parentheses checked, as a `foreach` does.
- **A `foreach` split before `as` or `=>` (breaking).** `foreach (` then `$this->items()` then `as $item` on the next
  line was reported, and the fix left that line indented by one space. A line break is now allowed before or after
  either one. The new `Jumbo.ControlStructures.ForEachSpacing` replaces
  `Squiz.ControlStructures.ForEachLoopDeclaration`, so update any `phpcs:ignore` comments or `<exclude>` rules that name
  the old codes. The `=>` of a key in `as ['key' => $value]` is now checked as a list's, by
  `Jumbo.WhiteSpace.ArrowSpacing`.
- **A line wrapped before `::`, or before a `match` arm's `=>`.** After a line ending in `)`,
  `Jumbo.WhiteSpace.ConsistentIndent` reported the wrapped line, and its fix removed the indent. Both now pass.
- **`phpcbf` no longer fails on a split condition that starts with a multi-line array.** In `if (` then `[` on the next
  line, `Jumbo.Arrays.MultiLineArrayLayout` moved the `[` up, and `Jumbo.ControlStructures.ControlStructureSpacing`
  moved it back down. The array may now start the line there, in an `if`, `elseif`, `while`, `switch` or `for`, as PER
  Coding Style 3.1 puts the first condition on the line after the opening parenthesis.
- **`$a =` followed by a multi-line array is fixed to `$a = [`.** `phpcbf` gave `$a` then `= [` on the next line, as
  `Jumbo.Operators.OperatorPlacement` moved the `=` down while `Jumbo.Arrays.MultiLineArrayLayout` moved the `[` up.
  The operator sniff now leaves this case to the array sniff.
- **A half-split type is fixed to one indent.** `Jumbo.TypeHints.CompoundType`'s fix for `int|string` then
  `|float` on the next line now lines the new break up with the `|` that already starts a line.
- **`null` and `?T` on a static property.** `Jumbo.TypeHints.CompoundType` now reports `public static null|int $a` and
  `public static int|null $a`. It read the `static` modifier as part of the type, so both passed.
- **`phpcbf` no longer fails on a closure's `use` on its own line.** With `use` on the line after the parameter list's
  closing parenthesis, two inherited fixes undid each other until `phpcbf` gave up. It's now joined to that line, as
  `) use ($var) {`.
- **A type's case in a `set` hook's parameter (breaking).** `set(INT $value)` passed, though PER Coding Style 3.1
  requires types in lower case. The new `Jumbo.PHP.LowerCaseType` replaces `Generic.PHP.LowerCaseType`, and checks it
  too, so a `phpcs:ignore` for a `Generic.PHP.LowerCaseType` code needs updating. Auto-fixable.
- **A trait alias in an anonymous class passed as an argument.** `Jumbo.NamingConventions.AcronymCasing` skipped an
  alias such as `hello as sayHTTPHello` there, as it took any `as` in parentheses for a `foreach`'s. It's now reported.
- **An attribute on a `readonly` anonymous class.** `Jumbo.Attributes.AttributeLayout` didn't see the class behind
  `readonly`, so `new #[A] readonly class {` was fixed to a layout PER Coding Style 3.1 doesn't allow, which then
  passed. The attributes now go on the lines after `new`, with `readonly class` after them, as for any anonymous class.
- **An import in a file that starts with markup (breaking).** `Jumbo.Files.FileHeader` now reports a `use` import in a
  file with markup before its first `<?php`, as `ImportAfterCode`, as PER Coding Style 3.1 says the header's blocks MUST
  be at the top of the file. Such a file was skipped. Not auto-fixable.
- **One value per line in more arrays (breaking).** `Jumbo.Arrays.MultiLineArrayLayout` now checks a multi-line array
  that mixes keyed and unkeyed values, as in `'a' => 1, 2,`, and one with a single value on the opening bracket's line,
  as in `[1,` then `];`. Neither was reported, though PER Coding Style 3.1 requires the first value on the next line,
  and one value per line. Auto-fixable.
- **A value after an arrow function in a multi-line array.** `Jumbo.Arrays.MultiLineArrayLayout` missed a value on the
  same line as an arrow function before it, as in `fn($x) => $x, 2,`, and an arrow function on the opening bracket's
  line. Both are now reported. Auto-fixable.
- **A closure in a constant's value.** With PHP 8.5's closure in a constant expression, as in
  `const Handler = static function () { $total = 1; ... };`, a variable assigned in the closure was reported as a badly
  named constant, by `Jumbo.NamingConventions.UpperCaseConstantName` and `ValidConstantName`. A constant's name is now
  only looked for outside the value's brackets.
- **A template starting with a PHP tag and a statement.** A file with markup whose only PHP tag is on the first line, as
  in `<?php require 'header.php'; ?>`, was reported by `Jumbo.Files.FileHeader` as `SpacingAfterTagBlock`, and the fix
  split the tag over three lines. It now passes, as PER Coding Style 3.1 lets the tag share its line in a file with
  markup.
- **`phpcbf` no longer breaks a first-class callable split over lines (breaking).**
  `SlevomatCodingStandard.Functions.RequireTrailingCommaInCall` added a comma after the `...` in `foo(` then `...` then
  `)`, a parse error. The new `Jumbo.Functions.RequireTrailingCommaInCall` replaces it, and skips a first-class
  callable, so a `phpcs:ignore` for the Slevomat code needs updating. `Universal.WhiteSpace.FirstClassCallableSpacing`
  now reports the split, as PER Coding Style 3.1 allows no whitespace around the `...`, and fixes it to `foo(...)`.
- **`phpcbf` no longer breaks a `static|null` return type (breaking).** The `?T` fix from
  `SlevomatCodingStandard.TypeHints.DNFTypeHintFormat` changed `static|null` to `?`, a parse error, and `null|static` to
  `?null`. `Jumbo.TypeHints.CompoundType` now makes the `?T` check for every type, as `ShortNullable`, and fixes both
  to `?static`. A `phpcs:ignore` for `SlevomatCodingStandard.TypeHints.DNFTypeHintFormat.RequiredShortNullable` needs
  updating.
- **`Jumbo.WhiteSpace.BlockBody` and a comment before the brace (breaking).** An empty body after a comment, as in
  `function () /* Why. */ {` then `};`, was not reported. It now is, and the fix puts `{}` after a block comment. After
  a `//` or `#` comment, it's reported but not fixed.
- **`Jumbo.ControlStructures.SwitchDeclaration` and the `case` line (breaking).** A blank line straight after a `case`
  or `default` label is reported, as PER Coding Style 3.1's example has none, with the code for code on the label's
  line, `BodyOnNextLineCase` or `BodyOnNextLineDefault`. A comment on the label's line is still allowed. Auto-fixable.
- **`Jumbo.WhiteSpace.ConsistentIndent` checks closures, anonymous classes and `switch` bodies.** A later line
  indented too far in one wasn't reported, in either standard. Auto-fixable.
- **A ternary with a multi-line value.** `Jumbo.Operators.OperatorPlacement` no longer reports a ternary whose value
  or condition is split over lines, with no line break next to `?` or `:`, such as `$a = $b ? [` over several lines to
  `] : [];`. A ternary split at `?` or `:` must still take the three-line form.
- **PHP indented inside markup.** `Jumbo.WhiteSpace.ConsistentIndent` and `Jumbo.WhiteSpace.ScopeIndent` no longer
  report PHP indented to match the HTML around it, and a block's code may be level with its tags or one level past them.
  The indent of `?>` isn't checked, as PER has no rule on it. A body on the line after `<?php if ($a) {` is now measured
  from the tag, so one indented too little is reported too.
- **A `set` hook's parameter type.** `set(int|string $value)` and `set(A&B $value)` were reported as missing the spaces
  that PER Coding Style 3.1 forbids, and `phpcbf` added them. They now pass, and `set(int | string $value)` is reported
  and fixed by `Jumbo.TypeHints.CompoundType`. A split type there is checked as it is elsewhere. `set(?int $value)` no
  longer stops the file being checked, and `set(? int $value)` is reported and fixed. This adds
  `Jumbo.Functions.NullableTypeDeclaration`, in place of PSR-12's sniff, and
  `Jumbo.ControlStructures.RequireShortTernaryOperator`, in place of Slevomat's, so update any `phpcs:ignore` comments
  or `<exclude>` rules that name the old codes.
- **`SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition` replaces our fork (breaking).** Slevomat 8.31.3
  fixes what the fork was for, so the minimum Slevomat version is now 8.31.3, and the fork
  `OceanMoon.PHP.DisallowMultiConstantDefinition` is gone. A comma inside parentheses isn't read as a second constant,
  and the fix keeps the type and modifiers, e.g. `final public const int B = 2;`. Update any `phpcs:ignore` comments or
  `<exclude>` rules that name the old code.
- **The fix for `'make'(new Foo())->bar()` broke the code.** `Jumbo.Classes.ClassInstantiationParentheses` took the
  parentheses of a call through a string or an array, as in `[$factory, 'make'](new Foo())->bar()`, for parentheses around the
  `new`, and its fix removed them, leaving a parse error. They hold the call's arguments, so they're no longer reported.
- **The fix for `declare(ticks=1) {echo 1;}` deleted the `;`.** For a block `declare` on one line with no space before
  its closing brace, `Jumbo.Files.DeclareStatement`'s fix replaced the `;` with the brace's indent, leaving a parse
  error. It now gives `declare(ticks=1) {`, then `echo 1;`, then `}`.
- **A unary `-` or `+` after `!`, `~` or `@`.** `$a = !-$b;` was reported by `Jumbo.Operators.OperatorSpacing` as a
  binary `-` with no space around it, and fixed to `! - $b`. It now passes.
- **A property named `get` or `set` in a short hook.** `{ get => $this->set ; }` was reported by
  `Jumbo.Classes.PropertyHooks`, as `SpaceBeforeSemicolon`, which is for a hook with no body. The name before the `;`
  is now only read as a hook's when it isn't a member's.
- **An upper-case `CASE` or `DEFAULT` was reported twice.** `Jumbo.ControlStructures.SwitchDeclaration`'s
  `caseNotLower` and `defaultNotLower` codes are no longer used, as `Jumbo.PHP.LowerCaseKeyword` reports the same.
- **A line break after `case`, or before its colon, was reported twice.** `Jumbo.Formatting.RequireSingleLineStatement`
  also reported it, as `ShouldBeSingleLine`. It's now left to `Jumbo.ControlStructures.SwitchDeclaration`, which
  reports it as `SpacingAfterCase` or `SpaceBeforeColonCase`.
- **A `case` condition over several lines that fits once joined was reported twice.**
  `Jumbo.ControlStructures.SwitchDeclaration` asked for it to be wrapped in parentheses, as
  `MultiLineConditionParentheses`, while `Jumbo.Formatting.RequireSingleLineStatement` asked for it on one line, and its
  fix joined it. Only the second reports it now.
- **An array argument in a call through an array or a string.** In `$handlers['x'](` or `[$object, 'method'](`, a
  multi-line array argument on a line of its own was reported by `Jumbo.Arrays.MultiLineArrayLayout`, though it's an
  argument in an argument list. One helper now decides whether parentheses hold arguments, for every sniff that asks.
  `Jumbo.Classes.ClassInstantiationParentheses` also reports `(new Foo())->bar()` straight after a block's closing
  brace, which it took for a call.
- A `throw` or `exit` expression in a `case`. `$b = foo() ?? throw new Exception();` in a `case` was reported twice, by
  `Jumbo.ControlStructures.SwitchDeclaration.BreakNotNewLine` and
  `Jumbo.WhiteSpace.ScopeClosingBrace.ContentBefore`, and `phpcbf` failed to fix the file. `BreakNotNewLine` is now
  excluded, and `ScopeClosingBrace` no longer checks a `case` or `default`, which has no braces. A terminating statement
  that shares a line is still reported, once, and the message no longer calls a `break` a closing brace.
- Parentheses around `new` after `include` or `require`. `include (new Foo())->path()` wasn't reported by
  `Jumbo.Classes.ClassInstantiationParentheses`, though `include` and `require` are keywords, so the parentheses only
  group the expression.
- Parentheses after `clone` that hold part of what is cloned. PHP reads `clone($a)->b` as a clone of `$a->b`, so `clone`
  has no parentheses of its own there, but it passed. `Jumbo.PHP.RequireCloneParentheses` now reports it as
  `PartOfOperand`, and fixes it to `clone($a->b)`. `clone($a + $b)->c` becomes `clone(($a + $b)->c)`, and
  `clone(new Foo())->bar` becomes `clone(new Foo()->bar)`.
- A reference assignment written `$x =& $a`. It passed `Jumbo.Operators.OperatorSpacing`, which read `=&` as one
  operator. PHP has no such operator: it's an `=` and a reference `&`, so the `=` needs a space after it. It's now
  reported, and fixed to `$x = & $a`.

---

## [2.2.0] - 2026-08-23

### Removed

- The `tests/*` exclude-pattern on `PSR1.Classes.ClassDeclaration.MultipleClasses`. Every class, interface, trait, and
  enum must now live in its own file, test fixtures included. There are no exceptions for `tests/*` any more. Existing
  multi-class test files should split their extra fixture classes into their own files (e.g. a `tests/Fixtures/`
  subdirectory), matching PSR-4 autoloading expectations.

---

## [2.1.0] - 2026-08-16

### Added

- **`OceanMoon.PHP.DisallowMultiConstantDefinition`**: disallows defining multiple constants in one statement (e.g.
  `const A = 1, B = 2;`), for both class constants and namespace/file-scope constants. A fork of
  `SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition`, which was removed in `2.0.1` because it false-
  positived on a single, valid constant whose value is a multi-argument `new` expression or function call (e.g.
  `const I = new Complex(0, 1);`). The upstream sniff skips commas inside a short array (`[...]`) when scanning for
  constant separators, but not commas inside a parenthesized argument list. This fork adds that missing skip, fixing
  the false positive while still catching genuine multi-constant statements. See the "Custom Sniffs" section in
  `README.md`.
- **`Generic.CodeAnalysis.AssignmentInCondition`**, replacing
  `SlevomatCodingStandard.ControlStructures.AssignmentInCondition` (see Removed): covers `if`, `elseif`, `while`,
  `for` (condition clause only), `switch`, `case`, and `match`, and every assignment operator (`=`, `+=`, `??=`,
  etc.), not just `=` in `if`/`elseif`/`do`-`while`. Confirmed by testing directly: the Slevomat rule doesn't fire at
  all on `while ($item = array_shift($items))`, `for ($i = 0; $x = $items[$i] ?? null; $i++)`, or `if ($y ??= 5)`;
  only the `do`-`while` case overlaps between the two. Reports as a warning rather than an error, but `phpcs` still
  exits non-zero on warnings alone, so this doesn't weaken enforcement in CI.
- **New "Yoda-style Comparisons" section in `README.md`**, explaining why this standard takes no position on Yoda
  conditions (Symfony requires them; WordPress required them but is phasing the requirement out; Drupal explicitly
  disallows them; Laravel actively rewrites them away via Pint; Slevomat disallows them as a readability
  anti-pattern; most other standards don't care) and that `Generic.CodeAnalysis.AssignmentInCondition` addresses the
  actual problem Yoda conditions were meant to solve, without dictating operand order.

### Removed

- `SlevomatCodingStandard.Operators.DisallowEqualOperators`: forcing `===`/`!==` everywhere is incompatible with common
  PHP ecosystem conventions (Drupal, Laravel, and, less strictly, WordPress all permit or rely on loose comparison in
  places), and it actively breaks code that intentionally overloads `==`/`!=` for value equality (e.g.
  `oceanmoon/math-ext`'s `Rational`). Loose vs. strict comparison is now left to the developer's judgment per call
  site.
- `SlevomatCodingStandard.ControlStructures.DisallowYodaComparison`: opinion is genuinely split across the PHP
  ecosystem (see the new README section), so this standard no longer takes a position on Yoda-style comparisons
  either way.
- `SlevomatCodingStandard.ControlStructures.AssignmentInCondition`: replaced by
  `Generic.CodeAnalysis.AssignmentInCondition` (see Added), which covers substantially more cases.
- `SlevomatCodingStandard.Classes.ClassConstantVisibility`: duplicated `PSR12.Properties.ConstantVisibility.NotFound`
  exactly (same trigger condition: a class constant with no explicit visibility keyword), and neither sniff was
  configured to auto-fix, so it added nothing beyond the PSR-12 check already inherited from `PSR12`.

### Changed

- The rule `Generic.Formatting.SpaceAfterCast` had been overridden to have no space between a cast operator and the
  operand (e.g. `(int)$x`). This was reset to the default setting, which includes a space (e.g. `(int) $x`).
- **`OceanMoon.Arrays.ArrayDeclaration` reworked to classify list array elements as "simple" or "complex"**, loosely
  mirroring `OceanMoon\Core\Stringify::stringifyArray()`'s pretty-print logic. Simple elements (scalar literals,
  `null`/`true`/`false`, bare variables, and bare constants) are still eligible for the compact single-line or grid
  formats. Any complex element (nested array, function/method call, `new` expression, arithmetic, enum case access,
  property/static access, or any other expression) now forces one element per line **unconditionally**, even when
  the whole array would otherwise fit on one line. Previously, such lists stayed compact if they fit within the
  line length regardless of content, and only fell back to grid/one-per-line once they didn't. Nested arrays already
  behaved this way; the change is extending the same treatment to every other kind of complex element.

---

## [2.0.1] - 2026-07-07

### Removed

- `SlevomatCodingStandard.Classes.DisallowMultiConstantDefinition`: this sniff is scoped to class constant lists (e.g.
  `public const A = 1, B = 2;`) but misfires on single top-level `const` statements whose value is a `new` expression
  with more than one constructor argument (e.g. `const I = new Complex(0, 1);`), apparently miscounting the comma inside
  the constructor call as a constant-list separator. Removed rather than suppressed, since it produced a false positive
  on a single, valid constant declaration.

---

## [2.0.0] - 2026-06-18

### Changed

- **Renamed package** from `galaxon/coding-standard` to `oceanmoon/coding-standard`: update your `composer.json`
  require accordingly.
- **Renamed sniffs**: all `Galaxon.*` sniff references must be updated to `OceanMoon.*` in `phpcs.xml` and any inline
  `// phpcs:ignore` comments:
  - `Galaxon.Arrays.ArrayDeclaration` → `OceanMoon.Arrays.ArrayDeclaration`
  - `Galaxon.Classes.ClassInstantiationNoBrackets` → `OceanMoon.Classes.ClassInstantiationNoBrackets`
  - `Galaxon.Classes.PropertyDeclaration` → `OceanMoon.Classes.PropertyDeclaration`
  - `Galaxon.WhiteSpace.ScopeIndent` → `OceanMoon.WhiteSpace.ScopeIndent`
- **Renamed PHP namespaces** from `Galaxon\*` to `OceanMoon\*` throughout all source and test files.
- **Moved source tree** from `src/Galaxon/` to `src/OceanMoon/`.
- **Ruleset name** changed from `Galaxon` to `OceanMoon`: update `<rule ref="Galaxon"/>` to `<rule ref="OceanMoon"/>`
  in your `phpcs.xml`.
- `composer.json`: updated author email, homepage, and support URLs to Ocean Moon Software.

---

## [1.2.1] - 2026-04-09

### Changed

- Removed `SlevomatCodingStandard.Commenting.RequireOneLineDocComment` from the ruleset. The sniff was too aggressive in
  collapsing multi-line docblocks that callers preferred to keep expanded.

### Fixed

- **ClassInstantiationNoBracketsSniff**: No longer incorrectly removes parentheses from method/function call argument
  lists containing `new` expressions (e.g. `$obj->add(new Foo())->method()`).

### Documentation

- README: removed `RequireOneLineDocComment` from the sniff list; minor wording fix.

---

## [1.2.0] - 2026-03-30

### Changed

- **Single-line arrays take priority**: any list (without nested arrays) that fits on one line without overflowing the
  maximum line length and without multiline elements now uses single-line format, regardless of content. Function calls
  and `new` expressions no longer force multiline when the array fits on one line. Lists with nested arrays always use
  one-per-line format.
- **Nested arrays excluded from grid format**: lists containing nested arrays that are too long for a single line use
  one-per-line format instead of grid.
- **UseSpacing**: set `linesCountBetweenUseTypes` to 1 for a blank line between different import types (class,
  function, const).
- Excluded `Generic.Files.LineLength.TooLong` warning (replaced by Slevomat's `Files.LineLength.LineTooLong` error).
- Removed `UselessConstantTypeHint` sniff (not needed with `ClassConstantTypeHint`).

### Fixed

- **Array fix bouncing**: fixed infinite loop in PHPCBF when collapsing a multiline list to single line. The trailing
  comma removal and single-line collapse no longer conflict.

### Documentation

- Updated README to reflect single-line priority for all list types.
- Updated array formatting examples and descriptions.

---

## [1.1.1] - 2026-03-03

### Changed

- **Grid format eligibility expanded**: variables, properties, constants, enums, and simple expressions (e.g. grouping
  parentheses) are now eligible for single-line and grid formatting, not just scalar literals.
- **Function/method calls, `new` expressions, and closures always one-per-line**: arrays containing these elements are
  formatted one item per line regardless of total length.
- Updated README to reflect new grid eligibility rules and terminology.

---

## [1.1.0] - 2026-03-01

### Added

- **Grid format** for scalar list arrays too long for a single line, with items arranged in uniformly padded rows.
- **One-per-line format** for non-scalar list arrays: function calls, expressions, etc. always formatted one element
  per line with trailing comma, regardless of length.
- **Unit tests** for all four custom Galaxon sniffs:
  - `Galaxon.Arrays.ArrayDeclaration`: covers scalar lists, grid format, one-per-line, list-of-arrays, associative
    arrays, mixed keyed/unkeyed, and explicit sequential integer keys.
  - `Galaxon.Classes.ClassInstantiationNoBrackets`: covers method calls, property access, nullsafe, constructor args,
    chained calls.
  - `Galaxon.Classes.PropertyDeclaration`: covers hooks, asymmetric visibility, modifier ordering, var keyword,
    underscore warning.
  - `Galaxon.WhiteSpace.ScopeIndent`: covers PHP 8.4 property hook indentation.
- PHPUnit configuration (`phpunit.xml.dist`) and test bootstrap.

### Changed

- `Galaxon.Arrays.ArrayDeclaration` sniff rewritten with format-selection logic: scalar lists use single-line or grid;
  non-scalar lists and associative arrays use one-per-line.
- README updated with documentation for all array formats, links to upstream standard documentation (PSR-12, Generic,
  Squiz, Slevomat), and improved descriptions.

### Fixed

- `Galaxon.Classes.ClassInstantiationNoBrackets` namespace corrected from `dev\Sniffs\Classes` to
  `Galaxon\Sniffs\Classes`.
- Trailing whitespace in `Core\Stringify::stringifyList()` grid format: the last item on each row is no longer padded.

### Removed

- Old manual test fixtures in `tests/` directory (replaced by proper PHPUnit-based unit tests in `src/Galaxon/Tests/`).

---

## [1.0.0] - 2026-01-04

### First Stable Release

This is the first stable release of Galaxon Coding Standard, ready for publication on Packagist.

### Changed

- **composer.json** - Updated for Packagist publication:
  - Added keywords for discoverability
  - Added author information
  - Added homepage and support URLs
  - Improved description

---

## [0.3.0] - 2026-01-02

### Added

- Custom `Galaxon.Arrays.ArrayDeclaration` sniff for consistent array formatting:
  - Simple list arrays: single line if possible, no trailing comma
  - List of arrays: one element per line, trailing comma required
  - Associative arrays: one key-value pair per line, arrows aligned, trailing comma required
- Proper Unicode support using `mb_strlen()` for accurate arrow alignment with multibyte characters

---

## [0.2.0] - 2025-12-09

### Added

- Integrated Slevomat Coding Standard with 89 comprehensive sniffs covering:
  - Arrays (4 sniffs)
  - Attributes (5 sniffs)
  - Classes (18 sniffs)
  - Commenting (6 sniffs)
  - Control Structures (15 sniffs)
  - Exceptions (2 sniffs)
  - Files (1 sniff)
  - Functions (13 sniffs)
  - Namespaces (12 sniffs)
  - Operators (5 sniffs)
  - PHP (5 sniffs)
  - Strings (1 sniff)
  - Type Hints (11 sniffs)
  - Variables (3 sniffs)
- Added Squiz sniffs for variable naming and string quote usage
- Comprehensive README documentation listing all included sniffs with descriptions
- Tests directory structure

### Changed

- Replaced custom `Galaxon.NamingConventions.ValidVariableName` with `Squiz.NamingConventions.ValidVariableName`
- Moved `php_codesniffer` from dev dependencies to runtime dependencies
- Updated README structure:
  - Separated "Custom Sniffs" section for Galaxon-specific sniffs
  - Created dedicated "Variable and Property Naming Convention" section
  - Listed all PSR-12, Squiz, and Slevomat sniffs with concise descriptions
- Renamed ClassInstantiationNoBracketsSniff error code from `UnnecessaryParentheses` to `NewWithUnnecessaryParentheses`
- Updated composer scripts: added `-vp` flags to `fix` command for verbose progress output

### Removed

- Custom `Galaxon.NamingConventions.ValidVariableNameSniff` (moved to \_dev directory)

---

## [0.1.0] - 2025-11-23

### Added

- Initial release
- `Galaxon.NamingConventions.ValidVariableName` sniff - enforces `$lowerCamelCase` variable naming without leading
  underscores
- `Galaxon.Classes.ClassInstantiationNoBrackets` sniff - removes unnecessary parentheses around class instantiation (PHP
  8.4+)
- Extends PSR-12 coding standard
- Auto-registration via `dealerdirect/phpcodesniffer-composer-installer`
