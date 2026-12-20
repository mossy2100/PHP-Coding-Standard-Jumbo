<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\ImportHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Sniffs\Namespaces\UseFromSameNamespaceSniff as SlevomatSniff;

/**
 * Disallows importing a class from the file's own namespace, skipping a use statement that imports several names.
 *
 * SlevomatCodingStandard.Namespaces.UseFromSameNamespace reads only the first name of a use statement, without the
 * prefix of a compound namespace, so in a file with no namespace, `use Vendor\Package\{Request, Response};` is read as
 * an import of the global `Request`. Its fix then deletes the whole statement, comments and all, though both names are
 * used. A list such as `use ArrayObject, Vendor\Package\Response;` is deleted the same way.
 *
 * This sniff skips a statement with a `{` or a `,`. Jumbo.Namespaces.OneImportPerStatement splits it, or says it can't,
 * and once it's split, each import is checked on its own.
 *
 * The parent's fix also deletes a comment in the import, so one with a comment is reported without a fix, and the token
 * after the import's `;`, whatever it is, so this sniff deletes the import itself. Everything else is left to the
 * parent.
 */
class UseFromSameNamespaceSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $usePointer The position of the `use` keyword.
     */
    public function process(File $phpcsFile, int $usePointer): void
    {
        $end = $phpcsFile->findNext([T_SEMICOLON, T_CLOSE_TAG, T_OPEN_CURLY_BRACKET], $usePointer + 1);
        $isSeveral
            = $end !== false && $phpcsFile->findNext([T_OPEN_USE_GROUP, T_COMMA], $usePointer + 1, $end) !== false;
        if ($isSeveral) {
            return;
        }

        $code = self::CODE_USE_FROM_SAME_NAMESPACE;
        $process = fn(File $file) => parent::process($file, $usePointer);
        $line = $phpcsFile->getTokens()[$usePointer]['line'];
        foreach (UnfixableMessageHelper::findErrors($phpcsFile, $process, [$line], $code) as $error) {
            if (UnfixableMessageHelper::findPointer($phpcsFile, $error) !== $usePointer) {
                continue;
            }

            $isFixable = !ImportHelper::hasComment($phpcsFile, $usePointer);
            $data = [$error['message']];
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, '%s', $usePointer, $code, $data)) {
                ImportHelper::remove($phpcsFile, $usePointer);
            }
        }
    }
}
