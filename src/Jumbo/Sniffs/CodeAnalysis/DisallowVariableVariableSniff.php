<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\CodeAnalysis;

use PHP_CodeSniffer\Files\File;
use PHPCSUtils\Utils\TextStrings;
use SlevomatCodingStandard\Sniffs\Variables\DisallowVariableVariableSniff as SlevomatSniff;

/**
 * Disallows a variable variable, as in `$$name`, in code and in a string.
 *
 * SlevomatCodingStandard.Variables.DisallowVariableVariable finds the `$` or `${` that starts one, but a double-quoted
 * string or heredoc is one token, so it misses `"{$$name}"` and `"{${'name'}}"`. This subclass also reads each variable
 * in a string, and reports one that names a variable with another, with the parent's code and message.
 * `"${name}"` and `"${name['key']}"` read `$name`, not a variable variable, so they're left to
 * Jumbo.Strings.InterpolatedVariables, which reports the deprecated syntax.
 */
class DisallowVariableVariableSniff extends SlevomatSniff
{
    /**
     * A `${` that a name, then `[` or `}`, follows, which reads the variable of that name.
     */
    private const string NAMED_DOLLAR_BRACES = '/^\$\{[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*[\[}]/';

    /**
     * Returns an array of tokens this test wants to listen for: the parent's, and strings that can hold a variable.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...parent::register(), T_DOUBLE_QUOTED_STRING, T_HEREDOC];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $pointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$pointer]['code'];
        if ($code !== T_DOUBLE_QUOTED_STRING && $code !== T_HEREDOC) {
            parent::process($phpcsFile, $pointer);

            return;
        }

        foreach (TextStrings::getEmbeds($tokens[$pointer]['content']) as $embed) {
            if (self::isVariableVariable($embed)) {
                $error = 'Use of variable variable is disallowed.';
                $phpcsFile->addError($error, $pointer, self::CODE_DISALLOWED_VARIABLE_VARIABLE);
            }
        }
    }

    /**
     * Check whether a variable embedded in a string is a variable variable: `{$$name}`, `{${expression}}`, or
     * `${expression}`, where the expression isn't a plain name.
     *
     * @param string $embed The embedded variable, as written.
     * @return bool True if it is.
     */
    private static function isVariableVariable(string $embed): bool
    {
        if (str_starts_with($embed, '{')) {
            return str_contains($embed, '$$') || str_contains($embed, '${');
        }

        return str_starts_with($embed, '${') && preg_match(self::NAMED_DOLLAR_BRACES, $embed) !== 1;
    }
}
