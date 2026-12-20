<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Sniffs\Namespaces\NamespaceDeclarationSniff as SlevomatSniff;

/**
 * Requires a `namespace` statement with one space, a name, and a `;`, without a fix that breaks code or loses a
 * comment.
 *
 * The parent's fix turned a global `namespace { ... }` block into `namespace ;`, a parse error. This sniff reports the
 * bracketed syntax without a fix in a file with a global block, as PHP doesn't allow both forms in one file. It also
 * reports a comment between the name and the `;` without a fix, as the parent's fix deletes it. Everything else is left
 * to the parent.
 */
class NamespaceDeclarationSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namespacePointer The position of the `namespace` keyword.
     */
    public function process(File $phpcsFile, int $namespacePointer): void
    {
        $process = fn(File $file) => parent::process($file, $namespacePointer);
        $tokens = $phpcsFile->getTokens();
        $lines = [$tokens[$namespacePointer]['line']];
        if (isset($tokens[$namespacePointer]['scope_opener'])) {
            $isUnsafe = self::hasGlobalBlock($phpcsFile);
            $code = self::CODE_DISALLOWED_BRACKETED_SYNTAX;
        } else {
            $end = $phpcsFile->findNext([T_SEMICOLON, T_CLOSE_TAG], $namespacePointer);
            $isUnsafe
                = $end !== false && $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $namespacePointer, $end) !== false;
            $code = self::CODE_DISALLOWED_CONTENT_BETWEEN_NAMESPACE_NAME_AND_SEMICOLON;
        }

        $errors = $isUnsafe ? UnfixableMessageHelper::findErrors($phpcsFile, $process, $lines, $code) : [];
        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        UnfixableMessageHelper::report($phpcsFile, $errors);
    }

    /**
     * Check whether the file has a global namespace block, `namespace { ... }`.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if it has.
     */
    private static function hasGlobalBlock(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        $pointer = $phpcsFile->findNext(T_NAMESPACE, 0);
        for (; $pointer !== false; $pointer = $phpcsFile->findNext(T_NAMESPACE, $pointer + 1)) {
            $opener = $tokens[$pointer]['scope_opener'] ?? null;
            if (is_int($opener) && $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $pointer + 1, null, true) === $opener) {
                return true;
            }
        }

        return false;
    }
}
