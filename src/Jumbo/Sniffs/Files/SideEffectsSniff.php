<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use Closure;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\PSR1\Sniffs\Files\SideEffectsSniff as Psr1Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Warns about a file that both declares symbols and has side effects, counting a `const` statement as a symbol.
 *
 * PSR-1, section 2.3, names constants as symbols, but PSR1.Files.SideEffects skips a `const` statement, so a file with
 * one and a side effect passes, though one with `define()` is reported.
 *
 * The parent's search is private, so it's called through a bound closure. It's given the file's tokens with each
 * `const` outside a class changed to look like a function's declaration, which it counts as a symbol and steps over.
 * This is a workaround for an upstream bug, to remove once it's fixed there.
 */
class SideEffectsSniff extends Psr1Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_FOUND_WITH_SYMBOLS = 'FoundWithSymbols';

    /**
     * The names that turn this sniff off in a `phpcs:disable` comment.
     *
     * @var list<string>
     */
    private const array OWN_NAMES = [
        'Jumbo',
        'Jumbo.Files',
        'Jumbo.Files.SideEffects',
        'Jumbo.Files.SideEffects.FoundWithSymbols',
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to carry on from: the end of the file, as it's checked once.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $search = Closure::bind(
            fn(array $tokens): array => $this->searchForConflict($phpcsFile, 0, $phpcsFile->numTokens - 1, $tokens),
            $this,
            Psr1Sniff::class,
        );
        $found = $search(self::prepareTokens($phpcsFile));
        $symbol = $found['symbol'] ?? null;
        $effect = $found['effect'] ?? null;
        if (is_int($symbol) && is_int($effect)) {
            $tokens = $phpcsFile->getTokens();
            $warning = 'A file should declare symbols, such as classes, functions, and constants, or have side effects,'
                . ' but not both. The first symbol is on line %s, and the first side effect is on line %s.';
            $data = [$tokens[$symbol]['line'], $tokens[$effect]['line']];
            $phpcsFile->addWarning($warning, 0, self::CODE_FOUND_WITH_SYMBOLS, $data);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Get the file's tokens as the parent's search needs them: a `const` outside a class is read as a symbol, and a
     * `phpcs:disable` or `phpcs:enable` comment that names this sniff also names the parent.
     *
     * @param File $phpcsFile The file being scanned.
     * @return array<int, array<string, mixed>> The tokens.
     */
    private static function prepareTokens(File $phpcsFile): array
    {
        $tokens = $phpcsFile->getTokens();
        foreach ($tokens as $ptr => $token) {
            $isNamed = array_intersect_key(array_flip(self::OWN_NAMES), $token['sniffCodes'] ?? []) !== [];
            if ($isNamed) {
                $tokens[$ptr]['sniffCodes']['PSR1.Files.SideEffects'] = true;
            }

            if ($token['code'] !== T_CONST || array_intersect($token['conditions'], Tokens::OO_SCOPE_TOKENS) !== []) {
                continue;
            }

            $end = TokenHelper::findNextAtLevel(
                $phpcsFile,
                $ptr + 1,
                $phpcsFile->numTokens,
                static fn(array $next): bool => in_array($next['code'], [T_SEMICOLON, T_CLOSE_TAG], true),
            );
            if ($end !== null) {
                $tokens[$ptr] = ['code' => T_FUNCTION, 'scope_closer' => $end] + $token;
            }
        }

        return $tokens;
    }
}
