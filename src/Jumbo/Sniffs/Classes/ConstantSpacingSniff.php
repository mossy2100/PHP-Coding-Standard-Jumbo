<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\SkipsMemberOnLastLineTrait;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Classes\ConstantSpacingSniff as SlevomatSniff;

/**
 * Checks the blank lines after a constant, skipping one on the file's last line, which crashes the parent.
 *
 * The allowGroups setting lets a constant without its own docblock follow the one before it with no blank line, so
 * related constants can share one docblock. A constant with a docblock still needs a blank line before it. It's on by
 * default, as the parent's minLinesCountBeforeWithoutComment is 0. Turning it off raises that to at least 1.
 */
class ConstantSpacingSniff extends SlevomatSniff
{
    use SkipsMemberOnLastLineTrait {
        process as processUnlessOnLastLine;
    }

    /**
     * Whether a constant without its own docblock may follow the one before it with no blank line.
     */
    public bool $allowGroups = true;

    /**
     * The minLinesCountBeforeWithoutComment the ruleset set, before allowGroups changed it.
     */
    private ?int $configuredMin = null;

    /**
     * Processes this test, when one of its tokens is encountered, unless the member ends on the file's last line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the current token in the stack.
     * @return int The position to skip to.
     */
    public function process(File $phpcsFile, int $pointer): int
    {
        $this->configuredMin ??= $this->minLinesCountBeforeWithoutComment;
        $this->minLinesCountBeforeWithoutComment = $this->allowGroups
            ? $this->configuredMin
            : max(1, $this->configuredMin);

        return $this->processUnlessOnLastLine($phpcsFile, $pointer);
    }
}
