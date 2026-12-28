<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Tokens\Collections;
use PHPCSUtils\Utils\Parentheses;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper;

/**
 * Helper class for finding where an attribute is, and whether a closure's attributes are laid out yet.
 */
class AttributeHelper
{
    /**
     * Find the opening parenthesis of the parameter list an attribute is in, if it is on a parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of the attribute opener.
     * @return ?int The position of the parameter list's opening parenthesis, or null if the attribute isn't on a
     *     parameter.
     */
    public static function findParameterListOpener(File $phpcsFile, int $attributePtr): ?int
    {
        $opener = Parentheses::getLastOpener($phpcsFile, $attributePtr);
        if ($opener === false) {
            return null;
        }

        $isFunction = Parentheses::isOwnerIn($phpcsFile, $opener, Collections::functionDeclarationTokens());

        return $isFunction || PropertyHookHelper::isHookParameterList($phpcsFile, $opener) ? $opener : null;
    }

    /**
     * Find the opening parenthesis of the single-line parameter list an attribute is in, if it is on a parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of an attribute block's opener.
     * @return ?int The list's opening parenthesis, or null if the attribute isn't on a parameter, or the list is over
     *     several lines.
     */
    public static function findSingleLineListOpener(File $phpcsFile, int $attributePtr): ?int
    {
        $opener = self::findParameterListOpener($phpcsFile, $attributePtr);
        if ($opener === null) {
            return null;
        }

        $tokens = $phpcsFile->getTokens();

        return $tokens[$opener]['line'] === $tokens[$tokens[$opener]['parenthesis_closer']]['line'] ? $opener : null;
    }

    /**
     * Find the first of a run of attribute blocks, from any block in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $attributePtr The position of an attribute block's opener.
     * @return int The position of the first attribute block's opener.
     */
    public static function findFirstAttribute(File $phpcsFile, int $attributePtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $attributePtr - 1, null, true);
        while ($previous !== false && $tokens[$previous]['code'] === T_ATTRIBUTE_END) {
            $attributePtr = $tokens[$previous]['attribute_opener'];
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $attributePtr - 1, null, true);
        }

        return $attributePtr;
    }

    /**
     * Check whether an expression holds a closure whose attribute blocks aren't laid out yet: a block, or the closure,
     * doesn't start its line. Section 12.2 puts each block on its own line, which Jumbo.Attributes.AttributeLayout
     * fixes, so a split or a join here before it has would only be undone.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of its last token.
     * @return bool True if it holds one.
     */
    public static function hasUnlaidOutClosure(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            $closer = $tokens[$i]['attribute_closer'] ?? null;
            if ($tokens[$i]['code'] !== T_ATTRIBUTE || !is_int($closer)) {
                continue;
            }

            // The blocks, then their target.
            $isLaidOut = LayoutHelper::startsLine($phpcsFile, $i);
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            while ($next !== false && isset($tokens[$next]['attribute_closer'])) {
                $isLaidOut = $isLaidOut && LayoutHelper::startsLine($phpcsFile, $next);
                $closer = $tokens[$next]['attribute_closer'];
                $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
            }

            $isClosure = $next !== false && TokenHelper::findClosureKeyword($phpcsFile, $next) !== null;
            if ($isClosure && !($isLaidOut && LayoutHelper::startsLine($phpcsFile, (int) $next))) {
                return true;
            }

            $i = $closer;
        }

        return false;
    }

    /**
     * Check whether an attribute's name `Deprecated` means PHP's own `\Deprecated`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the name.
     * @return bool True if it does.
     */
    public static function isGlobalDeprecated(File $phpcsFile, int $namePtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $isQualified = $tokens[$namePtr]['code'] === T_NAME_FULLY_QUALIFIED
            || $tokens[$namePtr - 1]['code'] === T_NS_SEPARATOR;
        if ($isQualified || $phpcsFile->findPrevious(T_NAMESPACE, $namePtr) === false) {
            return true;
        }

        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $namePtr);
        $useStatement = $useStatements[UseStatement::getUniqueId(UseStatement::TYPE_CLASS, 'Deprecated')] ?? null;

        return $useStatement !== null && $useStatement->getFullyQualifiedTypeName() === 'Deprecated';
    }
}
