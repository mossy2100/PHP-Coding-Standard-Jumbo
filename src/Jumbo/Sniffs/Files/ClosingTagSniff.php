<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Files;

use Jumbo\Helpers\FileHeaderHelper;
use Jumbo\Helpers\OperatorHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports every closing tag in a file containing only PHP, and removes it.
 *
 * PER Coding Style 3.1, section 2.2, says "The closing `?>` tag MUST be omitted from files containing only PHP". A file
 * contains only PHP when nothing but white space is outside its PHP tags, apart from a shebang line. This replaces
 * PSR2.Files.ClosingTag, which only reports a closing tag that ends such a file. So it missed one followed by another
 * opening tag, as in a file that's only `<?= $a ?>` lines, and its fix left the file between a file of PHP and a file
 * with markup, where the sniffs for each then undid one another's fixes.
 *
 * PHP reads a closing tag as a `;`, and takes one line break straight after it as part of the tag. So where an opening
 * tag follows straight after a closing tag, nothing is output between them, and the fix joins the two blocks:
 * - The closing tag becomes a line break, with a `;` after the code before it, unless one is there or none is needed:
 *   after a `{`, a `:`, an opening tag, or the `}` of a block.
 * - The opening tag after it goes, and `<?=` becomes `echo`.
 * - A `<?=` that opens a block whose closing tag goes, with no closing tag to join it to, becomes `<?php echo`.
 *
 * A closing tag that ends the file is fixed the same way. One with white space between it and the next opening tag is
 * reported but not fixed, as PHP outputs that white space, and joining the blocks would lose it.
 *
 * With `checkFilesWithMarkup`, a closing tag that ends a file with markup is reported too, and removed. PER allows it,
 * so the setting is off by default. This replaces Zend.Files.ClosingTag.
 */
class ClosingTagSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NOT_ALLOWED = 'NotAllowed';
    public const string CODE_ENDS_FILE_WITH_MARKUP = 'EndsFileWithMarkup';

    /**
     * Whether to report a closing tag that ends a file with markup. PER Coding Style allows it, so it's off by default.
     *
     * The Jumbo standard turns it on.
     */
    public bool $checkFilesWithMarkup = false;

    /**
     * Returns the token types that this sniff is interested in.
     *
     * @return list<int|string> The token types.
     */
    public function register(): array
    {
        return [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
    }

    /**
     * Processes this sniff, once for each file, when its first opening tag is found.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the file's first opening tag.
     * @return int The position to go on from: the end of the file.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        if (FileHeaderHelper::hasMarkup($phpcsFile)) {
            if ($this->checkFilesWithMarkup) {
                self::checkEndOfFileWithMarkup($phpcsFile);
            }

            return $phpcsFile->numTokens;
        }

        $tokens = $phpcsFile->getTokens();
        $changes = [];
        $isFixing = false;
        $wasFixable = false;
        $opener = $stackPtr;

        for ($i = $stackPtr; $i < $phpcsFile->numTokens; $i++) {
            if ($tokens[$i]['code'] === T_OPEN_TAG || $tokens[$i]['code'] === T_OPEN_TAG_WITH_ECHO) {
                $opener = $i;
            }

            if ($tokens[$i]['code'] !== T_CLOSE_TAG) {
                continue;
            }

            $next = $tokens[($i + 1)]['code'] ?? null;
            $isJoined = $next === T_OPEN_TAG || $next === T_OPEN_TAG_WITH_ECHO;
            $error = 'A closing tag is not permitted in a file containing only PHP';
            if (!$isJoined && $phpcsFile->findNext([T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], ($i + 1)) !== false) {
                $error .= '; it is not removed, as the white space after it is output';
                $phpcsFile->addError($error, $i, self::CODE_NOT_ALLOWED);
                $wasFixable = false;

                continue;
            }

            $isFixing = $phpcsFile->addFixableError($error, $i, self::CODE_NOT_ALLOWED) || $isFixing;
            $changes += self::findChanges($phpcsFile, $i);

            // The short echo tag that opens this block isn't joined to a block before it, so it stays an opening tag.
            if ($tokens[$opener]['code'] === T_OPEN_TAG_WITH_ECHO && !$wasFixable) {
                $changes[$opener] = '<?php echo' . self::findSpaceAfter($phpcsFile, $opener);
            }

            if ($isJoined) {
                $isEcho = $next === T_OPEN_TAG_WITH_ECHO;
                $changes[($i + 1)] = $isEcho ? 'echo' . self::findSpaceAfter($phpcsFile, ($i + 1)) : '';

                // The space after an opening tag that goes would indent the code after it, and the line break after
                // one alone on its line would leave a blank line.
                $after = $tokens[($i + 2)] ?? null;
                if (!$isEcho && $after !== null && $after['code'] === T_WHITESPACE) {
                    $eol = $phpcsFile->eolChar;
                    $rest = str_starts_with($after['content'], $eol) ? substr($after['content'], strlen($eol)) : '';
                    $changes[($i + 2)] = str_contains($after['content'], $eol) ? $rest : '';
                }
            }

            $wasFixable = true;
        }

        if ($isFixing) {
            self::applyChanges($phpcsFile, $changes);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Report a closing tag that ends a file with markup, and remove it.
     *
     * @param File $phpcsFile The file being scanned.
     */
    private static function checkEndOfFileWithMarkup(File $phpcsFile): void
    {
        $tokens = $phpcsFile->getTokens();
        for ($last = ($phpcsFile->numTokens - 1); $last > 0; $last--) {
            if (trim($tokens[$last]['content']) !== '') {
                break;
            }
        }

        if ($tokens[$last]['code'] !== T_CLOSE_TAG) {
            return;
        }

        $error = 'A closing tag is not permitted at the end of a file';
        if ($phpcsFile->addFixableError($error, $last, self::CODE_ENDS_FILE_WITH_MARKUP)) {
            self::applyChanges($phpcsFile, self::findChanges($phpcsFile, $last));
        }
    }

    /**
     * Find the changes that remove a closing tag: the tag becomes a line break, or nothing if it starts its line, and
     * the code before it gets a `;` where PHP needs the one the tag stood for.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closeTag The position of the closing tag.
     * @return array<int, string> The new content of each token to change, by position.
     */
    private static function findChanges(File $phpcsFile, int $closeTag): array
    {
        $tokens = $phpcsFile->getTokens();
        $changes = [];

        // A closing tag that starts its line leaves nothing behind, with the white space before it.
        $before = $closeTag - 1;
        $isAfterSpace
            = $tokens[$before]['code'] === T_WHITESPACE && $tokens[$before]['line'] === $tokens[$closeTag]['line'];
        $startsLine = $tokens[$closeTag]['column'] === 1 || ($isAfterSpace && $tokens[$before]['column'] === 1);
        $changes[$closeTag] = $startsLine ? '' : $phpcsFile->eolChar;
        if ($isAfterSpace) {
            $changes[$before] = '';
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, ($closeTag - 1), null, true);
        if ($previous !== false && self::needsSemicolon($phpcsFile, $previous)) {
            $changes[$previous] = "{$tokens[$previous]['content']};";
        }

        return $changes;
    }

    /**
     * Check whether the code before a closing tag needs a `;` once the tag has gone. PHP reads the tag as one, so it's
     * always safe to add, and only left out where it would be an empty statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $previous The position of the last code before the closing tag.
     * @return bool True if it does.
     */
    private static function needsSemicolon(File $phpcsFile, int $previous): bool
    {
        $code = $phpcsFile->getTokens()[$previous]['code'];
        $noStatement = [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_COLON, T_GOTO_COLON, T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO];
        if (in_array($code, $noStatement, true)) {
            return false;
        }

        return $code !== T_CLOSE_CURLY_BRACKET || !OperatorHelper::closesStatementBlock($phpcsFile, $previous);
    }

    /**
     * Find the space to put after an `echo` that replaces a short echo tag, which needs none after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tagPtr The position of the short echo tag.
     * @return string A space, or '' if white space follows the tag.
     */
    private static function findSpaceAfter(File $phpcsFile, int $tagPtr): string
    {
        $next = $phpcsFile->getTokens()[($tagPtr + 1)]['code'] ?? null;

        return $next === T_WHITESPACE ? '' : ' ';
    }

    /**
     * Make a set of changes as one fix.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array<int, string> $changes The new content of each token to change, by position.
     */
    private static function applyChanges(File $phpcsFile, array $changes): void
    {
        $phpcsFile->fixer->beginChangeset();
        foreach ($changes as $position => $content) {
            $phpcsFile->fixer->replaceToken($position, $content);
        }

        $phpcsFile->fixer->endChangeset();
    }
}
