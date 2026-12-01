<?php

declare(strict_types=1);

namespace PERCS31\Helpers;

use PHP_CodeSniffer\Files\File;

/**
 * Helper class for sorting a file by its line endings: LF only, CR only, CRLF only, or a mix.
 *
 * A file saved with one kind of line ending throughout was saved that way by an editor or a checkout, so every line
 * ending in it can be converted, even inside a string. In a file with a mix, a CR that differs from the rest may be
 * meant.
 */
class LineEndingHelper
{
    /**
     * The kinds of file: only LFs, or no line breaks at all; only CRs; only CRLF pairs; or anything else.
     */
    public const string LF = 'LF';
    public const string CR = 'CR';
    public const string CRLF = 'CRLF';
    public const string MIXED = 'mixed';

    /**
     * Find which kind of line endings a file has, from its original content.
     *
     * @param File $phpcsFile The file being scanned.
     * @return string LF, CR, CRLF or MIXED.
     */
    public static function findKind(File $phpcsFile): string
    {
        return self::findKindOf($phpcsFile->getTokensAsString(0, $phpcsFile->numTokens, true));
    }

    /**
     * Find which kind of line endings some text has.
     *
     * @param string $text The text.
     * @return string LF, CR, CRLF or MIXED.
     */
    public static function findKindOf(string $text): string
    {
        $crCount = substr_count($text, "\r");
        $lfCount = substr_count($text, "\n");
        $pairCount = substr_count($text, "\r\n");

        return match (true) {
            $crCount === 0 => self::LF,
            $lfCount === 0 => self::CR,
            $pairCount === $crCount && $pairCount === $lfCount => self::CRLF,
            default => self::MIXED,
        };
    }
}
