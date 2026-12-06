<?php

declare(strict_types=1);

namespace PERCS31\Tests;

use Jumbo\Tests\RunsToolsTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests that each inherited sniff the PERCS31 ruleset references reports a violation, with the type the ruleset gives
 * it.
 *
 * The per-sniff tests only cover the custom sniffs, and the spec examples only show that valid code passes. So without
 * these, nothing fails if an inherited sniff, one of its properties or its type is removed from the ruleset. Each row
 * is a small file that breaks one rule. phpcs runs once, over all of them.
 *
 * The last rows are for the sniffs that only come in through PSR-12, so that nothing passes unnoticed if a
 * PHP_CodeSniffer release drops one from PSR-12. Two have no row. What Generic.PHP.DisallowShortOpenTag reports depends
 * on PHP's short_open_tag setting. Generic.PHP.DisallowAlternativePHPTags's message for an ASP-style tag ends with the
 * tag's line, so its code isn't on the line this test reads.
 */
#[CoversNothing]
class InheritedRulesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * A file that breaks each rule, the code it must be reported with, and the message's type.
     *
     * @var array<string, array{string, string, string}>
     */
    private const array RULES = [
        'a space before the ... of a first-class callable' => [
            "<?php\n\n\$a = strlen( ... );\n",
            'Universal.WhiteSpace.FirstClassCallableSpacing.SpacingBefore',
            'error',
        ],
        'a space before a semicolon'
            => ["<?php\n\n\$a = 1 ;\n", 'Squiz.WhiteSpace.SemicolonSpacing.Incorrect', 'error'],
        '::CLASS in upper case' => [
            "<?php\n\n\$a = Foo::CLASS;\n",
            'Universal.Constants.LowercaseClassResolutionKeyword.Uppercase',
            'error',
        ],
        'two spaces each side of as in an import'
            => ["<?php\n\nuse Foo\\Bar  as  Baz;\n", 'Universal.UseStatements.KeywordSpacing.SpaceBeforeAs', 'error'],
        'use FUNCTION in upper case' => [
            "<?php\n\nuse FUNCTION Foo\\bar;\n",
            'Universal.UseStatements.LowercaseFunctionConst.NotLowercase',
            'error',
        ],
        'an import with a leading backslash' => [
            "<?php\n\nuse \\Foo\\Bar;\n",
            'Universal.UseStatements.NoLeadingBackslash.LeadingBackslashFound',
            'error',
        ],
        'a space inside a DNF type\'s parentheses' => [
            "<?php\n\nfunction a(( A&B )|null \$b): void {}\n",
            'SlevomatCodingStandard.TypeHints.DNFTypeHintFormat.DisallowedWhitespaceInsideParentheses',
            'error',
        ],
        'a trailing comma in a closure use list on one line' => [
            "<?php\n\n\$a = function () use (\$b,) {\n    return \$b;\n};\n",
            'SlevomatCodingStandard.Functions.DisallowTrailingCommaInClosureUse.DisallowedTrailingComma',
            'error',
        ],
        'a trailing comma in a parameter list on one line' => [
            "<?php\n\nfunction a(\$b,): void {}\n",
            'SlevomatCodingStandard.Functions.DisallowTrailingCommaInDeclaration.DisallowedTrailingComma',
            'error',
        ],
        'no trailing comma in a split closure use list' => [
            "<?php\n\n\$a = function () use (\n    \$b\n) {\n    return \$b;\n};\n",
            'SlevomatCodingStandard.Functions.RequireTrailingCommaInClosureUse.MissingTrailingComma',
            'error',
        ],
        'no trailing comma in a split parameter list' => [
            "<?php\n\nfunction a(\n    \$b\n): void {}\n",
            'SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration.MissingTrailingComma',
            'error',
        ],
        'no trailing comma in a split array' => [
            "<?php\n\n\$a = [\n    1\n];\n",
            'SlevomatCodingStandard.Arrays.TrailingArrayComma.MissingTrailingComma',
            'error',
        ],
        'a trailing comma in an attribute block on one line' => [
            "<?php\n\n#[Foo, Bar,]\nfunction a(): void {}\n",
            'Universal.Attributes.TrailingComma.ForbiddenSingleLine',
            'error',
        ],
        'a space before a comma'
            => ["<?php\n\necho \$a , \$b;\n", 'Universal.WhiteSpace.CommaSpacing.SpaceBefore', 'error'],
        'no space after a comma'
            => ["<?php\n\necho \$a,\$b;\n", 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfter', 'error'],
        'two spaces after a comma'
            => ["<?php\n\necho \$a,  \$b;\n", 'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfter', 'error'],
        'a comma on the line after a comment' => [
            "<?php\n\n\$a = [\n    1 // One.\n    ,\n    2,\n];\n",
            'Universal.WhiteSpace.CommaSpacing.CommaAfterComment',
            'error',
        ],
        'a space before a comma in a call'
            => ["<?php\n\nfoo(\$a , \$b);\n", 'Universal.WhiteSpace.CommaSpacing.SpaceBeforeInFunctionCall', 'error'],
        'no space after a comma in a call'
            => ["<?php\n\nfoo(\$a,\$b);\n", 'Universal.WhiteSpace.CommaSpacing.NoSpaceAfterInFunctionCall', 'error'],
        'two spaces after a comma in a call' => [
            "<?php\n\nfoo(\$a,  \$b);\n",
            'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInFunctionCall',
            'error',
        ],
        'a space before a comma in an attribute block' => [
            "<?php\n\n#[Foo , Bar]\nfunction a(): void {}\n",
            'Universal.WhiteSpace.CommaSpacing.SpaceBeforeInAttributeBlock',
            'error',
        ],
        'no space after a comma in an attribute block' => [
            "<?php\n\n#[Foo,Bar]\nfunction a(): void {}\n",
            'Universal.WhiteSpace.CommaSpacing.NoSpaceAfterInAttributeBlock',
            'error',
        ],
        'two spaces after a comma in an attribute block' => [
            "<?php\n\n#[Foo,  Bar]\nfunction a(): void {}\n",
            'Universal.WhiteSpace.CommaSpacing.TooMuchSpaceAfterInAttributeBlock',
            'error',
        ],
        'an opening tag in upper case' => ["<?PHP\n\n\$a = 1;\n", 'Universal.PHP.LowercasePHPTag.Uppercase', 'error'],
        'two traits in a use statement' => [
            "<?php\n\nclass A\n{\n    use B, C;\n}\n",
            'SlevomatCodingStandard.Classes.TraitUseDeclaration.MultipleTraitsPerDeclaration',
            'error',
        ],
        'readonly before final on a class' => [
            "<?php\n\nreadonly final class A {}\n",
            'SlevomatCodingStandard.Classes.ClassKeywordOrder.WrongClassKeywordOrder',
            'error',
        ],
        'final after the visibility on a constant' => [
            "<?php\n\nclass A\n{\n    public final const B = 1;\n}\n",
            'Universal.Constants.ModifierKeywordOrder.Incorrect',
            'error',
        ],
        'two properties in a statement' => [
            "<?php\n\nclass A\n{\n    public int \$b, \$c;\n}\n",
            'SlevomatCodingStandard.Classes.DisallowMultiPropertyDefinition.DisallowedMultiPropertyDefinition',
            'error',
        ],
        'readonly before the visibility of a promoted parameter' => [
            "<?php\n\nclass A\n{\n    public function __construct(readonly public int \$b) {}\n}\n",
            'SlevomatCodingStandard.Classes.PropertyDeclaration.IncorrectOrderOfModifiers',
            'error',
        ],
        'a space before a named argument\'s colon' => [
            "<?php\n\nfoo(a : 1);\n",
            'SlevomatCodingStandard.Functions.NamedArgumentSpacing.WhitespaceBeforeColon',
            'error',
        ],
        'exit with no parentheses'
            => ["<?php\n\nexit;\n", 'Universal.PHP.RequireExitDieParentheses.Missing', 'warning'],
        'an if with the alternative syntax' => [
            "<?php\n\nif (\$a):\n    run();\nendif;\n",
            'Universal.ControlStructures.DisallowAlternativeSyntax.FoundIf',
            'error',
        ],
        'no space after a cast' => ["<?php\n\n\$a = (int)\$b;\n", 'Generic.Formatting.SpaceAfterCast.NoSpace', 'error'],
        'a space after fn' => [
            "<?php\n\n\$a = fn (\$b) => \$b;\n",
            'SlevomatCodingStandard.Functions.ArrowFunctionDeclaration.IncorrectSpacesAfterKeyword',
            'error',
        ],
        'empty parentheses on an anonymous class'
            => ["<?php\n\n\$a = new class () {};\n", 'Universal.Classes.DisallowAnonClassParentheses.Found', 'error'],
        'a space before a backed enum\'s colon' => [
            "<?php\n\nenum A : string\n{\n    case B = 'b';\n}\n",
            'SlevomatCodingStandard.Classes.BackedEnumTypeSpacing.IncorrectSpacesBeforeColon',
            'error',
        ],
        'a heredoc with nothing to interpolate'
            => ["<?php\n\n\$a = <<<EOT\n    b\n    EOT;\n", 'Generic.Strings.UnnecessaryHeredoc.Found', 'warning'],
        'the long array syntax'
            => ["<?php\n\n\$a = array(1);\n", 'Generic.Arrays.DisallowLongArraySyntax.Found', 'error'],
        'an array element indented by two spaces'
            => ["<?php\n\n\$a = [\n  1,\n];\n", 'Generic.Arrays.ArrayIndent.KeyIncorrect', 'error'],
        'a trailing comma in an array on one line'
            => ["<?php\n\n\$a = [1, 2,];\n", 'Squiz.Arrays.ArrayDeclaration.CommaAfterLast', 'error'],
        'a space inside an array\'s brackets' => [
            "<?php\n\n\$a = [ 1, 2 ];\n",
            'SlevomatCodingStandard.Arrays.SingleLineArrayWhitespace.SpaceAfterArrayOpen',
            'error',
        ],
        'empty parentheses on an attribute' => [
            "<?php\n\n#[Foo()]\nfunction a(): void {}\n",
            'Universal.Attributes.DisallowAttributeParentheses.Found',
            'error',
        ],
        'a space inside an attribute block\'s brackets' => [
            "<?php\n\n#[ Foo ]\nfunction a(): void {}\n",
            'Universal.Attributes.BracketSpacing.SpaceAfterOpener',
            'error',
        ],
        'an attribute before a doc comment' => [
            "<?php\n\n#[Foo]\n/**\n * Does a thing.\n */\nfunction a(): void {}\n",
            'SlevomatCodingStandard.Attributes.RequireAttributeAfterDocComment.AttributeBeforeDocComment',
            'error',
        ],
        // The sniffs below come in through PSR-12, and aren't named in the ruleset.
        'a control structure with no braces'
            => ["<?php\n\nif (\$a) run();\n", 'Generic.ControlStructures.InlineControlStructure.NotAllowed', 'error'],
        'a byte order mark' => ["\u{FEFF}<?php\n\n\$a = 1;\n", 'Generic.Files.ByteOrderMark.Found', 'error'],
        'TRUE in upper case' => ["<?php\n\n\$a = TRUE;\n", 'Generic.PHP.LowerCaseConstant.Found', 'error'],
        'a tab indent'
            => ["<?php\n\nif (\$a) {\n\trun();\n}\n", 'Generic.WhiteSpace.DisallowTabIndent.TabsUsed', 'error'],
        'a space before ++'
            => ["<?php\n\n\$i ++;\n", 'Generic.WhiteSpace.IncrementDecrementSpacing.SpaceAfterIncrement', 'error'],
        'a space after a spread in a call' => [
            "<?php\n\n\$a = foo(... \$b);\n",
            'Generic.WhiteSpace.SpreadOperatorSpacingAfter.TooMuchSpace',
            'error',
        ],
        'a space after a variadic parameter\'s spread' => [
            "<?php\n\nfunction a(int ... \$b): void {}\n",
            'Generic.WhiteSpace.SpreadOperatorSpacingAfter.TooMuchSpace',
            'error',
        ],
        'a line break after a spread in an array' => [
            "<?php\n\n\$a = [...\n    \$b];\n",
            'Generic.WhiteSpace.SpreadOperatorSpacingAfter.TooMuchSpace',
            'error',
        ],
        'a parameter with a default value before one without'
            => ["<?php\n\nfunction a(\$b = 1, \$c): void {}\n", 'PEAR.Functions.ValidDefaultValue.NotAtEnd', 'error'],
        'else if as two words' => [
            "<?php\n\nif (\$a) {\n    run();\n} else if (\$b) {\n    stop();\n}\n",
            'PSR2.ControlStructures.ElseIfDeclaration.NotAllowed',
            'warning',
        ],
        'a closing tag in a PHP file' => ["<?php\n\n\$a = 1;\n?>\n", 'PSR2.Files.ClosingTag.NotAllowed', 'error'],
        'no newline at the end of a file' => ["<?php\n\n\$a = 1;", 'PSR2.Files.EndFileNewline.NoneFound', 'error'],
        'a blank line before a function\'s closing brace' => [
            "<?php\n\nfunction a(): void\n{\n    run();\n\n}\n",
            'PSR2.Methods.FunctionClosingBrace.SpacingBeforeClose',
            'error',
        ],
        'static before the visibility of a method' => [
            "<?php\n\nclass A\n{\n    static public function b(): void {}\n}\n",
            'PSR2.Methods.MethodDeclaration.StaticBeforeVisibility',
            'error',
        ],
        'no space after an anonymous class\'s keyword' => [
            "<?php\n\n\$a = new class(\$b) {\n    public int \$c = 1;\n};\n",
            'PSR12.Classes.AnonClassDeclaration.SpaceAfterKeyword',
            'error',
        ],
        'new with no parentheses'
            => ["<?php\n\n\$a = new Foo;\n", 'PSR12.Classes.ClassInstantiation.MissingParentheses', 'error'],
        'a statement on the opening tag\'s line' => ["<?php echo 1;\n", 'PSR12.Files.OpenTag.NotAlone', 'error'],
        'a space before a return type\'s colon'
            => ["<?php\n\nfunction a() : void {}\n", 'PSR12.Functions.ReturnTypeDeclaration.SpaceBeforeColon', 'error'],
        'no space after if' => [
            "<?php\n\nif(\$a) {\n    run();\n}\n",
            'Squiz.ControlStructures.ControlSignature.SpaceAfterKeyword',
            'error',
        ],
        'no space after a for loop\'s first semicolon' => [
            "<?php\n\nfor (\$i = 0;\$i < 1; \$i++) {\n    run();\n}\n",
            'Squiz.ControlStructures.ForLoopDeclaration.NoSpaceAfterFirst',
            'error',
        ],
        'a space before a comma in a parameter list' => [
            "<?php\n\nfunction a(\$b , \$c): void {}\n",
            'Squiz.Functions.FunctionDeclarationArgumentSpacing.SpaceBeforeComma',
            'error',
        ],
        'spaces inside a cast'
            => ["<?php\n\n\$a = ( int ) \$b;\n", 'Squiz.WhiteSpace.CastSpacing.ContainsWhiteSpace', 'error'],
        'a blank line after a control structure\'s opening brace' => [
            "<?php\n\nif (\$a) {\n\n    run();\n}\n",
            'Squiz.WhiteSpace.ControlStructureSpacing.SpacingAfterOpen',
            'error',
        ],
        'two spaces after a visibility keyword' => [
            "<?php\n\nclass A\n{\n    public  function b(): void {}\n}\n",
            'Squiz.WhiteSpace.ScopeKeywordSpacing.Incorrect',
            'error',
        ],
        'a space at the end of a line'
            => ["<?php\n\n\$a = 1; \n", 'Squiz.WhiteSpace.SuperfluousWhitespace.EndLine', 'error'],
        'a class with no namespace'
            => ["<?php\n\nclass Demo\n{\n}\n", 'PSR1.Classes.ClassDeclaration.MissingNamespace', 'error'],
        'a function and a statement with a side effect in one file' => [
            "<?php\n\nnamespace A;\n\nfunction a(): void\n{\n}\n\necho 1;\n",
            'PSR1.Files.SideEffects.FoundWithSymbols',
            'warning',
        ],
        'a trait use after a property' => [
            "<?php\n\nnamespace A;\n\nclass Demo\n{\n    public int \$c = 1;\n\n    use D;\n}\n",
            'PSR12.Traits.UseDeclaration.UseAfterBrace',
            'error',
        ],
        'a compound namespace more than two levels deep' => [
            "<?php\n\nuse Vendor\\Package\\{A\\B\\C\\D};\n",
            'PSR12.Namespaces.CompoundNamespaceDepth.TooDeep',
            'error',
        ],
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
    public static function inheritedRuleProvider(): iterable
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
    #[DataProvider('inheritedRuleProvider')]
    public function testInheritedRuleIsReported(string $name): void
    {
        [, $code, $type] = self::RULES[$name];
        $reports = $this->findReports()[$name] ?? [];

        $this->assertContains("{$type} {$code}", $reports, 'Reported: ' . implode(', ', $reports));
    }

    /**
     * Run phpcs once over a file for each rule, and collect the messages for each.
     *
     * @return array<string, list<string>> The messages for each rule's file, as "type code".
     */
    private function findReports(): array
    {
        if (self::$reports !== null) {
            return self::$reports;
        }

        $files = [];
        foreach (self::RULES as $name => [$source]) {
            $files[basename($this->copyToTempFile(null, $source))] = $name;
        }

        $paths = array_map(static fn(string $file): string => sys_get_temp_dir() . "/{$file}", array_keys($files));

        try {
            $result = $this->runTool('phpcs', ['-s', '--standard=PERCS31', '--no-cache', '--report=emacs', ...$paths]);
        } finally {
            array_map(unlink(...), $paths);
        }

        $pattern = '/^(.+):\d+:\d+: (error|warning) - .*\(([\w.]+)\)$/m';
        preg_match_all($pattern, $result['output'], $matches, PREG_SET_ORDER);

        $reports = array_fill_keys(array_keys(self::RULES), []);
        foreach ($matches as [, $path, $type, $code]) {
            $name = $files[basename($path)] ?? null;
            if ($name !== null) {
                $reports[$name][] = "{$type} {$code}";
            }
        }

        self::$reports = $reports;

        return self::$reports;
    }
}
