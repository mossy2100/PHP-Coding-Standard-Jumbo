<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests that a problem two sniffs in the full Jumbo ruleset can see is reported once, and fixed once.
 */
#[CoversNothing]
class RulesetReportedOnceUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * Sniffs that have nothing to do with these tests, whose reports a short snippet can't avoid.
     */
    private const string EXCLUDE_UNRELATED
        = '--exclude=Jumbo.Commenting.RequireDocBlock,Jumbo.Files.SideEffects,Squiz.Classes.ClassFileName';

    /**
     * The phpcs arguments for every check.
     */
    private const array CHECK_ARGS = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_UNRELATED];

    /**
     * The phpcbf arguments for every fix.
     */
    private const array FIX_ARGS = ['--standard=Jumbo', self::EXCLUDE_UNRELATED];

    /**
     * Problems that two sniffs once reported: the code, after the declare statement, and the reports it should get.
     *
     * DuplicateSpaces reports the second of two spaces too, as it does anywhere.
     */
    private const array REPORTED_ONCE = [
        'a comma on the line after an array element' => [
            <<<'PHP'
                $messages = [
                    'greeting' => 'Hello, and welcome to the application. We hope you enjoy your stay here with us.'
                    ,
                    'farewell' => 'Goodbye, and thank you for using the application. Please come back again soon.',
                ];

                PHP,
            ['7 Universal.WhiteSpace.CommaSpacing.SpaceBefore'],
        ],
        'a space after namespace' => [
            "namespace  App;\n",
            [
                '5 Jumbo.WhiteSpace.LanguageConstructSpacing.IncorrectSingle',
                '5 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
            ],
        ],
        'a space after use in an import' => [
            "use  Foo\\Bar;\n\nnew Bar();\n",
            [
                '5 Jumbo.WhiteSpace.LanguageConstructSpacing.IncorrectSingle',
                '5 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
            ],
        ],
        "a space after a closure's use" => [
            <<<'PHP'
                $f = static function () use  ($b): int {
                    $b++;

                    return $b;
                };

                PHP,
            [
                '5 Jumbo.Functions.FunctionDeclaration.SpaceAfterUse',
                '5 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
            ],
        ],
        'a protected constant in an enum' => [
            <<<'PHP'
                /**
                 * The suits.
                 */
                enum Suit
                {
                    case Hearts;

                    /**
                     * The most cards to deal.
                     */
                    protected const int LIMIT = 1;
                }

                PHP,
            ['15 Jumbo.Classes.MemberModifiers.EnumProtected'],
        ],
        "a statement after a class's closing brace" => [
            <<<'PHP'
                /**
                 * A box.
                 */
                class Box
                {
                    /**
                     * The size.
                     */
                    private int $size = 1;
                } $box = new Box();

                PHP,
            ['14 Jumbo.Formatting.AfterClosingBrace.StatementAfter'],
        ],
        'adding 1 to a variable' => [
            "\$i = \$i + 1;\n",
            ['5 Jumbo.Operators.RequireCombinedAssignmentOperator.RequiredCombinedAssignmentOperator'],
        ],
        'a quoted variable in a concatenation' => [
            <<<'PHP'
                $greeting = 'Hi ' . "{$name}";

                PHP,
            ['5 Jumbo.Formatting.ExpressionFormat.IncorrectStringFormat'],
        ],
        'no blank line before the first tag' => [
            <<<'PHP'
                /**
                 * Runs.
                 * @param int $a The value.
                 */
                function run(int $a): void {}

                PHP,
            ['7 Jumbo.Commenting.DocBlock.SpacingBeforeTags'],
        ],
        "a space before a do-while's semicolon" => [
            <<<'PHP'
                do {
                    run();
                } while ($ready) ;

                PHP,
            ['7 Jumbo.WhiteSpace.SemicolonSpacing.Incorrect'],
        ],
        'a comment in place of a docblock' => [
            <<<'PHP'
                // Runs the thing.
                function run(): void {}

                PHP,
            ['5 Jumbo.Commenting.DocBlock.CommentBeforeDeclaration'],
        ],
        'an empty function body over two lines' => [
            <<<'PHP'
                /**
                 * Does nothing.
                 */
                function skip(): void {
                }

                PHP,
            ['8 Jumbo.WhiteSpace.BlockBody.EmptyNotAbbreviated'],
        ],
        'an empty class body over two lines' => [
            <<<'PHP'
                /**
                 * A crate.
                 */
                class Crate {
                }

                PHP,
            ['8 Jumbo.WhiteSpace.BlockBody.EmptyNotAbbreviated'],
        ],
        'a @TODO tag' => [
            <<<'PHP'
                /**
                 * Runs.
                 *
                 * @TODO Fix this.
                 */
                function run(): void {}

                PHP,
            ['8 Jumbo.Commenting.Todo.Format'],
        ],
        "a line break before an arrow function's =>" => [
            <<<'PHP'
                $func = static fn(int $x, int $y): int
                    => $x + $y;

                PHP,
            ['5 Jumbo.Formatting.ExpressionFormat.ShouldBeSingleLine'],
        ],
        'a blank line before an attribute on its declaration\'s line' => [
            <<<'PHP'
                /**
                 * A batch of items.
                 */
                final class Batch
                {
                    /**
                     * The size.
                     */

                    #[Tagged] public int $size = 1;
                }

                PHP,
            ['14 Jumbo.Attributes.AttributeLayout.BlankLineBefore', '14 Jumbo.Attributes.AttributeLayout.SameLine'],
        ],
        'a class member and an if indented too far' => [
            <<<'PHP'
                /**
                 * Limits.
                 */
                final class Limits
                {
                    /**
                     * The limits.
                     */
                    public const int LOW = 1;
                      public const int HIGH = 9;

                    /**
                     * Runs.
                     */
                    public function run(): void
                    {
                        $low = self::LOW;
                          if ($low > 0) {
                              $low = 0;
                          }
                    }
                }

                PHP,
            [
                '14 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '22 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '23 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '24 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
            ],
        ],
        'a statement indented too far in a block of PHP in markup' => [
            <<<'PHP'
                ?>
                <div>
                <?php
                $a = 1;
                  $b = 2;
                  if ($a) {
                      $b = 3;
                  }
                ?>
                </div>

                PHP,
            [
                '3 Jumbo.Files.FileHeader.StrictTypesNotOnFirstLine',
                '9 Jumbo.PHP.EmbeddedPhp.StatementIndent',
                '10 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '11 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '12 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
            ],
        ],
    ];

    #region Reported once tests.

    /**
     * Test that a non-canonical cast is reported once, and fixed to its canonical form. A `(binary)` cast becomes
     * `(string)`, and isn't deleted, as the Slevomat sniff's fix would.
     */
    public function testNonCanonicalCastIsReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = (double) $x;
            $b = (integer) $x;
            $c = (boolean) $x;
            $d = (binary) $x;

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = (float) $x;
            $b = (int) $x;
            $c = (bool) $x;
            $d = (string) $x;

            PHP;

        $reported = ['5 LongName', '6 LongName', '7 LongName', '8 LongName'];

        $this->assertSame($reported, $reports, $result['output']);
        $this->assertStringContainsString(
            'Use the short type name "string", not "binary", in a cast',
            $result['output'],
        );
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that an upper-case keyword is reported once, and fixed. Two Squiz sniffs that PSR-12 includes reported a
     * control structure's keyword, and a function's keyword and `static`, a second time.
     */
    public function testUpperCaseKeywordIsReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            IF ($a) {
                run();
            } ELSE {
                stop();
            }

            FUNCTION a(): void {}

            $b = STATIC FN() => 1;

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $code = 'Jumbo.PHP.LowerCaseKeyword.Found';
        $expected = ["5 {$code}", "7 {$code}", "11 {$code}", "13 {$code}", "13 {$code}"];

        $this->assertSame($expected, $reports, $result['output']);
        $this->assertSame(strtolower($source), $fixed);
    }

    /**
     * Test that the spacing of a function's declaration, and of an anonymous class's argument list, is reported once.
     *
     * Squiz.Functions.FunctionDeclaration and PSR12.Classes.AnonClassDeclaration, which PSR-12 includes, reported each
     * a second time. DuplicateSpaces reports the run of spaces after `function` too. The second class's arguments are
     * too long for one line, so its header stays split.
     */
    public function testDeclarationAndAnonClassArgumentSpacingIsReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            function  a (): void
            {
                run();
            }

            $b = new class ( $c ) {
                public int $d = 1;
            };

            $e = new class ($theFirstArgumentWithALongNameThatFillsTheLine,
              $theSecondArgumentWithALongNameThatFillsTheLine, $theThirdArgumentWithALongNameThatFillsTheLine) {
                public int $d = 1;
            };

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $after = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $expected = [
            '5 SpaceAfterFunction',
            '5 DuplicateSpaces',
            '5 SpaceBeforeOpenParen',
            '10 SpaceAfterOpenBracket',
            '10 SpaceBeforeCloseBracket',
            '14 ContentAfterOpenBracket',
            '15 Indent',
            '15 MultipleArguments',
            '15 CloseBracketLine',
        ];

        $this->assertSame($expected, $reports, $result['output']);
        $this->assertStringNotContainsString('Squiz.Functions.FunctionDeclaration', $result['output']);
        $this->assertStringNotContainsString('AnonClassDeclaration', $result['output']);
        $this->assertStringNotContainsString(' error - ', $after['output']);
    }

    /**
     * Test that each problem that two sniffs used to report is reported once, and that phpcbf fixes them all: the space
     * after a class's or a promoted parameter's modifier, between a type and a property, a trait's conflict statements
     * on one line, the space after a trait's use, a closing brace after code, or indented wrongly, a type written as a
     * keyword, and code on the opening tag's line. The space between a promoted parameter's type and its name is
     * reported twice, as a property's and as a parameter's, and the two fixes agree. DuplicateSpaces reports each run
     * of spaces too.
     */
    public function testProblemsOnceReportedTwiceAreReportedOnce(): void
    {
        $class = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            final  class Holder
            {
                use First {
                    First::a as b; First::c as d;
                }
                use Second {
                    Second::e as f; }
                use  Third;

                public int  $items = 1;

                public function __construct(private int  $count, public  readonly int $size)
                {
                    run();
                  }

                public function next(): SELF
                {
                    return $this;
                }

                public int $last = 1; }

            PHP;
        $declare = <<<'PHP'
            <?php

            declare(strict_types=1);
            declare(ticks=1) {
                run();
              }

            PHP;
        $sources = [$class, "<?php declare(strict_types=1);\n\necho 1;\n", $declare];
        $files = array_map(fn(string $source): string => $this->copyToTempFile(null, $source), $sources);
        $reports = [];
        $remaining = '';

        try {
            foreach ($files as $file) {
                $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
                preg_match_all('/:(\d+):\d+: error - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
                $reports[] = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
            }

            $this->runTool('phpcbf', [...self::FIX_ARGS, ...$files]);
            $remaining = $this->runTool('phpcs', [...self::CHECK_ARGS, ...$files])['output'];
        } finally {
            array_map(unlink(...), $files);
        }

        $expected = [
            [
                '7 Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
                '7 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
                '10 Jumbo.Formatting.DisallowMultipleStatements.SameLine',
                '13 Jumbo.Classes.TraitUseLayout.CloseBraceNotOnOwnLine',
                '14 Jumbo.WhiteSpace.LanguageConstructSpacing.IncorrectSingle',
                '14 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
                '16 Jumbo.Classes.PropertyDeclaration.MultipleSpacesBetweenTypeHintAndProperty',
                '16 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
                '18 Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingAfterHint',
                '18 Jumbo.Classes.PropertyDeclaration.MultipleSpacesBetweenTypeHintAndProperty',
                '18 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
                '18 Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
                '18 Jumbo.WhiteSpace.DuplicateSpaces.DuplicateSpaces',
                '21 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact',
                '23 Jumbo.PHP.LowerCaseKeyword.Found',
                '28 Jumbo.Classes.ClassDeclaration.CloseBraceAfterBody',
            ],
            ['1 PSR12.Files.OpenTag.NotAlone'],
            ['6 Jumbo.WhiteSpace.ScopeIndent.IncorrectExact'],
        ];

        $this->assertSame($expected, $reports);
        $this->assertStringNotContainsString(' error - ', $remaining);
    }

    /**
     * Test that an upper-case `CASE` or `DEFAULT` in a switch is reported once, by LowerCaseKeyword, and not again by
     * SwitchDeclaration's own codes for the same keywords.
     */
    public function testUpperCaseCaseAndDefaultAreReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch ($a) {
                CASE 1:
                    run();
                    break;
                DEFAULT:
                    break;
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $code = 'Jumbo.PHP.LowerCaseKeyword.Found';

        $this->assertSame(["6 {$code}", "9 {$code}"], $reports, $result['output']);
        $this->assertSame(strtolower($source), $fixed);
    }

    /**
     * Test that a space or line break inside an empty array's brackets is reported once, and fixed.
     */
    public function testSpaceInEmptyArrayIsReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            echo count([ ]), count([   ]), count(foo([ ]));
            echo count([
            ]);

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(4, substr_count($result['output'], 'SpaceInEmptyArray'), $result['output']);
        $this->assertSame(str_replace(['[   ]', '[ ]', "[\n]"], '[]', $source), $fixed);
    }

    /**
     * Test that a throw expression in a case isn't reported, that a terminating statement sharing a line is reported
     * once, and that the fix puts it on the next line with no blank line before it.
     */
    public function testTerminatingStatementInCaseIsReportedOnce(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch ($a) {
                case 1:
                    $b = foo() ?? throw new Exception();
                    break;
                case 2: break;
                case 3:
                    run(); break;
                case 4:
                    if ($b) {
                        run();
                    } return;
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch ($a) {
                case 1:
                    $b = foo() ?? throw new Exception();
                    break;
                case 2:
                    break;
                case 3:
                    run();
                    break;
                case 4:
                    if ($b) {
                        run();
                    }
                    return;
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $this->assertSame(
            [
                '9 Jumbo.ControlStructures.SwitchDeclaration.BodyOnNextLineCase',
                '11 Jumbo.Formatting.DisallowMultipleStatements.SameLine',
                '15 Jumbo.Formatting.AfterClosingBrace.StatementAfter',
            ],
            $reports,
            $result['output'],
        );
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that the closing line of a multi-line case condition is reported once, whether it's indented too far or too
     * little, and fixed to line up with the case. The condition is too long for one line, so it stays split.
     */
    public function testCaseConditionCloserIsReportedOnceAndFixed(): void
    {
        $tooFarSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch (true) {
                case (
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine === 10
                    && $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine === 20
                    ):
                    break;
            }

            PHP;
        $tooLittleSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch (true) {
                case (
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine === 10
                    && $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine === 20
              ):
                    break;
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch (true) {
                case (
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine === 10
                    && $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine === 20
                ):
                    break;
            }

            PHP;
        $file = $this->copyToTempFile(null, $tooFarSource);
        $little = $this->copyToTempFile(null, $tooLittleSource);
        $args = self::CHECK_ARGS;

        try {
            $tooFar = $this->runTool('phpcs', [...$args, $file]);
            $tooLittle = $this->runTool('phpcs', [...$args, $little]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file, $little]);
            $fixed = (string) file_get_contents($file);
            $fixedLittle = (string) file_get_contents($little);
        } finally {
            unlink($file);
            unlink($little);
        }

        $this->assertSame(1, substr_count($tooFar['output'], ' error - '), $tooFar['output']);
        $this->assertStringContainsString('MultiLineConditionCloserIndent', $tooFar['output']);
        $this->assertSame(1, substr_count($tooLittle['output'], ' error - '), $tooLittle['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame($expected, $fixedLittle);
    }

    /**
     * Test that a comma starting a line in a call's arguments is reported once, including after a heredoc's closing
     * marker, as is the spacing around a comma in an array inside the call, and that the fix corrects each one.
     *
     * DuplicateSpaces reports the run of spaces after a comma too.
     */
    public function testCommaSpacingInCallIsReportedOnceAndFixed(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            foo(
                <<<'EOT'
                    x
                    EOT
                ,
                $a
                ,
                [1 , 2],
                [3,4],
                [5,  6],
            );

            PHP;
        $fixedSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            foo(
                <<<'EOT'
                    x
                    EOT,
                $a,
                [1, 2],
                [3, 4],
                [5, 6],
            );

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        $expected = [
            '9 SpaceBeforeInFunctionCall',
            '11 SpaceBeforeInFunctionCall',
            '12 SpaceBeforeInFunctionCall',
            '13 NoSpaceAfterInFunctionCall',
            '14 TooMuchSpaceAfterInFunctionCall',
            '14 DuplicateSpaces',
        ];

        $this->assertSame($expected, $reports, $result['output']);
        $this->assertSame($fixedSource, $fixed);
    }

    /**
     * Test that a blank line after a call's opening parenthesis is reported once, as one after a declaration's is, and
     * that the fix removes it. The parent's FirstArgumentPosition reported the first argument too. The calls are too
     * long for one line, so they stay split. Jumbo.WhiteSpace.EmptyLines reports the second of two blank lines too, as
     * it does anywhere, and the fixes agree.
     */
    public function testBlankLineAfterCallOpenerIsReportedOnceAndFixed(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            foo(

                $theFirstArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
                $theSecondArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
            );

            $c = new Foo(


                $theFirstArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
                $theSecondArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
            );

            PHP;
        $fixedSource = <<<'PHP'
            <?php

            declare(strict_types=1);

            foo(
                $theFirstArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
                $theSecondArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
            );

            $c = new Foo(
                $theFirstArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
                $theSecondArgumentWithAVeryLongNameThatFillsMoreThanHalfOfTheLine,
            );

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\.(\w+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $expected = ['6 BlankLine', '12 BlankLine', '13 BlankLine', '13 EmptyLines'];

        $this->assertSame($expected, $reports, $result['output']);
        $this->assertSame($fixedSource, $fixed);
    }

    /**
     * Test that each problem in REPORTED_ONCE gets only the reports it should.
     */
    public function testEachProblemIsReportedOnce(): void
    {
        $files = [];
        try {
            foreach (self::REPORTED_ONCE as [$source]) {
                $files[] = $this->copyToTempFile(null, "<?php\n\ndeclare(strict_types=1);\n\n{$source}");
            }

            $exclude = '--exclude=Jumbo.Files.SideEffects,PSR1.Classes.ClassDeclaration,Squiz.Classes.ClassFileName';
            $args = ['-s', '--standard=Jumbo', '--report=emacs', $exclude, ...$files];
            $result = $this->runTool('phpcs', $args);
        } finally {
            array_map(unlink(...), $files);
        }

        foreach (array_keys(self::REPORTED_ONCE) as $index => $name) {
            $expected = self::REPORTED_ONCE[$name][1];
            $path = preg_quote(basename($files[$index]), '/');
            preg_match_all(
                "/{$path}:(\\d+):\\d+: \\w+ - .*\\(([\\w.]+)\\)$/m",
                $result['output'],
                $matches,
                PREG_SET_ORDER,
            );
            $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
            $this->assertSame($expected, $reports, "{$name}\n{$result['output']}");
        }
    }

    #endregion

    /**
     * Test that a short echo tag with two statements is only reported for that, and keeps its last semicolon.
     */
    public function testShortEchoTagWithTwoStatementsIsReportedOnceAndFixed(): void
    {
        $file = $this->copyToTempFile(
            null,
            "<?php declare(strict_types=1) ?>\n<div>\n    <b><?= \$item; run(); ?></b>\n</div>\n",
        );

        try {
            $result = $this->runTool('phpcs', [...self::CHECK_ARGS, $file]);
            $this->runTool('phpcbf', [...self::FIX_ARGS, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: error - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);

        $this->assertSame(['3 Universal.PHP.OneStatementInShortEchoTag.MultipleFound'], $reports, $result['output']);
        $this->assertStringContainsString('run();', $fixed);
    }
}
