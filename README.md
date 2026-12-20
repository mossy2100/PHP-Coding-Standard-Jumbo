# Jumbo Coding Standard for PHP

A PHP_CodeSniffer coding standard for PHP 8.4, developed by Shaun Moss.

**[License](LICENSE)** | **[Changelog](CHANGELOG.md)**

![PHP 8.4](docs/logo_php8_4.png)

---

## Description

Jumbo follows [PER Coding Style 3.1](https://www.php-fig.org/per/coding-style/), built on PSR-12, and adds extra rules
to improve consistency and support modern PHP 8.4+ code. Code that passes Jumbo, and code its fixers produce, conforms
to PER Coding Style 3.1. Each sniff's entry in the docs says whether it checks a PER rule or an extra rule. See
[Jumbo](docs/Index.md).

### Key features of Jumbo

- Follows PER Coding Style 3.1.
- Enforces `camelCase` naming for variables, parameters, properties, functions, and methods.
- Enforces consistent array formatting: single-line if it fits, otherwise one element per line with a trailing comma. No
  alignment of arrows or assignments, to keep diffs small.
- Enforces correct indentation for property hooks.

### Why the name "Jumbo"?

It refers to a famous elephant, the elephant being PHP's spirit animal.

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

## Requirements

- PHP ^8.4, tested on PHP 8.4, 8.5, and 8.6
- squizlabs/php_codesniffer ^4.0
- slevomat/coding-standard ^8.32.0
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

Then run:

```bash
vendor/bin/phpcs        # Check for issues
vendor/bin/phpcbf       # Auto-fix issues
```

Memory use grows with the number of files checked, as some sniffs' helpers cache what they read for every file, so a
few hundred files can pass PHP's default limit of 128M. The `<ini>` line above raises it for phpcs only. For a larger
project, raise it further, or pass `-d memory_limit=1G` to `php` when running phpcs.

The default maximum line length is 120, and the default indent is 4 spaces. To change them, see [Changing the Line Length](#changing-the-line-length) and [Changing the Indent](#changing-the-indent).

---

## Customising

Jumbo is an ordinary PHP_CodeSniffer ruleset, so your `phpcs.xml` can change any part of it. Each sniff's
page lists its codes and settings. Run `vendor/bin/phpcs -s` to see the code behind each message.

To turn off a sniff, or one of its codes:

```xml
<rule ref="Jumbo">
    <exclude name="SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed"/>
    <exclude name="Squiz.Arrays.ArrayDeclaration.IndexNoNewline"/>
</rule>
```

To change a sniff's settings, here to write `[ 1, 2, 3 ]`:

```xml
<rule ref="SlevomatCodingStandard.Arrays.SingleLineArrayWhitespace">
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

The default maximum line length is 120, as required by the PER Coding Style. Every sniff that checks or wraps long lines reads it from a
`maxLineLength` setting, so to change it, set `maxLineLength` once, on the whole standard, in your `phpcs.xml`.
PHP_CodeSniffer passes this value to every sniff in the standard that has one. For example, for a line length of 100:

```xml
<rule ref="Jumbo">
    <properties>
        <property name="maxLineLength" value="100"/>
    </properties>
</rule>
```

See [`Jumbo.Files.LineLength`](docs/Files.md#jumbofileslinelength) for how the limit is reported, and the recommended limit of 80.

### Changing the Indent

The default indent is 4 spaces, as required by the PER Coding Style. Every sniff that measures an indent reads it from an `indent`
setting, so to change it, set `indent` once, on the whole standard, in your `phpcs.xml`. PHP_CodeSniffer passes it to
every sniff in the standard that has one. For example, for an indent of 2 spaces:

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
[`Jumbo.Classes.ClassInstantiationParentheses`](docs/Classes.md#jumboclassesclassinstantiationparentheses) still asks for
`new Session()->start()`, which needs PHP 8.4.

---

## Included Sniffs

The [index page](docs/Index.md) links to a page for each group of sniffs, such as Arrays or Classes. Each group's page
describes every sniff in it, inherited and custom, with examples, its codes and settings, whether it checks a PER rule
or an extra rule, and the reason for it. The index also covers how Jumbo uses PSR-12, and what it doesn't check.

[PER-CS 3.1 Judgement Calls](docs/JudgementCalls.md) explains how Jumbo reads the points PER Coding Style 3.1 leaves
unclear, contradicts, or leaves out, and why.

---

## Variable and Property Names

Variables, parameters, and properties must use `$camelCase`, with no leading underscore. PER Coding Style only has a
rule for a property's leading underscore; the rest are extra rules. See
[`Jumbo.NamingConventions.ValidVariableName`](docs/NamingConventions.md#jumbonamingconventionsvalidvariablename) for
which sniff checks each kind of name, and why Jumbo uses camelCase.

---

## Yoda-style Comparisons

A **Yoda condition** puts the constant on the left of a comparison (`true === $x` instead of `$x === true`), so an
accidental `=` when `==` was meant becomes a parse error instead of a silent, always-truthy assignment.

Opinion on Yoda conditions is divided:

- [Symfony](https://symfony.com/doc/current/contributing/code/standards.html#structure) requires them.
- WordPress required them, but is [phasing them out](https://make.wordpress.org/core/2022/06/14/upcoming-disallow-assignments-in-conditions-and-remove-the-yoda-condition-requirement-for-php/) in favour of tooling that catches accidental assignments.
- Drupal disallows them, for left-to-right readability. Its `drupal/coder` ruleset has a [`DisallowYodaConditions`](https://www.drupal.org/project/coding_standards/issues/2372543) sniff.
- Laravel doesn't use them, and [Laravel Pint](https://laravel.com/docs/pint) rewrites them to the usual order.
- Slevomat, which this standard borrows from, disallows them with `DisallowYodaComparison` (not included here).

So Jumbo doesn't check operand order. Write comparisons in whichever order reads best to you.

Jumbo includes `Jumbo.PHP.AssignmentPlacement`, which flags assignments in `if`, `elseif`, `while`, `for`, `switch`,
`case`, and `match` conditions. That solves the problem Yoda conditions were meant to solve, without dictating operand
order. It's an extra rule, as PER has no such rule. IDEs such as PhpStorm, and VS Code with Intelephense, flag
these assignments too.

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
