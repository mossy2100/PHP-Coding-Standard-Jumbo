<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests, with the full Jumbo ruleset, the extra rules Jumbo adds to PER's and the settings its ruleset turns on.
 *
 * Split from RulesetUnitTest, by region, as one class was too long. These run phpcs and phpcbf as a user would.
 */
#[CoversNothing]
class RulesetExtraRulesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The option that turns off Squiz.Classes.ClassFileName, as a temporary file's name never matches the class in it,
     * and Jumbo.Commenting.RequireDocBlock, for a test of other rules on code with no docblocks.
     */
    private const string EXCLUDE_CLASS_FILE_NAME_AND_DOCBLOCK
        = '--exclude=Squiz.Classes.ClassFileName,Jumbo.Commenting.RequireDocBlock';

    #region Tests of the extra rules.

    /**
     * Test that code following PER Coding Style, but not the extra rules, fails Jumbo.
     */
    public function testExtraRulesFixtureFailsJumbo(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Jumbo/Tests/Ruleset/ExtraRules.inc';
        $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', '--report=json', $fixture]);

        $this->assertNotSame(0, $jumbo['exitCode']);
    }

    /**
     * Test that Jumbo reports more than one space around an operator, including before an assignment's `=`, which PER
     * allows.
     */
    public function testOperatorSpacingRequiresExactlyOneSpace(): void
    {
        $source = "<?php\n\n\$total = \$price  +  \$tax;\n\$valid = \$a  &&  \$b;\n\$count  = 1;\n";
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--sniffs=Jumbo.Operators.OperatorSpacing', '--report=emacs', $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args]);
        } finally {
            unlink($file);
        }

        $this->assertSame(5, substr_count($jumbo['output'], 'Jumbo.Operators.OperatorSpacing.Spacing'));
        $this->assertMatchesRegularExpression('/:5:\d+: error - .*SpacingBefore/', $jumbo['output']);
    }

    /**
     * Test that Jumbo reports whitespace after a reference `&` and a spread `...`, and after `+`, `-`, `!`, `~` and
     * `@`, which PER leaves undefined. A spread is reported by Generic.WhiteSpace.SpreadOperatorSpacingAfter. A
     * variadic parameter's `...` is reported once, and a first-class callable's isn't a spread.
     */
    public function testUnaryOperatorSpacingIsCheckedAfterEveryUnaryOperator(): void
    {
        $source = <<<'TEXT'
            <?php

            $a = & $b;
            $c = + $b;
            $d = - $b;
            $e = ! $b;
            $f = ~ $b;
            $g = @ foo();
            $h = foo(... $b);
            $i = fn(int ... $j): array => $j;
            $k = foo(...);

            TEXT;
        $file = $this->copyToTempFile(null, $source);
        $sniffs = 'Jumbo.Operators.UnaryOperatorSpacing,Generic.WhiteSpace.SpreadOperatorSpacingAfter,Squiz.Functions.F'
            . 'unctionDeclarationArgumentSpacing';
        $args = ['-s', "--sniffs={$sniffs}", '--report=emacs', $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args]);
        } finally {
            unlink($file);
        }

        $code = 'Jumbo.Operators.UnaryOperatorSpacing.WhitespaceAfter';

        $spreadCode = 'Generic.WhiteSpace.SpreadOperatorSpacingAfter.TooMuchSpace';

        $this->assertSame(6, substr_count($jumbo['output'], $code), $jumbo['output']);
        $this->assertSame(2, substr_count($jumbo['output'], $spreadCode), $jumbo['output']);
        $this->assertStringNotContainsString('SpacingAfterVariadic', $jumbo['output']);
    }

    /**
     * Test that a foreach or match header split over lines takes the split layout, as PER has no rule for either, but
     * hugs an array that starts it and doesn't fit on a line of its own, as PER forbids a split array's `[` on a line
     * of its own. phpcbf gets there without the array sniff and the header sniffs undoing each other's fixes.
     */
    public function testSplitForeachAndMatchHeadersTakeTheSplitLayoutOrHugAnArray(): void
    {
        $item = "'" . str_repeat('alpha ', 9) . "alpha'";
        $source = <<<TEXT
            <?php

            declare(strict_types=1);

            foreach (
                [
                    {$item},
                    {$item},
                ]
                as \$key => \$item
            ) {
                run();
            }

            \$result = match ([
                {$item},
                {$item},
            ]) {
                1 => 'one',
                default => 'other',
            };

            \$result = match (\$this->lookup([
                {$item},
                {$item},
            ])) {
                1 => 'one',
                default => 'other',
            };

            TEXT;
        $expected = <<<TEXT
            <?php

            declare(strict_types=1);

            foreach ([
                {$item},
                {$item},
            ] as \$key => \$item) {
                run();
            }

            \$result = match ([
                {$item},
                {$item},
            ]) {
                1 => 'one',
                default => 'other',
            };

            \$result = match (
                \$this->lookup([
                    {$item},
                    {$item},
                ])
            ) {
                1 => 'one',
                default => 'other',
            };

            TEXT;
        $file = $this->copyToTempFile(null, $source);
        $ignored = '--exclude=Jumbo.Files.SideEffects';

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $ignored, $file]);
            $fixed = (string) file_get_contents($file);
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $ignored, '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $jumbo['exitCode'], $jumbo['output']);
    }

    /**
     * Test that Jumbo allows no blank line at the start of a function's, method's or closure's body, or at either end
     * of a block declare, a property's hook list or a hook's body, as PER has no rule for any of them.
     */
    public function testBlankLinesAtTheEndsOfABlockAreReported(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\n";
        $source = <<<TEXT
            {$header}class Example
            {
                public string \$name {

                    get {

                        return \$this->name;

                    }

                }

                public function run(): int
                {

                    \$double = static function (int \$x): int {

                        return \$x * 2;
                    };

                    return \$double(1);
                }
            }

            TEXT;
        $expected = <<<TEXT
            {$header}class Example
            {
                public string \$name {
                    get {
                        return \$this->name;
                    }
                }

                public function run(): int
                {
                    \$double = static function (int \$x): int {
                        return \$x * 2;
                    };

                    return \$double(1);
                }
            }

            TEXT;
        $declare = "<?php\n\ndeclare(strict_types=1);\ndeclare(ticks=1) {\n\n    run();\n\n}\n";
        $file = $this->copyToTempFile(null, $source);
        $declareFile = $this->copyToTempFile(null, $declare);
        // The closure stays a closure, so its body's blank lines can be checked.
        $ignored = '--exclude=Jumbo.Files.SideEffects,Jumbo.Functions.RequireArrowFunction';

        try {
            $jumbo = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $ignored, '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $ignored, $file, $declareFile]);
            $fixed = (string) file_get_contents($file);
            $fixedDeclare = (string) file_get_contents($declareFile);
        } finally {
            unlink($file);
            unlink($declareFile);
        }

        $this->assertSame(2, substr_count($jumbo['output'], 'FunctionOpeningBraceSpace.SpacingAfter'));
        $this->assertSame(2, substr_count($jumbo['output'], 'BlockBlankLines.AfterOpeningBrace'), $jumbo['output']);
        $this->assertSame(2, substr_count($jumbo['output'], 'BlockBlankLines.BeforeClosingBrace'), $jumbo['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame(str_replace(["{\n\n", "\n\n}"], ["{\n", "\n}"], $declare), $fixedDeclare);
    }

    /**
     * Test that Jumbo allows no more than one blank line in a row, between statements and between a list's items, as
     * PER sets no limit. A blank line in a nowdoc or a block comment is part of it, so it's left alone.
     */
    public function testConsecutiveBlankLinesAreReported(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\n";
        $kept = "\$text = <<<'EOT'\n    one\n\n\n    two\n    EOT;\n\n/*\n * One.\n\n\n * Two.\n */\n";
        $argument = "    'an argument long enough that the call cannot be joined onto a single line by Jumbo',\n";
        $call = "send(\n    \$text,\n%s{$argument}{$argument});\n";
        $file = $this->copyToTempFile(null, "{$header}{$kept}\n\n" . sprintf($call, "\n\n\n"));
        $ignored = '--exclude=Jumbo.Files.SideEffects';

        try {
            $jumbo = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $ignored, '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $ignored, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $reported = substr_count($jumbo['output'], 'Jumbo.WhiteSpace.EmptyLines');

        $this->assertSame(3, $reported, $jumbo['output']);
        $this->assertSame("{$header}{$kept}\n" . sprintf($call, "\n"), $fixed);
    }

    /**
     * Test that a closing tag at the end of a file mixing PHP and HTML is an error, though PER only requires omitting
     * it from a file containing only PHP.
     */
    public function testClosingTagInMixedFileIsAnError(): void
    {
        $file = $this->copyToTempFile(null, "<?php\n\n\$a = 1;\n\n?>\n<p>Hi</p>\n<?php\n\n\$b = 2;\n\n?>\n");
        $args = ['-s', '--sniffs=Jumbo.Files.ClosingTag', '--report=emacs', $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args]);
            $this->runTool('phpcbf', ['--standard=Jumbo', '--sniffs=Jumbo.Files.ClosingTag', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression(
            '/:11:\d+: error - .*Jumbo\.Files\.ClosingTag\.EndsFileWithMarkup/',
            $jumbo['output'],
        );
        $this->assertSame(1, substr_count($jumbo['output'], 'ClosingTag'), $jumbo['output']);
        $this->assertSame("<?php\n\n\$a = 1;\n\n?>\n<p>Hi</p>\n<?php\n\n\$b = 2;\n\n", $fixed);
    }

    /**
     * Test that every closing tag in a file containing only PHP is reported once, by Jumbo.Files.ClosingTag, which
     * replaces PSR2.Files.ClosingTag and Zend.Files.ClosingTag: the one that ends the file, and one followed by another
     * opening tag, which neither of those reported. phpcbf joins the blocks.
     */
    public function testClosingTagsInPhpOnlyFileAreReportedOnce(): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\n\$a = 1;\n?>\n<?php\n\$b = 2;\n\n?>\n";

        $file = $this->copyToTempFile(null, $source);

        try {
            $output = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file])['output'];
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($output, 'Jumbo.Files.ClosingTag.NotAllowed'), $output);
        $this->assertSame(2, substr_count($output, 'ClosingTag'), $output);
        $this->assertSame("<?php\n\ndeclare(strict_types=1);\n\n\$a = 1;\n\$b = 2;\n", $fixed);
    }

    /**
     * Test that a closing tag at the end of a file is an error where the only output is white space outside its PHP
     * tags, before the first opening tag or after the last closing tag. That white space makes the file one with
     * markup, so PER's "The closing `?>` tag MUST be omitted from files containing only PHP" doesn't apply.
     */
    public function testClosingTagAtEndOfFileWithWhiteSpaceOutsideItsTagsIsAnError(): void
    {
        $sources = [
            'before the first opening tag' => "\n<?php\n\n\$a = 1;\n?>\n",
            'after the last closing tag' => "<?php\n\n\$a = 1;\n\n?>\n\n",
        ];
        foreach ($sources as $name => $source) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $args = ['-s', '--standard=Jumbo', '--sniffs=Jumbo.Files.ClosingTag', '--report=emacs', $file];
                $output = $this->runTool('phpcs', $args)['output'];
            } finally {
                unlink($file);
            }

            $this->assertSame(1, substr_count($output, ' error - '), $name);
            $this->assertMatchesRegularExpression('/:5:1: error - .*ClosingTag\.EndsFileWithMarkup/', $output, $name);
        }
    }

    /**
     * Test that Jumbo doesn't report a closing tag with white space before the next opening tag, as that white space is
     * output, which makes the file one with markup. Jumbo then wants its declaration on the first line.
     */
    public function testClosingTagBeforeWhiteSpaceAndAnotherBlockIsAllowed(): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\necho \$a ?>\n\n<?php echo \$b;\n";

        $file = $this->copyToTempFile(null, $source);

        try {
            $output = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('ClosingTag', $output);
        $this->assertStringContainsString('Jumbo.Files.FileHeader.StrictTypesNotOnFirstLine', $output);
    }

    /**
     * Test that a control structure's empty body with the braces on separate lines is an error, which the fix writes as
     * `{}`.
     */
    public function testEmptyControlStructureBodyMustBeAbbreviated(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\n";
        $file = $this->copyToTempFile(null, "{$header}while (next(\$items)) {\n}\n");
        $sniff = '--sniffs=Jumbo.Formatting.EmptyBody';

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', '--report=emacs', $file])['output'];
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('error - An empty while body must be written as {}', $jumbo);
        $this->assertSame("{$header}while (next(\$items)) {}\n", $fixed);
    }

    /**
     * Test that a blank line after an anonymous class's opening brace is an error, though PER doesn't forbid one.
     */
    public function testBlankLineAfterAnonClassBraceIsReported(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\n";
        $anon = "\$a = new class {\n\n    public int \$b = 1;\n};\n";
        $named = "final class Named\n{\n\n    public int \$b = 1;\n}\n";
        $file = $this->copyToTempFile(null, "{$header}{$anon}\n{$named}");

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', '-s', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString(':8:1: error', $jumbo);
    }

    /**
     * Test that a blank line before a split control structure header's closing parenthesis is an error, which the fix
     * removes, though PER doesn't forbid one.
     */
    public function testBlankLineBeforeCloseParenthesisIsReported(): void
    {
        $condition = 'next($theFirstListOfItemsWithALongName) && next($theSecondListOfItemsWithALongName) && '
            . 'next($theThirdListOfItemsWithALongName)';
        $source = "<?php\n\nwhile (\n    {$condition}\n\n) {\n    run();\n}\n";
        $file = $this->copyToTempFile(null, $source);
        $sniff = '--sniffs=Jumbo.ControlStructures.HeaderLayout';

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', '--report=emacs', $file])['output'];
            $this->runTool('phpcbf', ['--standard=Jumbo', $sniff, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('HeaderLayout.BlankLineBeforeCloseParenthesis', $jumbo);
        $this->assertSame("<?php\n\nwhile (\n    {$condition}\n) {\n    run();\n}\n", $fixed);
    }

    /**
     * Test that a comment indented too far after a statement is an error, as PER has no rule for a comment's indent.
     */
    public function testOverIndentedCommentIsReported(): void
    {
        $source = "<?php\n\nfunction total(): int\n{\n    \$a = 1;\n        // Too far.\n    return \$a;\n}\n";
        $file = $this->copyToTempFile(null, $source);
        $sniff = '--sniffs=Jumbo.WhiteSpace.ConsistentIndent';

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('Jumbo.WhiteSpace.ConsistentIndent.Comment', $jumbo);
    }

    /**
     * Test that a docblock indented wrongly is an error, as PER has no rule for a comment's indent: one indented too
     * little or first in a body from Jumbo.WhiteSpace.ScopeIndent, and one indented too far after a statement from
     * Jumbo.WhiteSpace.ConsistentIndent. phpcbf moves every line of each.
     */
    public function testDocBlockIndentIsChecked(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            /**
             * A counter.
             */
            final class Counter
            {
                    /**
                     * Count up.
                     */
                public function up(): void {}

                    /**
                     * Count down.
                     */
                public function down(): void {}

              /**
               * Reset.
               */
                public function reset(): void {}
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--report=emacs', '--exclude=Squiz.Classes.ClassFileName', $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args])['output'];
            $this->runTool('phpcbf', ['--standard=Jumbo', '--exclude=Squiz.Classes.ClassFileName', $file]);
            $fixed = (string) file_get_contents($file);
            $after = $this->runTool('phpcs', ['--standard=Jumbo', ...$args]);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/:12:\d+: error - .*ScopeIndent\.IncorrectExact/', $jumbo);
        $this->assertMatchesRegularExpression('/:17:\d+: error - .*ConsistentIndent\.Comment/', $jumbo);
        $this->assertMatchesRegularExpression('/:22:\d+: error - .*ScopeIndent\.Incorrect\)/', $jumbo);
        $this->assertSame(0, $after['exitCode'], $after['output']);
        $this->assertStringContainsString("\n    /**\n     * Count up.\n     */\n", $fixed);
        $this->assertStringContainsString("\n    /**\n     * Count down.\n     */\n", $fixed);
        $this->assertStringContainsString("\n    /**\n     * Reset.\n     */\n", $fixed);
    }

    /**
     * Test the blank lines around trait use statements: none between two, exactly one after the last, each reported
     * once, and fixed. A comment at the end of the last use statement's line, before the class's closing brace, passes
     * and is kept, which SlevomatCodingStandard.Classes.TraitUseSpacing's fix deleted.
     */
    public function testBlankLinesAroundTraitUseAreExact(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\n";
        $source = "{$header}class Between\n{\n    use First;\n\n    use Second;\n\n\n    public int \$a = 1;\n}\n";
        $file = $this->copyToTempFile(null, $source);
        $last = $this->copyToTempFile(null, "{$header}class Last\n{\n    use First;\n    public int \$a = 1;\n}\n");
        $commented = "{$header}class Commented\n{\n    use First; // The first.\n}\n";
        $commentedFile = $this->copyToTempFile(null, $commented);
        $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_FILE_NAME_AND_DOCBLOCK];

        try {
            $result = $this->runTool('phpcs', [...$args, $file]);
            $lastResult = $this->runTool('phpcs', [...$args, $last]);
            $commentedResult = $this->runTool('phpcs', [...$args, $commentedFile]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file, $commentedFile]);
            $fixed = (string) file_get_contents($file);
            $fixedCommented = (string) file_get_contents($commentedFile);
        } finally {
            unlink($file);
            unlink($last);
            unlink($commentedFile);
        }

        $this->assertSame(1, substr_count($result['output'], 'TraitUseLayout.BlankLineBetweenUses'), $result['output']);
        $this->assertSame(1, substr_count($result['output'], 'WhiteSpace.EmptyLines.EmptyLines'), $result['output']);
        $this->assertSame(1, substr_count($lastResult['output'], 'TraitUseLayout.'), $lastResult['output']);
        $this->assertStringContainsString('TraitUseLayout.NoBlankLineAfterUse', $lastResult['output']);
        $this->assertSame(0, $commentedResult['exitCode'], $commentedResult['output']);
        $expected = "{$header}class Between\n{\n    use First;\n    use Second;\n\n    public int \$a = 1;\n}\n";
        $this->assertSame($expected, $fixed);
        $this->assertSame($commented, $fixedCommented);
    }

    /**
     * Test that a global const statement with two constants, or two spaces after const, is reported and fixed, though
     * PER's section 4 is about classes.
     */
    public function testGlobalConstantsAreOnePerStatement(): void
    {
        $source
            = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Vendor\\Package;\n\nconst A = 1, B = 2;\nconst  C = 3;\n";
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--sniffs=Jumbo.Classes.ConstantDeclaration', '--report=emacs'];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args, $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', '--sniffs=Jumbo.Classes.ConstantDeclaration', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('ConstantDeclaration.DisallowedMultiConstantDefinition', $jumbo['output']);
        $this->assertStringContainsString('ConstantDeclaration.SpaceAfterConst', $jumbo['output']);
        $this->assertStringContainsString("const A = 1;\nconst B = 2;\nconst C = 3;\n", $fixed);
    }

    /**
     * Test that a blank line after a case label is reported, though PER doesn't forbid one, that a statement on the
     * label's line is reported once, and that a comment there isn't reported.
     */
    public function testBlankLineAfterLabelIsReported(): void
    {
        $blank = $this->copyToTempFile(null, "<?php\n\nswitch (\$a) {\n    case 1:\n\n        break;\n}\n");
        $comment = $this->copyToTempFile(null, "<?php\n\nswitch (\$a) {\n    case 1: // Why.\n        break;\n}\n");
        $statement = $this->copyToTempFile(null, "<?php\n\nswitch (\$a) {\n    case 1: break;\n}\n");
        $sniff = '--sniffs=Jumbo.ControlStructures.SwitchDeclaration';

        try {
            $jumboBlank = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', $blank])['output'];
            $jumboComment = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', $comment])['output'];
            $jumboStatement = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', $statement])['output'];
        } finally {
            unlink($blank);
            unlink($comment);
            unlink($statement);
        }

        $this->assertStringContainsString('SwitchDeclaration.BodyOnNextLineCase', $jumboBlank);
        $this->assertStringNotContainsString('SwitchDeclaration', $jumboComment);
        $this->assertSame(1, substr_count($jumboStatement, 'SwitchDeclaration.'), $jumboStatement);
        $this->assertStringContainsString('SwitchDeclaration.BodyOnNextLineCase', $jumboStatement);
    }

    /**
     * Test that a statement after a block declare in the header is one spacing error, as section 3 wants a blank line,
     * and that one after any other control structure is an error too.
     */
    public function testStatementAfterClosingBrace(): void
    {
        $block = "<?php\n\ndeclare(strict_types=1);\ndeclare(ticks=1) {\n    echo 1;\n} echo 2;\n";
        $structure = "<?php\n\ndeclare(strict_types=1);\n\nif (\$a) {\n    echo 1;\n} echo 2;\n";
        foreach ([$block, $structure] as $source) {
            $file = $this->copyToTempFile(null, $source);

            try {
                $jumbo = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            $isBlock = $source === $block;
            $this->assertSame($isBlock, str_contains($jumbo['output'], 'SpacingAfterDeclareBlock'), $jumbo['output']);
            $this->assertSame(!$isBlock, str_contains($jumbo['output'], 'StatementAfter'), $jumbo['output']);
        }
    }

    /**
     * Test that a `match` that's a call's only argument is hugged, whether written chopped down or on one line, and
     * that phpcbf finishes.
     */
    public function testOnlyMatchArgumentIsHugged(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace A;\n\n";
        $chopped = "\$d = foo(\n    match (\$x) {\n        1 => 2,\n        default => 3,\n    },\n);\n";
        $hugged = "\$d = foo(match (\$x) {\n    1 => 2,\n    default => 3,\n});\n";
        foreach ([$chopped, "\$d = foo(match (\$x) { 1 => 2, default => 3 });\n"] as $code) {
            $file = $this->copyToTempFile(null, "{$header}{$code}");

            try {
                $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
            } finally {
                unlink($file);
            }

            $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
            $this->assertSame("{$header}{$hugged}", $fixed);
        }
    }

    /**
     * Test that a match arm split before its value is brought onto one line if it fits.
     */
    public function testWrappedMatchArmIsJoined(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace A;\n\n\$a = match (\$x) {\n";
        $footer = "    default => 9,\n};\n";
        $expected = "    1, 2 => 3,\n";
        $file = $this->copyToTempFile(null, "{$header}    1,\n    2\n    => 3,\n{$footer}");

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame("{$header}{$expected}{$footer}", $fixed);
    }

    /**
     * Test that commas between a match arm's conditions are spaced as in section 5.2's example.
     */
    public function testMatchConditionCommaSpacing(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace A;\n\n\$a = match (\$x) {\n";
        $footer = "    default => 9,\n};\n";
        $arms = "    1,2 => 3,\n    4 , 5 => 6,\n";
        $file = $this->copyToTempFile(null, "{$header}{$arms}{$footer}");

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $pattern = '/:(\\d+):\\d+: error - .*Universal\\.WhiteSpace\\.CommaSpacing\\.(\\w+)\\)/';
        preg_match_all($pattern, $result['output'], $matches, PREG_SET_ORDER);
        $found = array_map(static fn(array $match): string => "{$match[1]}:{$match[2]}", $matches);
        $this->assertSame(['8:NoSpaceAfter', '9:SpaceBefore'], $found, $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame("{$header}    1, 2 => 3,\n    4, 5 => 6,\n{$footer}", $fixed);
    }

    /**
     * Test that `final` must come before a constant's visibility, and that the fix reorders them.
     */
    public function testConstantModifierOrderIsFixed(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace A;\n\nclass B\n{\n";
        $footer = "}\n";
        $code = "    public final const int C = 1;\n";
        $expected = "    final public const int C = 1;\n";
        $file = $this->copyToTempFile(null, "{$header}{$code}{$footer}");

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $errorCode = 'Universal.Constants.ModifierKeywordOrder.Incorrect';
        $this->assertStringContainsString($errorCode, $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame("{$header}{$expected}{$footer}", $fixed);
    }

    /**
     * Test that a default value's `=` can't be aligned, as Jumbo requires exactly one space each side, where PER only
     * requires a space.
     */
    public function testDefaultParameterSpacing(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Jumbo/Tests/Ruleset/DefaultParameterSpacing.inc';
        $expected = [
            '7:SpaceBeforeEquals',
            '7:SpaceAfterEquals',
            '13:SpaceBeforeEquals',
            '14:SpaceAfterEquals',
            '19:SpaceBeforeEquals',
        ];
        $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $fixture]);

        $pattern = '/:(\\d+):\\d+: error - .*\\.(NoSpace(?:Before|After)|Space(?:Before|After)Equals)\\)/';
        preg_match_all($pattern, $result['output'], $matches, PREG_SET_ORDER);
        $found = array_map(static fn(array $match): string => "{$match[1]}:{$match[2]}", $matches);
        $this->assertSame($expected, $found, $result['output']);
    }

    /**
     * Test that a hook's own opening brace is moved to one space after its name.
     */
    public function testHookBraceSpacingIsFixed(): void
    {
        $header = "<?php\n\ndeclare(strict_types=1);\n\nnamespace A;\n\nfinal class B\n{\n    public int \$c {\n";
        $body = "            return 1;\n        }\n    }\n}\n";
        $expected = "        get {\n";
        $file = $this->copyToTempFile(null, "{$header}        get\n        {\n{$body}");

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame("{$header}{$expected}{$body}", $fixed);
    }

    /**
     * Test that a class member on a file's last line doesn't crash the run, so another file's report isn't lost.
     */
    public function testMemberOnLastLineDoesNotCrashTheRun(): void
    {
        $members = [
            'class A { public int $a = 1;',
            "class A { public int \$a {\n    get => 1;\n}",
            'class A { const B = 1;',
            'enum A { case B;',
        ];
        foreach ($members as $code) {
            $file = $this->copyToTempFile(null, "<?php\n\n{$code} }\n");

            try {
                $result = $this->runTool('phpcs', ['--standard=Jumbo', '--report=emacs', $file]);
                $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            } finally {
                unlink($file);
            }

            $this->assertNotSame(255, $result['exitCode'], $result['output']);
            $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
            $this->assertNotSame(255, $fixer['exitCode'], $fixer['output']);
        }
    }

    /**
     * Test that a blank line between two parameters or two `use` variables is allowed, as section 2.3 does, and that
     * one after an attribute or after an opening parenthesis is reported. One before a closing parenthesis is reported
     * too, though PER doesn't forbid it. The parent's EmptyLine, which reports them all, is excluded in the ruleset.
     */
    public function testBlankLinesInDeclaration(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Jumbo/Tests/Ruleset/BlankLinesInDeclaration.inc';
        $sniff = '--sniffs=Jumbo.Functions.FunctionDeclaration';
        $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniff, '--report=emacs', $fixture]);

        preg_match_all('/:(\\d+):\\d+: error - .*\\.BlankLine\\)/', $result['output'], $matches);
        preg_match_all('/:(\\d+):\\d+: error - .*\\.BlankLineBeforeCloseBracket\\)/', $result['output'], $atEnd);
        $this->assertSame(['23', '50'], $matches[1], $result['output']);
        $this->assertSame(['44'], $atEnd[1], $result['output']);
        $this->assertStringNotContainsString('EmptyLine', $result['output']);
    }

    /**
     * Test that a blank line between two of a call's arguments is allowed, as section 2.3 does, and that one after its
     * opening parenthesis is reported, as BlankLine. One before its closing parenthesis is reported too, though PER
     * doesn't forbid it. The parent's EmptyLine, which reports them all, is excluded in the ruleset.
     */
    public function testBlankLinesInCall(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Jumbo/Tests/Ruleset/BlankLinesInCall.inc';
        $sniff = '--sniffs=Jumbo.Functions.FunctionCallLayout';
        $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $sniff, '--report=emacs', $fixture]);

        preg_match_all('/:(\\d+):\\d+: error - .*\\.BlankLine\\)/', $result['output'], $matches);
        preg_match_all('/:(\\d+):\\d+: error - .*\\.BlankLineBeforeCloseBracket\\)/', $result['output'], $atEnd);
        $this->assertSame(['25'], $matches[1], $result['output']);
        $this->assertSame(['15'], $atEnd[1], $result['output']);
        $this->assertStringNotContainsString('EmptyLine', $result['output']);
    }

    /**
     * Test that a line over 120 characters that can be split is a warning, not an error, for an expression, a control
     * structure's header and a function's signature, as PER Coding Style 3.1, section 2.3, says "There MUST NOT be a
     * hard limit on line length". phpcbf still splits each one.
     */
    public function testLineThatCanBeSplitIsAWarning(): void
    {
        $name = '$' . str_repeat('a', 110);
        $source = <<<TEXT
            <?php

            declare(strict_types=1);

            \$sum = \$b + \$c + \$d + {$name};

            while (\$b < {$name}) {
                run(\$b, \$b);
            }

            function run(int \$b, int {$name}): void {}

            TEXT;
        $file = $this->copyToTempFile(null, $source);
        $args = ['-s', '--report=emacs', self::EXCLUDE_CLASS_FILE_NAME_AND_DOCBLOCK, $file];

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', ...$args])['output'];
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_FILE_NAME_AND_DOCBLOCK, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/:5:\d+: warning - .*ExpressionFormat\.TooLong/', $jumbo);
        $this->assertMatchesRegularExpression('/:7:\d+: warning - .*HeaderLayout\.ShouldBeMultiLine/', $jumbo);
        $this->assertMatchesRegularExpression('/:11:\d+: warning - .*FunctionDeclaration\.ShouldBeMultiLine/', $jumbo);
        $this->assertStringNotContainsString(' error - ', $jumbo);
        $this->assertLessThanOrEqual(120, max(array_map(strlen(...), explode("\n", $fixed))), $fixed);
    }

    /**
     * Test that Jumbo hides an UPPER_CASE enum constant's warning by default, and shows it at severity 4.
     */
    public function testEnumConstantCaseWarningNeedsWarningSeverity4(): void
    {
        $fixture = __DIR__ . '/NamingConventions/ValidConstantNameUnitTest.1.inc';
        $args = ['-s', '--standard=Jumbo', '--sniffs=Jumbo.NamingConventions.ValidConstantName', $fixture];
        $default = $this->runTool('phpcs', ['--report=emacs', ...$args]);
        $severity4 = $this->runTool('phpcs', ['--report=emacs', '--warning-severity=4', ...$args]);

        $this->assertStringNotContainsString('EnumConstantNotPascalCase', $default['output']);
        $this->assertMatchesRegularExpression(
            '/:22:\\d+: warning - .*EnumConstantNotPascalCase/',
            $severity4['output'],
        );
    }

    /**
     * Test that Jumbo shows an acronym's warning by default, still as a warning.
     */
    public function testAcronymWarningIsShown(): void
    {
        $file = $this->copyToTempFile(null, "<?php\n\n\$userID = 1;\n");

        try {
            $result = $this->runTool(
                'phpcs',
                ['-s', '--standard=Jumbo', '--sniffs=Jumbo.NamingConventions.AcronymCasing', '--report=emacs', $file],
            );
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/:3:\\d+: warning - .*AcronymNotLikeWord/', $result['output']);
    }

    /**
     * Test the naming rules: an acronym is a warning unless the name is excluded, and a name with no lower-case letter
     * isn't in PascalCase.
     */
    public function testNamingRules(): void
    {
        $source = <<<'PHP'
            <?php

            // phpcs:set Jumbo.NamingConventions.AcronymCasing excludedNames HTTPClient,getHTTP
            class HTTPClient {}

            enum foo {}

            enum HTTPStatus {}

            enum XMLStatus
            {
                case HTTP;
                case Hearts;
                const HTTPOk = 1;
                const OK = 2;
            }

            use Foo\Bar as XMLBar;

            function getHTTP(): void {}

            function getXML(): void {}

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $args = ['-s', '--standard=Jumbo', '--warning-severity=4', '--report=emacs', $file];
            $result = $this->runTool('phpcs', $args);
        } finally {
            unlink($file);
        }

        $pattern = '/:(\d+):\d+: (\w+) - .*\.(NotPascalCase|AcronymNotLikeWord|EnumConstant\w+)\)$/m';
        preg_match_all($pattern, $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]} {$match[3]}", $matches);
        $expected = [
            '6 error NotPascalCase',
            '8 warning AcronymNotLikeWord',
            '10 warning AcronymNotLikeWord',
            '12 warning AcronymNotLikeWord',
            '12 error NotPascalCase',
            '14 warning AcronymNotLikeWord',
            '15 warning EnumConstantNotPascalCase',
            '18 warning AcronymNotLikeWord',
            '22 warning AcronymNotLikeWord',
        ];

        $this->assertSame($expected, $reports, $result['output']);
    }

    /**
     * Test that global constants must be in UPPER_CASE, and that an acronym in one isn't reported too.
     */
    public function testGlobalConstantCaseIsChecked(): void
    {
        $source = <<<'TEXT'
            <?php

            const userId = 1;

            define('userId', 2);

            const HTTP_OK = 3;

            const userID = 4;

            use const Foo\BAR as userId;

            TEXT;
        $file = $this->copyToTempFile(null, $source);

        try {
            $args = ['-s', '--standard=Jumbo', '--report=emacs', $file];
            $output = $this->runTool('phpcs', $args)['output'];
        } finally {
            unlink($file);
        }

        $pattern = '/:(\\d+):\\d+: \\w+ - .*\\.(GlobalConstantNotUpperCase|AcronymNotLikeWord)\\)$/m';
        preg_match_all($pattern, $output, $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $expected = [
            '3 GlobalConstantNotUpperCase',
            '5 GlobalConstantNotUpperCase',
            '9 GlobalConstantNotUpperCase',
            '11 GlobalConstantNotUpperCase',
        ];
        $this->assertEqualsCanonicalizing($expected, $reports);
    }

    /**
     * Test that an underscore that separates nothing is an error on a class constant, and on a global constant and a
     * constant from define(), as Jumbo checks global constants.
     */
    public function testStrayUnderscoresOnGlobalConstantsAreChecked(): void
    {
        $source = <<<'TEXT'
            <?php

            const TWO__WORDS = 1;

            define('_LEADING', 2);

            class Holder
            {
                public const __HIDDEN = 3;
                public const VALID_NAME = 4;
            }

            TEXT;
        $file = $this->copyToTempFile(null, $source);
        $sniff = '--sniffs=Jumbo.NamingConventions.ValidConstantName';

        try {
            $args = ['--standard=Jumbo', $sniff, '-s', '--report=emacs', $file];
            $output = $this->runTool('phpcs', $args)['output'];
        } finally {
            unlink($file);
        }

        $pattern = '/:(\\d+):\\d+: error - .*\\.(?:Leading|Double|Trailing)Underscore\\)$/m';
        preg_match_all($pattern, $output, $matches);

        $this->assertSame(['3', '5', '9'], $matches[1]);
    }

    /**
     * Test that a leading underscore on a global constant is an error, though PER's rule is about visibility.
     */
    public function testGlobalConstantUnderscoreIsAnError(): void
    {
        $file = $this->copyToTempFile(null, "<?php\n\nconst _HIDDEN = 1;\n");
        $sniff = '--sniffs=Jumbo.NamingConventions.ValidConstantName';

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $sniff, '-s', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('Jumbo.NamingConventions.ValidConstantName.LeadingUnderscore', $jumbo);
    }

    /**
     * Test that an import's alias must be in PascalCase, and a function import's alias and a trait method's alias in
     * camelCase.
     */
    public function testAliasCaseIsChecked(): void
    {
        $source = <<<'PHP'
            <?php

            use Foo\Bar as bar_alias;
            use function Foo\run as Run_Now;

            trait Walks
            {
                public function walk(): void {}
            }

            class Walker
            {
                use Walks {
                    walk as Stroll;
                }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $sniffs = '--sniffs=Jumbo.NamingConventions.ValidClassName,Jumbo.NamingConventions.ValidFunctionName';

        try {
            $jumbo = $this->runTool('phpcs', ['--standard=Jumbo', $sniffs, '-s', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $jumbo, $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $expected = ['3 ImportAliasNotPascalCase', '4 FunctionAliasNotCamelCase', '14 TraitAliasNotCamelCase'];
        $this->assertSame($expected, $reports, $jumbo);
    }

    /**
     * Test that two or more attribute blocks go on separate lines, with the target on the next line, except in a
     * single-line parameter list, where they stay inline.
     *
     * A closure's blocks are never inline: an argument list is split, and after other code they go in parentheses.
     */
    public function testSeparateAttributeBlocksAreSplit(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            enum E
            {
                #[A]  #[B] case X;

                #[A, B] case Z;
            }

            function f(#[A] #[B] int $c): void {}

            usort($items, #[A] #[B] static fn($x) => $x);
            $pure = #[A] #[B] static fn($x) => $x;

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            enum E
            {
                #[A]
                #[B]
                case X;

                #[A, B]
                case Z;
            }

            function f(#[A] #[B] int $c): void {}

            usort(
                $items,
                #[A]
                #[B]
                static fn($x) => $x,
            );
            $pure = (
                #[A]
                #[B]
                static fn($x) => $x
            );

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $this->assertSame($expected, file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    /**
     * Test that a leading underscore on a property is an error, as LeadingUnderscore, not the warning from PSR-2's
     * sniff, which Jumbo.NamingConventions.ValidPropertyName replaces.
     */
    public function testPropertyUnderscoreIsAnError(): void
    {
        $source = <<<'TEXT'
            <?php

            namespace App;

            class A
            {
                public string $_a = 'x';
            }

            TEXT;
        $file = $this->copyToTempFile(null, $source);

        try {
            $args = ['-s', '--standard=Jumbo', '--report=emacs', $file];
            $output = $this->runTool('phpcs', $args)['output'];
        } finally {
            unlink($file);
        }

        $this->assertMatchesRegularExpression('/:7:\\d+: error - .*ValidPropertyName\\.LeadingUnderscore/', $output);
        $this->assertStringNotContainsString('PSR2.Classes.PropertyDeclaration', $output);
    }

    /**
     * Test that a property's name must be in camelCase where it's declared, and that a double leading underscore is an
     * error.
     */
    public function testPropertyCaseIsChecked(): void
    {
        $source = <<<'PHP'
            <?php

            class Box
            {
                public int $snake_case = 0;
                public int $__double = 0;

                public function __construct(private int $promoted_prop = 0)
                {
                    echo $this->other_prop;
                }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $sniffs = '--sniffs=Jumbo.NamingConventions.ValidPropertyName,Jumbo.NamingConventions.ValidVariableName';

        try {
            $args = ['--standard=Jumbo', $sniffs, '-s', '--report=emacs', $file];
            $output = $this->runTool('phpcs', $args)['output'];
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $output, $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $this->assertSame(['5 NotCamelCase', '6 LeadingUnderscore', '8 NotCamelCase'], $reports);
    }

    /**
     * Test that the comment rules report a comment's indent and spacing.
     */
    public function testCommentsAreChecked(): void
    {
        $source = <<<'TEXT'
            <?php

            declare(strict_types=1);

            function foo(): int
            {
            // At column 1.
                /*
              Too little.
                */
                $a = 1;// No space.
                //No space.

                return $a;
            }

            TEXT;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $expected = [
            ':7:' => 'Jumbo.WhiteSpace.ScopeIndent',
            ':9:' => 'Jumbo.Commenting.BlockComment.ContentIndent',
            ':11:' => 'Jumbo.Commenting.SingleLineComment.NoSpaceBefore',
            ':12:' => 'Jumbo.Commenting.SingleLineComment.NoSpaceAfter',
        ];
        foreach ($expected as $line => $code) {
            $pattern = "/{$line}\\d+: error - .*" . preg_quote($code, '/') . '/';
            $this->assertMatchesRegularExpression($pattern, $result['output']);
        }
    }

    #endregion
}
