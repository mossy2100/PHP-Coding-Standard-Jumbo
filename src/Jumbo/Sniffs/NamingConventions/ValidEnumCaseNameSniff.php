<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\NamingConventions;

use Jumbo\Helpers\NamingHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires enum case names to be in PascalCase.
 *
 * PER Coding Style 3.1, section 9, says enum case declarations MUST use PascalCase, and section 2.1 says the first
 * letter of every word is capitalized. PascalCase mixes upper and lower case, so a name must start with a capital, have
 * only letters and digits, and have a lower-case letter. So `Hearts`, `Http2`, `HTTPStatus`, and `ClassA` pass, and
 * `FOO`, `A`, `B2B`, and `hearts` don't.
 *
 * It replaces PhpCollective.Classes.EnumCaseCasing (php-collective/code-sniffer), which skips a name with no capitals,
 * such as `hearts`, and allows a single capital, such as `A`. This sniff doesn't fix the name, as references to the
 * case elsewhere wouldn't change with it.
 */
class ValidEnumCaseNameSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_PASCAL_CASE = 'NotPascalCase';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ENUM_CASE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $namePtr = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($namePtr === false || $tokens[$namePtr]['code'] !== T_STRING) {
            return;
        }

        $name = $tokens[$namePtr]['content'];
        assert(is_string($name));
        if (NamingHelper::isPascalCase($name)) {
            return;
        }

        $error = preg_match('/[a-z]/', $name) === 1
            ? 'Enum case "%s" must be in PascalCase'
            : 'Enum case "%s" must be in PascalCase, which needs a lower-case letter';
        $phpcsFile->addError($error, $namePtr, self::CODE_NOT_PASCAL_CASE, [$name]);
    }
}
