# PERCS31 and Jumbo Coding Standards for PHP

Two PHP_CodeSniffer coding standards for PHP 8.4, developed by Shaun Moss.

**[License](LICENSE)** | **[Changelog](CHANGELOG.md)**

![PHP 8.4](docs/logo_php8_4.png)

---

## Description

Two rulesets are provided, each usable as a PHP_CodeSniffer standard:

- **PERCS31**: [PER Coding Style 3.1](https://www.php-fig.org/per/coding-style/), and nothing more, built on PSR-12. No complete PHP_CodeSniffer standard for PER
  Coding Style existed. See [PERCS31](docs/PERCS31/Index.md).
- **Jumbo**: PERCS31 plus extra rules to improve consistency and support modern PHP 8.4+ code. See [Jumbo](docs/Jumbo/Index.md).

Use PERCS31 to follow PER Coding Style 3.1 exactly, or Jumbo to include the extra rules. [Usage](#usage) shows how to set either.

### Key features of Jumbo

- Follows PER Coding Style 3.1, through PERCS31.
- Enforces `$camelCase` naming for variables, parameters and properties.
- Enforces consistent array formatting: single-line if it fits, otherwise one element per line with a trailing comma. No
  alignment of arrows or assignments, to keep diffs small.
- Enforces correct indentation for property hooks.

### Why the name "Jumbo"?

- Refers to a famous elephant, the elephant being PHP's spirit animal.
- It sounds good.
- Pairs nicely with `Dumbo`, another famous elephant. `Dumbo` will be the `Jumbo` variant for Drupal.

---

## Development and Quality Assurance

This package was developed with [Claude Code](https://claude.com/product/claude-code):

- The author developed the initial concept, designed the rules, and did most of the initial coding.
- Claude Code wrote the tests and most of the documentation.
- Claude Code also assisted with multiple code reviews, which led to bug fixes, performance improvements and other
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

The standard is automatically registered with PHP_CodeSniffer via the `dealerdirect/phpcodesniffer-composer-installer`
plugin.

---

## Usage

Create a `phpcs.xml` file in your project root:

```xml
<?xml version="1.0"?>
<ruleset name="My Project">
    <description>Coding standard for my project</description>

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

To follow PER Coding Style 3.1 without the extra rules, use `<rule ref="PERCS31"/>` instead.

The default maximum line length is 120. To change it, see [Changing the Line Length](#changing-the-line-length).

---

## Customising

PERCS31 and Jumbo are ordinary PHP_CodeSniffer rulesets, so your `phpcs.xml` can change any part of them. Each sniff's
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

The soft line length limit is 120. In PERCS31, two sniffs use it: `Generic.Files.LineLength`, whose
`absoluteLineLimit` holds it, and `PERCS31.Formatting.ExpressionFormat`, whose `maxLineLength` holds it. Set both to
change it.

In Jumbo, ten sniffs check or wrap long lines, and each has its own line-length setting. The Jumbo ruleset sets all ten
from two XML entities, `lineLength` and `lineLengthPlusOne`, at the top of its `ruleset.xml`. An entity only applies
within the file that defines it, so you can't override it from `phpcs.xml`. Set all ten settings instead:

| Sniff                                                            | Property            | Value      |
| ---------------------------------------------------------------- | ------------------- | ---------- |
| `Generic.Files.LineLength`                                       | `absoluteLineLimit` | length     |
| `Jumbo.Classes.RequireSingleLineMethodSignature`                 | `maxLineLength`     | length     |
| `SlevomatCodingStandard.Classes.RequireMultiLineMethodSignature` | `minLineLength`     | length + 1 |
| `Jumbo.ControlStructures.HeaderLayout`                           | `maxLineLength`     | length     |
| `Jumbo.ControlStructures.MatchArmWrapIndent`                     | `maxLineLength`     | length     |
| `PERCS31.Formatting.ExpressionFormat`                            | `maxLineLength`     | length     |
| `Jumbo.Formatting.RequireSingleLineStatement`                    | `maxLineLength`     | length     |
| `Jumbo.Functions.RequireSingleLineSignature`                     | `maxLineLength`     | length     |
| `Jumbo.Classes.RequireSingleLineClassHeader`                     | `maxLineLength`     | length     |
| `PERCS31.TypeHints.CompoundType`                                 | `maxLineLength`     | length     |

If you set only some of them, the fixers can create lines over your limit, or leave lines short that could be joined.

In this example `phpcs.xml`, two entities keep the values in step. XML can't do arithmetic, so the "plus one" value is
set separately:

```xml
<?xml version="1.0"?>
<!DOCTYPE ruleset [
    <!ENTITY lineLength "100">
    <!ENTITY lineLengthPlusOne "101">
]>
<ruleset name="My Project">
    <description>Coding standard for my project</description>

    <file>src</file>
    <file>tests</file>

    <rule ref="Jumbo"/>

    <rule ref="Generic.Files.LineLength">
        <properties>
            <property name="absoluteLineLimit" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.Classes.RequireSingleLineMethodSignature">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="SlevomatCodingStandard.Classes.RequireMultiLineMethodSignature">
        <properties>
            <property name="minLineLength" value="&lineLengthPlusOne;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.ControlStructures.HeaderLayout">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.ControlStructures.MatchArmWrapIndent">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="PERCS31.Formatting.ExpressionFormat">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="PERCS31.TypeHints.CompoundType">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.Formatting.RequireSingleLineStatement">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.Functions.RequireSingleLineSignature">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
    <rule ref="Jumbo.Classes.RequireSingleLineClassHeader">
        <properties>
            <property name="maxLineLength" value="&lineLength;"/>
        </properties>
    </rule>
</ruleset>
```

See [`Generic.Files.LineLength`](docs/PERCS31/Files.md#genericfileslinelength) for how the limit is
reported, and the recommended limit of 80.

---

## Included Sniffs

Each standard has an index page, linking to a page for each group of sniffs, such as Arrays or Classes. Each group's
page describes every sniff in it, inherited and custom, with examples, its codes and settings, and the reason for it.

- [PERCS31](docs/PERCS31/Index.md): the sniffs for PER Coding Style 3.1, how PERCS31 uses PSR-12, and what it doesn't
  check.
- [Jumbo](docs/Jumbo/Index.md): the sniffs Jumbo adds, and what it changes in PERCS31.
- [PER-CS 3.1 Judgement Calls](docs/PERCS31/PER-CS_3.1_Judgement_Calls.md): how PERCS31 reads the points PER Coding
  Style 3.1 leaves unclear, contradicts, or leaves out, and why.

---

## Variable and Property Names

In Jumbo, variables, parameters and properties must use `$camelCase`, with no leading underscore. PERCS31 only checks a
property's leading underscore, as PER Coding Style has no rule for the rest. See
[`Jumbo.NamingConventions.ValidVariableName`](docs/Jumbo/NamingConventions.md#jumbonamingconventionsvalidvariablename)
for which sniff checks each kind of name, and why Jumbo uses camelCase.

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

So neither standard checks operand order. Write comparisons in whichever order reads best to you.

Jumbo includes `Jumbo.PHP.AssignmentPlacement`, which flags assignments in `if`, `elseif`, `while`, `for`, `switch`,
`case` and `match` conditions. That solves the problem Yoda conditions were meant to solve, without dictating
operand order. PERCS31 doesn't include it, as PER has no such rule. IDEs such as PhpStorm, and VS Code with
Intelephense, flag these assignments too.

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
