<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the PER rules in the full Jumbo ruleset: what it reports, allows and passes, and sniff properties that can
 * only be set in a ruleset.
 *
 * The per-sniff tests run each sniff alone. These run phpcs and phpcbf as a user would, so they catch conflicts between
 * sniffs. The fixer tests are in RulesetFixerUnitTest, and the tests that a problem two sniffs see is reported once are
 * in RulesetReportedOnceUnitTest. Tests of the extra rules are in RulesetExtraRulesUnitTest.
 */
#[CoversNothing]
class RulesetPerRulesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The fixture directory.
     */
    private const string FIXTURES = __DIR__ . '/Ruleset';

    /**
     * Extra rules that have nothing to do with these tests' snippets.
     */
    private const string EXCLUDE_UNRELATED_SNIFFS = 'Jumbo.Commenting.RequireDocBlock,Squiz.Classes.ClassFileName';

    /**
     * The same, as a phpcs argument.
     */
    private const string EXCLUDE_UNRELATED = '--exclude=' . self::EXCLUDE_UNRELATED_SNIFFS;

    #region Rule tests.

    /**
     * Test that a multi-catch's types split before the `|` pass, as a split union type does, when they're too long for
     * one line. The `|` isn't a binary operator to OperatorPlacement, and the line break before it isn't a space.
     */
    public function testSplitMultiCatchPasses(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            try {
                run();
            } catch (
                TheFirstExceptionWithAVeryLongNameThatNeverFitsOnOneLine
                |TheSecondExceptionWithAVeryLongNameThatNeverFitsOnOneLine $e
            ) {
                report($e);
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame('', trim($result['output']));
    }

    /**
     * Test that several traits in one use statement are reported when the statement has a block.
     */
    public function testSeveralTraitsInUseWithBlockAreReported(): void
    {
        $source = <<<'PHP'
            <?php

            class Example
            {
                use A, B {
                    A::a insteadof B;
                }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('Jumbo.Classes.TraitUseLayout.MultipleTraits', $result['output']);
    }

    /**
     * Test that each comma in a parameter list is checked, including one in an attribute block or a default array, and
     * that each is reported once.
     */
    public function testCommasInParameterListAreReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            function sum(#[Foo,Bar] array $numbers = [1,2 , 3],int $b = 1 , int $c = 2): void {}

            $f = static function (int $a) use ($b,$c , $d): void {};

            PHP;
        $reports = $this->collectReports('Jumbo', ['file' => $source])['file'];
        $commas = array_filter($reports, static fn(string $report): bool => str_contains($report, 'CommaSpacing'));

        $this->assertCount(7, $commas, implode("\n", $reports));
        $this->assertStringNotContainsString('ArgumentSpacing', implode("\n", $reports));
    }

    /**
     * Test that a blank line between two interfaces is allowed, as section 2.3 doesn't forbid one, and that two
     * interfaces on a line are still reported and split, in a list too long for one line. The parent's
     * InterfaceSameLine, which reports both, is excluded in the ruleset.
     */
    public function testBlankLineBetweenInterfacesIsAllowed(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Foo implements
                TheFirstInterfaceWithAVeryLongNameThatNeverFits,

                TheSecondInterfaceWithAVeryLongNameThatNeverFits, TheThirdInterfaceWithAVeryLongNameThatNeverFits
            {
                // ...
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Foo implements
                TheFirstInterfaceWithAVeryLongNameThatNeverFits,

                TheSecondInterfaceWithAVeryLongNameThatNeverFits,
                TheThirdInterfaceWithAVeryLongNameThatNeverFits
            {
                // ...
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $reported = substr_count($result['output'], 'ClassDeclaration.InterfaceNotOnOwnLine');

        $this->assertSame(1, $reported, $result['output']);
        $this->assertStringNotContainsString('InterfaceSameLine', $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a comma inside parentheses in a constant's value isn't read as a second constant, and a real second
     * constant is fixed with its modifiers and type kept. These need Slevomat 8.31.3. A global const with two constants
     * is reported too, which is an extra rule, as section 4.3 is about classes.
     */
    public function testConstantsPerStatement(): void
    {
        $source = <<<'PHP'
            <?php

            const I = new Complex(0, 1);
            const J = 1, K = 2;

            class Holder
            {
                final public const int A = 1, B = 2;
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--standard=Jumbo', '--sniffs=Jumbo.Classes.ConstantDeclaration'];

        try {
            $result = $this->runTool('phpcs', [...$args, '--report=emacs', $file]);
            $this->runTool('phpcbf', [...$args, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($result['output'], 'DisallowedMultiConstantDefinition'), $result['output']);
        foreach ([4, 8] as $line) {
            $pattern = "/:{$line}:\\d+: error - .*DisallowedMultiConstantDefinition/";
            $this->assertMatchesRegularExpression($pattern, $result['output']);
        }

        $this->assertStringContainsString("const J = 1;\nconst K = 2;", $fixed);
        $this->assertStringContainsString("final public const int A = 1;\n    final public const int B = 2;", $fixed);
    }

    /**
     * Test that a template whose first PHP tag shares its line with a statement passes, and isn't changed.
     *
     * Section 3 lets the tag share its line in a file with markup. A PHP file with no markup is still reported. The
     * strict_types declaration is on the first line, as Jumbo requires, so the `require` is in the second tag.
     */
    public function testTemplateFirstLineTagMayShareItsLine(): void
    {
        $template = <<<'PHP'
            <?php declare(strict_types=1) ?>
            <?php require 'header.php'; ?>
            <main>
                <p>Hello</p>
            </main>

            PHP;
        $file = $this->copyToTempFile(null, $template);
        $phpOnly = $this->copyToTempFile(null, "<?php require 'header.php';\n");
        $args = ['-s', '--standard=Jumbo', '--report=emacs'];

        try {
            $result = $this->runTool('phpcs', [...$args, $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $phpOnlyResult = $this->runTool('phpcs', [...$args, '--exclude=Jumbo.Files.DeclareStatement', $phpOnly]);
        } finally {
            unlink($file);
            unlink($phpOnly);
        }

        $this->assertSame(0, $result['exitCode'], $result['output']);
        $this->assertSame($template, $fixed);
        $this->assertStringContainsString('PSR12.Files.OpenTag.NotAlone', $phpOnlyResult['output']);
        $this->assertSame(1, substr_count($phpOnlyResult['output'], ' error - '), $phpOnlyResult['output']);
    }

    /**
     * Test that a file with only PHP that ends with `__halt_compiler();` and its data passes: the data isn't markup,
     * and the parentheses aren't grouping ones.
     */
    public function testHaltCompilerWithDataPasses(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $data = file_get_contents(__FILE__, offset: __COMPILER_HALT_OFFSET__);

            __halt_compiler();
            Some data.

            PHP;

        $this->assertSame([], $this->collectReports('Jumbo', ['file' => $source])['file']);
    }

    /**
     * Test that no blank line after the last trait use statement, when more follows, is reported, and fixed, as section
     * 4.2 requires one. SlevomatCodingStandard.Classes.ClassMemberSpacing, an extra rule, reports the same missing line
     * as one between two members, and the two fixes agree. RulesetExtraRulesUnitTest tests the extra rules for the
     * blank lines between two use statements and after the last.
     */
    public function testBlankLineAfterLastTraitUseIsRequired(): void
    {
        $lastSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Last
            {
                use First;
                public int $a = 1;
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Last
            {
                use First;

                public int $a = 1;
            }

            PHP;
        $last = $this->copyToTempFile(null, $lastSource);
        $args = ['-s', '--standard=Jumbo', self::EXCLUDE_UNRELATED, '--report=emacs'];

        try {
            $lastResult = $this->runTool('phpcs', [...$args, $last]);
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_UNRELATED, $last]);
            $fixed = (string) file_get_contents($last);
        } finally {
            unlink($last);
        }

        $this->assertSame(2, substr_count($lastResult['output'], 'error - '), $lastResult['output']);
        $this->assertStringContainsString('TraitUseLayout.NoBlankLineAfterUse', $lastResult['output']);
        $this->assertStringContainsString(
            'ClassMemberSpacing.IncorrectCountOfBlankLinesBetweenMembers',
            $lastResult['output'],
        );
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a comment at the end of the last trait use's line, with the class's closing brace next, passes, and
     * that phpcbf leaves it alone.
     */
    public function testCommentAfterLastTraitUsePasses(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Single
            {
                use First; // The first.
            }

            class Pair
            {
                use First;
                use Second; /* The second. */
            }

            class Block
            {
                use First {
                    First::a as b;
                } // The block.
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $args = ['--standard=Jumbo', '--exclude=PSR1.Classes.ClassDeclaration,' . self::EXCLUDE_UNRELATED_SNIFFS];

        try {
            $result = $this->runTool('phpcs', [...$args, '-s', '--report=emacs', $file]);
            $fixer = $this->runTool('phpcbf', [...$args, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(0, $result['exitCode'], $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($source, $fixed);
    }

    /**
     * Test that a control structure's body on its opening brace's line is reported, and that an empty body written with
     * a space between the braces isn't taken for one: that's Jumbo.Formatting.EmptyBody's, an extra rule for a control
     * structure, as PER doesn't check an empty one. RulesetExtraRulesUnitTest tests that rule.
     */
    public function testBodyOnOpeningBraceLineIsReported(): void
    {
        $invalidSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            while (next($items)) { }

            if ($first) { run();
            }

            PHP;
        $invalid = $this->copyToTempFile(null, $invalidSource);
        $args = ['-s', '--standard=Jumbo', '--report=emacs'];

        try {
            $invalidResult = $this->runTool('phpcs', [...$args, $invalid]);
        } finally {
            unlink($invalid);
        }

        $this->assertSame(1, substr_count($invalidResult['output'], 'ControlSignature.NewlineAfterOpenBrace'));
        $this->assertSame(1, substr_count($invalidResult['output'], 'EmptyBody.NotAbbreviated'));
    }

    /**
     * Test that a trailing comma after a single argument split over lines is removed, as section 4.7 says that doesn't
     * split the argument list, and that a split list keeps its comma. Both calls are too long for one line.
     */
    public function testNoTrailingCommaAfterSingleArgumentSplitOverLines(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = sum([
                'the first value, which is long enough',
                'the second value, which is long enough',
                'the third value, which is long enough',
                'the fourth value, which is long enough',
            ],);
            $b = sum(
                ['the first value, which is long enough', 'the second value, which is long enough'],
                $thePrecisionToRoundTheSumToWhichIsAlsoLong,
            );

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = sum([
                'the first value, which is long enough',
                'the second value, which is long enough',
                'the third value, which is long enough',
                'the fourth value, which is long enough',
            ]);
            $b = sum(
                ['the first value, which is long enough', 'the second value, which is long enough'],
                $thePrecisionToRoundTheSumToWhichIsAlsoLong,
            );

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(1, substr_count($result['output'], 'DisallowTrailingCommaInCall.DisallowedTrailingComma'));
        $this->assertSame(1, substr_count($result['output'], 'error - '), $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a control structure with no body needs braces, an `else` included, and that the `while` of a `do` loop
     * isn't taken for one.
     */
    public function testStructureWithNoBodyNeedsBraces(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            while (next($items));

            do {
                run();
            } while ($a);

            if ($a) {
                run();
            } else;

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($result['output'], 'ControlStructureEmptyStatement'), $result['output']);
        $this->assertStringContainsString("} else {}\n", $fixed);
        $this->assertMatchesRegularExpression('/while \(next\(\$items\)\) \{\s*\}\n\ndo \{/', $fixed);
        $this->assertStringContainsString("} while (\$a);\n", $fixed);
    }

    /**
     * Test that a loop with no body is fixed to an empty body, `{}`, which then passes, as a loop's header can do the
     * work. An empty `if` is still reported. Generic.CodeAnalysis.EmptyStatement reported the fixed loops.
     */
    public function testLoopWithNoBodyIsFixedToEmptyBodyThatPasses(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            while (next($items));
            for ($i = 0; $i < 3; $i++);
            foreach (gen() as $x);
            do {} while (next($items));
            if ($a) {}

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            while (next($items)) {}
            for ($i = 0; $i < 3; $i++) {}
            foreach (gen() as $x) {}
            do {} while (next($items));
            if ($a) {}

            PHP;
        preg_match_all('/:(\d+):\d+: \w+ - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $this->assertSame($expected, $fixed);
        $this->assertSame(['9 Generic.CodeAnalysis.EmptyStatement.DetectedIf'], $reports, $result['output']);
    }

    /**
     * Test that an attribute block never has a trailing comma, as sections 12.1 and 12.3 mean its list is never split.
     *
     * One after a single attribute whose arguments span lines is reported and removed, and one without passes. A block
     * of several attributes split over lines isn't asked for a comma, as 12.3 already rejects it.
     */
    public function testAttributeTrailingComma(): void
    {
        $source = <<<'PHP'
            <?php

            #[Foo, Bar,]
            function a(): void {}

            #[Foo(
                1,
            ),]
            function b(): void {}

            #[Foo(
                1,
            )]
            function c(): void {}

            #[Foo(
                1,
            ), Bar]
            function d(): void {}

            PHP;
        $expected = <<<'PHP'
            <?php

            #[Foo, Bar]
            function a(): void {}

            #[Foo(
                1,
            )]
            function b(): void {}

            #[Foo(
                1,
            )]
            function c(): void {}

            #[Foo(
                1,
            ), Bar]
            function d(): void {}

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--standard=Jumbo', '--sniffs=Universal.Attributes.TrailingComma'];

        try {
            $result = $this->runTool('phpcs', [...$args, '--report=emacs', $file]);
            $this->runTool('phpcbf', [...$args, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $reported = ['3 ForbiddenSingleLine', '8 ForbiddenSingleAttributeMultiLine'];

        $this->assertSame($reported, $reports, $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that section 12.4's whole example has no blank line or attribute errors, with a blank line before `int $d`.
     */
    public function testSpecAttributesExamplePasses(): void
    {
        $fixture = self::FIXTURES . '/AttributesExample.inc';
        $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $fixture]);

        $this->assertStringNotContainsString('MultiLineFunctionDeclaration', $result['output']);
        $this->assertStringNotContainsString('AttributeLayout', $result['output']);
    }

    /**
     * Test that a line over 120 characters is a warning, not an error, and that the warning over 80 characters is
     * hidden by default, and shown at severity 4, for a comment too, however long its last word.
     */
    public function testLineLengthLimitsAreWarnings(): void
    {
        $fixture = __DIR__ . '/Ruleset/LineLength.inc';
        $args = ['-s', '--standard=Jumbo', '--sniffs=Jumbo.Files.LineLength', '--report=emacs', $fixture];
        $default = $this->runTool('phpcs', $args);
        $severity4 = $this->runTool('phpcs', ['--warning-severity=4', ...$args]);

        $this->assertMatchesRegularExpression('/:16:\d+: warning - .*LineLength\.MaxExceeded/', $default['output']);
        $this->assertStringNotContainsString(' error - ', $default['output']);
        $this->assertStringNotContainsString('LineLength.TooLong', $default['output']);
        foreach ([9, 10, 11, 12] as $line) {
            $pattern = "/:{$line}:\\d+: warning - .*LineLength\\.TooLong/";
            $this->assertMatchesRegularExpression($pattern, $severity4['output']);
        }
    }

    /**
     * Test that setting eolChar on the line endings sniff is an error, as LF is the only line ending section 2.2
     * allows. Generic.Files.LineEndings had the property, and Jumbo.Files.LineEndings doesn't extend it.
     */
    public function testLineEndingsHasNoEolCharProperty(): void
    {
        $ruleset = $this->copyToTempFile(null, <<<'XML'
            <?xml version="1.0"?>
            <ruleset name="EolChar">
                <rule ref="Jumbo.Files.LineEndings">
                    <properties>
                        <property name="eolChar" value="\r\n"/>
                    </properties>
                </rule>
            </ruleset>
            XML, '.xml');
        $file = $this->copyToTempFile(null, "<?php\n\n\$a = 1;\n");

        try {
            $result = $this->runTool('phpcs', ["--standard={$ruleset}", $file]);
        } finally {
            unlink($ruleset);
            unlink($file);
        }

        $this->assertNotSame(0, $result['exitCode']);
        $error = 'Property "eolChar" does not exist on sniff Jumbo.Files.LineEndings';
        $this->assertStringContainsString($error, $result['output']);
    }

    /**
     * Test that a leading backslash on a later name in an import is reported where the file header isn't checked: in a
     * file with more than one namespace, and after other code.
     */
    public function testLeadingBackslashOutsideHeaderIsReported(): void
    {
        $sources = [
            'two namespaces' => [
                <<<'PHP'
                    <?php

                    namespace A {
                        use B\D, \B\E;

                        foo();
                    }

                    namespace C {
                        use B\D, \B\E;

                        bar();
                    }

                    PHP,
                ['4:14', '10:14'],
            ],
            'after code' => [
                <<<'PHP'
                    <?php

                    namespace A;

                    foo();

                    use B\D, \B\E;
                    use const B\X, \B\Y;

                    PHP,
                ['7:10', '8:16'],
            ],
        ];

        foreach ($sources as $name => [$source, $positions]) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            preg_match_all('/:(\d+:\d+): error - .*NoLeadingBackslash\.LeadingBackslashFound/', $result['output'], $m);
            $this->assertSame($positions, $m[1], $name);
        }
    }

    /**
     * Test that strict types are required, which is an extra rule, as PER doesn't require them: a file with no
     * strict_types declaration is reported, and so is one with strict_types=0. It's Jumbo.Files.DeclareStatement's
     * requireStrictTypes setting, which the ruleset turns on.
     */
    public function testStrictTypesAreRequired(): void
    {
        $sources = [
            'no declaration' => ["<?php\n\nnamespace Acme;\n", 'MissingStrictTypes'],
            'strict_types=0' => ["<?php\n\ndeclare(strict_types=0);\n\nnamespace Acme;\n", 'DisabledStrictTypes'],
            'strict_types=0 in a file with markup'
                => ["<?php declare(strict_types=0) ?>\n<html>\n</html>\n", 'DisabledStrictTypes'],
        ];
        foreach ($sources as $name => [$source, $code]) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            $this->assertSame(1, substr_count($result['output'], ' error - '), $name);
            $this->assertStringContainsString("Jumbo.Files.DeclareStatement.{$code}", $result['output'], $name);
        }
    }

    /**
     * Test that a strict_types declaration in a PHP block after one that holds only a comment is reported, in a file
     * with markup, and moved to the first line, without moving the comment.
     */
    public function testStrictTypesInLaterBlockMovesToFirstLine(): void
    {
        $source = <<<'PHP'
            <?php

            /**
             * A template.
             */

            ?>
            <?php declare(strict_types=1) ?>
            <html>
            </html>

            PHP;
        $expected = <<<'PHP'
            <?php declare(strict_types=1) ?>
            <?php

            /**
             * A template.
             */

            ?>
            <html>
            </html>

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $after = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame(1, substr_count($result['output'], ' - '), $result['output']);
        $this->assertStringContainsString(':8:7: error', $result['output']);
        $this->assertStringContainsString('Jumbo.Files.FileHeader.StrictTypesNotOnFirstLine', $result['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame('', trim($after['output']));
    }

    /**
     * Test that a tab is reported in markup and in code, and that phpcbf turns only the one in code into spaces, as the
     * one in markup is output. Generic.WhiteSpace.DisallowTabIndent, which Jumbo excludes, rewrote both.
     */
    public function testTabInMarkupIsReportedButNotFixed(): void
    {
        $source = <<<PHP
            <?php declare(strict_types=1) ?>
            <pre>
            \tline one
            </pre>
            <?php
            if (\$a) {
            \techo 1;
            }
            ?>
            <p>x</p>

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: \w+ - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $code = 'Jumbo.PHP.DisallowInvisibleCharacters.InvisibleCharacter';

        $expected = <<<PHP
            <?php declare(strict_types=1) ?>
            <pre>
            \tline one
            </pre>
            <?php
            if (\$a) {
                echo 1;
            }
            ?>
            <p>x</p>

            PHP;

        $this->assertSame(["3 {$code}", "7 {$code}"], $reports, $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a long or miscased type in a doc comment is made canonical before a native type is copied from it, so
     * `@param double $price` gives `float $price`, not `double $price`, which PHP reads as a class name.
     */
    public function testLongDocTypeIsShortenedBeforeNativeTypeIsCopied(): void
    {
        $sources = [
            'a function' => [
                <<<'PHP'
                    <?php

                    declare(strict_types=1);

                    namespace Acme;

                    /**
                     * Add the sales tax to a price.
                     *
                     * @param double $price The price before tax.
                     * @return Double The price with tax.
                     */
                    function addTax($price)
                    {
                        return $price * 1.1;
                    }

                    PHP,
                'function addTax(float $price): float',
            ],
            'a property' => [
                <<<'PHP'
                    <?php

                    declare(strict_types=1);

                    namespace Acme;

                    /**
                     * A price list.
                     */
                    final class Prices
                    {
                        /**
                         * The tax rate.
                         *
                         * @var double
                         */
                        private $rate = 1.1;
                    }

                    PHP,
                'private float $rate = 1.1;',
            ],
        ];
        foreach ($sources as $name => [$source, $declaration]) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
            } finally {
                unlink($file);
            }

            $this->assertStringContainsString($declaration, $fixed, $name);
            $this->assertStringNotContainsStringIgnoringCase('double', $fixed, $name);
        }
    }

    /**
     * Test that a string whose only problem is its length gets warnings, not an error, as PER Coding Style 3.1, section
     * 2.3, says there "MUST NOT be a hard limit on line length". One written in the wrong form gets an error.
     */
    public function testLongStringIsAWarning(): void
    {
        $words = trim(str_repeat('word ', 30));
        $lines = str_repeat('line\\n', 25);
        $reports = $this->collectReports(
            'Jumbo',
            [
                'too long' => "<?php\n\ndeclare(strict_types=1);\n\n\$message = '{$words}';\n",
                'too long, with line breaks' => "<?php\n\ndeclare(strict_types=1);\n\n\$message = \"{$lines}\";\n",
                'two strings' => "<?php\n\ndeclare(strict_types=1);\n\n\$message = 'word ' . '{$words}';\n",
            ],
        );

        $warnings = ['warning Jumbo.Files.LineLength.MaxExceeded', 'warning Jumbo.Formatting.ExpressionFormat.TooLong'];
        foreach (['too long', 'too long, with line breaks'] as $name) {
            sort($reports[$name]);
            $this->assertSame($warnings, $reports[$name], $name);
        }

        $this->assertContains('error Jumbo.Formatting.ExpressionFormat.IncorrectStringFormat', $reports['two strings']);
    }

    #endregion
}
