<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the Jumbo standard against the code examples in the PER Coding Style 3.1 spec: its PER rules report only the
 * examples that break the spec, and every other message comes from an extra rule.
 *
 * Each file in SpecExamples is one `php` block from the spec (tag 3.1.0), numbered in order and named after its
 * section, with `<?php` added where the block has none, and invisible trailing whitespace removed. The attribute
 * example in section 8 is left out, as its `...` body isn't valid PHP. Four others that PHP rejects are kept, as
 * PHP_CodeSniffer reads them as it reads valid code: 03 declares a function twice, 28 and 29 are a method outside a
 * class, and 38 declares a property twice. PSR-1's checks for a namespace and side effects are excluded, as the
 * examples are fragments.
 *
 * A PER rule is expected to report nothing in an example unless it's marked "not allowed" in the spec, or breaks one of
 * the spec's own rules, as the rule text beats an example. Those messages are in EXPECTED_PER. The examples follow PER,
 * not Jumbo's extra rules, so the extra rules report most of them, for a missing declare(strict_types=1), say. Those
 * messages are recorded for each example in SpecExamples/ExtraRules.json, which shows where Jumbo asks for more than
 * the spec's own examples give. A message in neither list fails the test: it's a PER rule misread, or a new extra rule
 * to record. Messages below the default warning severity, such as a line over 80 characters, aren't shown.
 */
