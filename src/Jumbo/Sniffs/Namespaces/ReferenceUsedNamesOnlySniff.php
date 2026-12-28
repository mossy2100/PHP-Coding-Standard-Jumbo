<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Namespaces;

use Jumbo\Helpers\UnfixableMessageHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\NamespaceHelper;
use SlevomatCodingStandard\Helpers\ReferencedName;
use SlevomatCodingStandard\Helpers\ReferencedNameHelper;
use SlevomatCodingStandard\Helpers\UseStatementHelper;
use SlevomatCodingStandard\Sniffs\Namespaces\ReferenceUsedNamesOnlySniff as SlevomatSniff;

/**
 * Requires a name to be imported, not written in full, without the parent's fixes that break the code.
 *
 * SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly has four fixes that change what code does:
 * - It reads a name inside a compound namespace, `use Vendor\Package\{Http\Request, Response};`, as a reference, and
 *   shortens it, so the import is of the wrong class. So this sniff waits while the file has a compound namespace,
 *   which Jumbo.Namespaces.OneImportPerStatement splits, and checks it on phpcbf's next pass.
 * - In a file with no namespace, it fixes `#[\Override]`, or `\Foo::class` in an attribute's arguments, by dropping
 *   the first character of the attribute's `#[`, which is a parse error. So this sniff fixes that name itself.
 * - It imports a namespaced function or constant written in full, such as `\Safe\file_get_contents()`, though the file
 *   also uses PHP's global one by its short name, which then calls the imported one. So this sniff reports such a
 *   name without a fix. Another name written in full on the same line isn't fixed either.
 * - It imports a name written relative to the namespace, as in `use namespace\Base;`, which is a parse error. So this
 *   sniff doesn't report `namespace\Base`.
 *
 * Everything else is left to the parent. Each check can be removed once Slevomat fixes it.
 */
class ReferenceUsedNamesOnlySniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openTagPointer The position of the open tag.
     */
    public function process(File $phpcsFile, int $openTagPointer): void
    {
        $isFirstTag = $phpcsFile->findPrevious(T_OPEN_TAG, $openTagPointer - 1) === false;
        if (!$isFirstTag || self::hasCompoundNamespace($phpcsFile)) {
            return;
        }

        $process = fn(File $file): null => parent::process($file, $openTagPointer);
        $attributeLines = self::findGlobalAttributeLines($phpcsFile);
        $unfixableLines = [
            ...self::findCollisionLines($phpcsFile, $openTagPointer),
            ...self::findRelativeNameLines($phpcsFile),
        ];
        $withoutNamespace = self::CODE_REFERENCE_VIA_FULLY_QUALIFIED_NAME_WITHOUT_NAMESPACE;
        $errors = [
            ...$attributeLines === []
                ? []
                : UnfixableMessageHelper::findErrors($phpcsFile, $process, $attributeLines, $withoutNamespace),
            ...$unfixableLines === []
                ? []
                : UnfixableMessageHelper::findErrors(
                    $phpcsFile,
                    $process,
                    $unfixableLines,
                    self::CODE_REFERENCE_VIA_FULLY_QUALIFIED_NAME,
                ),
        ];
        if ($errors === []) {
            $process($phpcsFile);

            return;
        }

        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        foreach ($errors as $error) {
            if (preg_match('/^\w+ namespace\\\\/i', $error['message']) === 1) {
                continue;
            }

            $pointer = UnfixableMessageHelper::findPointer($phpcsFile, $error);
            $name = self::findAttributeName($phpcsFile, $pointer, $error['message']);
            if ($name === null || !str_ends_with($error['source'], ".{$withoutNamespace}")) {
                UnfixableMessageHelper::report($phpcsFile, [$error]);
            } elseif ($phpcsFile->addFixableError('%s', $pointer, $withoutNamespace, [$error['message']])) {
                $phpcsFile->fixer->replaceToken($name, ltrim($phpcsFile->getTokens()[$name]['content'], '\\'));
            }
        }
    }

    /**
     * Check whether the file imports with a compound namespace, as in `use Vendor\Package\{Request, Response};`.
     *
     * @param File $phpcsFile The file being scanned.
     * @return bool True if it does.
     */
    private static function hasCompoundNamespace(File $phpcsFile): bool
    {
        return $phpcsFile->findNext(T_OPEN_USE_GROUP, 0) !== false;
    }

    /**
     * Find the lines of the attributes whose name is a global one written in full, as in `#[\Override]`, in a file with
     * no namespace, where the parent's fix breaks the attribute.
     *
     * @param File $phpcsFile The file being scanned.
     * @return list<int> The lines.
     */
    private static function findGlobalAttributeLines(File $phpcsFile): array
    {
        if (NamespaceHelper::getAllNamespacesPointers($phpcsFile) !== []) {
            return [];
        }

        $tokens = $phpcsFile->getTokens();
        $lines = [];
        for ($i = $phpcsFile->findNext(T_ATTRIBUTE, 0); $i !== false; $i = $phpcsFile->findNext(T_ATTRIBUTE, $i + 1)) {
            if (self::findAttributeName($phpcsFile, $i, null) !== null) {
                $lines[] = $tokens[$i]['line'];
            }
        }

        return $lines;
    }

    /**
     * Find a global name written in full in an attribute, as in `#[\Override]`, `#[A, \B]`, or `#[A(\B::class)]`, which
     * the parent reports at the `#[`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the attribute's `#[`.
     * @param ?string $message The parent's message, which names the one to find, or null for any.
     * @return ?int The name's position, or null if there's none, or the pointer isn't an attribute.
     */
    private static function findAttributeName(File $phpcsFile, int $pointer, ?string $message): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$pointer]['code'] !== T_ATTRIBUTE) {
            return null;
        }

        $closer = $tokens[$pointer]['attribute_closer'];
        $wanted = $message !== null && preg_match('/^\w+ (\S+?)(?:\(\))? should/', $message, $match) === 1
            ? strtolower($match[1])
            : null;
        for ($i = $pointer + 1; $i < $closer; $i++) {
            $content = $tokens[$i]['content'];
            $isGlobal = $tokens[$i]['code'] === T_NAME_FULLY_QUALIFIED && substr_count($content, '\\') === 1;
            if ($isGlobal && ($wanted === null || strtolower($content) === $wanted)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Find the lines of the namespaced functions and constants written in full, such as `\Safe\file_get_contents()`,
     * whose short name the file also uses for a global one, with no import of that name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openTagPointer The position of the file's first open tag.
     * @return list<int> The lines.
     */
    private static function findCollisionLines(File $phpcsFile, int $openTagPointer): array
    {
        $tokens = $phpcsFile->getTokens();
        $references = array_filter(
            ReferencedNameHelper::getAllReferencedNames($phpcsFile, $openTagPointer),
            static fn(ReferencedName $reference): bool => !$reference->isClass(),
        );
        $unqualified = [];
        foreach ($references as $reference) {
            $name = $reference->getNameAsReferencedInFile();
            if (!str_contains($name, '\\')) {
                $unqualified[self::key($reference, $name)] = $reference->getStartPointer();
            }
        }

        $lines = [];
        foreach ($references as $reference) {
            $name = $reference->getNameAsReferencedInFile();
            if (!str_starts_with($name, '\\') || substr_count($name, '\\') < 2) {
                continue;
            }

            $short = substr($name, (int) strrpos($name, '\\') + 1);
            $global = $unqualified[self::key($reference, $short)] ?? null;
            if ($global !== null && !self::isImported($phpcsFile, $global, $reference, $short)) {
                $lines[] = $tokens[$reference->getStartPointer()]['line'];
            }
        }

        return $lines;
    }

    /**
     * Find the lines of the names written relative to the namespace, as in `namespace\Base`.
     *
     * @param File $phpcsFile The file being scanned.
     * @return list<int> The lines.
     */
    private static function findRelativeNameLines(File $phpcsFile): array
    {
        $lines = [];
        foreach ($phpcsFile->getTokens() as $token) {
            if ($token['code'] === T_NAME_RELATIVE) {
                $lines[] = $token['line'];
            }
        }

        return $lines;
    }

    /**
     * Get the key a function's or constant's short name is matched by: a function's in any case, as PHP matches it.
     *
     * @param ReferencedName $reference The reference.
     * @param string $name The short name.
     * @return string The key.
     */
    private static function key(ReferencedName $reference, string $name): string
    {
        return "{$reference->getType()} " . ($reference->isFunction() ? strtolower($name) : $name);
    }

    /**
     * Check whether a function's or constant's short name is imported where it's used.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the use.
     * @param ReferencedName $reference The reference, for its type.
     * @param string $short The short name.
     * @return bool True if it is.
     */
    private static function isImported(File $phpcsFile, int $pointer, ReferencedName $reference, string $short): bool
    {
        foreach (UseStatementHelper::getUseStatementsForPointer($phpcsFile, $pointer) as $useStatement) {
            $alias = $useStatement->getNameAsReferencedInFile();
            $isSame = $reference->isFunction() ? strcasecmp($alias, $short) === 0 : $alias === $short;
            if ($isSame && $reference->hasSameUseStatementType($useStatement)) {
                return true;
            }
        }

        return false;
    }
}
