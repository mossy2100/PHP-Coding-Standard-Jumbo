<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the properties and codes the Jumbo ruleset sets on the sniffs it includes, which can only be set in a
 * ruleset.
 *
 * Like RulesetUnitTest, these run phpcs and phpcbf as a user would.
 */
#[CoversNothing]
class RulesetPropertiesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The fixture directory.
     */
    private const string FIXTURES = __DIR__ . '/Ruleset';

    /**
     * The option that turns off Squiz.Classes.ClassFileName, for a test that runs Jumbo on a temporary file, whose name
     * never matches the class in it.
     */
    private const string EXCLUDE_CLASS_FILE_NAME = '--exclude=Squiz.Classes.ClassFileName';

    #region Configurable property tests.

    /**
     * Test that ScopeIndent's indent property, set in a ruleset, changes the expected indent.
     *
     * ScopeIndent checks the whole file when it reaches the open tag, before any `phpcs:set` comment, so this property
     * can't be set in a sniff test's `.inc` file.
     */
    public function testScopeIndentIndentProperty(): void
    {
        $fixture = self::FIXTURES . '/ScopeIndentTwoSpaces.inc';
        $ruleset = $this->copyToTempFile(null, <<<'XML'
            <?xml version="1.0"?>
            <ruleset name="ScopeIndentTwoSpaces">
                <rule ref="Jumbo.WhiteSpace.ScopeIndent">
                    <properties>
                        <property name="indent" value="2"/>
                    </properties>
                </rule>
            </ruleset>
            XML, '.xml');

        try {
            $twoSpaces = $this->runTool('phpcs', ["--standard={$ruleset}", $fixture]);
            $default = $this->runTool('phpcs', ['--standard=Jumbo', '--sniffs=Jumbo.WhiteSpace.ScopeIndent', $fixture]);
        } finally {
            unlink($ruleset);
        }

        $this->assertSame(0, $twoSpaces['exitCode'], $twoSpaces['output']);
        $this->assertNotSame(0, $default['exitCode']);
    }

    /**
     * Test that an indent property set on the whole standard reaches every sniff that measures an indent, so one
     * setting changes the indent throughout.
     */
    public function testIndentPropertyOnTheStandard(): void
    {
        $fixture = self::FIXTURES . '/JumboTwoSpaces.inc';
        $ruleset = $this->copyToTempFile(null, <<<'XML'
            <?xml version="1.0"?>
            <ruleset name="JumboTwoSpaces">
                <rule ref="Jumbo">
                    <properties>
                        <property name="indent" value="2"/>
                    </properties>
                </rule>
            </ruleset>
            XML, '.xml');

        try {
            $twoSpaces = $this->runTool('phpcs', ["--standard={$ruleset}", $fixture]);
            $default = $this->runTool('phpcs', ['--standard=Jumbo', $fixture]);
        } finally {
            unlink($ruleset);
        }

        $this->assertSame(0, $twoSpaces['exitCode'], $twoSpaces['output']);
        $this->assertNotSame(0, $default['exitCode']);
    }

    /**
     * Test that LineLength's maxLineLength property, set in a ruleset, changes the line length.
     *
     * LineLength checks the whole file when it reaches the open tag, before any `phpcs:set` comment, so this property
     * can't be set in a sniff test's `.inc` file.
     */
    public function testLineLengthMaxLineLengthProperty(): void
    {
        $fixture = __DIR__ . '/Files/LineLengthUnitTest.inc';
        $ruleset = $this->copyToTempFile(null, <<<'XML'
            <?xml version="1.0"?>
            <ruleset name="LineLengthForty">
                <rule ref="Jumbo.Files.LineLength">
                    <properties>
                        <property name="maxLineLength" value="40"/>
                    </properties>
                </rule>
            </ruleset>
            XML, '.xml');

        try {
            $forty = $this->runTool('phpcs', ['-s', "--standard={$ruleset}", '--report=emacs', $fixture]);
        } finally {
            unlink($ruleset);
        }

        $this->assertMatchesRegularExpression('/:4:\d+: error - .*limit of 40 .*MaxExceeded/', $forty['output']);
    }

    /**
     * Test that a maxLineLength property set on the whole standard reaches every sniff that checks or wraps long lines,
     * so one setting changes the line length throughout.
     *
     * The two fixtures hold the same code, laid out for 80 and for 120. Each is clean at its own line length, and the
     * sniffs that join or split lines report the other.
     */
    public function testMaxLineLengthPropertyOnTheStandard(): void
    {
        $short = self::FIXTURES . '/JumboLineLength80.inc';
        $long = self::FIXTURES . '/JumboLineLength120.inc';
        $ruleset = $this->copyToTempFile(null, <<<'XML'
            <?xml version="1.0"?>
            <ruleset name="JumboLineLength80">
                <rule ref="Jumbo">
                    <properties>
                        <property name="maxLineLength" value="80"/>
                    </properties>
                </rule>
            </ruleset>
            XML, '.xml');

        try {
            $shortAt80 = $this->runTool('phpcs', ['-s', "--standard={$ruleset}", '--report=emacs', $short]);
            $longAt80 = $this->runTool('phpcs', ['-s', "--standard={$ruleset}", '--report=emacs', $long]);
        } finally {
            unlink($ruleset);
        }

        $longAt120 = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $long]);
        $shortAt120 = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $short]);

        $this->assertSame(0, $shortAt80['exitCode'], $shortAt80['output']);
        $this->assertSame(0, $longAt120['exitCode'], $longAt120['output']);
        $split = [
            'Jumbo.Files.LineLength.MaxExceeded',
            'Jumbo.ControlStructures.HeaderLayout.ShouldBeMultiLine',
            'Jumbo.Formatting.ExpressionFormat.TooLong',
            'Jumbo.Functions.FunctionSignatureLayout.ShouldBeMultiLine',
        ];
        foreach ($split as $code) {
            $this->assertStringContainsString($code, $longAt80['output']);
        }

        $joined = [
            'Jumbo.Classes.RequireSingleLineClassHeader.ShouldBeSingleLine',
            'Jumbo.ControlStructures.HeaderLayout.ShouldBeSingleLine',
            'Jumbo.Formatting.ExpressionFormat.ShouldBeSingleLine',
            'Jumbo.Functions.FunctionSignatureLayout.ShouldBeSingleLine',
            'Jumbo.Commenting.DocBlock.OneLine',
        ];
        foreach ($joined as $code) {
            $this->assertStringContainsString($code, $shortAt120['output']);
        }
    }

    /**
     * Test that Jumbo requires self, not static, in a final class, except as a return type. On PHP 8.4, self can't
     * replace a static return type that a parent declares.
     */
    public function testStaticReturnTypeInFinalClassIsAllowed(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            abstract class Base
            {
                abstract public function make(): static;
            }

            final class Child extends Base
            {
                public function make(): static
                {
                    return new static();
                }
            }
            PHP);
        $sniffs = '--sniffs=Universal.CodeAnalysis.StaticInFinalClass';

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('StaticInFinalClass.NewInstance', $result['output']);
        $this->assertStringNotContainsString('StaticInFinalClass.ReturnType', $result['output']);
    }

    /**
     * Test that Jumbo reports a space inside grouping parentheses on one line, but not a line break inside them, which
     * Jumbo.Formatting.ExpressionFormat and Jumbo.Operators.OperatorPlacement check.
     */
    public function testLineBreakInGroupingParenthesesIsAllowed(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            $total = ( $a + $b ) * 2;
            $split = (
                $a
                + $b
            ) * 2;
            PHP);
        $sniffs = '--sniffs=Generic.WhiteSpace.ArbitraryParenthesesSpacing';

        try {
            $result = $this->runTool('phpcs', ['--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($result['output'], "{$file}:3:"), $result['output']);
        $this->assertStringNotContainsString("{$file}:4:", $result['output']);
        $this->assertStringNotContainsString("{$file}:7:", $result['output']);
    }

    /**
     * Test that Jumbo reports a run of spaces in code, but not aligned text in a comment or a doc comment, or the
     * spaces that line up a comment after code.
     */
    public function testDuplicateSpacesInCommentsAreAllowed(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            // Aligned  text  in  a  comment.
            /**
             * @param int    $a  The value.
             */
            function double(int $a): int
            {
                return  $a * 2;    // Lined up.
            }
            PHP);
        $sniffs = '--sniffs=Jumbo.WhiteSpace.DuplicateSpaces';

        try {
            $result = $this->runTool('phpcs', ['--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame(1, substr_count($result['output'], 'Duplicate spaces'), $result['output']);
        $this->assertStringContainsString("{$file}:9:", $result['output']);
    }

    /**
     * Test that Jumbo allows a class of up to 1000 lines of code, where SlevomatCodingStandard.Classes.ClassLength's
     * default is 250.
     */
    public function testClassLengthLimitIs1000Lines(): void
    {
        $class = static fn(int $lines): string => "<?php\n\nfinal class Long\n{\n"
            . implode('', array_map(static fn(int $i): string => "    public int \$p{$i} = 0;\n", range(1, $lines)))
            . "}\n";
        $under = $this->copyToTempFile(null, $class(990));
        $over = $this->copyToTempFile(null, $class(1001));
        $args = ['-s', '--standard=Jumbo', '--sniffs=SlevomatCodingStandard.Classes.ClassLength', '--report=emacs'];

        try {
            $underResult = $this->runTool('phpcs', [...$args, $under]);
            $overResult = $this->runTool('phpcs', [...$args, $over]);
        } finally {
            unlink($under);
            unlink($over);
        }

        $this->assertSame(0, $underResult['exitCode'], $underResult['output']);
        $this->assertStringContainsString('ClassLength.ClassTooLong', $overResult['output']);
    }

    /**
     * Test that extract() is the only function Generic.PHP.ForbiddenFunctions forbids in Jumbo. Its default list of
     * aliases, such as sizeof(), is left to Jumbo.PHP.FunctionCalls.
     */
    public function testExtractIsTheOnlyForbiddenFunction(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            extract($values);
            $count = sizeof($values);
            PHP);
        $sniffs = '--sniffs=Generic.PHP.ForbiddenFunctions';

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame(1, substr_count($result['output'], 'ForbiddenFunctions.Found'), $result['output']);
        $this->assertStringContainsString("{$file}:3:", $result['output']);
    }

    /**
     * Test that Jumbo warns for a closure over 10 lines of code, and reports an error for one over 20, where
     * Universal.FunctionDeclarations.NoLongClosures's defaults are 5 and 8.
     */
    public function testClosureLengthLimitsAre10And20Lines(): void
    {
        $closure = static fn(int $lines): string
            => "<?php\n\n\$run = static function (): void {\n" . str_repeat("    run();\n", $lines) . "};\n";
        $args = ['-s', '--standard=Jumbo', '--sniffs=Universal.FunctionDeclarations.NoLongClosures', '--report=emacs'];
        $results = [];

        foreach ([10, 11, 20, 21] as $lines) {
            $file = $this->copyToTempFile(null, $closure($lines));

            try {
                $results[$lines] = $this->runTool('phpcs', [...$args, $file])['output'];
            } finally {
                unlink($file);
            }
        }

        $this->assertStringNotContainsString('NoLongClosures', $results[10]);
        $this->assertStringContainsString('warning - ', $results[11]);
        $this->assertStringContainsString('warning - ', $results[20]);
        $this->assertStringContainsString('error - ', $results[21]);
    }

    /**
     * Test that an empty catch needs a comment saying why, from Squiz.Commenting.EmptyCatchComment, where any other
     * empty body is Generic.CodeAnalysis.EmptyStatement's.
     */
    public function testEmptyCatchNeedsAComment(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            try {
                run();
            } catch (Exception) {
            }

            try {
                run();
            } catch (Exception) {
                // Nothing to do: the run is optional.
            }

            if ($a) {
            }
            PHP);
        $sniffs = '--sniffs=Generic.CodeAnalysis.EmptyStatement,Squiz.Commenting.EmptyCatchComment';

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/:5:\d+: error - .*EmptyCatchComment\.Missing/', $result['output']);
        $this->assertMatchesRegularExpression('/:14:\d+: error - .*EmptyStatement\.DetectedIf/', $result['output']);
        $this->assertStringNotContainsString('DetectedCatch', $result['output']);
        $this->assertStringNotContainsString(':10:', $result['output']);
    }

    /**
     * Test that a function needs an @throws for each exception it throws itself, from
     * Squiz.Commenting.FunctionCommentThrowTag's Missing code, but may document more, as WrongNumber isn't used.
     */
    public function testThrowsTagIsRequired(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            /**
             * Check a count.
             *
             * @param int $count The count.
             */
            function check(int $count): void
            {
                if ($count < 0) {
                    throw new DomainException('Negative.');
                }
            }

            /**
             * Run a check.
             *
             * @param int $count The count.
             * @throws DomainException If the count is negative.
             * @throws RuntimeException If the check fails.
             */
            function run(int $count): void
            {
                check($count);
                throw new DomainException('Done.');
            }

            PHP);
        $sniffs = '--sniffs=Squiz.Commenting.FunctionCommentThrowTag';

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniffs, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression(
            '/:7:\d+: error - .*FunctionCommentThrowTag\.Missing/',
            $result['output'],
        );
        $this->assertStringNotContainsString('WrongNumber', $result['output']);
        $this->assertSame(1, substr_count($result['output'], 'FunctionCommentThrowTag'), $result['output']);
    }

    /**
     * Test that Jumbo removes a @param, @return or @var that only repeats the native type, and keeps one with a
     * description or a more specific type.
     */
    public function testUselessAnnotationsAreRemoved(): void
    {
        $file = $this->copyToTempFile(null, <<<'PHP'
            <?php

            declare(strict_types=1);

            final class Example
            {
                /**
                 * Bare.
                 *
                 * @param int $a
                 * @param list<int> $b
                 * @return int
                 */
                public function bare(int $a, array $b): int
                {
                    return $a + count($b);
                }

                /**
                 * Described.
                 *
                 * @param int $a The value.
                 * @return int The doubled value.
                 */
                public function described(int $a): int
                {
                    return $a * 2;
                }
            }
            PHP);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_FILE_NAME, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString("     * Bare.\n     *\n     * @param list<int> \$b\n     */", $fixed);
        $this->assertStringContainsString('@param int $a The value.', $fixed);
        $this->assertStringContainsString('@return int The doubled value.', $fixed);
    }

    /**
     * Test that Jumbo allows a function of up to 100 lines of code, where
     * SlevomatCodingStandard.Functions.FunctionLength's default is 20.
     */
    public function testFunctionLengthLimitIs100Lines(): void
    {
        $function = static fn(int $lines): string
            => "<?php\n\nfunction run(): void\n{\n" . str_repeat("    run();\n", $lines) . "}\n";
        $args
            = ['-s', '--standard=Jumbo', '--sniffs=SlevomatCodingStandard.Functions.FunctionLength', '--report=emacs'];
        $under = $this->copyToTempFile(null, $function(100));
        $over = $this->copyToTempFile(null, $function(101));

        try {
            $underResult = $this->runTool('phpcs', [...$args, $under]);
            $overResult = $this->runTool('phpcs', [...$args, $over]);
        } finally {
            unlink($under);
            unlink($over);
        }

        $this->assertSame(0, $underResult['exitCode'], $underResult['output']);
        $this->assertStringContainsString('FunctionLength.FunctionLength', $overResult['output']);
    }

    /**
     * Test that a name in a docblock counts as a use of its import in Jumbo, and that a fully qualified name there is
     * reported, from the searchAnnotations property of Jumbo.Namespaces.UnusedUses and
     * SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly, which is off by default.
     */
    public function testAnnotationsAreSearchedForNames(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            use Vendor\Other\Alpha;

            /**
             * Run.
             *
             * @param Alpha $a The value.
             * @param \Vendor\Other\Beta $b The other value.
             */
            function run(mixed $a, mixed $b): void {}

            PHP;
        $unused = 'Jumbo.Namespaces.UnusedUses';
        $reference = 'SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly';

        $this->assertStringContainsString('UnusedUses.UnusedUse', $this->runSniff($unused, $source, false));
        $this->assertSame('', $this->runSniff($unused, $source, true));
        $this->assertSame('', $this->runSniff($reference, $source, false));
        $this->assertStringContainsString(':13:', $this->runSniff($reference, $source, true));
    }

    /**
     * Test that Jumbo wants a blank line between two enum cases, and between two properties, with no comment, from the
     * minLinesCountBeforeWithoutComment property of Jumbo.Classes.EnumCaseSpacing and Jumbo.Classes.PropertySpacing,
     * which is 0 by default.
     */
    public function testEnumCasesAndPropertiesNeedABlankLineBetweenThem(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            enum Suit
            {
                case Hearts;
                case Spades;
            }

            final class Point
            {
                public int $x = 0;
                public int $y = 0;
            }

            PHP;

        foreach (
            ['Jumbo.Classes.EnumCaseSpacing' => ':7:', 'Jumbo.Classes.PropertySpacing' => ':13:']
            as $sniff => $line
        ) {
            $this->assertSame('', $this->runSniff($sniff, $source, false));
            $this->assertStringContainsString($line, $this->runSniff($sniff, $source, true));
        }
    }

    /**
     * Test that Jumbo leaves where a match arm's lines break to Jumbo.Formatting.ExpressionFormat: the
     * ShouldBeSingleLine and ArrowNotOnOwnLine codes of Jumbo.ControlStructures.MatchArmWrapIndent, which it reports by
     * default, are excluded.
     */
    public function testMatchArmLineBreaksAreExpressionFormats(): void
    {
        $long = str_repeat('a', 60);
        $source
            = "<?php\n\n\$a = match (\$b) {\n    1,\n    2 => 'two',\n    '{$long}1',\n    '{$long}2' => 'long',\n};\n";
        $sniff = 'Jumbo.ControlStructures.MatchArmWrapIndent';
        $default = $this->runSniff($sniff, $source, false);

        $this->assertStringContainsString('MatchArmWrapIndent.ShouldBeSingleLine', $default);
        $this->assertStringContainsString('MatchArmWrapIndent.ArrowNotOnOwnLine', $default);
        $this->assertSame('', $this->runSniff($sniff, $source, true));
    }

    /**
     * Test that Jumbo wants a declaration's attributes in alphabetical order, from the orderAlphabetically property of
     * SlevomatCodingStandard.Attributes.AttributesOrder.
     */
    public function testAttributesAreOrderedAlphabetically(): void
    {
        $sniff = 'SlevomatCodingStandard.Attributes.AttributesOrder';
        $ordered = "<?php\n\n#[Alpha]\n#[Zebra]\nfunction run(): void {}\n";
        $unordered = "<?php\n\n#[Zebra]\n#[Alpha]\nfunction run(): void {}\n";

        $this->assertSame('', $this->runSniff($sniff, $ordered, true));
        $this->assertStringContainsString('AttributesOrder.IncorrectOrder', $this->runSniff($sniff, $unordered, true));
    }

    /**
     * Test that the space after a docblock's star is Jumbo.Commenting.DocBlock's in Jumbo: the SpaceAfterStar code of
     * Squiz.Commenting.DocCommentAlignment, which it reports by default, is excluded.
     */
    public function testSpaceAfterDocBlockStarIsDocBlocks(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            /**
             * Run.
             *
             *  @param int $a The value.
             */
            function run(int $a): void {}

            PHP;
        $sniff = 'Squiz.Commenting.DocCommentAlignment';
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString(
            'DocCommentAlignment.SpaceAfterStar',
            $this->runSniff($sniff, $source, false),
        );
        $this->assertSame('', $this->runSniff($sniff, $source, true));
        $this->assertStringContainsString('Jumbo.Commenting.DocBlock.StarSpacing', $result['output']);
    }

    /**
     * Test that T|null written for ?T is an error in Jumbo, where it's a warning in PERCS31, from the type Jumbo's
     * ruleset sets on the ShortNullable code of Jumbo.TypeHints.CompoundType.
     */
    public function testShortNullableIsAnErrorInJumbo(): void
    {
        $file = $this->copyToTempFile(null, "<?php\n\nfunction run(int|null \$a): void {}\n");
        $args = ['-s', '--sniffs=Jumbo.TypeHints.CompoundType', '--report=emacs', $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args]);
            $percs31 = $this->runTool('phpcs', ['--standard=PERCS31', ...$args]);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/ error - .*CompoundType\.ShortNullable/', $jumbo['output']);
        $this->assertMatchesRegularExpression('/ warning - .*CompoundType\.ShortNullable/', $percs31['output']);
    }

    /**
     * Test that Jumbo.WhiteSpace.ScopeIndent checks the indent of a comment and of a docblock in Jumbo, from its
     * ignoreIndentationTokens property, set to an empty list. By default it holds both, so neither is checked.
     */
    public function testScopeIndentChecksCommentsAndDocBlocks(): void
    {
        $source = <<<'PHP'
            <?php

            function run(): void
            {
                $a = 1;
              // Too little.
              /** @var int $b */
                $b = $a;
            }

            PHP;
        $sniff = 'Jumbo.WhiteSpace.ScopeIndent';
        $jumbo = $this->runSniff($sniff, $source, true);

        $this->assertSame('', $this->runSniff($sniff, $source, false));
        $this->assertMatchesRegularExpression('/:6:\d+: error - .*ScopeIndent\.Incorrect/', $jumbo);
        $this->assertMatchesRegularExpression('/:7:\d+: error - .*ScopeIndent\.Incorrect/', $jumbo);
    }

    /**
     * Test that Jumbo.Files.DeclareStatement, which requires strict types in Jumbo, adds the declaration to a file of
     * only PHP that starts with a short echo tag by making the tag an opening tag and an echo, as the tag can't hold a
     * statement before what it echoes. A file with markup gets the first-line form.
     */
    public function testMissingStrictTypesFixKeepsShortEchoTagWorking(): void
    {
        $cases = [
            "<?= \$a ?>\n" => "<?php\n\ndeclare(strict_types=1);\n\necho \$a ?>\n",
            "<?=\$a?>\n" => "<?php\n\ndeclare(strict_types=1);\n\necho \$a?>\n",
            "<p><?= \$a ?></p>\n" => "<?php declare(strict_types=1) ?>\n<p><?= \$a ?></p>\n",
        ];

        foreach ($cases as $source => $expected) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', '--sniffs=Jumbo.Files.DeclareStatement', $file]);
                $fixed = (string) file_get_contents($file);
            } finally {
                unlink($file);
            }

            $this->assertSame($expected, $fixed);
        }
    }

    /**
     * Test that a closure that only returns passes in PERCS31, which only requires an arrow function for an empty
     * closure, and is an error in Jumbo. Both replace an empty closure whose braces are on separate lines, which
     * Jumbo.Formatting.EmptyBody reports too, and put one after an operator in parentheses.
     */
    public function testClosureThatOnlyReturnsMustBeAnArrowFunctionInJumboOnly(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            $double = static function (int $a): int {
                return $a * 2;
            };
            $nothing = static function () {
            };
            $either = $double ?? static function () {
            };
            $other = $double ?? static function (int $a): int {
                return $a * 3;
            };

            PHP;
        $perFile = $this->copyToTempFile(null, $source);
        $jumboFile = $this->copyToTempFile(null, $source);

        try {
            $per = $this->runTool('phpcs', ['--standard=PERCS31', '-s', '--report=emacs', $perFile])['output'];
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', '-s', '--report=emacs', $jumboFile])['output'];
            $this->runTool('phpcbf', ['--standard=PERCS31', $perFile]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $jumboFile]);
            $perFixed = (string) file_get_contents($perFile);
            $jumboFixed = (string) file_get_contents($jumboFile);
        } finally {
            unlink($perFile);
            unlink($jumboFile);
        }

        $this->assertStringNotContainsString(':7:', $per);
        $this->assertStringContainsString('warning - An empty closure should be replaced with an arrow function', $per);
        $this->assertStringContainsString('error - An empty closure body must be written as {}', $per);
        $this->assertStringContainsString(':7:18: error - Use arrow function.', $jumbo);
        $this->assertStringContainsString("\$double = static function (int \$a): int {\n", $perFixed);
        $this->assertStringContainsString("\$other = \$double ?? static function (int \$a): int {\n", $perFixed);
        $this->assertStringContainsString("\$double = static fn(int \$a): int => \$a * 2;\n", $jumboFixed);
        $this->assertStringContainsString("\$other = \$double ?? (static fn(int \$a): int => \$a * 3);\n", $jumboFixed);

        foreach ([$perFixed, $jumboFixed] as $fixed) {
            $this->assertStringContainsString("\$nothing = static fn() => null;\n", $fixed);
            $this->assertStringContainsString("\$either = \$double ?? (static fn() => null);\n", $fixed);
        }
    }

    #endregion

    /**
     * Run one sniff over a source, as Jumbo sets it or at its defaults, and return what it reports.
     *
     * @param string $sniff The sniff's name.
     * @param string $source The source to check.
     * @param bool $inJumbo True to run the sniff as Jumbo's ruleset sets it, false for its defaults.
     * @return string The messages, one per line, in the emacs report's format, or '' if there are none.
     */
    private function runSniff(string $sniff, string $source, bool $inJumbo): string
    {
        $file = $this->copyToTempFile(null, $source);
        $ruleset = $this->copyToTempFile(
            null,
            "<?xml version=\"1.0\"?>\n<ruleset name=\"OneSniff\">\n    <rule ref=\"{$sniff}\"/>\n</ruleset>\n",
            '.xml',
        );
        $standard = $inJumbo ? ['--standard=Jumbo', "--sniffs={$sniff}"] : ["--standard={$ruleset}"];

        try {
            $result = $this->runTool('phpcs', ['-s', '--report=emacs', ...$standard, $file]);
        } finally {
            unlink($file);
            unlink($ruleset);
        }

        return trim($result['output']);
    }
}
