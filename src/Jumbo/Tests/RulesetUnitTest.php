<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the full Jumbo ruleset.
 *
 * The per-sniff tests run each sniff alone. These run phpcs and phpcbf as a user would, so they catch conflicts between
 * sniffs, such as two fixers undoing each other's changes.
 */
#[CoversNothing]
class RulesetUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The fixture directory.
     */
    private const string FIXTURES = __DIR__ . '/Ruleset';

    /**
     * The option that turns off Squiz.Classes.ClassFileName, for a test that runs Jumbo on a fixture or a temporary
     * file, whose name never matches the class in it.
     */
    private const string EXCLUDE_CLASS_FILE_NAME = '--exclude=Squiz.Classes.ClassFileName';

    #region Full ruleset tests.

    /**
     * Test that code following the standard has no violations.
     */
    public function testGoodFixtureHasNoViolations(): void
    {
        $good = self::FIXTURES . '/Good.inc';
        $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=json', self::EXCLUDE_CLASS_FILE_NAME, $good]);

        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that the bad fixture has violations, so the phpcbf test below has something to fix.
     */
    public function testBadFixtureHasViolations(): void
    {
        $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=json', self::FIXTURES . '/Bad.inc']);

        $this->assertNotSame(0, $result['exitCode']);
    }

    /**
     * Test that phpcbf fixes every violation in the bad fixture, giving exactly the good fixture.
     */
    public function testPhpcbfFixesBadFixtureToGood(): void
    {
        $file = $this->copyToTempFile(self::FIXTURES . '/Bad.inc');

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $this->assertSame(file_get_contents(self::FIXTURES . '/Good.inc'), file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    /**
     * Test that Jumbo.Formatting.ExpressionFormat and the sniffs that check the same lines agree: phpcbf fixes the bad
     * fixture to exactly the good one, without failing to finish, and the good one has no violations.
     *
     * ExpressionFormat works out each new line's indent for the layout it writes, and Jumbo.Operators.OperatorPlacement
     * checks the indent of the layout as it's written. A difference between their rules would leave them undoing each
     * other's fixes. The fixture covers the places where those rules differ:
     * conditions, a foreach header, groups, an argument, an arrow function, a match arm and a ternary.
     */
    public function testExpressionFormatAgreesWithTheOtherSniffs(): void
    {
        $good = self::FIXTURES . '/ExpressionFormatGood.inc';
        $file = $this->copyToTempFile(self::FIXTURES . '/ExpressionFormatBad.inc');

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
            $this->assertSame(file_get_contents($good), file_get_contents($file));
        } finally {
            unlink($file);
        }

        $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_FILE_NAME, $good]);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that Jumbo turns a PHPUnit annotation into its attribute, imported by
     * Jumbo.Namespaces.ReferenceUsedNamesOnly, and a @test annotation into a test prefix.
     */
    public function testPhpUnitAnnotationsBecomeImportedAttributes(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Tests;

            use PHPUnit\Framework\TestCase;

            final class CalculatorTest extends TestCase
            {
                /**
                 * Adds.
                 *
                 * @test
                 * @dataProvider provideCases
                 */
                public function addsNumbers(int $a): void
                {
                    $this->assertSame($a, $a);
                }

                /** @return list<array{int}> */
                public static function provideCases(): array
                {
                    return [[1]];
                }
            }
            PHP);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_FILE_NAME, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString("use PHPUnit\\Framework\\Attributes\\DataProvider;\n", $fixed);
        $expected = <<<'TEXT'
                /**
                 * Adds.
                 */
                #[DataProvider('provideCases')]
                public function testAddsNumbers(int $a): void

            TEXT;
        $this->assertStringContainsString($expected, $fixed);
    }

    /**
     * Test that Jumbo.PHP.DisallowInvisibleCharacters agrees with the tab indent and line ending sniffs, which report
     * some of the same characters: a tab in code becomes spaces to the next tab stop, a carriage return before a line
     * feed is removed, and a tab in a string becomes an escape.
     */
    public function testInvisibleCharacterFixesAgreeWithTheOtherSniffs(): void
    {
        $source = <<<TEXT
            <?php\r
            \r
            declare(strict_types=1);\r
            \r
            function foo(): string\r
            {\r
            \t\$a = 1;\t// One.\r
            \r
            \treturn "x\ty{\$a}";\r
            }\r

            TEXT;
        $expected = <<<TEXT
            <?php

            declare(strict_types=1);

            function foo(): string
            {
                \$a = 1; // One.

                return "x\\ty{\$a}";
            }

            TEXT;
        $file = $this->copyToTempFile(null, $source);

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a tab in a string keeps its value when the sniffs that rewrite strings fix it together: it becomes an
     * escape, never a space, though PHP_CodeSniffer replaces a tab with spaces in each token's content.
     */
    public function testTabInStringKeepsItsValue(): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\n\$a = \"Name:\t\$name\";\n\$b = 'Name:\t' . \$name;\n";
        $expected = "<?php\n\ndeclare(strict_types=1);\n\n\$a = \"Name:\\t{\$name}\";\n\$b = \"Name:\\t{\$name}\";\n";
        $file = $this->copyToTempFile(null, $source);

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that an invisible character in strings that are merged is escaped, with the `$`, `\` or line break beside it
     * escaped too. Jumbo.Formatting.ExpressionFormat merges them, writing only a line break as an escape, and
     * Jumbo.PHP.DisallowInvisibleCharacters escapes the rest on the next pass.
     */
    public function testInvisibleCharacterInMergedStringIsEscaped(): void
    {
        // A nowdoc can't hold a tab that's visible, so each one is written as <TAB>.
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = 'Cost: $5<TAB>each ' . $name;
            $b = 'C:\dir<TAB>' . $name;
            $c = 'two
            lines<TAB>' . $name;

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = "Cost: \$5\teach {$name}";
            $b = "C:\\dir\t{$name}";
            $c = "two\nlines\t{$name}";

            PHP;
        $file = $this->copyToTempFile(null, str_replace('<TAB>', "\t", $source));

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a file containing only PHP is fixed to one opening tag and no closing tag, whatever tags it started
     * with, as PER Coding Style 3.1, section 2.2, says "The closing `?>` tag MUST be omitted from files containing only
     * PHP". Jumbo.Files.ClosingTag joins the blocks, and the sniffs for a file with markup leave it alone, where they
     * and the sniffs for a file of PHP undid one another's fixes until phpcbf failed. Jumbo doesn't require strict
     * types by default, so the declaration isn't added, and the one that starts a file of PHP is kept.
     */
    public function testFileOfOnlyPhpLosesItsClosingTags(): void
    {
        $missing = 'Missing declare(strict_types=1)';
        $cases = [
            "<?= \$a ?>\n" => "echo \$a;\n",
            "<?php echo \$a ?>\n" => "echo \$a;\n",
            "<?= \$a ?>\n<?= \$b ?>\n" => "echo \$a;\necho \$b;\n",
            "<?= \$a; echo \$b ?>\n" => "echo \$a;\necho \$b;\n",
            "<?php if (\$a): ?>\n<?= \$b ?>\n<?php endif ?>\n<?=\$c?>\n" => "if (\$a) {\n    echo \$b;\n}\necho \$c;\n",
        ];

        foreach ($cases as $source => $expected) {
            $this->assertFixedTo("<?php\n\n{$expected}", $source, $missing);
        }

        $this->assertFixedTo(
            "<?php\n\ndeclare(strict_types=1);\n\necho \$a;\n",
            "<?php declare(strict_types=1) ?>\n<?= \$a ?>\n",
        );
        // After a shebang line, the opening tag isn't on the first line, so code may follow it (3).
        $shebang = "#!/usr/bin/env php\n";
        $this->assertFixedTo("{$shebang}<?php echo \$a;\n", "{$shebang}<?= \$a ?>\n", $missing);
    }

    /**
     * Test that white space outside the PHP tags makes a file one with markup, as PHP outputs it: between two blocks,
     * or before the first opening tag. So a closing tag stays, and the file's strict_types declaration goes on its
     * first line.
     *
     * White space after the last closing tag is in RulesetMarkupFixerUnitTest, as that tag is reported without a fix.
     */
    public function testWhiteSpaceOutsidePhpTagsIsMarkup(): void
    {
        $this->assertFixedTo(
            "<?php declare(strict_types=1) ?>\n<?php\n\necho \$a\n?>\n\n<?php\necho \$b;\n",
            "<?php\n\ndeclare(strict_types=1);\n\necho \$a ?>\n\n<?php echo \$b;\n",
        );
        $this->assertFixedTo(
            "\n<?php\n\n\$a = 1;\n",
            "\n<?php\n\n\$a = 1;\n",
            'Missing declare(strict_types=1), which in a file with markup goes on the first line, as in <?php '
                . 'declare(strict_types=1) ?>',
        );
    }

    /**
     * Test that code after an opening tag, or a line of markup, indented by 1 to 3 spaces is indented by 4, where
     * Jumbo.PHP.EmbeddedPhp wanted it level with the tag, Jumbo.WhiteSpace.ScopeIndent wanted it at 4, and phpcbf
     * failed. The tag stays where it is, as the markup's own indent isn't checked.
     */
    public function testCodeAfterOddlyIndentedTagIsIndentedToAWholeLevel(): void
    {
        $header = "<?php declare(strict_types=1) ?>\n<p>x</p>\n";

        $this->assertFixedTo("{$header} <?php\n\n    \$a = 1;\n", "{$header} <?php\n\n\$a = 1;\n");
        $this->assertFixedTo(
            "{$header}  <?php\n    \$a = 1;\n  ?>\n<p>y</p>\n",
            "{$header}  <?php\n  \$a = 1;\n  ?>\n<p>y</p>\n",
        );
        $this->assertFixedTo("{$header} <p><?php\n    \$a = 1;\n ?></p>\n", "{$header} <p><?php\n \$a = 1;\n ?></p>\n");
        $this->assertFixedTo(
            "{$header}   <p><?php\n    \$a = 1;\n   ?></p>\n",
            "{$header}   <p><?php\n   \$a = 1;\n   ?></p>\n",
        );
    }

    /**
     * Test that a file with markup keeps the imports its markup uses, when phpcbf moves its `strict_types` declaration
     * to the first line, which puts the imports in a later PHP block.
     */
    public function testMarkupFileKeepsItsImports(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            use Vendor\Other\Alpha;

            ?>
            <p><?= Alpha::A ?></p>
            <?php
            echo Alpha::B;

            PHP;
        $expected = <<<'PHP'
            <?php declare(strict_types=1) ?>
            <?php

            use Vendor\Other\Alpha;

            ?>
            <p><?= Alpha::A ?></p>
            <?php
            echo Alpha::B;

            PHP;

        $this->assertFixedTo($expected, $source);
    }

    /**
     * Test that Jumbo.Files.FileHeader and Jumbo.WhiteSpace.EmptyLines agree on blank lines after a header block:
     * phpcbf leaves one, after each block.
     */
    public function testSurplusBlankLinesAfterHeaderBlocksAreRemoved(): void
    {
        $source = <<<'PHP'
            <?php


            declare(strict_types=1);


            namespace Vendor\Package;



            use Vendor\Other\Alpha;


            echo Alpha::A;

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            use Vendor\Other\Alpha;

            echo Alpha::A;

            PHP;

        $this->assertFixedTo($expected, $source);
    }

    /**
     * Test that phpcbf removes a file's only import when it's unused, and the blank lines that leaves.
     */
    public function testOnlyImportIsRemovedWhenUnused(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            use Vendor\Other\Alpha;

            $a = 1;

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            $a = 1;

            PHP;

        $this->assertFixedTo($expected, $source);
    }

    /**
     * Test that phpcbf fixes the name of a constructor or destructor that isn't in lower case, and doesn't give it a
     * void return type, which is a fatal error, though it gives one to a method that needs it.
     */
    public function testMiscasedConstructorGetsNoReturnType(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            /**
             * A thing.
             */
            final class Thing
            {
                /**
                 * Constructor.
                 */
                public function __Construct() {}

                /**
                 * Destructor.
                 */
                public function __DESTRUCT() {}

                /**
                 * Run.
                 */
                public function run() {}
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            /**
             * A thing.
             */
            final class Thing
            {
                /**
                 * Constructor.
                 */
                public function __construct() {}

                /**
                 * Destructor.
                 */
                public function __destruct() {}

                /**
                 * Run.
                 */
                public function run(): void {}
            }

            PHP;

        $this->assertFixedTo($expected, $source);
    }

    /**
     * Test that an anonymous class's attributes keep the lines PER Coding Style 3.1, section 8, gives them: "they MUST
     * be placed starting on the next line after the `new` keyword, indented once", and the rest "MUST start on a new
     * line". Jumbo.Formatting.RequireSingleLineStatement doesn't join them, so phpcbf can lay them out.
     */
    public function testAnonymousClassAttributesKeepTheirLines(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $example = new
                #[Attribute]
                class {
                    // ...
                };
            $joined = new #[Attribute] class {
                public int $a = 1;
            };
            $instance = foo(new
            #[Attribute]
            class {});

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $example = new
                #[Attribute]
                class {
                    // ...
                };
            $joined = new
                #[Attribute]
                class {
                    public int $a = 1;
                };
            $instance = foo(new
                #[Attribute]
                class {});

            PHP;

        $this->assertFixedTo($expected, $source);
    }

    /**
     * Test that a closure's attribute blocks are fixed onto lines of their own: an argument list or a list array is
     * split, a named argument's list too, and after other code the blocks and the closure go in parentheses, which a
     * line break after a pair's `=>` or parentheses after `return` don't undo.
     */
    public function testAttributedClosuresAreLaidOut(): void
    {
        $good = self::FIXTURES . '/AttributedClosuresGood.inc';
        $file = $this->copyToTempFile(self::FIXTURES . '/AttributedClosuresBad.inc');

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
            $this->assertSame(file_get_contents($good), file_get_contents($file));
        } finally {
            unlink($file);
        }

        $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', $good]);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that parentheses around a whole value are removed, and that the result settles with the layout sniffs: a
     * value split over lines is joined or split again, and a `case` condition keeps its parentheses only while it's
     * split. Parentheses beside an operator, or around a closure with attributes, are left alone.
     */
    public function testUnnecessaryParenthesesAreRemoved(): void
    {
        $good = self::FIXTURES . '/UnnecessaryParenthesesGood.inc';
        $file = $this->copyToTempFile(self::FIXTURES . '/UnnecessaryParenthesesBad.inc');

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
            $this->assertSame(file_get_contents($good), file_get_contents($file));
        } finally {
            unlink($file);
        }

        $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', $good]);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    #endregion

    /**
     * Assert that phpcbf, with Jumbo, fixes a source to exactly the expected one without failing to finish, and that
     * phpcs then reports nothing for it.
     *
     * For a fixed source with no strict_types declaration, the message phpcs gives with requireStrictTypes on can be
     * given too, so a test can tell whether the file was read as one with markup.
     *
     * @param string $expected The fixed source.
     * @param string $source The source to fix.
     * @param ?string $missingStrictTypes The message for the missing strict_types declaration, if one is expected.
     */
    private function assertFixedTo(string $expected, string $source, ?string $missingStrictTypes = null): void
    {
        $file = $this->copyToTempFile(null, $source);

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_FILE_NAME, $file];
            $result = $this->runTool('phpcs', $args);
            $strictArgs = [
                '-s',
                '--standard=' . __DIR__ . '/Files/RequireStrictTypes/strict.xml',
                '--sniffs=Jumbo.Files.DeclareStatement',
                '--report=emacs',
                $file,
            ];
            $strict = $missingStrictTypes === null ? null : $this->runTool('phpcs', $strictArgs);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
        if ($strict === null) {
            return;
        }

        $this->assertSame(1, substr_count($strict['output'], ' error - '), $strict['output']);
        $code = 'Jumbo.Files.DeclareStatement.MissingStrictTypes';
        $this->assertStringContainsString(" error - {$missingStrictTypes} ({$code})", $strict['output']);
    }
}
