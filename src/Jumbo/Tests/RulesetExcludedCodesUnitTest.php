<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that a code the Jumbo ruleset excludes, as another sniff reports the same problem, stays excluded, and that the
 * other sniff reports it.
 *
 * Without these, nothing fails if an exclude is removed from the ruleset, and each problem would be reported twice. So
 * each row's code is also run with the excluded code's sniff alone, which must report it. A row that no longer does,
 * after a release of the sniff's standard, tests nothing.
 *
 * An exclude tested in RulesetPropertiesUnitTest or RulesetReportedOnceUnitTest has no row.
 */
#[CoversNothing]
class RulesetExcludedCodesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * Each file, and the code that Jumbo reports in place of each excluded one.
     *
     * @var array<string, array{string, array<string, string>}>
     */
    private const array EXCLUDED = [
        'a tab for an indent' => [
            "<?php\n\nif (\$a) {\n\trun();\n}\n",
            [
                'Generic.WhiteSpace.DisallowTabIndent.TabsUsed'
                    => 'Jumbo.PHP.DisallowInvisibleCharacters.InvisibleCharacter',
            ],
        ],
        'CRLF line endings' => [
            "<?php\r\n\r\nrun();\r\n",
            ['Generic.Files.LineEndings.InvalidEOLChar' => 'Jumbo.Files.LineEndings.InvalidEOLChar'],
        ],
        'code after a class\'s closing brace' => [
            "<?php\n\nclass Foo\n{\n    public int \$a = 1;\n} run();\n",
            [
                'PSR12.Classes.ClosingBrace.StatementAfter' => 'Jumbo.Formatting.AfterClosingBrace.StatementAfter',
                'Jumbo.Classes.ClassDeclaration.CloseBraceSameLine'
                    => 'Jumbo.Formatting.AfterClosingBrace.StatementAfter',
            ],
        ],
        'a condition with operators at both ends of its lines' => [
            "<?php\n\nif (\n    \$a &&\n    \$b\n    || \$c\n) {\n    run();\n}\n",
            [
                'PSR12.ControlStructures.BooleanOperatorPlacement.FoundMixed'
                    => 'Jumbo.Operators.OperatorPlacement.AtEndOfLine',
            ],
        ],
        'a method not in camelCase' => [
            "<?php\n\nclass Foo\n{\n    public function Foo_bar(): void {}\n}\n",
            [
                'PSR1.Methods.CamelCapsMethodName.NotCamelCaps'
                    => 'Jumbo.NamingConventions.ValidFunctionName.MethodNotCamelCase',
            ],
        ],
        'a method with a leading underscore' => [
            "<?php\n\nclass Foo\n{\n    public function _foo(): void {}\n}\n",
            [
                'PSR2.Methods.MethodDeclaration.Underscore'
                    => 'Jumbo.NamingConventions.ValidFunctionName.MethodNotCamelCase',
            ],
        ],
        'a method with no visibility' => [
            "<?php\n\nclass Foo\n{\n    function foo(): void {}\n}\n",
            ['Squiz.Scope.MethodScope.Missing' => 'Jumbo.Classes.MemberModifiers.MissingMethodVisibility'],
        ],
        'a space after the ? of a parameter\'s type' => [
            "<?php\n\nfunction foo(? int \$a): void {}\n",
            [
                'PSR12.Functions.NullableTypeDeclaration.WhitespaceFound'
                    => 'Jumbo.Functions.NullableTypeDeclaration.WhitespaceFound',
            ],
        ],
        'a required parameter after an optional one' => [
            "<?php\n\nfunction foo(int \$a = 1, int \$b): void {}\n",
            ['PEAR.Functions.ValidDefaultValue.NotAtEnd' => 'Jumbo.Functions.DefaultValuesLast.NotAtEnd'],
        ],
        'two spaces after a promoted parameter\'s set-visibility' => [
            "<?php\n\nclass Foo\n{\n    public function __construct(public private(set)  int \$a) {}\n}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingAfterSetVisibility'
                    => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            ],
        ],
        'two spaces after a promoted parameter\'s readonly' => [
            "<?php\n\nclass Foo\n{\n    public function __construct(public readonly  int \$a) {}\n}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingAfterReadonly'
                    => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            ],
        ],
        'two spaces before a parameter\'s type' => [
            "<?php\n\nfunction foo(int \$a,  int \$b): void {}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingBeforeHint'
                    => 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionDeclaration',
            ],
        ],
        'two spaces before a parameter with no type' => [
            "<?php\n\nfunction foo(\$a,  \$b): void {}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingBeforeArg'
                    => 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionDeclaration',
            ],
        ],
        'no space before a promoted parameter' => [
            "<?php\n\nclass Foo\n{\n    public function __construct(private int \$a,private int \$b) {}\n}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.NoSpaceBeforePropertyModifier'
                    => 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfterInFunctionDeclaration',
            ],
        ],
        'two spaces before a promoted parameter' => [
            "<?php\n\nclass Foo\n{\n    public function __construct(private int \$a,  private int \$b) {}\n}\n",
            [
                'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingBeforePropertyModifier'
                    => 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionDeclaration',
            ],
        ],
        'the spacing of the commas in an anonymous class\'s arguments' => [
            "<?php\n\n\$a = new class(1 ,2,  3) {};\n",
            [
                'Jumbo.Classes.AnonClassDeclaration.SpaceBeforeComma'
                    => 'Universal.WhiteSpace.CommaSpacing.SpaceBeforeInFunctionCall',
                'Jumbo.Classes.AnonClassDeclaration.NoSpaceAfterComma'
                    => 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfterInFunctionCall',
                'Jumbo.Classes.AnonClassDeclaration.TooMuchSpaceAfterComma'
                    => 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionCall',
            ],
        ],
        'no space between an anonymous class\'s interfaces' => [
            "<?php\n\n\$a = new class implements A,B {};\n",
            [
                'Jumbo.Classes.AnonClassDeclaration.NoSpaceBeforeName'
                    => 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfter',
            ],
        ],
        'two spaces before an anonymous class\'s extends' => [
            "<?php\n\n\$a = new class  extends Foo {};\n",
            [
                'Jumbo.Classes.AnonClassDeclaration.SpaceBeforeExtends'
                    => 'Jumbo.Classes.AnonClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'two spaces before an anonymous class\'s implements' => [
            "<?php\n\n\$a = new class  implements Foo {};\n",
            [
                'Jumbo.Classes.AnonClassDeclaration.SpaceBeforeImplements'
                    => 'Jumbo.Classes.AnonClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'a line break before an anonymous class\'s extends' => [
            <<<'PHP'
                <?php

                $a = new class ($firstArgumentWithAVeryLongName, $secondArgumentWithAVeryLongName)
                    extends ParentClassWithAVeryLongName {};

                PHP,
            [
                'Jumbo.Classes.AnonClassDeclaration.ExtendsLine'
                    => 'Jumbo.Classes.AnonClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'a line break before an anonymous class\'s implements' => [
            <<<'PHP'
                <?php

                $a = new class ($firstArgumentWithAVeryLongName, $secondArgumentWithAVeryLongName) extends Foo
                    implements InterfaceWithAVeryLongName {};

                PHP,
            [
                'Jumbo.Classes.AnonClassDeclaration.ImplementsLine'
                    => 'Jumbo.Classes.AnonClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'two interfaces on one line of a split list' => [
            <<<'PHP'
                <?php

                interface Foo extends
                    FirstInterfaceWithANameLongEnoughToStopTheJoin,
                    SecondInterfaceWithANameLongEnoughToStopTheJoin, ThirdInterfaceWithANameLongEnoughToStopTheJoin
                {
                    public const int D = 1;
                }

                PHP,
            [
                'Jumbo.Classes.ClassDeclaration.ExtendsInterfaceSameLine'
                    => 'Jumbo.Classes.ClassDeclaration.InterfaceNotOnOwnLine',
            ],
        ],
        'a line break after a class\'s modifier' => [
            "<?php\n\nfinal\nclass Foo {}\n",
            ['Jumbo.Classes.ClassDeclaration.NewlineBeforeKeyword' => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect'],
        ],
        'two spaces before a class\'s extends' => [
            "<?php\n\nclass Foo  extends Bar {}\n",
            [
                'Jumbo.Classes.ClassDeclaration.SpaceAfterName'
                    => 'Jumbo.Classes.ClassDeclaration.HeaderKeywordSpacing',
                'Jumbo.Classes.ClassDeclaration.SpaceBeforeExtends'
                    => 'Jumbo.Classes.ClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'two spaces before a class\'s implements' => [
            "<?php\n\nclass Foo  implements Bar {}\n",
            [
                'Jumbo.Classes.ClassDeclaration.SpaceBeforeImplements'
                    => 'Jumbo.Classes.ClassDeclaration.HeaderKeywordSpacing',
            ],
        ],
        'a line break before a class\'s extends' => [
            <<<'PHP'
                <?php

                class FooClassWithANameLongEnoughToStopTheHeaderBeingJoined
                    extends BarClassWithANameLongEnoughToStopTheHeaderBeingJoined
                {
                    public int $a = 1;
                }

                PHP,
            ['Jumbo.Classes.ClassDeclaration.ExtendsLine' => 'Jumbo.Classes.ClassDeclaration.HeaderKeywordSpacing'],
        ],
        'a line break before a class\'s implements' => [
            <<<'PHP'
                <?php

                class FooClassWithANameLongEnoughToStopTheHeaderBeingJoined extends Baz
                    implements BarClassWithANameLongEnoughToStopTheHeaderBeingJoined
                {
                    public int $a = 1;
                }

                PHP,
            ['Jumbo.Classes.ClassDeclaration.ImplementsLine' => 'Jumbo.Classes.ClassDeclaration.HeaderKeywordSpacing'],
        ],
        'a comment after a class\'s opening brace' => [
            "<?php\n\nclass Foo\n{ // Why.\n    public int \$a = 1;\n}\n",
            [
                'Jumbo.Classes.ClassDeclaration.OpenBraceNotAlone'
                    => 'Jumbo.Classes.ClassDeclaration.ContentAfterOpenBrace',
            ],
        ],
        'the spacing of the commas between a class\'s interfaces' => [
            "<?php\n\nclass Foo implements A , B,C {}\n",
            [
                'Jumbo.Classes.ClassDeclaration.SpaceBeforeComma' => 'Universal.WhiteSpace.CommaSpacing.SpaceBefore',
                'Jumbo.Classes.ClassDeclaration.NoSpaceBeforeName' => 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfter',
            ],
        ],
        'a space after the ? of a property\'s type' => [
            "<?php\n\nclass Foo\n{\n    public ? int \$a = null;\n}\n",
            [
                'Jumbo.Classes.PropertyDeclaration.WhitespaceAfterNullabilitySymbol'
                    => 'Jumbo.Functions.NullableTypeDeclaration.WhitespaceFound',
            ],
        ],
        'two spaces before a property\'s type' => [
            "<?php\n\nclass Foo\n{\n    public  int \$a = 1;\n}\n",
            [
                'Jumbo.Classes.PropertyDeclaration.MultipleSpacesBeforeTypeHint'
                    => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            ],
        ],
        'no space before a property\'s nullable type' => [
            "<?php\n\nclass Foo\n{\n    public?int \$a = null;\n}\n",
            [
                'Jumbo.Classes.PropertyDeclaration.NoSpaceBeforeNullabilitySymbol'
                    => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            ],
        ],
        'two spaces before a property\'s nullable type' => [
            "<?php\n\nclass Foo\n{\n    public  ?int \$a = null;\n}\n",
            [
                'Jumbo.Classes.PropertyDeclaration.MultipleSpacesBeforeNullabilitySymbol'
                    => 'Jumbo.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            ],
        ],
        'a space before a do-while\'s semicolon' => [
            "<?php\n\ndo {\n    run();\n} while (\$a) ;\n",
            [
                'Jumbo.ControlStructures.ControlSignature.SpaceBeforeSemicolon'
                    => 'Jumbo.WhiteSpace.SemicolonSpacing.Incorrect',
            ],
        ],
        'a space between a call and its semicolon' => [
            "<?php\n\nfoo(1) ;\n",
            [
                'Jumbo.Functions.FunctionCallLayout.SpaceAfterCloseBracket'
                    => 'Jumbo.WhiteSpace.SemicolonSpacing.Incorrect',
            ],
        ],
        'the spacing of a double arrow' => [
            "<?php\n\n\$a = ['a'=>1, 'b'  =>  2];\n",
            [
                'Squiz.Arrays.ArrayDeclaration.NoSpaceBeforeDoubleArrow'
                    => 'Jumbo.WhiteSpace.ArrowSpacing.SpacingBefore',
                'Squiz.Arrays.ArrayDeclaration.SpaceBeforeDoubleArrow' => 'Jumbo.WhiteSpace.ArrowSpacing.SpacingBefore',
                'Squiz.Arrays.ArrayDeclaration.NoSpaceAfterDoubleArrow' => 'Jumbo.WhiteSpace.ArrowSpacing.SpacingAfter',
                'Squiz.Arrays.ArrayDeclaration.SpaceAfterDoubleArrow' => 'Jumbo.WhiteSpace.ArrowSpacing.SpacingAfter',
            ],
        ],
        'the spacing after the commas of an array in a call' => [
            "<?php\n\nfoo([1,2,  3]);\n",
            [
                'Squiz.Arrays.ArrayDeclaration.NoSpaceAfterComma'
                    => 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfterInFunctionCall',
                'Squiz.Arrays.ArrayDeclaration.SpaceAfterComma'
                    => 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionCall',
            ],
        ],
        'a value with no key after one with a key' => [
            "<?php\n\n\$a = [\n    'a' => 1,\n    2,\n];\n",
            [
                'Squiz.Arrays.ArrayDeclaration.NoKeySpecified'
                    => 'SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed.DisallowedPartiallyKeyed',
            ],
        ],
        'a value with a key after one with no key' => [
            "<?php\n\n\$a = [\n    1,\n    'a' => 2,\n];\n",
            [
                'Squiz.Arrays.ArrayDeclaration.KeySpecified'
                    => 'SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed.DisallowedPartiallyKeyed',
            ],
        ],
        'Array() in mixed case' => [
            "<?php\n\n\$a = Array(1);\n",
            ['Squiz.Arrays.ArrayDeclaration.NotLowerCase' => 'Jumbo.PHP.LowerCaseKeyword.Found'],
        ],
        'a space after array' => [
            "<?php\n\n\$a = array (1);\n",
            ['Squiz.Arrays.ArrayDeclaration.SpaceAfterKeyword' => 'Generic.Arrays.DisallowLongArraySyntax.Found'],
        ],
        'no comma after a split array\'s last value' => [
            "<?php\n\n\$a = [\n    1,\n    2\n];\n",
            [
                'Squiz.Arrays.ArrayDeclaration.NoCommaAfterLast'
                    => 'SlevomatCodingStandard.Arrays.TrailingArrayComma.MissingTrailingComma',
            ],
        ],
    ];

    /**
     * The codes that Jumbo, and the excluded codes' sniffs alone, report for each file, or null before phpcs has run.
     *
     * @var array{jumbo: array<string, list<string>>, alone: array<string, list<string>>}|null
     */
    private static ?array $codes = null;

    /**
     * Provide the name of each file.
     *
     * @return iterable<string, array{string}> The file's name, keyed by itself.
     */
    public static function excludedCodeProvider(): iterable
    {
        foreach (array_keys(self::EXCLUDED) as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Test that Jumbo doesn't report a file's excluded codes, which their sniffs report alone, and does report the
     * codes that replace them.
     *
     * @param string $name The file's name.
     */
    #[DataProvider('excludedCodeProvider')]
    public function testExcludedCodeIsReportedByItsReplacement(string $name): void
    {
        self::$codes ??= $this->collectCodes();
        $jumbo = self::$codes['jumbo'][$name] ?? [];
        $alone = self::$codes['alone'][$name] ?? [];

        foreach (self::EXCLUDED[$name][1] as $excluded => $replacement) {
            $this->assertContains($excluded, $alone, 'Reported alone: ' . implode(', ', $alone));
            $this->assertNotContains($excluded, $jumbo);
            $this->assertContains($replacement, $jumbo, 'Reported: ' . implode(', ', $jumbo));
        }
    }

    /**
     * Run phpcs on every file, with Jumbo, and with only the sniffs that have an excluded code.
     *
     * @return array{jumbo: array<string, list<string>>, alone: array<string, list<string>>} The codes for each file.
     */
    private function collectCodes(): array
    {
        $sources = array_map(static fn(array $row): string => $row[0], self::EXCLUDED);
        $excluded = array_merge(
            ...array_map(static fn(array $row): array => array_keys($row[1]), array_values(self::EXCLUDED)),
        );
        $sniffs = array_unique(
            array_map(static fn(string $code): string => substr($code, 0, (int) strrpos($code, '.')), $excluded),
        );
        $rules = implode('', array_map(static fn(string $sniff): string => "<rule ref=\"{$sniff}\"/>", $sniffs));
        $ruleset = $this->copyToTempFile(
            null,
            "<?xml version=\"1.0\"?><ruleset name=\"Alone\">{$rules}</ruleset>",
            '.xml',
        );

        try {
            $reports = [
                'jumbo' => $this->collectReports('Jumbo', $sources),
                'alone' => $this->collectReports($ruleset, $sources),
            ];
        } finally {
            unlink($ruleset);
        }

        // Each report is "type code".
        $toCode = static fn(string $report): string => substr($report, (int) strpos($report, ' ') + 1);

        return [
            'jumbo' => array_map(static fn(array $list): array => array_map($toCode, $list), $reports['jumbo']),
            'alone' => array_map(static fn(array $list): array => array_map($toCode, $list), $reports['alone']),
        ];
    }
}
