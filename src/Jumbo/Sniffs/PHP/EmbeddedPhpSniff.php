<?php
/**
 * Requires a multi-line PHP block in a file with markup to have its tags on their own lines, level with its code.
 *
 * This is a fork of Squiz.PHP.EmbeddedPhp from PHP_CodeSniffer 4.0.4, as the code to change is in private methods, so a
 * subclass can't reach it. PER Coding Style 3.1 doesn't set this layout, so it's an extra rule, in Jumbo only. Each
 * change from upstream is marked with a "Jumbo:" comment:
 * - A file containing only PHP isn't checked, as Jumbo.Files.ClosingTag removes its closing tags, and ShortEchoTag
 *   would put them back.
 * - A file's first opening tag is only skipped if nothing comes before it, so a file with one block is checked.
 * - A tag on one line is only checked for being empty, as PER's own <?php declare(strict_types=1) ?> has no semicolon.
 * - A short echo tag over several lines is reported, with no fix. One on one line can't end with a semicolon, as
 *   ShortEchoSemicolon, as it's redundant there, unless its closing tag ends the file.
 * - A tag on one line that holds only an echo statement is reported as ShortEchoTag, and becomes a short echo tag:
 *   `<?php echo $x; ?>` to `<?= $x ?>`.
 * - The semicolon before a closing tag that ends the file stays, as Jumbo.Files.ClosingTag removes that tag.
 * - A blank line just inside the tags is allowed.
 * - Every statement directly in the block is checked for too much indent, not just the first. One that starts with a
 *   keyword that has a body, its closing brace, or a declaration's modifier is left to Jumbo.WhiteSpace.ScopeIndent.
 * - An opening tag may be indented one indent past the line before it, by the `indent` property, not always 4 spaces.
 * - The code is at a whole number of indents, as Jumbo.WhiteSpace.ScopeIndent wants it, so the two agree on the code
 *   after a tag, or a line of markup, indented by 1 to 3 spaces.
 * - A closing tag on its own line must be level with the opening tag. Jumbo.WhiteSpace.ScopeIndent doesn't check it.
 * - Markup is allowed before the opening tag and after the closing tag, as moving it can change the HTML's whitespace.
 *   With markup before the opening tag, the code is indented one level past that line, and the closing tag is level
 *   with it.
 *
 * @author    Greg Sherwood <gsherwood@squiz.net>
 * @copyright 2006-2023 Squiz Pty Ltd (ABN 77 084 670 600)
 * @copyright 2023 PHPCSStandards and contributors
 * @license   https://github.com/PHPCSStandards/PHP_CodeSniffer/blob/HEAD/licence.txt BSD Licence
 */

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\FileHeaderHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\OperatorHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

class EmbeddedPhpSniff implements Sniff
{

