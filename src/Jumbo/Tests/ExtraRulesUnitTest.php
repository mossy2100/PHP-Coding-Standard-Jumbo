<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that each sniff from another standard that the Jumbo ruleset adds as an extra rule reports a violation, with
 * the type the ruleset gives it.
 *
 * The per-sniff tests only cover the Jumbo sniffs. So without these, nothing fails if one of these rules is removed
 * from the ruleset, or a new release of its standard renames its code. Each row is a small file that breaks one rule.
 * phpcs runs once, over all of them.
 *
 * A rule the ruleset sets a property or an exclude on is tested in RulesetPropertiesUnitTest, and one that adds to what
 * a PER rule's sniff reports in RulesetExtraRulesUnitTest.
 */
#[CoversNothing]
class ExtraRulesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * A file that breaks each rule, the code it must be reported with, and the message's type.
     *
     * @var array<string, array{string, string, string}>
     */
    private const array RULES = [
        'a second semicolon after a statement'
            => ["<?php\n\n\$a = 1;;\n", 'SlevomatCodingStandard.PHP.UselessSemicolon.UselessSemicolon', 'error'],
        'a merge conflict marker' => [
            "<?php\n\n/*\n<<<<<<< HEAD\none\n=======\ntwo\n>>>>>>> branch\n*/\n",
            'Generic.VersionControl.GitMergeConflict.OpenerFound',
            'error',
        ],
        'true with a leading backslash'
            => ["<?php\n\n\$a = \\true;\n", 'Universal.PHP.NoFQNTrueFalseNull.Found', 'error'],
        'two spaces before a return type' => [
            "<?php\n\nfunction foo():  void {}\n",
            'SlevomatCodingStandard.TypeHints.ReturnTypeHintSpacing.MultipleSpacesBetweenColonAndTypeHint',
            'error',
        ],
        'a null default on a type that isn\'t nullable' => [
            "<?php\n\nfunction foo(int \$a = null): void {}\n",
            'SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue.NullabilityTypeMissing',
            'error',
        ],
        'a property with no type' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public $a;
                }

                PHP,
            'SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingAnyTypeHint',
            'error',
        ],
        'a class constant with no type' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public const A = 1;
                }

                PHP,
            'SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint',
            'error',
        ],
        'int[] in a doc comment' => [
            <<<'PHP'
                <?php

                /**
                 * Foo.
                 *
                 * @param int[] $a The values.
                 */
                function foo(array $a): void {}

                PHP,
            'SlevomatCodingStandard.TypeHints.DisallowArrayTypeHintSyntax.DisallowedArrayTypeHintSyntax',
            'error',
        ],
        'two statements in a short echo tag'
            => ["<?= \$a; echo \$b ?>\n", 'Universal.PHP.OneStatementInShortEchoTag.MultipleFound', 'error'],
        'a function and a class in one file' => [
            <<<'PHP'
                <?php

                class Foo {}

                function bar(): void {}

                PHP,
            'Universal.Files.SeparateFunctionsFromOO.Mixed',
            'error',
        ],
        'two spaces after namespace' => [
            "<?php\n\nnamespace  Vendor\\Package;\n",
            'SlevomatCodingStandard.Namespaces.NamespaceDeclaration.InvalidWhitespaceAfterNamespace',
            'error',
        ],
        'two namespaces in one file' => [
            <<<'PHP'
                <?php

                namespace Vendor\Package;

                $a = 1;

                namespace Vendor\Other;

                $b = 1;

                PHP,
            'SlevomatCodingStandard.Namespaces.RequireOneNamespaceInFile.MoreNamespacesInFile',
            'error',
        ],
        'an import aliased to its own name' => [
            "<?php\n\nuse Vendor\\Other\\Alpha as Alpha;\n",
            'SlevomatCodingStandard.Namespaces.UselessAlias.UselessAlias',
            'error',
        ],
        'no blank line between a property and a method' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public int $a = 1;
                    public function bar(): void {}
                }

                PHP,
            'SlevomatCodingStandard.Classes.ClassMemberSpacing.IncorrectCountOfBlankLinesBetweenMembers',
            'error',
        ],
        'a property fetched by a string in braces' => [
            "<?php\n\n\$a = \$b->{'foo'};\n",
            'SlevomatCodingStandard.Classes.DisallowStringExpressionPropertyFetch.DisallowedStringExpressionPropertyFet'
                . 'ch',
            'error',
        ],
        'two blank lines between methods' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public function bar(): void {}


                    public function baz(): void {}
                }

                PHP,
            'SlevomatCodingStandard.Classes.MethodSpacing.IncorrectLinesCountBetweenMethods',
            'error',
        ],
        'get_class() for a class name' => [
            "<?php\n\n\$a = get_class(\$b);\n",
            'SlevomatCodingStandard.Classes.ModernClassNameReference.ClassNameReferencedViaFunctionCall',
            'error',
        ],
        'a class naming itself for its own constant' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public const int A = 1;

                    public function bar(): int
                    {
                        return Foo::A;
                    }
                }

                PHP,
            'SlevomatCodingStandard.Classes.RequireSelfReference.RequiredSelfReference',
            'error',
        ],
        'a class whose properties are all readonly' => [
            <<<'PHP'
                <?php

                final class Foo
                {
                    public function __construct(public readonly int $a, public readonly int $b) {}
                }

                PHP,
            'SlevomatCodingStandard.Classes.ReadonlyClass.ClassCanBeReadonly',
            'error',
        ],
        'a property assigned from a constructor parameter' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    private int $a;

                    public function __construct(int $a)
                    {
                        $this->a = $a;
                    }
                }

                PHP,
            'SlevomatCodingStandard.Classes.RequireConstructorPropertyPromotion.RequiredConstructorPropertyPromotion',
            'error',
        ],
        'traits out of alphabetical order' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    use Zebra;
                    use Alpha;
                }

                PHP,
            'SlevomatCodingStandard.Classes.TraitUseOrder.IncorrectOrder',
            'error',
        ],
        'interfaces out of alphabetical order' => [
            "<?php\n\nclass Foo implements Zebra, Alpha {}\n",
            'Universal.OOStructures.AlphabeticExtendsImplements.ImplementsWrongOrder',
            'error',
        ],
        'a method that only calls its parent' => [
            <<<'PHP'
                <?php

                class Foo extends Bar
                {
                    public function baz(int $a): int
                    {
                        return parent::baz($a);
                    }
                }

                PHP,
            'Generic.CodeAnalysis.UselessOverridingMethod.Found',
            'warning',
        ],
        'a constructor that returns a value' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public function __construct()
                    {
                        return 1;
                    }
                }

                PHP,
            'Universal.CodeAnalysis.ConstructorDestructorReturn.ReturnValueFound',
            'warning',
        ],
        '$this in a static method' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    public static function bar(): object
                    {
                        return $this;
                    }
                }

                PHP,
            'Squiz.Scope.StaticThisUsage.Found',
            'error',
        ],
        'in_array() without its strict argument' => [
            "<?php\n\n\$a = in_array(\$b, \$c);\n",
            'SlevomatCodingStandard.Functions.StrictCall.StrictParameterMissing',
            'error',
        ],
        'a default value on a parameter before a required one' => [
            "<?php\n\nfunction foo(int \$a = 0, int \$b): void {}\n",
            'SlevomatCodingStandard.Functions.UselessParameterDefaultValue.UselessParameterDefaultValue',
            'error',
        ],
        'a direct call to __invoke()' => [
            "<?php\n\n\$a = \$b->__invoke(1);\n",
            'SlevomatCodingStandard.PHP.DisallowDirectMagicInvokeCall.DisallowDirectMagicInvokeCall',
            'error',
        ],
        'six levels of nesting' => [
            <<<'PHP'
                <?php

                function foo(int $a): int
                {
                    if ($a > 1) {
                        if ($a > 2) {
                            if ($a > 3) {
                                if ($a > 4) {
                                    if ($a > 5) {
                                        if ($a > 6) {
                                            return 1;
                                        }
                                    }
                                }
                            }
                        }
                    }

                    return 0;
                }

                PHP,
            'Generic.Metrics.NestingLevel.TooHigh',
            'warning',
        ],
        'the backtick operator' => ["<?php\n\n\$a = `ls`;\n", 'Generic.PHP.BacktickOperator.Found', 'error'],
        'a call to a deprecated function'
            => ["<?php\n\n\$a = utf8_encode(\$b);\n", 'Generic.PHP.DeprecatedFunctions.Deprecated', 'error'],
        'eval()' => ["<?php\n\neval('\$a = 1;');\n", 'Squiz.PHP.Eval.Discouraged', 'warning'],
        'a native function called in upper case'
            => ["<?php\n\n\$a = STRLEN(\$b);\n", 'Squiz.PHP.LowercasePHPFunctions.CallUppercase', 'error'],
        'a function declared inside a function' => [
            <<<'PHP'
                <?php

                function foo(): void
                {
                    function bar(): void {}
                }

                PHP,
            'Squiz.PHP.InnerFunctions.NotAllowed',
            'error',
        ],
        'the global keyword' => [
            <<<'PHP'
                <?php

                function foo(): void
                {
                    global $a;
                    $a = 1;
                }

                PHP,
            'Squiz.PHP.GlobalKeyword.NotAllowed',
            'error',
        ],
        'is_null()' => ["<?php\n\n\$a = is_null(\$b);\n", 'PhpCollective.PHP.NoIsNull.NoIsNull', 'error'],
        'echo sprintf()'
            => ["<?php\n\necho sprintf('%s', \$a);\n", 'Universal.CodeAnalysis.NoEchoSprintf.Found', 'error'],
        'dirname(__FILE__)'
            => ["<?php\n\n\$a = dirname(__FILE__);\n", 'Modernize.FunctionCalls.Dirname.FileConstant', 'error'],
        'if (true)' => [
            <<<'PHP'
                <?php

                if (true) {
                    run();
                }

                PHP,
            'Generic.CodeAnalysis.UnconditionalIfStatement.Found',
            'warning',
        ],
        'an else after a return' => [
            <<<'PHP'
                <?php

                function foo(int $a): int
                {
                    if ($a > 1) {
                        return 1;
                    } else {
                        return 2;
                    }
                }

                PHP,
            'PhpCollective.ControlStructures.UnneededElse.UnneededElse',
            'error',
        ],
        'a foreach with one variable for the key and the value' => [
            <<<'PHP'
                <?php

                foreach ($a as $b => $b) {
                    run($b);
                }

                PHP,
            'Universal.CodeAnalysis.ForeachUniqueAssignment.NotUnique',
            'error',
        ],
        'goto' => [
            <<<'PHP'
                <?php

                goto end;
                end:
                run();

                PHP,
            'Generic.PHP.DiscourageGoto.Found',
            'warning',
        ],
        'continue in a switch' => [
            <<<'PHP'
                <?php

                foreach ($a as $b) {
                    switch ($b) {
                        case 1:
                            continue;
                        default:
                            run();
                            break;
                    }
                }

                PHP,
            'SlevomatCodingStandard.ControlStructures.DisallowContinueWithoutIntegerOperandInSwitch.DisallowedContinueW'
                . 'ithoutIntegerOperandInSwitch',
            'error',
        ],
        'an if that returns true, then a return of false' => [
            <<<'PHP'
                <?php

                function foo(int $a): bool
                {
                    if ($a > 1) {
                        return true;
                    }

                    return false;
                }

                PHP,
            'SlevomatCodingStandard.ControlStructures.UselessIfConditionWithReturn.UselessIfCondition',
            'error',
        ],
        'a caught exception that isn\'t used' => [
            <<<'PHP'
                <?php

                try {
                    run();
                } catch (Exception $e) {
                    report();
                }

                PHP,
            'SlevomatCodingStandard.Exceptions.RequireNonCapturingCatch.NonCapturingCatchRequired',
            'error',
        ],
        '$a = $a + 1 for $a += 1' => [
            "<?php\n\n\$a = \$a + 1;\n",
            'SlevomatCodingStandard.Operators.RequireCombinedAssignmentOperator.RequiredCombinedAssignmentOperator',
            'error',
        ],
        '$a = $a ?? 1 for $a ??= 1' => [
            "<?php\n\n\$a = \$a ?? 1;\n",
            'SlevomatCodingStandard.ControlStructures.RequireNullCoalesceEqualOperator.RequiredNullCoalesceEqualOperato'
                . 'r',
            'error',
        ],
        'isset() in a ternary for ??' => [
            "<?php\n\n\$a = isset(\$b) ? \$b : 1;\n",
            'SlevomatCodingStandard.ControlStructures.RequireNullCoalesceOperator.NullCoalesceOperatorNotUsed',
            'error',
        ],
        'an if and else that assign one variable' => [
            <<<'PHP'
                <?php

                if ($a) {
                    $b = 1;
                } else {
                    $b = 2;
                }

                PHP,
            'SlevomatCodingStandard.ControlStructures.RequireTernaryOperator.TernaryOperatorNotUsed',
            'error',
        ],
        'the and operator'
            => ["<?php\n\n\$a = \$b and \$c;\n", 'Squiz.Operators.ValidLogicalOperators.NotAllowed', 'error'],
        'a ternary of true and false' => [
            "<?php\n\n\$a = \$b > 1 ? true : false;\n",
            'SlevomatCodingStandard.ControlStructures.UselessTernaryOperator.UselessTernaryOperator',
            'error',
        ],
        'a double negative'
            => ["<?php\n\n\$a = !!\$b;\n", 'Universal.CodeAnalysis.NoDoubleNegative.FoundDouble', 'error'],
        '<> for !=' => ["<?php\n\n\$a = \$b <> \$c;\n", 'PhpCollective.PHP.NotEqual.NotEqualInvalid', 'error'],
        'a space before an array access' => [
            "<?php\n\n\$a = \$b [1];\n",
            'SlevomatCodingStandard.Arrays.ArrayAccess.NoSpaceBeforeBrackets',
            'error',
        ],
        'an array created by appending to it' => [
            <<<'PHP'
                <?php

                function foo(): array
                {
                    $a[] = 1;

                    return $a;
                }

                PHP,
            'SlevomatCodingStandard.Arrays.DisallowImplicitArrayCreation.ImplicitArrayCreationUsed',
            'error',
        ],
        'an array with a key on some elements only' => [
            "<?php\n\n\$a = ['a' => 1, 2];\n",
            'SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed.DisallowedPartiallyKeyed',
            'error',
        ],
        'list() for []'
            => ["<?php\n\nlist(\$a, \$b) = \$c;\n", 'SlevomatCodingStandard.PHP.ShortList.LongListUsed', 'error'],
        'an array key used twice'
            => ["<?php\n\n\$a = ['a' => 1, 'a' => 2];\n", 'Universal.Arrays.DuplicateArrayKey.Found', 'error'],
        'an empty comment' => [
            <<<'PHP'
                <?php

                //
                $a = 1;

                PHP,
            'SlevomatCodingStandard.Commenting.EmptyComment.EmptyComment',
            'error',
        ],
        'a docblock star out of line' => [
            <<<'PHP'
                <?php

                /**
                  * Foo.
                 */
                function foo(): void {}

                PHP,
            'Squiz.Commenting.DocCommentAlignment.SpaceBeforeStar',
            'error',
        ],
        'a blank line before a docblock\'s end' => [
            <<<'PHP'
                <?php

                /**
                 * Foo.
                 *
                 */
                function foo(): void {}

                PHP,
            'Generic.Commenting.DocComment.SpacingAfter',
            'error',
        ],
        'a docblock opened with three stars' => [
            <<<'PHP'
                <?php

                /***
                 * Foo.
                 */
                function foo(): void {}

                PHP,
            'PhpCollective.Commenting.DocBlockStructure.InvalidOpening',
            'error',
        ],
        'no space after the comma in a doc comment type' => [
            <<<'PHP'
                <?php

                /**
                 * Foo.
                 *
                 * @param array<int,string> $a The values.
                 */
                function foo(array $a): void {}

                PHP,
            'PhpCollective.Commenting.DocBlockTagIterable.Definition',
            'error',
        ],
        '@return self on a method that returns $this' => [
            <<<'PHP'
                <?php

                class Foo
                {
                    /**
                     * Fluent.
                     *
                     * @return self
                     */
                    public function bar(): static
                    {
                        return $this;
                    }
                }

                PHP,
            'PhpCollective.Commenting.DocBlockReturnSelf.SelfVsThis',
            'error',
        ],
        'an @var where assert() would do' => [
            <<<'PHP'
                <?php

                function foo(mixed $b): void
                {
                    /** @var int $a */
                    $a = $b;
                    run($a);
                }

                PHP,
            'SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion',
            'error',
        ],
        'a space after <<<' => [
            <<<'PHP'
                <?php

                $a = <<< 'EOT'
                    abc
                    EOT;

                PHP,
            'Generic.WhiteSpace.HereNowdocIdentifierSpacing.SpaceFound',
            'error',
        ],
        'a variable variable' => [
            "<?php\n\n\$a = \$\$b;\n",
            'SlevomatCodingStandard.Variables.DisallowVariableVariable.DisallowedVariableVariable',
            'error',
        ],
        'one variable assigned twice in a statement' => [
            "<?php\n\n\$a = \$a = 1;\n",
            'SlevomatCodingStandard.Variables.DuplicateAssignmentToVariable.DuplicateAssignment',
            'error',
        ],
        '$_REQUEST' => ["<?php\n\n\$a = \$_REQUEST['a'];\n", 'Generic.PHP.DisallowRequestSuperglobal.Found', 'error'],
    ];

    /**
     * The messages phpcs gave for each rule's file, as "type code", or null before phpcs has run.
     *
     * @var array<string, list<string>>|null
     */
    private static ?array $reports = null;

    /**
     * Provide the name of each rule.
     *
     * @return iterable<string, array{string}> The rule's name, keyed by itself.
     */
    public static function extraRuleProvider(): iterable
    {
        foreach (array_keys(self::RULES) as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Test that a rule's file is reported with the rule's code and type.
     *
     * @param string $name The rule's name.
     */
    #[DataProvider('extraRuleProvider')]
    public function testExtraRuleIsReported(string $name): void
    {
        [, $code, $type] = self::RULES[$name];
        self::$reports
            ??= $this->collectReports('Jumbo', array_map(static fn(array $rule): string => $rule[0], self::RULES));
        $reports = self::$reports[$name] ?? [];

        $this->assertContains("{$type} {$code}", $reports, 'Reported: ' . implode(', ', $reports));
    }

    /**
     * Test that a PHP file that can be executed is reported, by Generic.Files.ExecutableFile. It has no row, as what's
     * wrong is the file's permissions, not its contents.
     */
    public function testExecutableFileIsReported(): void
    {
        $file = $this->copyToTempFile(null, "<?php\n\n\$a = 1;\n");
        chmod($file, 0o755);

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('error - ', $result['output']);
        $this->assertStringContainsString('Generic.Files.ExecutableFile.Executable', $result['output']);
    }
}