#[CoversNothing]
class SpecExamplesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The fixture directory.
     */
    private const string FIXTURES = __DIR__ . '/SpecExamples';

    /**
     * The messages expected from a PER rule for each example that has any, as "line source".
     *
     * @var array<string, list<string>>
     */
    private const array EXPECTED_PER = [
        // somethingWithReflection has no trailing comma (2.6), and returns object|null, not ?object (2.5). veryComplex
        // has no trailing comma, and its ) and { on different lines (4.5).
        '02-2.5.inc' => [
            '13 SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration.MissingTrailingComma',
            '14 Jumbo.TypeHints.CompoundType.ShortNullable',
            '26 SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration.MissingTrailingComma',
            '26 Jumbo.Functions.MultiLineFunctionDeclaration.CloseBracketLine',
            '27 Jumbo.Functions.MultiLineFunctionDeclaration.NewlineBeforeOpenBrace',
        ],
        // Not allowed: too many namespace segments in a group.
        '06-3.inc' => ['5 PSR12.Namespaces.CompoundNamespaceDepth.TooDeep'],
        // SHOULD be avoided: (new Foo())->someMethod().
        '12-4.inc' => ['3 Jumbo.Classes.ClassInstantiationParentheses.NewWithUnnecessaryParentheses'],
        // A promoted hook with no trailing comma (2.6).
        '41-4.9.inc' => ['6 SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration.MissingTrailingComma'],
        // Not allowed: a promoted hook that's too complex. It has no trailing comma either (2.6).
        '42-4.9.inc' => [
            '6 Jumbo.Classes.PropertyHooks.TooComplex',
            '13 SlevomatCodingStandard.Functions.RequireTrailingCommaInDeclaration.MissingTrailingComma',
        ],
        // abstract class Example { has its brace on the class's line (4.1).
        '43-4.10.inc' => ['3 Jumbo.Classes.ClassDeclaration.OpenBraceNewLine'],
        // An empty closure, which SHOULD be an arrow function (7), as the spec's next example shows.
        '66-7.inc' => ['3 Jumbo.Functions.RequireArrowFunction.EmptyClosure'],
        // An empty constructor body not written as {} (4.4).
        '72-8.inc' => ['17 Jumbo.Formatting.EmptyBody.NotAbbreviated'],
        // Not allowed: a nowdoc on the line after its context.
        '75-10.inc' => ['4 Jumbo.Strings.HeredocLayout.NotOnContextLine'],
        // Not allowed: a nowdoc not indented past its scope.
        '76-10.inc' => ['10 Jumbo.Strings.HeredocLayout.Indent'],
        // A heredoc with nothing to interpolate, which SHOULD be a nowdoc (10).
        '77-10.inc' => ['5 Generic.Strings.UnnecessaryHeredoc.Found'],
    ];

    /**
     * The messages recorded for each example from Jumbo's extra rules, once read.
     *
     * @var ?array<string, list<string>>
     */
    private static ?array $extraRuleMessages = null;

    /**
     * Provides each spec example's file name.
     *
     * @return iterable<string, array{string}>
     */
    public static function exampleProvider(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.inc') ?: [] as $path) {
            $name = basename($path);
            yield $name => [$name];
        }
    }

    /**
     * Test that a spec example gets exactly the messages expected for it: the ones recorded for the extra rules, and
     * the ones expected from a PER rule.
     *
     * @param string $name The example's file name.
     */
    #[DataProvider('exampleProvider')]
    public function testExampleGetsExpectedMessages(string $name): void
    {
        // Before PHP 8.5, PHP_CodeSniffer reads the pipe operator as | and >, so it can't be checked.
        $source = (string) file_get_contents(self::FIXTURES . "/{$name}");
        if (!defined('T_PIPE') && str_contains($source, '|>')) {
            $this->markTestSkipped('The pipe operator |> needs PHP 8.5.');
        }

        $result = $this->runTool(
            'phpcs',
            [
                '--standard=Jumbo',
                '--exclude=PSR1.Classes.ClassDeclaration,Jumbo.Files.SideEffects',
                '--extensions=inc',
                '--no-cache',
                '--report=json',
                self::FIXTURES . "/{$name}",
            ],
        );

        // What's left once the extra rules' messages are taken out must be the PER rules' messages.
        $perMessages = $this->messages($result['output']);
        $notReported = [];
        foreach ($this->extraRuleMessages()[$name] ?? [] as $message) {
            $index = array_search($message, $perMessages, true);
            if ($index === false) {
                $notReported[] = $message;

                continue;
            }

            unset($perMessages[$index]);
        }

        $this->assertSame([], $notReported, 'A message recorded for an extra rule is no longer reported.');
        $this->assertSame(
            self::EXPECTED_PER[$name] ?? [],
            array_values($perMessages),
            'A message is neither expected from a PER rule nor recorded for an extra rule.',
        );
    }

    /**
     * Read the messages recorded for each example from Jumbo's extra rules, as "line source".
     *
     * @return array<string, list<string>> The messages for each example's file name.
     */
    private function extraRuleMessages(): array
    {
        if (self::$extraRuleMessages !== null) {
            return self::$extraRuleMessages;
        }

        $recorded = json_decode((string) file_get_contents(self::FIXTURES . '/ExtraRules.json'), true);
        $this->assertIsArray($recorded);
        $messages = [];
        foreach ($recorded as $name => $lines) {
            $this->assertIsString($name);
            $this->assertIsArray($lines);
            $messages[$name] = [];
            foreach ($lines as $line) {
                $this->assertIsString($line);
                $messages[$name][] = $line;
            }
        }

        self::$extraRuleMessages = $messages;

        return $messages;
    }

    /**
     * List the messages in a phpcs JSON report, as "line source".
     *
     * @param string $json The report.
     * @return list<string> The messages, in order.
     */
    private function messages(string $json): array
    {
        $report = json_decode($json, true);
        $this->assertIsArray($report, $json);
        $files = $report['files'] ?? [];
        $this->assertIsArray($files);
        $messages = [];
        foreach ($files as $file) {
            $this->assertIsArray($file);
            $this->assertIsArray($file['messages']);
            foreach ($file['messages'] as $message) {
                $this->assertIsArray($message);
                $this->assertIsInt($message['line']);
                $this->assertIsString($message['source']);
                $messages[] = "{$message['line']} {$message['source']}";
            }
        }

        return $messages;
    }
}
