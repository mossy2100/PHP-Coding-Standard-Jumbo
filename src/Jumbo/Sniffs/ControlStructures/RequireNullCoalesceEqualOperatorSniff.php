<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\TernaryHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\IdentificatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\ControlStructures\RequireNullCoalesceEqualOperatorSniff as SlevomatSniff;

/**
 * Requires `??=` in place of `$a = $a ?? $b`, skipping the assignments whose fix changes what the code does.
 *
 * The parent skips a value with an operator after the `??`, but its list of operators has no ternary. So it fixed
 * `$a = $a ?? $b ? 'yes' : 'no'`, which means `$a = ($a ?? $b) ? 'yes' : 'no'`, to `$a ??= $b ? 'yes' : 'no'`, which
 * leaves `$a` as it was if it's set. This sniff skips:
 * - A value with a `?` or `?:` after the `??`, outside any brackets.
 * - A variable variable on the left, as in `$$a = $a ?? 1`, which the parent read as `$a`.
 * - A call in the variable, as in `$a[next($b)] = $a[next($b)] ?? 1`, which `??=` calls once, not twice.
 *
 * An assignment with a comment before the `??` is reported without a fix, as the parent's would delete the comment.
 * Everything else is left to the parent. This can be removed once Slevomat fixes these.
 */
class RequireNullCoalesceEqualOperatorSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equalPointer The position of the `=`.
     */
    public function process(File $phpcsFile, int $equalPointer): void
    {
        if (self::isSkipped($phpcsFile, $equalPointer)) {
            return;
        }

        $coalesce = $phpcsFile->findNext([T_COALESCE, T_SEMICOLON], $equalPointer + 1);
        if ($coalesce === false || !TernaryHelper::hasComment($phpcsFile, $equalPointer, $coalesce)) {
            parent::process($phpcsFile, $equalPointer);

            return;
        }

        UnfixableMessageHelper::processWithoutFixing(
            $phpcsFile,
            fn(File $file) => parent::process($file, $equalPointer),
            [$phpcsFile->getTokens()[$equalPointer]['line']],
            self::CODE_REQUIRED_NULL_COALESCE_EQUAL_OPERATOR,
        );
    }

    /**
     * Check whether an assignment of the form `$a = $a ?? $b` is one whose fix changes what it does.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equalPointer The position of the `=`.
     * @return bool True if it is.
     */
    private static function isSkipped(File $phpcsFile, int $equalPointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $valueStart = SlevomatTokenHelper::findNextEffective($phpcsFile, $equalPointer + 1);
        $valueEnd = $valueStart === null ? null : IdentificatorHelper::findEndPointer($phpcsFile, $valueStart);
        $coalesce = $valueEnd === null ? null : SlevomatTokenHelper::findNextEffective($phpcsFile, $valueEnd + 1);
        $targetEnd = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $equalPointer - 1);
        $targetStart = $targetEnd === null ? null : IdentificatorHelper::findStartPointer($phpcsFile, $targetEnd);
        if ($coalesce === null || $tokens[$coalesce]['code'] !== T_COALESCE || $targetStart === null) {
            // Not an assignment the parent fixes to ??=.
            return false;
        }

        $beforeTarget = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $targetStart - 1);
        if ($beforeTarget !== null && $tokens[$beforeTarget]['code'] === T_DOLLAR) {
            return true;
        }

        if (SlevomatTokenHelper::findNext($phpcsFile, T_OPEN_PARENTHESIS, $targetStart, $targetEnd + 1) !== null) {
            return true;
        }

        $end = SlevomatTokenHelper::findNext($phpcsFile, T_SEMICOLON, $coalesce + 1) ?? $phpcsFile->numTokens;
        $ternary = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $coalesce + 1,
            $end,
            static fn(array $token): bool => $token['code'] === T_INLINE_THEN,
        );

        return $ternary !== null;
    }
}
