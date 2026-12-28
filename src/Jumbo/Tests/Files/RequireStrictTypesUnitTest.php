<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use Jumbo\Tests\RunsToolsTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of Jumbo.Files.DeclareStatement's requireStrictTypes setting, which is off by default.
 *
 * The sniff checks the file's strict_types declarations when it reaches the first opening tag, before any `phpcs:set`
 * comment, so the setting can't be changed in a sniff test's `.inc` file. These run phpcs and phpcbf as a user would,
 * with that one sniff, on the fixtures in the RequireStrictTypes directory.
 */
#[CoversNothing]
class RequireStrictTypesUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The fixture directory.
     */
    private const string FIXTURES = __DIR__ . '/RequireStrictTypes';

    /**
     * The options that run the one sniff, with Jumbo's settings.
     */
    private const array OPTIONS = ['--standard=Jumbo', '--sniffs=Jumbo.Files.DeclareStatement'];

    /**
     * The options that run the one sniff, with Jumbo's settings and requireStrictTypes on.
     */
    private const array STRICT_OPTIONS = [
        '--standard=' . self::FIXTURES . '/strict.xml',
        '--sniffs=Jumbo.Files.DeclareStatement',
    ];

    /**
     * The lines where errors should occur, by fixture number: line number => error count. A fixture that isn't listed
     * has none.
     *
     * Those are the declaration between PHP tags on the first line of a file with markup, with and without the `;` (0,
     * 1), with a comment (20), and after a shebang line (17). Then strict_types=1 with another declare statement after
     * it (11, 12), and before it (13).
     */
    private const array EXPECTED = [
        // strict_types=0, between PHP tags on the first line of a file with markup.
        2 => [1 => 1],
        // A block declare, then an alternative syntax one.
        3 => [1 => 1],
        6 => [1 => 1],
        // Another declare statement.
        4 => [1 => 1],
        // Spaces around the `=`, and STRICT_TYPES, which the sniff's other checks report. The declaration counts.
        5 => [3 => 2],
        18 => [3 => 1],
        // A block declare after a shebang line.
        7 => [2 => 1],
        // Markup before the opening tag, with a block declare, with no declare, and with another declare.
        8 => [2 => 1],
        9 => [2 => 1],
        10 => [2 => 1],
        // Markup after the PHP.
        14 => [1 => 1],
        // A shebang line, with markup before the PHP, then after it.
        15 => [3 => 1],
        16 => [2 => 1],
        // A template with only <?= tags.
        19 => [1 => 1],
        // No declare statement: after a file docblock, before a namespace, and before code on the opening tag's line.
        21 => [1 => 1],
        22 => [1 => 1],
        23 => [1 => 1],
        // strict_types=0, after another directive.
        24 => [3 => 1],
        // A byte order mark before the opening tag, which isn't markup.
        25 => [1 => 1],
        // A file of only PHP that starts with a short echo tag.
        26 => [1 => 1],
    ];

    /**
     * Test that each fixture's errors are on the expected lines.
     */
    public function testReportsMissingAndDisabledDeclarations(): void
    {
        $fixtures = self::findFixtures();
        $result = $this->runTool('phpcs', [...self::STRICT_OPTIONS, '--report=json', ...$fixtures]);
        $report = json_decode($result['output'], true);
        $this->assertIsArray($report, $result['output']);
        $this->assertIsArray($report['files'] ?? null, $result['output']);

        $found = [];
        foreach ($report['files'] as $path => $file) {
            $this->assertIsString($path);
            $this->assertIsArray($file);
            $this->assertIsArray($file['messages'] ?? null);
            $lines = [];
            foreach ($file['messages'] as $message) {
                $this->assertIsArray($message);
                $this->assertSame('ERROR', $message['type'] ?? null);
                $line = $message['line'] ?? null;
                $this->assertIsInt($line);
                $lines[$line] = ($lines[$line] ?? 0) + 1;
            }

            ksort($lines);
            $found[self::findNumber($path)] = $lines;
        }

        $expected = [];
        foreach ($fixtures as $fixture) {
            $number = self::findNumber($fixture);
            $expected[$number] = self::EXPECTED[$number] ?? [];
        }

        ksort($found);
        ksort($expected);
        $this->assertSame($expected, $found);
    }

    /**
     * Test that a file with a byte order mark is asked for the PHP form of the declaration, not the one for a file with
     * markup.
     */
    public function testByteOrderMarkIsNotMarkup(): void
    {
        $fixture = self::FIXTURES . '/RequireStrictTypes.25.inc';
        $output = $this->runTool('phpcs', [...self::STRICT_OPTIONS, '--report=emacs', $fixture])['output'];

        $this->assertStringContainsString('error - Missing declare(strict_types=1)', $output);
        $this->assertStringNotContainsString('markup', $output);
    }

    /**
     * Test that by default, a missing or disabled declaration is neither reported nor fixed.
     *
     * Strict types can make working code throw, so they're only required on request. A fixture with a `.fixed` file has
     * another error that's fixed.
     */
    public function testIgnoresMissingAndDisabledDeclarationsByDefault(): void
    {
        $fixtures = self::findFixtures();
        $output = $this->runTool('phpcs', [...self::OPTIONS, '-s', '--report=emacs', ...$fixtures])['output'];
        $this->assertStringNotContainsString('MissingStrictTypes', $output);
        $this->assertStringNotContainsString('DisabledStrictTypes', $output);

        $copies = [];
        foreach ($fixtures as $fixture) {
            $copies[$fixture] = $this->copyToTempFile($fixture);
        }

        try {
            $this->runTool('phpcbf', [...self::OPTIONS, ...array_values($copies)]);
            foreach ($copies as $fixture => $copy) {
                $expected = is_file("{$fixture}.fixed") ? "{$fixture}.fixed" : $fixture;
                $this->assertFileEquals($expected, $copy, basename($fixture));
            }
        } finally {
            array_map(unlink(...), $copies);
        }
    }

    /**
     * Test that with requireStrictTypes, phpcbf fixes each fixture to its `.strict` file, or if it has none, to its
     * `.fixed` file or leaves it as it is.
     *
     * The fix adds a separate statement before any other declare statements, or after the file docblock or the opening
     * tag, and the first-line form in a file with markup or one that starts with a short echo tag, after any shebang
     * line. It sets a 0 to 1. A file with a byte order mark (25) isn't fixed, as a declaration after it is a fatal
     * error.
     */
    public function testFixesMissingAndDisabledDeclarationsWhenRequired(): void
    {
        $copies = [];
        foreach (self::findFixtures() as $fixture) {
            $copies[$fixture] = $this->copyToTempFile($fixture);
        }

        try {
            $this->runTool('phpcbf', [...self::STRICT_OPTIONS, ...array_values($copies)]);
            foreach ($copies as $fixture => $copy) {
                $expected = $fixture;
                if (is_file("{$fixture}.strict")) {
                    $expected = "{$fixture}.strict";
                } elseif (is_file("{$fixture}.fixed")) {
                    $expected = "{$fixture}.fixed";
                }

                $this->assertFileEquals($expected, $copy, basename($fixture));
            }
        } finally {
            array_map(unlink(...), $copies);
        }
    }

    /**
     * Test that with requireStrictTypes, a file of only PHP that starts with a short echo tag ends up with the usual
     * header once the whole standard has run: Jumbo.Files.ClosingTag joins the first-line form to the rest, and the
     * header sniffs lay it out.
     */
    public function testShortEchoTagFixEndsWithTheUsualHeader(): void
    {
        $copy = $this->copyToTempFile(self::FIXTURES . '/RequireStrictTypes.26.inc');

        try {
            $this->runTool('phpcbf', ['--standard=' . self::FIXTURES . '/strict.xml', $copy]);
            $fixed = (string) file_get_contents($copy);
        } finally {
            unlink($copy);
        }

        $this->assertSame("<?php\n\ndeclare(strict_types=1);\n\necho \$a;\n", $fixed);
    }

    /**
     * Find the fixtures.
     *
     * @return list<string> Their paths.
     */
    private static function findFixtures(): array
    {
        $fixtures = glob(self::FIXTURES . '/RequireStrictTypes.*.inc');

        return $fixtures === false ? [] : $fixtures;
    }

    /**
     * Find a fixture's number, from its path.
     *
     * @param string $path The fixture's path.
     * @return int The number.
     */
    private static function findNumber(string $path): int
    {
        return (int) explode('.', basename($path))[1];
    }
}
