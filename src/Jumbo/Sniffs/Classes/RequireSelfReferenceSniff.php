<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use SlevomatCodingStandard\Helpers\ClassHelper;
use SlevomatCodingStandard\Helpers\NamespaceHelper;
use SlevomatCodingStandard\Helpers\ReferencedNameHelper;

/**
 * Requires `self`, not the class's own name, inside a class.
 *
 * It replaces SlevomatCodingStandard.Classes.RequireSelfReference, which also changes a name in an attribute. An
 * attribute class may be used on its own members, and `#[self]` names a class called `self`, which doesn't exist. So
 * this sniff doesn't read attributes. A name in an anonymous class, or its `extends`, is left alone, as `self` is the
 * anonymous class there.
 */
class RequireSelfReferenceSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_REQUIRED_SELF_REFERENCE = 'RequiredSelfReference';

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
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the opening tag.
     * @return int The end of the file, so it's only read once.
     */
    public function process(File $phpcsFile, int $stackPtr): int
    {
        foreach (ReferencedNameHelper::getAllReferencedNames($phpcsFile, $stackPtr) as $name) {
            $start = $name->getStartPointer();
            $class = $name->isClass() && !self::isInAnonymousClass($phpcsFile, $start)
                ? ClassHelper::getClassPointer($phpcsFile, $start)
                : null;
            if ($class === null) {
                continue;
            }

            $resolved = NamespaceHelper::resolveClassName($phpcsFile, $name->getNameAsReferencedInFile(), $start);
            if (ClassHelper::getFullyQualifiedName($phpcsFile, $class) !== $resolved) {
                continue;
            }

            $error = 'A class must refer to itself as "self", not by its name';
            if ($phpcsFile->addFixableError($error, $start, self::CODE_REQUIRED_SELF_REFERENCE)) {
                $phpcsFile->fixer->replaceToken($start, 'self');
            }
        }

        return $phpcsFile->numTokens;
    }

    /**
     * Check whether a token is in an anonymous class, from its `class` to the end of its body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    private static function isInAnonymousClass(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $class = $phpcsFile->findPrevious(T_ANON_CLASS, $stackPtr - 1);
        while ($class !== false) {
            if (($tokens[$class]['scope_closer'] ?? 0) > $stackPtr) {
                return true;
            }

            $class = $phpcsFile->findPrevious(T_ANON_CLASS, $class - 1);
        }

        return false;
    }
}
