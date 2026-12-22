<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\WhiteSpace;

use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Scopes;

/**
 * Checks the inside of every block's braces: an empty body is written as `{}`, and a body that isn't empty has no blank
 * line straight after its opening brace or straight before its closing one.
 *
 * The blocks are a class, interface, trait, enum, anonymous class, function, method, closure, control structure, block
 * declare, property's hook list, and hook's body. A body that holds only white space is empty, however many blank lines
 * it has, so it gets the one report. A comment makes a body not empty.
 *
 * PER Coding Style 3.1, sections 4 and 4.4, says an empty class or function body SHOULD be abbreviated as `{}`, and
 * section 7 says an empty closure body MUST be; section 8 gives an anonymous class the closure rules. Extra rule: every
 * empty body is `{}`, as an error, a control structure's, a block declare's, and a hook's included, so an empty body
 * looks the same everywhere. A body after a `//` or `#` comment is reported but not fixed, as the `{}` can't go on the
 * comment's line.
 *
 * Section 4.1 says a class's opening brace MUST NOT be followed by a blank line, and its closing brace MUST NOT be
 * preceded by one. Section 5 says a control structure's body MUST be on the next line after the opening brace, and its
 * closing brace on the next line after the body, and sections 4.4 and 7 say the same of a function's closing brace.
 * Extra rule: the start of a function's body, and both ends of every other block, so every block in braces starts and
 * ends the same way. A blank line between two statements isn't reported, and Jumbo.Classes.PropertyHooks checks those
 * between two hooks. A comment that ends the opening brace's line is part of that line, so a blank line after it is
 * reported.
 *
 * This replaces PSR12.Classes.OpeningBraceSpace, PSR2.Methods.FunctionClosingBrace,
 * Squiz.WhiteSpace.FunctionOpeningBraceSpace, and Squiz.WhiteSpace.ControlStructureSpacing's checks of these lines, so
 * one sniff gives one message for one rule. Jumbo.Classes.ClassDeclaration and Jumbo.Classes.AnonClassDeclaration leave
 * a blank line before a class's closing brace to this sniff.
 */
class BlockBodySniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_EMPTY_NOT_ABBREVIATED = 'EmptyNotAbbreviated';
    public const string CODE_BLANK_LINE_AFTER_OPENING_BRACE = 'BlankLineAfterOpeningBrace';
    public const string CODE_BLANK_LINE_BEFORE_CLOSING_BRACE = 'BlankLineBeforeClosingBrace';

    /**
     * The tokens whose body in braces is checked, apart from a property hook's, which has no scope.
     *
     * @var list<int|string>
     */
    private const array OWNERS = [...EmptyBodyHelper::OWNER_TOKENS, ...EmptyBodyHelper::CONTROL_STRUCTURE_TOKENS];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_OPEN_TAG];
    }

    /**
     * Processes this test, when one of its tokens is encountered. The whole file is checked from its first opening tag,
     * as the hooks of every property are found in one pass.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     * @return int The position to skip to, which is the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        foreach (PropertyHookHelper::findHookScopes($phpcsFile) as $opener => $closer) {
            // A hook list is never empty, as PHP requires at least one hook.
            if (self::isHookBody($phpcsFile, $opener)) {
                self::checkBody($phpcsFile, $opener, $closer, 'property hook', 'a property hook');
            } else {
                self::checkBlankLines($phpcsFile, $opener, $closer, "a property's hook list");
            }
        }

        $owner = $phpcsFile->findNext(self::OWNERS, $stackPtr + 1);
        while ($owner !== false) {
            $opener = $tokens[$owner]['scope_opener'] ?? null;
            $closer = $tokens[$owner]['scope_closer'] ?? null;

            // The alternative syntax, as in `if ($a):`, has no braces.
            if (is_int($opener) && is_int($closer) && $tokens[$opener]['code'] === T_OPEN_CURLY_BRACKET) {
                [$emptyKind, $blankKind] = self::describe($phpcsFile, $owner);
                self::checkBody($phpcsFile, $opener, $closer, $emptyKind, $blankKind);
            }

            $owner = $phpcsFile->findNext(self::OWNERS, $owner + 1);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Name a block for the messages: as in "An empty class body", and as in "the opening brace of a class".
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $owner The position of the block's keyword.
     * @return array{string, string} The name for an empty body, and the name with its article for a blank line.
     */
    private static function describe(File $phpcsFile, int $owner): array
    {
        $tokens = $phpcsFile->getTokens();
        $keyword = strtolower($tokens[$owner]['content']);

        return match ($tokens[$owner]['code']) {
            T_CLASS, T_TRAIT => [$keyword, "a {$keyword}"],
            T_INTERFACE, T_ENUM => [$keyword, "an {$keyword}"],
            T_ANON_CLASS => ['anonymous class', 'an anonymous class'],
            T_FUNCTION => [$keyword, Scopes::isOOMethod($phpcsFile, $owner) ? 'a method' : 'a function'],
            T_CLOSURE => ['closure', 'a closure'],
            T_DECLARE => [$keyword, 'a block declare'],
            default => [$keyword, 'a control structure'],
        };
    }

    /**
     * Check whether a brace from PropertyHookHelper::findHookScopes() opens a hook's body, after its name or its
     * parameter list, and not the property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @return bool True if it does.
     */
    private static function isHookBody(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        if ($previous === false) {
            return false;
        }

        if ($tokens[$previous]['code'] === T_CLOSE_PARENTHESIS) {
            $parenthesis = $tokens[$previous]['parenthesis_opener'] ?? null;

            return is_int($parenthesis) && PropertyHookHelper::isHookParameterList($phpcsFile, $parenthesis);
        }

        return PropertyHookHelper::isHookName($phpcsFile, $previous);
    }

    /**
     * Check a block's body: an empty one is `{}`, and one that isn't has no blank line at either end.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     * @param string $emptyKind The kind of block, for the message about an empty body.
     * @param string $blankKind The kind of block, with its article, for the message about a blank line.
     */
    private static function checkBody(
        File $phpcsFile,
        int $opener,
        int $closer,
        string $emptyKind,
        string $blankKind,
    ): void {
        if ($phpcsFile->findNext(T_WHITESPACE, $opener + 1, $closer, true) === false) {
            self::checkEmpty($phpcsFile, $opener, $closer, $emptyKind);
        } else {
            self::checkBlankLines($phpcsFile, $opener, $closer, $blankKind);
        }
    }

    /**
     * Report an empty body that isn't `{}` after a single space, and fix it, unless a `//` or `#` comment comes before
     * it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     * @param string $kind The kind of block, for the message.
     */
    private static function checkEmpty(File $phpcsFile, int $opener, int $closer, string $kind): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);
        if ($previous === false) {
            return;
        }

        // Already ' {}', which may follow a block comment, as in `function () /* Why. */ {}`.
        if ($closer === ($opener + 1) && $previous === ($opener - 2) && $tokens[$opener - 1]['content'] === ' ') {
            return;
        }

        $error = 'An empty %s body must be written as {} on the same line as the declaration, after a single space.';
        $code = self::CODE_EMPTY_NOT_ABBREVIATED;

        // `{}` can't follow a line comment on its line, so that's left to a person.
        $isFixable = !self::isLineComment($phpcsFile, $previous);
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $opener, $code, [$kind])) {
            FixerHelper::replaceBetween($phpcsFile, $previous, $closer + 1, ' {}');
        }
    }

    /**
     * Report each blank line straight after a block's opening brace, and straight before its closing one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening brace.
     * @param int $closer The position of the closing brace.
     * @param string $kind The kind of block, with its article, for the message.
     */
    private static function checkBlankLines(File $phpcsFile, int $opener, int $closer, string $kind): void
    {
        // A comment that ends the opening brace's line is part of that line, so a blank line after it starts the block.
        $start = LayoutHelper::findTrailingComment($phpcsFile, $opener) ?? $opener;
        $firstContent = $phpcsFile->findNext(T_WHITESPACE, $start + 1, null, true);
        foreach (LayoutHelper::findBlankLinesAtStartAndEnd($phpcsFile, $opener, $closer, true) as $blankLine) {
            $isAtStart = $firstContent === false || $blankLine < $firstContent;
            $error = $isAtStart
                ? 'Blank line not allowed after the opening brace of %s'
                : 'Blank line not allowed before the closing brace of %s';
            $code = $isAtStart ? self::CODE_BLANK_LINE_AFTER_OPENING_BRACE : self::CODE_BLANK_LINE_BEFORE_CLOSING_BRACE;
            if ($phpcsFile->addFixableError($error, $blankLine, $code, [$kind])) {
                $phpcsFile->fixer->replaceToken($blankLine, '');
            }
        }
    }

    /**
     * Check whether a token is a `//` or `#` comment, which runs to the end of its line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it is.
     */
    private static function isLineComment(File $phpcsFile, int $ptr): bool
    {
        $token = $phpcsFile->getTokens()[$ptr];

        return $token['code'] === T_COMMENT
            && (str_starts_with($token['content'], '//') || str_starts_with($token['content'], '#'));
    }
}
