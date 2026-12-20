<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\CodeAnalysis;

use Jumbo\Helpers\FunctionCallHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSExtra\Universal\Sniffs\CodeAnalysis\NoEchoSprintfSniff as UniversalSniff;

/**
 * Requires `printf()` in place of `echo sprintf()`, and `vprintf()` in place of `echo vsprintf()`.
 *
 * The check and fix are Universal.CodeAnalysis.NoEchoSprintf's, which reads a function by its name alone. So it swapped
 * a `sprintf()` the file imports or declares, such as one that escapes its values, for PHP's `printf()`. This sniff
 * skips that one. The other sniff is final, so this one runs it rather than extending it.
 */
class NoEchoSprintfSniff implements Sniff
{
    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ECHO];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `echo` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $name = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($name !== false && FunctionCallHelper::globalFunctionName($phpcsFile, $name) !== null) {
            new UniversalSniff()->process($phpcsFile, $stackPtr);
        }
    }
}