    /**
     * Jumbo: the number of spaces in one indent.
     *
     * @var integer
     */
    public int $indent = 4;


    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register()
    {
        return [
            T_OPEN_TAG,
            T_OPEN_TAG_WITH_ECHO,
        ];
    }


    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the current token in the
     *                                               stack passed in $tokens.
     *
     * @return void
     */
    public function process(File $phpcsFile, int $stackPtr)
    {
        // Jumbo: a file containing only PHP has no embedded PHP. Jumbo.Files.ClosingTag removes its closing tags.
        if (!FileHeaderHelper::hasMarkup($phpcsFile)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();

        $closeTag = $phpcsFile->findNext(T_CLOSE_TAG, $stackPtr);

        // Jumbo: a short echo tag isn't a block, so it can't be laid out as one. Over several lines, it's reported.
        if ($tokens[$stackPtr]['code'] === T_OPEN_TAG_WITH_ECHO) {
            if ($closeTag !== false && $tokens[$stackPtr]['line'] !== $tokens[$closeTag]['line']) {
                $phpcsFile->addError('A short echo tag must be on one line', $stackPtr, 'MultiLineEcho');
            } elseif ($closeTag !== false) {
                $this->checkShortEchoSemicolon($phpcsFile, $closeTag);
            }

            return;
        }

        // Jumbo: a tag on one line that only echoes becomes a short echo tag.
        if ($closeTag !== false && $tokens[$stackPtr]['line'] === $tokens[$closeTag]['line']) {
            $this->checkShortEchoTag($phpcsFile, $stackPtr, $closeTag);
        }

        // Jumbo: a tag on one line is only checked for being empty.
        if ($closeTag === false || $tokens[$stackPtr]['line'] !== $tokens[$closeTag]['line']) {
            $this->validateMultilineEmbeddedPhp($phpcsFile, $stackPtr, $closeTag);
        } elseif ($phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), $closeTag, true) === false) {
            $this->reportEmptyTagSet($phpcsFile, $stackPtr, $closeTag);
        }
    }


    /**
     * Report a semicolon before the closing tag of a short echo tag, and remove it. Jumbo only.
     *
     * One before a closing tag that ends the file is allowed, as it's needed once that tag is gone, and
     * Jumbo.Files.ClosingTag may remove it in the same pass.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $closeTag  The position of the closing tag.
     *
     * @return void
     */
    private function checkShortEchoSemicolon(File $phpcsFile, int $closeTag)
    {
        if ($closeTag === FileHeaderHelper::findEndingClosingTag($phpcsFile)) {
            return;
        }

        $tokens    = $phpcsFile->getTokens();
        $semicolon = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($closeTag - 1), null, true);
        if ($semicolon === false || $tokens[$semicolon]['code'] !== T_SEMICOLON) {
            return;
        }

        // Universal.PHP.OneStatementInShortEchoTag reports a tag with several statements, which keeps its semicolons.
        $openTag = (int) $phpcsFile->findPrevious(T_OPEN_TAG_WITH_ECHO, $semicolon);
        $other   = TokenHelper::findNextAtLevel(
            $phpcsFile,
            ($openTag + 1),
            $semicolon,
            static fn(array $token): bool => $token['code'] === T_SEMICOLON
        );
        if ($other !== null) {
            return;
        }

        $error = 'A short echo tag needs no semicolon before its ?>';
        if ($phpcsFile->addFixableError($error, $semicolon, 'ShortEchoSemicolon') === true) {
            $phpcsFile->fixer->replaceToken($semicolon, '');
        }
    }


    /**
     * Report a tag on one line that holds only an echo statement, and make it a short echo tag. Jumbo only.
     *
     * The fix removes the semicolon, unless the closing tag ends the file, as for a short echo tag.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the opening tag.
     * @param int                         $closeTag  The position of the closing tag.
     *
     * @return void
     */
    private function checkShortEchoTag(File $phpcsFile, int $stackPtr, int $closeTag)
    {
        $tokens = $phpcsFile->getTokens();
        $echo   = $phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), $closeTag, true);
        if ($echo === false || $tokens[$echo]['code'] !== T_ECHO) {
            return;
        }

        // A single statement: no semicolon before the last code, and none or one at the end.
        $last      = $phpcsFile->findPrevious(T_WHITESPACE, ($closeTag - 1), $echo, true);
        $semicolon = $phpcsFile->findNext(T_SEMICOLON, ($echo + 1), $closeTag);
        if ($last === false || ($semicolon !== false && $semicolon !== $last)
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($stackPtr + 1), $closeTag) !== false
        ) {
            return;
        }

        $error = 'A tag that only echoes must be a short echo tag, as in <?= $x ?>';
        if ($phpcsFile->addFixableError($error, $stackPtr, 'ShortEchoTag') === false) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stackPtr, '<?= ');
        for ($i = ($stackPtr + 1); $i < $phpcsFile->findNext(T_WHITESPACE, ($echo + 1), $closeTag, true); $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        if ($semicolon !== false && $closeTag !== FileHeaderHelper::findEndingClosingTag($phpcsFile)) {
            $phpcsFile->fixer->replaceToken($semicolon, '');
        }

        $phpcsFile->fixer->endChangeset();
    }


    /**
     * Validates embedded PHP that exists on multiple lines.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile  The file being scanned.
     * @param int                         $stackPtr   The position of the current token in the
     *                                                stack passed in $tokens.
     * @param int|false                   $closingTag The position of the PHP close tag in the
     *                                                stack passed in $tokens.
     *
     * @return void
     */
    private function validateMultilineEmbeddedPhp(File $phpcsFile, int $stackPtr, $closingTag)
    {
        $tokens = $phpcsFile->getTokens();

        $prevTag = $phpcsFile->findPrevious($this->register(), ($stackPtr - 1));
        // Jumbo: skip the first open tag only if nothing comes before it, not if it's in markup.
        if ($prevTag === false && $stackPtr === 0) {
            // This is the first open tag.
            return;
        }

        $firstContent = $phpcsFile->findNext(T_WHITESPACE, ($stackPtr + 1), null, true);
        if ($firstContent === false) {
            // Unclosed PHP open tag at the end of a file. Nothing to do.
            return;
        }

        if ($closingTag !== false) {
            $firstContentAfterBlock = $phpcsFile->findNext(T_WHITESPACE, ($closingTag + 1), $phpcsFile->numTokens, true);
            if ($firstContentAfterBlock === false) {
                // Final closing tag. It will be handled elsewhere.
                return;
            }

            // We have an opening and a closing tag, that lie within other content.
            if ($firstContent === $closingTag) {
                $this->reportEmptyTagSet($phpcsFile, $stackPtr, $closingTag);
                return;
            }
        }

        if ($tokens[$firstContent]['line'] === $tokens[$stackPtr]['line']) {
            $error = 'Opening PHP tag must be on a line by itself';
            $fix   = $phpcsFile->addFixableError($error, $stackPtr, 'ContentAfterOpen');
            if ($fix === true) {
                // Jumbo: the code's indent, which depends on whether there's markup before the tag.
                $padding = $this->getCodeIndent($phpcsFile, $stackPtr);

                $phpcsFile->fixer->beginChangeset();
                $phpcsFile->fixer->replaceToken($stackPtr, rtrim($tokens[$stackPtr]['content']));
                $phpcsFile->fixer->addNewline($stackPtr);
                $phpcsFile->fixer->addContent($stackPtr, str_repeat(' ', $padding));

                if ($tokens[($stackPtr + 1)]['code'] === T_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken(($stackPtr + 1), '');
                }

                $phpcsFile->fixer->endChangeset();
            }
        } else {
            // Check the indent of the first line, except if it is a scope closer.
            if (isset($tokens[$firstContent]['scope_closer']) === false
                || $tokens[$firstContent]['scope_closer'] !== $firstContent
            ) {
                // Jumbo: the check for a blank line at the top is removed, and the indent depends on whether there's
                // markup before the tag.
                $indent        = $this->getCodeIndent($phpcsFile, $stackPtr);
                $contentColumn = ($tokens[$firstContent]['column'] - 1);
                if ($contentColumn !== $indent) {
                    $error = 'First line of embedded PHP code must be indented %s spaces; %s found';
                    $data  = [
                        $indent,
                        $contentColumn,
                    ];
                    $fix   = $phpcsFile->addFixableError($error, $firstContent, 'Indent', $data);
                    if ($fix === true) {
                        $padding = str_repeat(' ', $indent);
                        if ($contentColumn === 0) {
                            $phpcsFile->fixer->addContentBefore($firstContent, $padding);
                        } else {
                            $phpcsFile->fixer->replaceToken(($firstContent - 1), $padding);
                        }
                    }
                }
            }
        }

        // Jumbo: every statement directly in the block is checked, not just the first.
        $this->checkStatementIndents($phpcsFile, $stackPtr, $firstContent, $closingTag);

        $lastContentBeforeBlock = $phpcsFile->findPrevious(T_WHITESPACE, ($stackPtr - 1), null, true);
        // Jumbo: markup before the opening tag is allowed, as moving it would change the HTML's whitespace.
        if ($this->isInlineBlock($phpcsFile, $stackPtr) === false) {
            // Find the first token on the first non-empty line we find.
            // Jumbo: a first tag can have only one token before it.
            for ($first = max(0, ($lastContentBeforeBlock - 1)); $first > 0; $first--) {
                if ($tokens[$first]['line'] === $tokens[$stackPtr]['line']) {
                    continue;
                } elseif (trim($tokens[$first]['content']) !== '') {
                    $first = $phpcsFile->findFirstOnLine([], $first, true);
                    break;
                }
            }

            $expected  = $this->calculateLineIndent($phpcsFile, $first);
            // Jumbo: one indent, not always 4 spaces.
            $expected += $this->indent;
            $found     = ($tokens[$stackPtr]['column'] - 1);
            if ($found > $expected) {
                $error = 'Opening PHP tag indent incorrect; expected no more than %s spaces but found %s';
                $data  = [
                    $expected,
                    $found,
                ];
                $fix   = $phpcsFile->addFixableError($error, $stackPtr, 'OpenTagIndent', $data);
                if ($fix === true) {
                    $phpcsFile->fixer->replaceToken(($stackPtr - 1), str_repeat(' ', $expected));
                }
            }
        }

        if ($closingTag === false) {
            return;
        }

        // Jumbo: a closing tag on its own line is level with the opening tag, unless it's in a scope the block opened.
        $this->checkClosingTagIndent($phpcsFile, $stackPtr, $closingTag);

        $lastContent            = $phpcsFile->findPrevious(T_WHITESPACE, ($closingTag - 1), ($stackPtr + 1), true);

        if ($tokens[$lastContent]['line'] === $tokens[$closingTag]['line']) {
            $error = 'Closing PHP tag must be on a line by itself';
            $fix   = $phpcsFile->addFixableError($error, $closingTag, 'ContentBeforeEnd');
            if ($fix === true) {
                // Jumbo: level with the opening tag's line, unless the block opened a scope that the tag is in.
                if ($tokens[$closingTag]['conditions'] === $tokens[$stackPtr]['conditions']) {
                    $closerIndent = $this->calculateLineIndent($phpcsFile, $stackPtr);
                } else {
                    $closerIndent = $this->calculateLineIndent($phpcsFile, $closingTag);
                }

                $phpcsFile->fixer->beginChangeset();

                if ($tokens[($closingTag - 1)]['code'] === T_WHITESPACE) {
                    $phpcsFile->fixer->replaceToken(($closingTag - 1), '');
                }

                $phpcsFile->fixer->addContentBefore($closingTag, str_repeat(' ', $closerIndent));
                $phpcsFile->fixer->addNewlineBefore($closingTag);
                $phpcsFile->fixer->endChangeset();
            }
        }

        // Jumbo: markup after the closing tag is allowed. PHP swallows a line break there, but few people know that, so
        // moving the markup looks like a change to the HTML's whitespace.
        // Jumbo: the check for a blank line at the bottom is removed.
    }


    /**
     * Jumbo: checks whether there's markup or code before an opening tag on its line, not just an indent.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the opening tag.
     *
     * @return bool
     */
    private function isInlineBlock(File $phpcsFile, int $stackPtr)
    {
        $tokens   = $phpcsFile->getTokens();
        $previous = ($stackPtr - 1);
        if ($previous >= 0
            && $tokens[$previous]['code'] === T_INLINE_HTML
            && trim($tokens[$previous]['content']) === ''
        ) {
            $previous--;
        }

        return $previous >= 0 && $tokens[$previous]['line'] === $tokens[$stackPtr]['line'];
    }


    /**
     * Jumbo: finds the indent of the code in a block: level with the opening tag's line, or one level past it if
     * there's markup before the tag.
     *
     * The code is always at a whole number of indents, as Jumbo.WhiteSpace.ScopeIndent wants it. With only an indent
     * before the tag, that's the tag's indent rounded up, so 4 after a tag indented by 1 to 4 spaces. With markup before
     * the tag, it's the next whole indent past the line's indent, so 4 for a line indented by 0 to 3 spaces. Markup's
     * own indent isn't checked.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the opening tag.
     *
     * @return int
     */
    private function getCodeIndent(File $phpcsFile, int $stackPtr)
    {
        $indent = $this->calculateLineIndent($phpcsFile, $stackPtr);
        if ($this->isInlineBlock($phpcsFile, $stackPtr) === true) {
            return (((int) floor($indent / $this->indent) + 1) * $this->indent);
        }

        return ((int) ceil($indent / $this->indent) * $this->indent);
    }


    /**
     * Jumbo: reports a closing tag on its own line that isn't level with the opening tag.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile  The file being scanned.
     * @param int                         $stackPtr   The position of the opening tag.
     * @param int                         $closingTag The position of the closing tag.
     *
     * @return void
     */
    private function checkClosingTagIndent(File $phpcsFile, int $stackPtr, int $closingTag)
    {
        $tokens   = $phpcsFile->getTokens();
        $expected = $this->calculateLineIndent($phpcsFile, $stackPtr);
        $found    = ($tokens[$closingTag]['column'] - 1);
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, ($closingTag - 1), null, true);
        if ($found === $expected
            || $tokens[$previous]['line'] === $tokens[$closingTag]['line']
            || $tokens[$closingTag]['conditions'] !== $tokens[$stackPtr]['conditions']
        ) {
            return;
        }

        $error = 'A closing PHP tag must be level with its opening tag; expected %s spaces, found %s';
        $fix   = $phpcsFile->addFixableError($error, $closingTag, 'CloseTagIndent', [$expected, $found]);
        if ($fix === true) {
            if ($found === 0) {
                $phpcsFile->fixer->addContentBefore($closingTag, str_repeat(' ', $expected));
            } else {
                $phpcsFile->fixer->replaceToken(($closingTag - 1), str_repeat(' ', $expected));
            }
        }
    }


    /**
     * Jumbo: reports a statement directly in a block, on its own line, indented past the block's code. Too little
     * indent is left to Jumbo.WhiteSpace.ScopeIndent, and so is a statement it checks exactly.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile    The file being scanned.
     * @param int                         $stackPtr     The position of the opening tag.
     * @param int                         $firstContent The position of the block's first content, already checked.
     * @param int|false                   $closingTag   The position of the closing tag, or false if there isn't one.
     *
     * @return void
     */
    private function checkStatementIndents(File $phpcsFile, int $stackPtr, int $firstContent, $closingTag)
    {
        $tokens = $phpcsFile->getTokens();
        $indent = $this->getCodeIndent($phpcsFile, $stackPtr);
        $end    = ($closingTag === false ? $phpcsFile->numTokens : $closingTag);

        for ($i = ($firstContent + 1); $i < $end; $i++) {
            // Only the first code on a line, directly in the block, and indented too far.
            if ($tokens[($i - 1)]['code'] !== T_WHITESPACE
                || $tokens[($i - 1)]['column'] !== 1
                || isset(Tokens::EMPTY_TOKENS[$tokens[$i]['code']]) === true
                || $tokens[$i]['conditions'] !== $tokens[$stackPtr]['conditions']
                || ($tokens[$i]['column'] - 1) <= $indent
                || LayoutHelper::hasExactIndent($phpcsFile, $i) === true
            ) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($i - 1), $stackPtr, true);
            if ($previous !== false
                && $tokens[$previous]['code'] !== T_SEMICOLON
                && self::closesBlock($phpcsFile, $previous) === false
            ) {
                // A continuation line, not the start of a statement.
                continue;
            }

            $error = 'A statement in embedded PHP code must be indented %s spaces; %s found';
            $data  = [
                $indent,
                ($tokens[$i]['column'] - 1),
            ];
            $fix   = $phpcsFile->addFixableError($error, $i, 'StatementIndent', $data);
            if ($fix === true) {
                $phpcsFile->fixer->replaceToken(($i - 1), str_repeat(' ', $indent));
            }
        }
    }


    /**
     * Check whether a token is a closing brace that ends a statement, and not part of an expression, as a name's in
     * `$a->{$b}` and a closure's are. Jumbo only.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the token.
     *
     * @return bool
     */
    private static function closesBlock(File $phpcsFile, int $stackPtr)
    {
        $token = $phpcsFile->getTokens()[$stackPtr];
        if ($token['code'] !== T_CLOSE_CURLY_BRACKET || TokenHelper::isNameBrace($phpcsFile, $stackPtr) === true) {
            return false;
        }

        // A brace with no scope closes a block on its own.
        return isset($token['scope_condition']) === false
            || OperatorHelper::closesStatementBlock($phpcsFile, $stackPtr) === true;
    }


    /**
     * Report and fix a set of empty PHP tags.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the current token in the
     *                                               stack passed in $tokens.
     * @param int                         $closeTag  The position of the PHP close tag in the
     *                                               stack passed in $tokens.
     *
     * @return void
     */
    private function reportEmptyTagSet(File $phpcsFile, int $stackPtr, int $closeTag)
    {
        $tokens = $phpcsFile->getTokens();
        $error  = 'Empty embedded PHP tag found';
        $fix    = $phpcsFile->addFixableError($error, $stackPtr, 'Empty');
        if ($fix === true) {
            $phpcsFile->fixer->beginChangeset();
            for ($i = $stackPtr; $i <= $closeTag; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }

            // Prevent leaving indentation whitespace behind when the empty tag set is the only thing on the affected lines.
            if (isset($tokens[($closeTag + 1)]) === true
                && $tokens[($closeTag + 1)]['line'] !== $tokens[$closeTag]['line']
                && $tokens[($stackPtr - 1)]['code'] === T_INLINE_HTML
                && $tokens[($stackPtr - 1)]['line'] === $tokens[$stackPtr]['line']
                && $tokens[($stackPtr - 1)]['column'] === 1
                && trim($tokens[($stackPtr - 1)]['content']) === ''
            ) {
                $phpcsFile->fixer->replaceToken(($stackPtr - 1), '');
            }

            $phpcsFile->fixer->endChangeset();
        }
    }


    /**
     * Calculate the indent of the line containing the stackPtr.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the current token in the
     *                                               stack passed in $tokens.
     *
     * @return int
     */
    private function calculateLineIndent(File $phpcsFile, int $stackPtr)
    {
        $tokens = $phpcsFile->getTokens();

        for ($firstOnLine = $stackPtr; $tokens[$firstOnLine]['column'] !== 1; $firstOnLine--);

        // Check if this is a subsequent line in a star-slash comment containing leading indent.
        // In that case, we'll need the first line of the comment to correctly determine the indent.
        while ($tokens[$firstOnLine]['code'] === T_COMMENT
            && $tokens[$firstOnLine]['content'] !== ltrim($tokens[$firstOnLine]['content'])
        ) {
            for (--$firstOnLine; $tokens[$firstOnLine]['column'] !== 1; $firstOnLine--);
        }

        $indent = 0;
        if ($tokens[$firstOnLine]['code'] === T_WHITESPACE) {
            $indent = ($tokens[($firstOnLine + 1)]['column'] - 1);
        } elseif ($tokens[$firstOnLine]['code'] === T_INLINE_HTML
            || $tokens[$firstOnLine]['code'] === T_END_HEREDOC
            || $tokens[$firstOnLine]['code'] === T_END_NOWDOC
        ) {
            $indent = (strlen($tokens[$firstOnLine]['content']) - strlen(ltrim($tokens[$firstOnLine]['content'])));
        } elseif ($tokens[$firstOnLine]['code'] === T_DOC_COMMENT_WHITESPACE) {
            $indent = (strlen($tokens[$firstOnLine]['content']) - strlen(ltrim($tokens[$firstOnLine]['content'])) - 1);
        }

        return $indent;
    }
}
