<?php

declare(strict_types=1);

namespace Jumbo\Tests\Files;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Files.EndFileNewline sniff.
 *
 * Each case is a file of its own, as the sniff checks a file's end.
 */
class EndFileNewlineUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the test input file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        return match ($testFile) {
            // A file of PHP with no line break at the end, two blank lines, and a last line of only spaces.
            'EndFileNewlineUnitTest.2.inc', 'EndFileNewlineUnitTest.3.inc', 'EndFileNewlineUnitTest.4.inc' => [3 => 1],
            // Markup with no line break at the end, with two blank lines, and with a last line of only spaces.
            'EndFileNewlineUnitTest.6.inc', 'EndFileNewlineUnitTest.7.inc' => [2 => 1],
            'EndFileNewlineUnitTest.12.inc' => [2 => 1],
            // After markup, a blank line in the last PHP block, which isn't output.
            'EndFileNewlineUnitTest.8.inc' => [4 => 1],
            // After markup, a closing tag with no line break, and one with a blank line after it.
            'EndFileNewlineUnitTest.9.inc', 'EndFileNewlineUnitTest.10.inc' => [3 => 1],
            // EndFileNewlineUnitTest.1.inc is a valid file of PHP, EndFileNewlineUnitTest.5.inc is a valid file with
            // markup, and EndFileNewlineUnitTest.11.inc ends with the data after __halt_compiler().
            default => [],
        };
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [];
    }
}
