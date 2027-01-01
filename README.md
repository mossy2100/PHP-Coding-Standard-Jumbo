# Jumbo Coding Standard for PHP

A PHP_CodeSniffer coding standard for PHP 8.4 and later, developed by Shaun Moss.

**[License](LICENSE)** | **[Changelog](CHANGELOG.md)**

![PHP 8.4](docs/logo_php8_4.png)

---

## Description

Jumbo is a strict, opinionated standard for new or modern PHP 8.4+ code. It follows [PER Coding Style 3.1](https://www.php-fig.org/per/coding-style/),
and adds extra rules for consistency, so there's usually only one way to lay out a piece of code. Code that passes
Jumbo, and code its fixers produce, conforms closely to PER Coding Style 3.1. The spec is unclear or incomplete on many
points, so a few minor exceptions and variations can't be avoided. [PER-CS 3.1 Judgement Calls](docs/JudgementCalls.md) explains them.

It's built on PSR-12, which PER Coding Style extends, and so includes [PSR-1](https://www.php-fig.org/psr/psr-1/), which PER Coding Style requires. No
complete PHP_CodeSniffer standard for PER Coding Style exists at the time of development. PSR-12's sniffs get some PER
rules wrong, such as rejecting an empty body written as `{}`, and don't yet support PHP 8.4 and 8.5 features such as
property hooks and the pipe operator. Jumbo fixes both, using sniffs from PHP_CodeSniffer, Slevomat, PHPCSExtra, and
php-collective where they fit, and custom sniffs where nothing did.

Each sniff's entry in the [Jumbo docs](docs/Index.md) says whether it checks a PER rule or an extra rule.

### How Jumbo differs from PER

These extra rules will report the most in an existing project. `phpcbf` fixes most of the layout, but docblocks and
names are up to you.

- **Docblocks:** [one is required](docs/Commenting.md#jumbocommentingrequiredocblock) on every class, function, method, property, and constant, with a summary that says
  something its name and type don't.
- **Strict types,** if you turn them on: [`declare(strict_types=1)`](docs/Files.md#jumbofilesdeclarestatement) in every file, added by `phpcbf`. They're off by
  default, as they can make working code throw a `TypeError`.
- **Imports:** [every class name is imported](docs/Namespaces.md#jumbonamespacesreferenceusednamesonly), in docblocks too, with one import per statement, sorted.
- **Names:** [`camelCase`](docs/NamingConventions.md#why-camelcase) for variables, parameters, properties, functions, and methods.
- **Layout:** an array, call, signature, or [expression](docs/Formatting.md#jumboformattingexpressionformat) goes on one line if it fits, and is split one way if it doesn't.
  Arrows and assignments aren't lined up.
- **Length:** limits on the length of [functions](docs/Functions.md#slevomatcodingstandardfunctionsfunctionlength), [classes](docs/Classes.md#slevomatcodingstandardclassesclasslength), and [closures](docs/Functions.md#universalfunctiondeclarationsnolongclosures), and on [nesting](docs/CodeAnalysis.md#genericmetricsnestinglevel).

### Why the name "Jumbo"?

It refers to a famous elephant, the elephant being PHP's spirit animal.

---

## Requirements

- PHP ^8.4, tested on PHP 8.4, 8.5, and 8.6
- squizlabs/php_codesniffer ^4.0.5
- slevomat/coding-standard ^8.32.1
- phpcsstandards/phpcsextra ^1.5
- phpcsstandards/phpcsutils ^1.2
- php-collective/code-sniffer ^0.6.10
- dealerdirect/phpcodesniffer-composer-installer ^1.0

---

## Installation

```bash
composer require --dev mossy2100/phpcs-jumbo
```

Composer asks whether to allow the `dealerdirect/phpcodesniffer-composer-installer` plugin. Answer yes, as it registers
Jumbo with PHP_CodeSniffer. Where Composer can't ask, such as in CI, allow the plugin first:

```bash
composer config allow-plugins.dealerdirect/phpcodesniffer-composer-installer true
```

---

## Usage

Create a `phpcs.xml` file in your project root:

```xml
<?xml version="1.0"?>
<ruleset name="My Project">
    <description>Coding standard for my project</description>

    <!-- Memory use grows with the number of files checked -->
    <ini name="memory_limit" value="512M"/>

    <file>src</file>
    <file>tests</file>

    <rule ref="Jumbo"/>
</ruleset>
```

Each `<file>` must exist, so list only the folders your project has. Then run:

```bash
vendor/bin/phpcs        # Check for issues
vendor/bin/phpcbf       # Auto-fix issues
```

Memory use grows with the number of files checked, as some sniffs' helpers cache what they read for every file, so a few
hundred files can pass PHP's default limit of 128M. The `<ini>` line above raises it for phpcs only. For a larger
project, raise it further, or pass `-d memory_limit=1G` to `php` when running phpcs.

The default maximum line length is 120, and the default indent is 4 spaces. To change them, see [Changing the Line Length](#changing-the-line-length)
and [Changing the Indent](#changing-the-indent).

---

## Customising

Jumbo is an ordinary PHP_CodeSniffer ruleset, so your `phpcs.xml` can change any part of it. Each sniff's entry lists
its codes and settings. Run `vendor/bin/phpcs -s` to see the code behind each message.

To turn off a sniff, or one of its codes:

```xml
<rule ref="Jumbo">
    <exclude name="SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed"/>
    <exclude name="Jumbo.PHP.AssignmentPlacement.InWhileCondition"/>
</rule>
```

To change a sniff's settings, here to write `[ 1, 2, 3 ]`:

```xml
<rule ref="Jumbo.Arrays.SingleLineArrayWhitespace">
    <properties>
        <property name="spacesAroundBrackets" value="1"/>
    </properties>
</rule>
```

To report a sniff's problems as warnings, not errors:

```xml
<rule ref="SlevomatCodingStandard.Arrays.TrailingArrayComma">
    <type>warning</type>
</rule>
```

To turn on a code the standard excludes:

```xml
<rule ref="Squiz.Arrays.ArrayDeclaration.KeySpecified">
    <severity>5</severity>
</rule>
```

### Changing the Line Length

The default maximum line length is 120, as required by the PER Coding Style. Every sniff that checks or wraps long lines
reads it from a `maxLineLength` setting, so to change it, set `maxLineLength` once, on the whole standard, in your
`phpcs.xml`. PHP_CodeSniffer passes this value to every sniff in the standard that has one. For example, for a line
length of 100:

```xml
<rule ref="Jumbo">
    <properties>
        <property name="maxLineLength" value="100"/>
    </properties>
</rule>
```

See [`Jumbo.Files.LineLength`](docs/Files.md#jumbofileslinelength) for how the limit is reported, and the recommended limit of 80.

### Changing the Indent

The default indent is 4 spaces, as required by the PER Coding Style. Every sniff that measures an indent reads it from
an `indent` setting, so to change it, set `indent` once, on the whole standard, in your `phpcs.xml`. PHP_CodeSniffer
passes it to every sniff in the standard that has one, including the fix that turns a tab into spaces, which puts a tab
stop every `indent` columns. For example, for an indent of 2 spaces:

```xml
<rule ref="Jumbo">
    <properties>
        <property name="indent" value="2"/>
    </properties>
</rule>
```

### Setting the PHP Version

Some sniffs read PHP_CodeSniffer's `php_version` setting to tell which PHP features your code can use. Jumbo sets it to
8.4. To change it, set it in your `phpcs.xml`. For example, for PHP 8.5:

```xml
<config name="php_version" value="80500"/>
```

[`Jumbo.PHP.FunctionCalls`](docs/PHP.md#jumbophpfunctioncalls) then also asks for `array_first()` and `array_last()`.

An older version turns off most of what needs a later one, but not all. For example,
[`Jumbo.Classes.ClassInstantiationParentheses`](docs/Classes.md#jumboclassesclassinstantiationparentheses) still asks for `new Session()->start()`, which needs PHP 8.4.

---

## Included Sniffs

The [index page](docs/Index.md) links to a page for each group of sniffs, such as Arrays or Classes. Each group's page describes every
sniff in it, inherited and custom, with examples, its codes and settings, whether it checks a PER rule or an extra rule,
and the reason for it. The index also covers how Jumbo uses PSR-12.

[PER-CS 3.1 Judgement Calls](docs/JudgementCalls.md) explains how Jumbo reads the points PER Coding Style 3.1 leaves unclear, contradicts, or
leaves out, and why.

---

## Not Checked

These PER rules can't be checked by a sniff, or are read as not applying. See [PER-CS 3.1 Judgement Calls](docs/JudgementCalls.md) for the
reasons.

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
  ["Any Closing Brace"](docs/JudgementCalls.md#any-closing-brace).
- **The pipe operator `|>` on PHP 8.4.** It's only checked when PHP_CodeSniffer runs on PHP 8.5. On PHP 8.4, where `|>`
  is a parse error, PHP_CodeSniffer reads it as `|` and `>`. `Jumbo.Operators.OperatorSpacing` leaves the two alone, and
  `Jumbo.Formatting.ExpressionFormat` skips an expression with one, so a fix doesn't split the operator.

---

## Known Issues

- **A closure in a parameter list (PHP 8.5).** PHP_CodeSniffer 4.0.5 finds no body for a function with a closure as a
  parameter's default value, or in a parameter's attribute, so its `{` isn't checked, and the code in its body is
  misread, as in "Line indented incorrectly". Put the closure in a constant, and use that as the default value.
- **An arrow function with a `throw` or `exit` in a `case` body.** PHP_CodeSniffer 4.0.5 never finishes on
  `$b = fn() => throw new Exception();` directly inside a `case` or `default`, under any standard, as it hangs before
  any sniff runs. Wrap the body in a closure, or move the arrow function out of the `switch`.
- **A backed enum after a partial function application (PHP 8.6).** PHP_CodeSniffer 4.0.5 reads the placeholder in
  `foo(1, ?)` as a ternary's `?`, and pairs it with the next `:` it can't place. In a file with a placeholder before
  `enum Status: string`, that's the enum's colon, so phpcs asks for a space before it, and phpcbf adds one. Put the enum
  in a file of its own, as PSR-1 requires anyway.
- **`final` on a promoted constructor parameter with no visibility (PHP 8.5).** Slevomat 8.32.1's
  [`ClassMemberSpacing`](docs/Classes.md#slevomatcodingstandardclassesclassmemberspacing) takes the parameter in `__construct(final int $cents)` for a class member. If the constructor is the
  class's first member, the sniff crashes, and so does phpcbf. Otherwise, it asks for a blank line before the
  parameter. Add the visibility, as in `final public int $cents`, which Jumbo requires anyway.

---

## Variable and Property Names

Variables, parameters, and properties use `$camelCase`. A leading underscore is an error, except on a variable or
parameter in a class, where it's a warning. PER Coding Style only has a rule for a property's leading underscore; the
rest are extra rules. See [`Jumbo.NamingConventions.ValidVariableName`](docs/NamingConventions.md#jumbonamingconventionsvalidvariablename) for which sniff checks each kind of name, and why
Jumbo uses camelCase.

---

## Yoda-style Comparisons

A **Yoda condition** puts the constant on the left of a comparison (`true === $x` instead of `$x === true`), so an
accidental `=` when `==` was meant becomes a parse error instead of a silent, always-truthy assignment.

Opinion on Yoda conditions is divided:

- [Symfony](https://symfony.com/doc/current/contributing/code/standards.html#structure) requires them.
- WordPress required them, but is [phasing them out](https://make.wordpress.org/core/2022/06/14/upcoming-disallow-assignments-in-conditions-and-remove-the-yoda-condition-requirement-for-php/) in favour of tooling that catches accidental assignments.
- Drupal disallows them, for left-to-right readability. PHP_CodeSniffer has a
  `Generic.ControlStructures.DisallowYodaConditions` sniff for this.
- Laravel doesn't use them, and [Laravel Pint](https://laravel.com/docs/pint) rewrites them to the usual order.
- Slevomat, which this standard borrows from, has a sniff for each order, `DisallowYodaComparison` and
  `RequireYodaComparison`. Neither is included here.

So Jumbo doesn't check operand order. Write comparisons in whichever order reads best to you.

Jumbo includes [`Jumbo.PHP.AssignmentPlacement`](docs/PHP.md#jumbophpassignmentplacement), which flags assignments in `if`, `elseif`, `while`, `for`, `switch`,
`case`, and `match` conditions. That solves the problem Yoda conditions were meant to solve, without dictating operand
order. It's an extra rule, as PER has no such rule. IDEs such as PhpStorm, and VS Code with Intelephense, flag these
assignments too.

---

## Development and Quality Assurance

This package was developed with [Claude Code](https://claude.com/product/claude-code):

- The author developed the initial concept, designed the rules, and did most of the initial coding.
- Claude Code wrote the tests and most of the documentation.
- Claude Code also assisted with multiple code reviews, which led to bug fixes, performance improvements, and other
  refinements.

The code is checked with:

- [PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer/), for the Jumbo coding standard
- [PHPStan](https://phpstan.org/), at level 9
- [PHPUnit](https://phpunit.de/index.html), with a unit test for each custom sniff

---

## License

MIT License - see [LICENSE](LICENSE) for details.

---

## Support

- **Issues**: https://github.com/mossy2100/PHP-Coding-Standard-Jumbo/issues
- **Examples**: The [`phpcs.xml` in Mossy2100 Core](https://github.com/mossy2100/PHP-Core/blob/main/phpcs.xml), and in the other Mossy2100 packages

---

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for version history and changes.
