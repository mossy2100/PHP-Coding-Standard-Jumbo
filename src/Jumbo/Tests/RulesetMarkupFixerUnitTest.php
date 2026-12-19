<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of phpcbf with the full Jumbo ruleset on files with markup: that it never breaks a template, or changes what it
 * outputs.
 */
#[CoversNothing]
class RulesetMarkupFixerUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The declaration that starts each file.
     */
    private const string HEADER = "<?php declare(strict_types=1) ?>\n";

    #region Fixer tests.

    /**
     * Test that a template that ends in a tag keeps the `;` its last statement needs once the closing tag has gone.
     *
     * `EmbeddedPhp` removed the `;` in the same pass as `ClosingTag` removed the tag, a parse error.
     */
    public function testLastEchoTagKeepsItsSemicolon(): void
    {
        foreach (['<?= $a; ?>', '<?= $a ?>', '<?php echo $a; ?>', '<?php echo $a ?>'] as $tag) {
            $this->assertFixed("<p>a</p>\n<?= \$a;\n", "<p>a</p>\n{$tag}\n", []);
        }
    }

    /**
     * Test that a last closing tag with a blank line after it, which PHP outputs, is reported, and so is the blank
     * line, but that neither is changed.
     */
    public function testBlankLineAfterLastClosingTagIsKept(): void
    {
        $reports = ['3 Jumbo.Files.ClosingTag.EndsFileWithMarkup', '3 Jumbo.Files.EndFileNewline.TooMany'];

        $this->assertFixed("<p>a</p>\n<?= \$a ?>\n\n", "<p>a</p>\n<?= \$a ?>\n\n", $reports);
        $this->assertFixed("<p>a</p>\n<?= \$a; ?>\n\n", "<p>a</p>\n<?php echo \$a; ?>\n\n", $reports);
    }

    /**
     * Test that a file that ends in markup with no line break, or with blank lines, is reported, but not changed.
     */
    public function testEndOfMarkupIsReportedButNotFixed(): void
    {
        $this->assertFixed('<p>a</p>', '<p>a</p>', ['2 Jumbo.Files.EndFileNewline.NoneFound']);
        $this->assertFixed("<p>a</p>\n\n\n", "<p>a</p>\n\n\n", ['2 Jumbo.Files.EndFileNewline.TooMany']);
    }

    #endregion

    /**
     * Assert that phpcbf fixes a file with markup to exactly the expected source, and what phpcs then still reports.
     *
     * @param string $expected The fixed source, after the header.
     * @param string $source The source to fix, after the header.
     * @param list<string> $reports The errors left, each as a line number and a code.
     */
    private function assertFixed(string $expected, string $source, array $reports): void
    {
        $fixed = $this->fix(self::HEADER . $source);
        $this->assertSame(self::HEADER . $expected, $fixed);

        $file = $this->copyToTempFile(null, $fixed);

        try {
            $output = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file])['output'];
        } finally {
            unlink($file);
        }

        preg_match_all('/:(\d+):\d+: \w+ - .*\(([\w.]+)\)$/m', $output, $matches, PREG_SET_ORDER);
        $left = array_map(static fn(array $match): string => "{$match[1]} {$match[2]}", $matches);
        sort($left);

        $this->assertSame($reports, $left, $output);
    }

    /**
     * Run phpcbf on a source, and check that it finishes.
     *
     * @param string $source The source to fix.
     * @return string The fixed source.
     */
    private function fix(string $source): string
    {
        $file = $this->copyToTempFile(null, $source);

        try {
            $output = $this->runTool('phpcbf', ['--standard=Jumbo', $file])['output'];
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $output);

        return $fixed;
    }
}
