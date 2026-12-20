<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Attributes;

use Jumbo\Helpers\FixerHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\AttributeBlock;

/**
 * Disallows `()` after an attribute with no arguments.
 *
 * It replaces Universal.Attributes.DisallowAttributeParentheses, which is final, and whose fix leaves a comment inside
 * the parentheses straight after the attribute's name, where section 12.1 says the `]` follows. Here those parentheses
 * are reported without a fix.
 */
class DisallowAttributeParenthesesSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_FOUND = 'Found';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_ATTRIBUTE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the attribute block's opener.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        foreach (AttributeBlock::getAttributes($phpcsFile, $stackPtr) as $attribute) {
            $name = $attribute['name_token'];
            if (!is_int($name)) {
                continue;
            }

            $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $name + 1, null, true);
            if ($opener === false || $tokens[$opener]['code'] !== T_OPEN_PARENTHESIS) {
                continue;
            }

            $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
            if (!is_int($closer) || $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true) !== false) {
                continue;
            }

            $error = 'An attribute with no arguments must have no parentheses';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $name + 1, $closer) === false;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $opener, self::CODE_FOUND)) {
                FixerHelper::setBetween($phpcsFile, $name, $closer + 1, '');
            }
        }
    }
}
