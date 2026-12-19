<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\TextStrings;
use PhpToken;
use SlevomatCodingStandard\Helpers\UseStatementHelper;
use SlevomatCodingStandard\Sniffs\Namespaces\UnusedUsesSniff as SlevomatSniff;

/**
 * Reports unused use statements, skipping a file whose `function` or `const` keyword isn't in lower case, and one with
 * an import in a later PHP block, and counting a name in a `set` hook's parameter type or in a string as a use.
 *
 * SlevomatCodingStandard.Namespaces.UnusedUses reads the type of a use statement with a case-sensitive check, so
 * `use Function Vendor\helper;` is treated as a class import. As no class named `helper` is used, the sniff reports the
 * import as unused, and phpcbf deletes it, which can break the code. The check is in Slevomat's UseStatementHelper,
 * which a subclass can't change.
 *
 * This sniff skips the whole file while such a keyword is there. Universal.UseStatements.LowercaseFunctionConst reports
 * the keyword and fixes it, and on phpcbf's next pass the import is read correctly.
 *
 * The parent also files each import under the `<?php` tag or `namespace` before it, but looks an import up under the
 * file's first tag, or a `namespace`. So in a file with markup, an import after a later `<?php` tag, with no
 * `namespace` between, is never found, and every such import is reported as unused, and deleted. PER Coding Style 3.1,
 * section 3, puts a markup file's imports there, as it says the `strict_types` declaration "MUST be on the first line
 * of the file and include an opening PHP tag, the strict types declaration, and closing tag." This sniff skips the
 * whole file when it has such an import.
 *
 * PHP_CodeSniffer reads a `set` hook's parameter list as an expression, so the parent takes a class named before a `|`
 * there, as in `set(Stringable|string $value)`, for a constant, and reports its import as unused, and phpcbf deletes
 * it. This sniff ignores the parent's report on an import that a hook's parameter type names.
 *
 * The parent also only looks for class names in a string, so an imported constant or function used only in a string's
 * embedded expression, as in `"{$row[COLUMN_NAME]}"`, is reported as unused, and deleted. This sniff ignores the
 * parent's report on an import whose short name is in such an expression.
 *
 * Everything else is left to the parent. Each check can be removed once Slevomat fixes it.
 */
class UnusedUsesSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openTagPointer The position of the open tag.
     */
    public function process(File $phpcsFile, int $openTagPointer): void
    {
        if (self::hasMiscasedKeyword($phpcsFile) || self::hasImportInLaterBlock($phpcsFile)) {
            return;
        }

        $process = fn(File $file): null => parent::process($file, $openTagPointer);
        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, self::findUsedImports($phpcsFile));
    }

    /**
     * Find the imports the parent doesn't see used: a class named in a `set` hook's parameter type, and a name used
     * only inside a string's embedded expression.
     *
     * @param File $phpcsFile The file being scanned.
     * @return list<array{source: string, line: int}> The parent's code, and the line of each import, to ignore.
     */
    private static function findUsedImports(File $phpcsFile): array
    {
        $hookNames = self::findHookTypeNames($phpcsFile);
        $stringNames = self::findStringNames($phpcsFile);
        if ($hookNames === [] && $stringNames === []) {
            return [];
        }

        $lowerStringNames = array_change_key_case($stringNames);
        $tokens = $phpcsFile->getTokens();
        $imports = [];
        foreach (UseStatementHelper::getFileUseStatements($phpcsFile) as $useStatements) {
            foreach ($useStatements as $useStatement) {
                $name = $useStatement->getNameAsReferencedInFile();
                $lower = strtolower($name);
                $inString = $useStatement->isConstant() ? isset($stringNames[$name]) : isset($lowerStringNames[$lower]);
                if ($inString || ($useStatement->isClass() && isset($hookNames[$lower]))) {
                    $line = $tokens[$useStatement->getPointer()]['line'];
                    $imports[] = ['source' => 'Jumbo.Namespaces.UnusedUses.' . self::CODE_UNUSED_USE, 'line' => $line];
                }
            }
        }

        return $imports;
    }

    /**
     * Find the names in a `set` hook's parameter type, as in `set(string|Stringable $value)`, which the parent doesn't
     * see, as PHP_CodeSniffer reads the `|` there as an operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @return array<string, true> Each name's first part, in lower case.
     */
    private static function findHookTypeNames(File $phpcsFile): array
    {
        if (PropertyHookHelper::findHookScopes($phpcsFile) === []) {
            return [];
        }

        $tokens = $phpcsFile->getTokens();
        $names = [];
        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $isName = $tokens[$i]['code'] === T_STRING || $tokens[$i]['code'] === T_NAME_QUALIFIED;
            if ($isName && PropertyHookHelper::isInHookParameterList($phpcsFile, $i)) {
                $names[strtolower(explode('\\', $tokens[$i]['content'])[0])] = true;
            }
        }

        return $names;
    }

    /**
     * Find the names in the expressions embedded in double-quoted strings and heredocs, as in `"{$row[COLUMN_NAME]}"`,
     * where the parent only looks for class names. A name after `->`, `?->`, or `::` is a member, not an import.
     *
     * @param File $phpcsFile The file being scanned.
     * @return array<string, true> Each name's first part, as written.
     */
    private static function findStringNames(File $phpcsFile): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            if ($tokens[$i]['code'] !== T_DOUBLE_QUOTED_STRING && $tokens[$i]['code'] !== T_START_HEREDOC) {
                continue;
            }

            $text = TextStrings::getCompleteTextString($phpcsFile, $i);
            foreach (TextStrings::getEmbeds($text) as $embed) {
                $names += self::findNamesInCode($embed);
            }

            $i = TextStrings::getEndOfCompleteTextString($phpcsFile, $i);
        }

        return $names;
    }

    /**
     * Find the names in a piece of code that may refer to an import.
     *
     * @param string $code The code.
     * @return array<string, true> Each name's first part, as written.
     */
    private static function findNamesInCode(string $code): array
    {
        $names = [];
        $previous = null;
        foreach (PhpToken::tokenize("<?php {$code}") as $token) {
            if ($token->isIgnorable()) {
                continue;
            }

            $kind = $token->getTokenName();
            $isMember
                = in_array($previous, ['T_OBJECT_OPERATOR', 'T_NULLSAFE_OBJECT_OPERATOR', 'T_DOUBLE_COLON'], true);
            if (($kind === 'T_STRING' || $kind === 'T_NAME_QUALIFIED') && !$isMember) {
                $names[explode('\\', $token->text)[0]] = true;
            }

            $previous = $kind;
        }

        return $names;
    }

    /**
     * Check whether a use statement in the file has a `function` or `const` keyword that isn't in lower case.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if a keyword such as `Function` or `CONST` follows `use`.
     */
    private static function hasMiscasedKeyword(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        $usePtr = $phpcsFile->findNext(T_USE, 0);
        for (; $usePtr !== false; $usePtr = $phpcsFile->findNext(T_USE, $usePtr + 1)) {
            $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $usePtr + 1, null, true);
            if ($next === false || $tokens[$next]['code'] !== T_STRING) {
                continue;
            }

            $content = $tokens[$next]['content'];
            assert(is_string($content));
            $lower = strtolower($content);
            if (($lower === 'function' || $lower === 'const') && $content !== $lower) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether the file has an import that the parent files under a `<?php` tag other than the file's first.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if it has one.
     */
    private static function hasImportInLaterBlock(File $phpcsFile): bool
    {
        $tokens = $phpcsFile->getTokens();
        $firstOpenTag = $phpcsFile->findNext(T_OPEN_TAG, 0);
        foreach (array_keys(UseStatementHelper::getFileUseStatements($phpcsFile)) as $pointer) {
            if ($pointer !== $firstOpenTag && $tokens[$pointer]['code'] === T_OPEN_TAG) {
                return true;
            }
        }

        return false;
    }
}
