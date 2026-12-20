<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Namespaces;
use PHPCSUtils\Utils\ObjectDeclarations;
use SlevomatCodingStandard\Helpers\ReferencedNameHelper;
use SlevomatCodingStandard\Helpers\UseStatementHelper;

/**
 * Helper class for shortening a fully qualified class name, as the file's code would refer to it, and importing it.
 *
 * Used by Jumbo.Commenting.PhpDocTags for the names in an `@see` tag, which Jumbo.Namespaces.ReferenceUsedNamesOnly
 * doesn't read.
 */
class ImportHelper
{
    /**
     * The imports added in each fixer loop, by file name and loop, so one isn't added twice before the next loop.
     *
     * @var array<string, array<string, true>>
     */
    private static array $added = [];

    /**
     * Find the short name a class is referred to by, at a point in a file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position the name is used at.
     * @param string $name The fully qualified name, with or without its leading backslash.
     * @return array{string, bool}|false|null The short name and whether it needs importing, false if the file has no
     *     namespace (where a qualified name may stay), or null if it can't be imported without a clash.
     */
    public static function findShortName(File $phpcsFile, int $pointer, string $name): array|false|null
    {
        $name = ltrim($name, '\\');
        $namespace = Namespaces::determineNamespace($phpcsFile, $pointer);
        if ($namespace === '') {
            return false;
        }

        $lastSeparator = strrpos($name, '\\');
        $short = $lastSeparator === false ? $name : substr($name, $lastSeparator + 1);
        $nameNamespace = $lastSeparator === false ? '' : substr($name, 0, $lastSeparator);
        $isClash = false;
        foreach (UseStatementHelper::getUseStatementsForPointer($phpcsFile, $pointer) as $useStatement) {
            if (!$useStatement->isClass()) {
                continue;
            }

            if (strcasecmp($useStatement->getFullyQualifiedTypeName(), $name) === 0) {
                return [$useStatement->getNameAsReferencedInFile(), false];
            }

            $isClash = $isClash || strcasecmp($useStatement->getNameAsReferencedInFile(), $short) === 0;
        }

        $isSameNamespace = strcasecmp($nameNamespace, $namespace) === 0;
        $isTaken = !$isSameNamespace && (self::isDeclared($phpcsFile, $short) || self::isUsed($phpcsFile, $short));
        if ($isClash || $isTaken) {
            return null;
        }

        return [$short, !$isSameNamespace];
    }

    /**
     * Add a `use` statement for a class, after the file's last one, or after its namespace declaration. It must be
     * called inside the caller's changeset. Jumbo.Namespaces.AlphabeticallySortedUses sorts it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position the name is used at.
     * @param string $name The fully qualified name, with or without its leading backslash.
     */
    public static function addImport(File $phpcsFile, int $pointer, string $name): void
    {
        $name = ltrim($name, '\\');
        $key = "{$phpcsFile->getFilename()}:{$phpcsFile->fixer->loops}";
        if (isset(self::$added[$key][strtolower($name)])) {
            return;
        }

        self::$added[$key][strtolower($name)] = true;
        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $pointer);
        if ($useStatements !== []) {
            $lastUse = $useStatements[array_key_last($useStatements)]->getPointer();
            $place = $phpcsFile->findNext(T_SEMICOLON, $lastUse + 1);
        } else {
            $namespace = $phpcsFile->findPrevious(T_NAMESPACE, $pointer);
            $place = $namespace === false
                ? false
                : $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], $namespace + 1);
        }

        if ($place === false) {
            return;
        }

        $phpcsFile->fixer->addNewline($place);
        $phpcsFile->fixer->addContent($place, "use {$name};");
    }

    /**
     * Check whether the file's code or doc types use a short class name with no import, so it's a class in the current
     * namespace, which an import would take the name from: `new Logger()` is `App\Logger`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $short The name.
     * @return bool True if they do.
     */
    private static function isUsed(File $phpcsFile, string $short): bool
    {
        $openTag = $phpcsFile->findNext(T_OPEN_TAG, 0);
        $references = $openTag === false ? [] : ReferencedNameHelper::getAllReferencedNames($phpcsFile, $openTag);
        foreach ($references as $reference) {
            if ($reference->isClass() && strcasecmp($reference->getNameAsReferencedInFile(), $short) === 0) {
                return true;
            }
        }

        $docComment = $phpcsFile->findNext(T_DOC_COMMENT_OPEN_TAG, 0);
        for (; $docComment !== false; $docComment = $phpcsFile->findNext(T_DOC_COMMENT_OPEN_TAG, $docComment + 1)) {
            foreach (DocTypeHelper::findIdentifiers($phpcsFile, $docComment) as ['node' => $node]) {
                if (strcasecmp($node->name, $short) === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check whether the file declares a class, interface, trait or enum with a name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $short The name.
     * @return bool True if it does.
     */
    private static function isDeclared(File $phpcsFile, string $short): bool
    {
        $declaration = $phpcsFile->findNext([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], 0);
        while ($declaration !== false) {
            if (strcasecmp((string) ObjectDeclarations::getName($phpcsFile, $declaration), $short) === 0) {
                return true;
            }

            $declaration = $phpcsFile->findNext([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], $declaration + 1);
        }

        return false;
    }

    /**
     * Check whether an import has a comment in it, between its `use` and its `;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $usePtr The position of the `use` keyword.
     * @return bool True if it has.
     */
    public static function hasComment(File $phpcsFile, int $usePtr): bool
    {
        $end = $phpcsFile->findNext([T_SEMICOLON, T_CLOSE_TAG], $usePtr);

        return $end !== false && $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $usePtr, $end) !== false;
    }

    /**
     * Delete an import, and the whitespace token after it, if any.
     *
     * @param File $phpcsFile The file being fixed.
     * @param int $usePtr The position of the `use` keyword.
     */
    public static function remove(File $phpcsFile, int $usePtr): void
    {
        $end = $phpcsFile->findNext(T_SEMICOLON, $usePtr);
        if ($end === false) {
            return;
        }

        if (($phpcsFile->getTokens()[$end + 1]['code'] ?? null) === T_WHITESPACE) {
            $end++;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $usePtr; $i <= $end; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }
}
