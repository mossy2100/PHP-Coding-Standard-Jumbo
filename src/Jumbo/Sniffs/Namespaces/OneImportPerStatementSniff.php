<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\UseStatements;

/**
 * Requires one import per `use` statement, and fixes a statement with several by splitting it.
 *
 * PER Coding Style 3.1 allows a compound namespace, and doesn't say how many imports a statement can have, so this is
 * an extra rule. Each is reported with its own code:
 * - CompoundNamespace: `use Vendor\Package\{ClassA, Sub\ClassB as B};` becomes `use Vendor\Package\ClassA;` and
 *   `use Vendor\Package\Sub\ClassB as B;`. A `function` or `const` inside the braces moves to its own statement, as in
 *   `use function Vendor\Package\helper;`. It replaces SlevomatCodingStandard.Namespaces.DisallowGroupUse, which has
 *   no fix. Slevomat's namespace sniffs skip a compound namespace, so it would hide unused and unsorted imports.
 * - MultipleImports: `use ClassA, ClassB;` becomes `use ClassA;` and `use ClassB;`. It replaces
 *   SlevomatCodingStandard.Namespaces.MultipleUsesPerLine, which has no fix.
 *
 * The new statements keep the first one's indent, and the order the imports were in, by kind: classes, then functions,
 * then constants. SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses then sorts them. An alias is kept, unless
 * it's the name's last part, where it does nothing. A statement with a comment in it is reported but not fixed, so the
 * comment isn't lost.
 */
class OneImportPerStatementSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_COMPOUND_NAMESPACE = 'CompoundNamespace';
    public const string CODE_MULTIPLE_IMPORTS = 'MultipleImports';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_USE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (!UseStatements::isImportUse($phpcsFile, $stackPtr)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findNext([T_SEMICOLON, T_CLOSE_TAG], ($stackPtr + 1));
        if ($end === false) {
            return;
        }

        $brace = $phpcsFile->findNext(T_OPEN_USE_GROUP, ($stackPtr + 1), $end);
        if ($brace !== false) {
            $error = 'A use statement must import one name, not a compound namespace';
            $code = self::CODE_COMPOUND_NAMESPACE;
        } elseif ($phpcsFile->findNext(T_COMMA, ($stackPtr + 1), $end) !== false) {
            $error = 'A use statement must import one name';
            $code = self::CODE_MULTIPLE_IMPORTS;
        } else {
            return;
        }

        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, ($stackPtr + 1), $end) !== false;
        if ($hasComment || $tokens[$end]['code'] !== T_SEMICOLON) {
            $phpcsFile->addError($error, $stackPtr, $code);
            return;
        }

        if (!$phpcsFile->addFixableError($error, $stackPtr, $code)) {
            return;
        }

        $statements = [];
        foreach (UseStatements::splitImportUseStatement($phpcsFile, $stackPtr) as $kind => $imports) {
            $keyword = ($kind === 'name') ? 'use' : "use {$kind}";
            foreach ($imports as $alias => $name) {
                $lastPart = substr((string) strrchr("\\{$name}", '\\'), 1);
                $statements[] = ($alias === $lastPart) ? "{$keyword} {$name};" : "{$keyword} {$name} as {$alias};";
            }
        }

        $lineStart = $stackPtr;
        while ($lineStart > 0 && $tokens[$lineStart - 1]['line'] === $tokens[$stackPtr]['line']) {
            $lineStart--;
        }

        $indent = ($tokens[$lineStart]['code'] === T_WHITESPACE) ? $tokens[$lineStart]['content'] : '';
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stackPtr, implode("{$phpcsFile->eolChar}{$indent}", $statements));
        for ($i = ($stackPtr + 1); $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
