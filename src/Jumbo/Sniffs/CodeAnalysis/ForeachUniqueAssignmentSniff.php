<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\CodeAnalysis;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSExtra\Universal\Sniffs\CodeAnalysis\ForeachUniqueAssignmentSniff as UniversalSniff;

/**
 * Disallows the same variable as a `foreach` loop's key and value.
 *
 * The check is Universal.CodeAnalysis.ForeachUniqueAssignment's, without its fix. That removes the key, which keeps
 * what the code does, but hides the likely typo for another variable, as nothing reports it any more. The sniff is
 * final, so this one runs it rather than extending it.
 */
class ForeachUniqueAssignmentSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_UNIQUE = 'NotUnique';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FOREACH];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `foreach` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$stackPtr]['parenthesis_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            static fn(File $file) => new UniversalSniff()->process($file, $stackPtr),
            range($tokens[$opener]['line'], $tokens[$closer]['line']),
            self::CODE_NOT_UNIQUE,
        );
    }
}
