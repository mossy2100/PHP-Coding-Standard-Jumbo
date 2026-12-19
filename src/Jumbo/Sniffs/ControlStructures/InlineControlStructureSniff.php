<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\ControlStructures;

use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Standards\Generic\Sniffs\ControlStructures\InlineControlStructureSniff as GenericSniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires braces around a control structure's body.
 *
 * PER Coding Style 3.1, section 5, says "The body of each structure MUST be enclosed by braces".
 *
 * This extends Generic.ControlStructures.InlineControlStructure, and changes its fix for a body that's one statement
 * with a `match`, a closure, an arrow function, or an anonymous class in it. To find the statement's end, the parent
 * stops at the first scope's closer, such as a `match`'s `}`. So it puts the `}` before the `;`, which is a parse
 * error.
 */
class InlineControlStructureSniff extends GenericSniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_ALLOWED = 'NotAllowed';
    public const string CODE_DISCOURAGED = 'Discouraged';

    /**
     * The expressions with a scope of their own, where the parent takes the scope's end for the statement's.
     */
    private const array SCOPED_EXPRESSIONS = [T_MATCH, T_CLOSURE, T_FN, T_ANON_CLASS];

    /**
     * The tokens that start a body that isn't one simple statement, which is left to the parent.
     */
    private const array NOT_SIMPLE_STARTS = [
        T_OPEN_CURLY_BRACKET,
        T_COLON,
        T_SEMICOLON,
        T_CLOSE_TAG,
        T_IF,
        T_FOR,
        T_FOREACH,
        T_WHILE,
        T_DO,
        T_SWITCH,
        T_TRY,
        T_DECLARE,
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     * @return ?int The position to skip to, or null to go on from here.
     */
    public function process(File $phpcsFile, int $stackPtr): ?int
    {
        $end = self::findStatementEnd($phpcsFile, $stackPtr);
        if ($end === null) {
            return parent::process($phpcsFile, $stackPtr);
        }

        $fix = $this->error
            ? $phpcsFile->addFixableError(
                'Inline control structures are not allowed',
                $stackPtr,
                self::CODE_NOT_ALLOWED,
            )
            : $phpcsFile->addFixableWarning(
                'Inline control structures are discouraged',
                $stackPtr,
                self::CODE_DISCOURAGED,
            );
        if ($fix) {
            self::addBraces($phpcsFile, $stackPtr, $end);
        }

        return null;
    }

    /**
     * Find the end of a control structure's body, if it has no braces, and is one simple statement with a scoped
     * expression in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     * @return ?int The position of the statement's semicolon, or of its last token if a closing tag ends it, or null if
     *     the body is left to the parent.
     */
    private static function findStatementEnd(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if (isset($tokens[$stackPtr]['scope_opener'])) {
            return null;
        }

        $header = self::findHeaderEnd($phpcsFile, $stackPtr);
        $start = $header === null ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $header + 1, null, true);
        if ($start === false || in_array($tokens[$start]['code'], self::NOT_SIMPLE_STARTS, true)) {
            return null;
        }

        $isEnd = static fn(array $token): bool => in_array($token['code'], [T_SEMICOLON, T_CLOSE_TAG], true);
        $end = TokenHelper::findNextAtLevel($phpcsFile, $start, $phpcsFile->numTokens, $isEnd);
        if ($end === null || $phpcsFile->findNext(self::SCOPED_EXPRESSIONS, $start, $end) === false) {
            return null;
        }

        return $tokens[$end]['code'] === T_SEMICOLON
            ? $end
            : (int) $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $end - 1, $start, true);
    }

    /**
     * Find the last token before a control structure's body: its condition's closing parenthesis, or the keyword
     * itself.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     * @return ?int The token's position, or null if the condition has no closing parenthesis.
     */
    private static function findHeaderEnd(File $phpcsFile, int $stackPtr): ?int
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        if (in_array($token['code'], [T_ELSE, T_DO], true)) {
            return $stackPtr;
        }

        $closer = $token['parenthesis_closer'] ?? null;

        return is_int($closer) ? $closer : null;
    }

    /**
     * Put braces around a body, with the closing one on the line after it, and before an `else` or `elseif`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the control structure's keyword.
     * @param int $end The position of the body's last token.
     */
    private static function addBraces(File $phpcsFile, int $stackPtr, int $end): void
    {
        $tokens = $phpcsFile->getTokens();
        $header = (int) self::findHeaderEnd($phpcsFile, $stackPtr);
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContent($header, $tokens[$header + 1]['code'] === T_WHITESPACE ? ' {' : ' { ');

        // Before a closing tag, a statement needs no semicolon, but the closing brace does.
        $isBeforeCloseTag = $tokens[$end]['code'] !== T_SEMICOLON;
        if ($isBeforeCloseTag) {
            $phpcsFile->fixer->addContent($end, '; }');
            $phpcsFile->fixer->endChangeset();

            return;
        }

        // A comment at the end of the statement's line stays with it.
        $last = LayoutHelper::findLineEnd($phpcsFile, $end);
        $next = $phpcsFile->findNext(T_WHITESPACE, $last + 1, null, true);
        if ($next !== false && in_array($tokens[$next]['code'], [T_ELSE, T_ELSEIF], true)) {
            $phpcsFile->fixer->addContentBefore($next, '} ');
            $phpcsFile->fixer->endChangeset();

            return;
        }

        $brace = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $stackPtr)) . '}';

        // A line comment's token has the line break after it.
        $hasBreak = str_ends_with($tokens[$last]['content'], $phpcsFile->eolChar);
        $phpcsFile
            ->fixer
            ->addContent($last, $hasBreak ? "{$brace}{$phpcsFile->eolChar}" : "{$phpcsFile->eolChar}{$brace}");
        $phpcsFile->fixer->endChangeset();
    }
}
