<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of phpcbf with the full Jumbo ruleset: that the sniffs' fixes work together, giving valid code, without two
 * fixers undoing each other's changes or looping.
 */
#[CoversNothing]
class RulesetFixerUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The extra rules that every class snippet here would break, and have nothing to do with these tests.
     */
    private const string EXCLUDE_CLASS_RULES = '--exclude=Jumbo.Commenting.RequireDocBlock,Squiz.Classes.ClassFileName';

    /**
     * The extra rule that wants a docblock on every function, which a short snippet doesn't have.
     */
    private const string EXCLUDE_DOC_BLOCK = '--exclude=Jumbo.Commenting.RequireDocBlock';

    #region Fixer tests.

    /**
     * Test that phpcbf puts two short hooks on one line on lines of their own. DisallowMultipleStatements only moves
     * the second, so PropertyHooks has to move the first.
     */
    public function testPhpcbfSplitsTwoShortHooksOnOneLine(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            class Example
            {
                public string $name { get => 'a'; set => trim($value); }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', '--exclude=PSR1.Classes.ClassDeclaration', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            class Example
            {
                public string $name {
                    get => 'a';
                    set => trim($value);
                }
            }

            PHP;
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that phpcbf doesn't fail on section 4.9's "not allowed" promoted hook, which only a person can fix, and that
     * it's still reported.
     */
    public function testPhpcbfDoesNotLoopOnTooComplexPromotedHook(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            class Example
            {
                public function __construct(
                    public string $name {
                        set {
                            $this->name = ucfirst($value);
                        }
                    },
                ) {}
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertStringContainsString('PropertyHooks.TooComplex', $result['output']);
        $this->assertStringNotContainsString('MultiLineFunctionDeclaration.Indent', $result['output']);
    }

    /**
     * Test that phpcbf leaves two hooks on a promoted parameter alone, as the error that remains means moving the
     * property to the class body. The fix for two statements on a line split them first.
     */
    public function testPhpcbfLeavesTwoHooksOnPromotedParameter(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            class Example
            {
                public function __construct(
                    public string $name { get => 'a'; set => ucfirst($value); },
                ) {}
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame($source, $fixed);
        $this->assertStringContainsString('PropertyHooks.TooComplex', $result['output']);
    }

    /**
     * Test that a reference `&` has no space after it, wherever it's used, and that every spacing of a reference
     * assignment is fixed to `$x = &$a`. Jumbo.Operators.OperatorSpacing adds the spaces the `=` needs, and
     * Jumbo.Operators.UnaryOperatorSpacing removes the space after the `&`. A parameter's `&` is reported once, and one
     * with a comment after it isn't fixed. A space after another unary operator, such as `!`, is removed too, which is
     * an extra rule.
     */
    public function testReferenceOperatorHasNoSpaceAfterIt(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $b = & $a;
            $c =& $a;
            $d =&$a;
            $e=&$a;
            $f=& $a;
            $g = & /* Why. */ $a;
            foreach ($a as & $item) {
                $item++;
            }
            $h = [& $b, & $c];
            $i = static function & (int & $j) use (& $b): int {
                return $b;
            };
            $k = $b & $c;
            $l = ! $b;

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $b = &$a;
            $c = &$a;
            $d = &$a;
            $e = &$a;
            $f = &$a;
            $g = & /* Why. */ $a;
            foreach ($a as &$item) {
                $item++;
            }
            $h = [&$b, &$c];
            $i = static function &(int &$j) use (&$b): int {
                return $b;
            };
            $k = $b & $c;
            $l = !$b;

            PHP;

        $reported = substr_count($result['output'], 'UnaryOperatorSpacing.WhitespaceAfter');

        $this->assertSame(11, $reported, $result['output']);
        $this->assertStringNotContainsString('SpacingAfterReference', $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that an object operator at the end of a line is moved to the start of the next, with no blank line left
     * behind. PEAR.WhiteSpace.ObjectOperatorIndent's fix, which Jumbo once used, left one after this sniff's. The
     * chains are too long for one line, so they stay split.
     */
    public function testObjectOperatorAtEndOfLineIsMovedToNextLine(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $someInstanceWithALongNameThatFillsTheLine->
                createSomethingWithALongNameThatFillsTheLine($theFirstArgument)
                ->prepareSomethingWithALongNameThatFillsTheLine($theSecondArgument);

            $user = $theRepositoryWithALongNameThatFillsTheLine->
                findTheUsersWithALongNameThatFillsTheLine($theFirstArgument)
                ->firstOfTheUsersWithALongNameThatFillsTheLine($theSecondArgument);

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $someInstanceWithALongNameThatFillsTheLine
                ->createSomethingWithALongNameThatFillsTheLine($theFirstArgument)
                ->prepareSomethingWithALongNameThatFillsTheLine($theSecondArgument);

            $user = $theRepositoryWithALongNameThatFillsTheLine
                ->findTheUsersWithALongNameThatFillsTheLine($theFirstArgument)
                ->firstOfTheUsersWithALongNameThatFillsTheLine($theSecondArgument);

            PHP;

        $this->assertSame(2, substr_count($result['output'], 'MethodChaining.OperatorAtEndOfLine'), $result['output']);
        $this->assertSame(2, substr_count($result['output'], ' error - '), $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a `static|null` return type is fixed to `?static`, with null in either position, and still parses.
     *
     * Slevomat's fix for it left `?` and `?null`, so Jumbo.TypeHints.CompoundType makes the check instead.
     */
    public function testStaticOrNullReturnTypeIsFixedToShortNullable(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Fluent
            {
                public function next(): static|null
                {
                    return null;
                }

                public function back(): null|static
                {
                    return null;
                }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_RULES, $file];
            $result = $this->runTool('phpcs', $args);
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_RULES, $file]);
            $fixed = (string) file_get_contents($file);
            $after = $this->runTool('phpcs', $args);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($result['output'], 'error - A union of one type and null'));
        $this->assertSame(1, substr_count($result['output'], 'Jumbo.TypeHints.CompoundType.NullPosition'));
        $this->assertStringNotContainsString('SlevomatCodingStandard.TypeHints.DNFTypeHintFormat', $result['output']);
        $this->assertSame(str_replace(['static|null', 'null|static'], '?static', $source), $fixed);
        $this->assertSame(0, $after['exitCode'], $after['output']);
    }

    /**
     * Test that a default value wrapped at an operator is indented once past its parameter, as section 6.4 says, in a
     * method, a closure and an arrow function. The inherited Indent check wanted it level with the parameter, so no
     * layout passed, and phpcbf failed. A parameter indented wrongly is still reported. Each default value is too long
     * for one line, so it stays wrapped.
     */
    public function testWrappedDefaultValueIsIndentedOncePastItsParameter(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Vendor\Package;

            class Flags
            {
                public function set(
                    string $name = self::THE_FIRST_PART_OF_A_LONG_NAME . self::THE_SECOND_PART_OF_A_LONG_NAME
                        . self::THE_THIRD_PART_OF_A_LONG_NAME,
                    int $mode = self::THE_FIRST_FLAG_WITH_A_LONG_NAME | self::THE_SECOND_FLAG_WITH_A_LONG_NAME
                        | self::THE_THIRD_FLAG_WITH_A_LONG_NAME,
                    int $size = PHP_INT_SIZE === self::THE_SIZE_OF_AN_INTEGER_ON_A_SIXTY_FOUR_BIT_PLATFORM_IN_BYTES
                        ? self::THE_FIRST_FLAG_WITH_A_LONG_NAME
                        : self::THE_SECOND_FLAG_WITH_A_LONG_NAME,
                ): void {
                    $closure = static function (
                        string $name = self::THE_FIRST_PART_OF_A_LONG_NAME . self::THE_SECOND_PART_OF_A_LONG_NAME
                            . self::THE_THIRD_PART_OF_A_LONG_NAME,
                    ) {
                        run($name);

                        return $name;
                    };
                    $arrow = static fn(
                        int $mode = self::THE_FIRST_FLAG_WITH_A_LONG_NAME + self::THE_SECOND_FLAG_WITH_A_LONG_NAME
                            + self::THE_THIRD_FLAG_WITH_A_LONG_NAME,
                    ): int => $mode;
                }
            }

            PHP;
        $level = str_replace("\n            . self::THE_THIRD_PART", "\n        . self::THE_THIRD_PART", $source);
        $file = $this->copyToTempFile(null, $source);
        $levelFile = $this->copyToTempFile(null, $level);
        $wrongIndent = <<<'PHP'
            <?php

            declare(strict_types=1);

            function a(
                    int $b,
              int $c,
              ): void {}

            PHP;
        $indented = $this->copyToTempFile(null, $wrongIndent);

        try {
            $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_RULES];
            $result = $this->runTool('phpcs', [...$args, $file]);
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_RULES, $levelFile]);
            $fixed = (string) file_get_contents($levelFile);
            $wrong = $this->runTool('phpcs', [...$args, $indented]);
        } finally {
            unlink($file);
            unlink($levelFile);
            unlink($indented);
        }

        $this->assertSame(0, $result['exitCode'], $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($source, $fixed);
        $this->assertSame(3, substr_count($wrong['output'], 'MultiLineFunctionDeclaration.ParameterIndent'));
        $this->assertStringNotContainsString('MultiLineFunctionDeclaration.Indent', $wrong['output']);
    }

    /**
     * Test that a first-class callable split over lines is fixed to `foo(...)`, as section 4.8 requires, with no comma
     * added after the `...`, which Slevomat's trailing comma sniff did. With a comment before the `...`, only the side
     * after it is fixed, and phpcbf doesn't fail.
     */
    public function testSplitFirstClassCallableIsJoinedWithNoComma(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = strlen(
                ...
            );
            $b = strlen(
                // Why.
                ...
            );

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = strlen(...);
            $b = strlen(
                // Why.
                ...);

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(2, substr_count($result['output'], 'FirstClassCallableSpacing.SpacingBefore'));
        $this->assertSame(2, substr_count($result['output'], 'FirstClassCallableSpacing.SpacingAfter'));
        $this->assertStringNotContainsString('MissingTrailingComma', $result['output']);
        $this->assertStringNotContainsString('FunctionCallLayout', $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that an attribute on a readonly anonymous class is fixed to section 8's layout, with `readonly class` on the
     * line after the attributes, and the body indented from it.
     */
    public function testAttributeOnReadonlyAnonClassIsFixedToSectionEightLayout(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = new #[A] readonly class {
                public int $b;
            };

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

            $a = new
                #[A]
                readonly class {
                    public int $b;
                };

            PHP;
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that a closure's `use` on the line after its parameter list's closing parenthesis is joined to that line.
     *
     * The two inherited fixes for it undid each other until phpcbf failed. The parameters are too long for one line, so
     * the list stays split.
     */
    public function testClosureUseOnItsOwnLineIsJoined(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = static function (
                string $theFirstParameterWithALongNameThatFillsTheLine,
                string $theSecondParameterWithALongNameThatFillsTheLine,
            )
            use ($c) {
                run($c);

                return 1;
            };

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = static function (
                string $theFirstParameterWithALongNameThatFillsTheLine,
                string $theSecondParameterWithALongNameThatFillsTheLine,
            ) use ($c) {
                run($c);

                return 1;
            };

            PHP;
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
     * Test that a multi-line array may start a split condition, on the line after the opening parenthesis, and that one
     * on the parenthesis's line is moved there. The array sniff's fix and the control structure sniff's undid each
     * other until phpcbf failed. The array is too long for one line, so it stays split.
     */
    public function testArrayStartingSplitConditionGoesOnNextLine(): void
    {
        $valid = <<<'PHP'
            <?php

            declare(strict_types=1);

            if (
                [
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                    $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                ] === $expected
            ) {
                run();
            }

            while (
                [
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                    $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                ] === $expected
            ) {
                run();
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            if (
                [
                    $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                    $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                ] === $expected
            ) {
                run();
            }

            PHP;
        $joined = <<<'PHP'
            <?php

            declare(strict_types=1);

            if ([
                $theFirstValueWithALongNameThatFillsMoreThanHalfOfTheLine,
                $theSecondValueWithALongNameThatFillsMoreThanHalfOfTheLine,
            ] === $expected) {
                run();
            }

            PHP;
        $validFile = $this->copyToTempFile(null, $valid);
        $joinedFile = $this->copyToTempFile(null, $joined);

        try {
            $result = $this->runTool('phpcs', ['--standard=Jumbo', $validFile]);
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $joinedFile]);
            $fixed = (string) file_get_contents($joinedFile);
        } finally {
            unlink($validFile);
            unlink($joinedFile);
        }

        $this->assertSame(0, $result['exitCode'], $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a one-line block declare is fixed with no stray blank line, which two fixes for its brace would add.
     */
    public function testOneLineBlockDeclareIsFixedWithNoBlankLine(): void
    {
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);
            declare(ticks=1) {
                echo 1;
            }

            PHP;
        $file = $this->copyToTempFile(null, "<?php\n\ndeclare(strict_types=1);\ndeclare(ticks=1) { echo 1; }\n");

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a one-line block declare with no space inside its braces keeps the `;` before its closing brace, which
     * the fix for the brace's alignment deleted.
     */
    public function testOneLineBlockDeclareWithNoSpacesKeepsItsSemicolon(): void
    {
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);
            declare(ticks=1) {
                echo 1;
            }

            PHP;
        $file = $this->copyToTempFile(null, "<?php\n\ndeclare(strict_types=1);\ndeclare(ticks=1) {echo 1;}\n");

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a heredoc on the line after `=`, or after an `=` on the next line, is fixed to `$x = <<<'EOT'`, with
     * OperatorPlacement leaving the `=` alone, and the result passes.
     */
    public function testHeredocAfterAssignmentIsJoinedToItsVariable(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a =
            <<<'EOT'
                Hello
                EOT;

            $b
                = <<<'EOT'
                Hello
                EOT;

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $a = <<<'EOT'
                Hello
                EOT;

            $b = <<<'EOT'
                Hello
                EOT;

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
        $this->assertStringNotContainsString('HeredocLayout', $result['output']);
        $this->assertStringNotContainsString('OperatorPlacement', $result['output']);
    }

    /**
     * Test that a `do` loop with no braces is given them, and that the `while` that ends it isn't taken for a loop with
     * no body. The fix for that replaced its `;` with `{}`, which is a parse error.
     */
    public function testDoLoopWithNoBracesKeepsItsWhile(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            do
                $i++;
            while ($i < 10);

            do run(); while ($ready);

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            do {
                $i++;
            } while ($i < 10);

            do {
                run();
            } while ($ready);

            PHP;

        $this->assertStringNotContainsString('ControlStructureEmptyStatement', $result['output']);
        $this->assertSame($expected, $fixed);
    }

    /**
     * Test that a file's first statement indented too far is reported and fixed, split over lines or not. Nothing
     * reported it, so ScopeIndent wanted the next statement indented to match, ConsistentIndent undid that, and phpcbf
     * failed.
     */
    public function testOverIndentedFirstStatementIsFixed(): void
    {
        $source = <<<'PHP'
            <?php

             $a = [
                 1,
             ];

            $b = 2;

            PHP;
        $expected = <<<'PHP'
            <?php

            $a = [
                1,
            ];

            $b = 2;

            PHP;
        $file = $this->copyToTempFile(null, $source);
        $single = $this->copyToTempFile(null, "<?php\n\n    \$a = 1;\n");

        $exclude = '--exclude=Jumbo.Files.DeclareStatement,Jumbo.Formatting.ExpressionFormat';

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $exclude, $file]);
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', $exclude, $file, $single]);
            $fixed = (string) file_get_contents($file);
            $fixedSingle = (string) file_get_contents($single);
        } finally {
            unlink($file);
            unlink($single);
        }

        $this->assertMatchesRegularExpression('/:3:\\d+: error - .*ConsistentIndent\\.Incorrect/', $result['output']);
        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame("<?php\n\n\$a = 1;\n", $fixedSingle);
    }

    /**
     * Test that the indent sniffs leave a block in a case alone when statements follow it. ScopeIndent moved its
     * closing brace level with the case, and ConsistentIndent then moved the statement after it, leaving both indented
     * wrongly. Jumbo.PHP.RemoveUnnecessaryCode, which removes the block's braces, is left out.
     */
    public function testPhpcbfLeavesBlockInCaseAlone(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            switch ($a) {
                case 1:
                    {
                        echo 'a';
                    }
                    echo 'b';
                    break;
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $exclude = '--exclude=Jumbo.PHP.RemoveUnnecessaryCode';
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', $exclude, '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $exclude, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(0, $result['exitCode'], $result['output']);
        $this->assertSame($source, $fixed);
    }

    /**
     * Test that a heredoc argument indented too little is fixed with its body and closing marker moved together, and
     * the result passes. The inherited fix for the argument's indent moved the marker but not the body, which is a
     * parse error.
     */
    public function testUnderIndentedHeredocArgumentIsFixedToValidCode(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            function a(string $name): void
            {
              foo(
                $name,
                <<<EOT
                    Hello {$name}
                    EOT,
              );
            }

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            function a(string $name): void
            {
                foo(
                    $name,
                    <<<EOT
                        Hello {$name}
                        EOT,
                );
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $fixer = $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_DOC_BLOCK, $file]);
            $fixed = (string) file_get_contents($file);
            $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_DOC_BLOCK, $file];
            $result = $this->runTool('phpcs', $args);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $fixer['output']);
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that a CRLF in a string, after an LF first line, is an error, with no warning that the file has mixed line
     * endings, and that phpcbf escapes its CR, then its LF, so the value doesn't change:
     * Jumbo.Formatting.ExpressionFormat leaves the string until Jumbo.Files.LineEndings has escaped the CR. A CRLF
     * before a nowdoc's closing marker isn't part of the value, so it becomes LF. Generic.Files.LineEndings only looked
     * at the first line.
     */
    public function testCrlfInStringAfterLfFirstLineIsEscaped(): void
    {
        $source = "<?php\n\ndeclare(strict_types=1);\n\n\$a = 'x\r\ny';\n\$b = <<<'EOT'\n    x\r\n    EOT;\n";
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: (\w+) - .*\(([\w.]+)\)$/m', $result['output'], $matches, PREG_SET_ORDER);
        $reports = array_map(static fn(array $match): string => "{$match[1]} {$match[2]} {$match[3]}", $matches);
        $code = 'Jumbo.Files.LineEndings.InvalidEOLChar';

        $expected = "<?php\n\ndeclare(strict_types=1);\n\n\$a = \"x\\r\\ny\";\n\$b = <<<'EOT'\n    x\n    EOT;\n";

        $this->assertSame(["5 error {$code}", "8 error {$code}"], $reports, $result['output']);
        $this->assertSame($expected, $fixed);
    }

    #endregion

    /**
     * Test that a closure's attribute blocks in an array are fixed onto lines of their own, straight before the
     * closure: a list array is split, and after a pair's `=>` the blocks and the closure go in parentheses, which
     * replace a line break after the `=>`.
     */
    public function testAttributedClosuresInArraysAreLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $handlers = [
                'save' => #[Pure] static fn(int $x): int => $x,
                'load' =>
                    #[Pure]
                    static fn(int $x): int => $x,
            ];
            $callbacks = [#[Pure] static fn(int $x): int => $x];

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

            $handlers = [
                'save' => (
                    #[Pure]
                    static fn(int $x): int => $x
                ),
                'load' => (
                    #[Pure]
                    static fn(int $x): int => $x
                ),
            ];
            $callbacks = [
                #[Pure]
                static fn(int $x): int => $x,
            ];

            PHP;
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that a closure's attribute blocks are fixed onto lines of their own, straight before the closure: an
     * argument list is split, and after other code, as a named argument's name, an assignment or `return`, the blocks
     * and the closure go in parentheses. A named argument's list is split too, as the parentheses are split over lines.
     */
    public function testAttributedClosuresAreLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $doubled = array_map(#[Pure] static fn(int $x): int => $x * 2, $items);
            usort($items, #[A] #[B] static function ($a, $b) use (&$calls): int {
                return $a <=> $b;
            });
            $items->each(callback: #[Pure] static function ($item): void {
                run($item);
            });
            $oneLine = #[A] #[B] static fn($x) => $x;
            $notIndented = #[A]
            #[B]
            static fn($x) => $x;
            $called = (#[Pure] static fn(int $x): int => $x * $x)(5) + 100;
            $make = static function (): Closure {
                run(1);
                return #[Pure] static fn(int $x): int => $x * 2;
            };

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

            $doubled = array_map(
                #[Pure]
                static fn(int $x): int => $x * 2,
                $items,
            );
            usort(
                $items,
                #[A]
                #[B]
                static function ($a, $b) use (&$calls): int {
                    return $a <=> $b;
                },
            );
            $items->each(
                callback: (
                    #[Pure]
                    static function ($item): void {
                        run($item);
                    }
                ),
            );
            $oneLine = (
                #[A]
                #[B]
                static fn($x) => $x
            );
            $notIndented = (
                #[A]
                #[B]
                static fn($x) => $x
            );
            $called = (
                #[Pure]
                static fn(int $x): int => $x * $x
            )(5) + 100;
            $make = static function (): Closure {
                run(1);
                return (
                    #[Pure]
                    static fn(int $x): int => $x * 2
                );
            };

            PHP;
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that a closure with an attribute goes in parentheses as a parameter's default value.
     */
    public function testAttributedClosureAsDefaultValueIsLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            /**
             * Reduce.
             *
             * @param list<int> $items
             */
            function reduce(array $items, Closure $callback = #[Pure] static function (int $carry, int $item): int {
                return $carry + $item;
            }): int {
                return array_reduce($items, $callback, 0);
            }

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

            /**
             * Reduce.
             *
             * @param list<int> $items
             */
            function reduce(
                array $items,
                Closure $callback = (
                    #[Pure]
                    static function (int $carry, int $item): int {
                        return $carry + $item;
                    }
                ),
            ): int {
                return array_reduce($items, $callback, 0);
            }

            PHP;
        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $result['exitCode'], $result['output']);
    }

    /**
     * Test that phpcbf never changes a native `bool` return type to the `@return`'s `true`. A capitalized `True`
     * followed by a lower-case word starts the description, so the native type is added to the tag. In lower case,
     * `true` is a type, and the less specific native type is reported, but not fixed, as the doc type may be wrong.
     */
    public function testReturnTrueOnSuccessKeepsBoolReturnType(): void
    {
        $sources = [
            'True' => ['True on success, false on failure.', 'bool True on success, false on failure.', 0],
            'true' => ['true on success, false on failure.', 'true on success, false on failure.', 1],
        ];
        foreach ($sources as $name => [$description, $expected, $errors]) {
            $source = <<<PHP
                <?php

                declare(strict_types=1);

                namespace Acme;

                /**
                 * Save the settings.
                 *
                 * @param string \$path The file to save them in.
                 * @return {$description}
                 */
                function saveSettings(string \$path): bool
                {
                    return file_put_contents(\$path, 'a') !== false;
                }

                PHP;
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
                $after = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            $this->assertStringContainsString("@return {$expected}", $fixed, $name);
            $this->assertStringContainsString('function saveSettings(string $path): bool', $fixed, $name);
            $code = 'Jumbo.TypeHints.ReturnTypeHint.LessSpecificNativeTypeHint';
            $this->assertSame($errors, substr_count($after['output'], $code), $after['output']);
        }
    }
}
