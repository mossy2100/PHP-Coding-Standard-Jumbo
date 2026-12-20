<?php

declare(strict_types=1);

namespace Jumbo\Tests\Commenting;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Commenting.PhpDocTags sniff.
 */
class PhpDocTagsUnitTest extends AbstractSniffTestCase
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
            'PhpDocTagsUnitTest.2.inc' => self::functionTagErrors(),
            'PhpDocTagsUnitTest.3.inc' => self::varTagErrors(),
            'PhpDocTagsUnitTest.5.inc' => self::moreTagErrors(),
            'PhpDocTagsUnitTest.6.inc' => self::seeTagErrors(),
            // The spaces in generic types, then a @return with self, or the class's short or full name.
            'PhpDocTagsUnitTest.7.inc' => [
                67 => 1,
                68 => 1,
                69 => 1,
                70 => 1,
                71 => 1,
                72 => 1,
                79 => 1,
                80 => 1,
                84 => 1,
                90 => 1,
                100 => 1,
                118 => 1,
            ],
            default => self::tagNameErrors(),
        };
    }

    /**
     * Returns the lines of the errors in the tag names and inline tags.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function tagNameErrors(): array
    {
        return [
            // Casing, in a block tag.
            32 => 1,
            33 => 1,
            34 => 1,
            35 => 1,
            36 => 1,
            39 => 1,
            // Aliases, in a block tag.
            44 => 1,
            45 => 1,
            46 => 1,
            47 => 1,
            48 => 1,
            49 => 1,
            50 => 1,
            // Casing and aliases, in inline tags.
            57 => 3,
            // Inline format.
            63 => 1,
            64 => 1,
            65 => 1,
            66 => 1,
            67 => 1,
            68 => 1,
            69 => 1,
            70 => 1,
            // Inline format, with the casing fixed on the next pass.
            76 => 1,
            77 => 1,
            // One brace too many after a pair in the description.
            92 => 1,
        ];
    }

    /**
     * Returns the lines of the errors in a function's @param and @return tags.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function functionTagErrors(): array
    {
        return [
            // A @param in a property's docblock.
            30 => 1,
            // A wrong type, spacing, unknown and repeated names, a missing type, and an alias with a wrong type.
            39 => 1,
            40 => 1,
            41 => 1,
            42 => 1,
            43 => 1,
            44 => 2,
            // Malformed self-references.
            49 => 1,
            54 => 1,
            // A @return with nothing after it.
            59 => 1,
            // Spaces after the tag.
            64 => 1,
            65 => 1,
            // A @return description that starts with a variable: fixed before nothing, a capital or extra spaces, and
            // not fixed before other text or for a property.
            70 => 1,
            75 => 1,
            80 => 1,
            85 => 1,
            90 => 1,
            // Tags about a parameter, other than @param, that name one the function doesn't have.
            106 => 1,
            107 => 1,
            108 => 1,
            109 => 1,
            110 => 1,
            // A callable array, for a string.
            120 => 1,
        ];
    }

    /**
     * Returns the lines of the errors in @var tags.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function varTagErrors(): array
    {
        return [
            // A property's redundant name, a wrong type, a one-line comment without spaces, and spacing.
            8 => 1,
            11 => 1,
            14 => 1,
            17 => 1,
            // No type.
            23 => 1,
            // An inline @var with the name first, and one in a block comment.
            31 => 1,
            34 => 1,
            42 => 1,
            46 => 1,
            49 => 1,
            53 => 1,
            57 => 1,
        ];
    }

    /**
     * Returns the lines of the errors in new aliases, `{@inheritDoc}`, misplaced tags, spacing, duplicates, missing
     * types and `#[\Deprecated]`.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function moreTagErrors(): array
    {
        return [
            68 => 1,
            69 => 1,
            70 => 1,
            71 => 1,
            72 => 1,
            76 => 1,
            84 => 1,
            91 => 1,
            92 => 1,
            93 => 1,
            94 => 1,
            101 => 1,
            102 => 1,
            109 => 1,
            110 => 1,
            117 => 1,
            118 => 1,
            126 => 1,
            127 => 1,
            128 => 1,
            129 => 1,
            137 => 1,
            139 => 1,
            146 => 1,
            147 => 1,
            148 => 1,
            155 => 1,
            156 => 1,
            163 => 1,
            171 => 1,
            189 => 1,
            194 => 1,
            // A word that may be a class, with no native type, and with a class. Then one that starts a sentence, and
            // one before a native type with no class.
            227 => 1,
            232 => 1,
            239 => 1,
            246 => 1,
        ];
    }

    /**
     * Returns the lines of the errors in @see and @link tags: the wrong tag for the target, qualified names, members of
     * the same class, missing parentheses, tags straight after the summary or description, and inline tags.
     *
     * @return array<int, int> Line number => error count.
     */
    private static function seeTagErrors(): array
    {
        return [
            30 => 1,
            31 => 1,
            32 => 1,
            33 => 1,
            40 => 1,
            41 => 1,
            42 => 1,
            43 => 1,
            44 => 1,
            45 => 1,
            58 => 1,
            59 => 1,
            60 => 1,
            61 => 1,
            62 => 1,
            63 => 1,
            64 => 1,
            73 => 1,
            83 => 1,
            84 => 1,
            89 => 3,
            101 => 1,
            // An @see over two lines.
            122 => 1,
            // An @see to a promoted property of the same class.
            142 => 1,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @param string $testFile The name of the test file.
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(string $testFile = ''): array
    {
        // An @example that points to neither a file nor a URL.
        return $testFile === 'PhpDocTagsUnitTest.5.inc' ? [175 => 1] : [];
    }
}
