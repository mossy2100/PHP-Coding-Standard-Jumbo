<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\ObjectDeclarations;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper;
use Throwable;

/**
 * Helper class for the target of an `@see` or `@link` tag: what kind it is, and how an element should be named.
 *
 * Used by Jumbo.Commenting.PhpDocTags. An element is named as the file's code would: by its short name, a member of
 * the same class with `self::`, and a method, function or Drupal hook with `()` after it.
 */
class SeeTagHelper
{
    /**
     * The members of each class, by the position of its declaration, read once per file.
     *
     * @var array<string, array<int, array{methods: list<string>, constants: list<string>, properties: list<string>}>>
     */
    private static array $members = [];

    /**
     * Find what kind of target an `@see` or `@link` points to.
     *
     * @param string $target The target, the first part of the tag's value.
     * @return string `url`, `doc` (a page of the project's docs), `hook` (a quoted hook name), `file`, `element` (a
     *     class, member, function or constant), or `unknown`.
     */
    public static function findKind(string $target): string
    {
        return match (true) {
            preg_match('~^https?://\S+$~i', $target) === 1 => 'url',
            str_starts_with(strtolower($target), 'www.') => 'unknown',
            str_starts_with($target, 'doc://') => 'doc',
            preg_match('/^(?:\'[^\']+\'|"[^"]+")$/', $target) === 1 => 'hook',
            preg_match('~^[\w.-]*[/.][\w./-]*$~', $target) === 1 && !str_contains($target, '::') => 'file',
            preg_match('/^(?:\$\w+|\\\\?[A-Za-z_\x80-\xff][\w\\\\\x80-\xff]*(?:::\$?\w+)?(?:\(\))?)$/', $target) === 1
                => 'element',
            default => 'unknown',
        };
    }

    /**
     * Find the problems with how an element is named in an `@see`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the tag, or of the inline tag's text.
     * @param ?int $classPtr The position of the class, interface, trait or enum the docblock is in or documents.
     * @param string $target The element.
     * @return array{list<array{string, string, list<string>, ?string}>, ?string} The problems, and a class to
     *     import, if the fix needs one.
     */
    public static function findIssues(File $phpcsFile, int $pointer, ?int $classPtr, string $target): array
    {
        if (str_starts_with($target, '\\')) {
            return self::findQualifiedIssues($phpcsFile, $pointer, $target);
        }

        $hasParentheses = str_ends_with($target, '()');
        $name = $hasParentheses ? substr($target, 0, -2) : $target;
        if (str_contains($name, '::')) {
            [$class, $member] = explode('::', $name, 2);
            $isMethod
                = !$hasParentheses && preg_match('/^[a-z_]\w*$/', $member) === 1 && strtolower($member) !== 'class';

            return [$isMethod ? [self::parenthesesIssue($target, "{$class}::{$member}()")] : [], null];
        }

        if (str_contains($name, '\\')) {
            return [[], null];
        }

        return [self::findBareIssues($phpcsFile, $pointer, $classPtr, $name, $hasParentheses), null];
    }

    /**
     * Find the problem with a fully qualified name in an `@see`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the tag.
     * @param string $target The element, starting with a backslash.
     * @return array{list<array{string, string, list<string>, ?string}>, ?string} The problems, and a class to
     *     import.
     */
    private static function findQualifiedIssues(File $phpcsFile, int $pointer, string $target): array
    {
        $parts = explode('::', $target, 2);
        $code = 'SeeQualifiedName';
        $error = 'An @see names an element by its short name, as the code would; expected "%s", found "%s"';
        if (count($parts) === 1 && str_ends_with($target, '()')) {
            $function = substr($target, 1);
            $isGlobal = !str_contains($function, '\\');
            $issue = [
                $code,
                $isGlobal ? $error : 'An @see names a namespaced function by its short name; found "%s"',
                $isGlobal ? [$function, $target] : [$target],
                $isGlobal ? $function : null,
            ];

            return [[$issue], null];
        }

        $shortName = ImportHelper::findShortName($phpcsFile, $pointer, $parts[0]);
        if ($shortName === false) {
            return [[], null];
        }

        if ($shortName === null) {
            $clash = 'The class in an @see must be imported, but "%s" can\'t be without a clash';

            return [[[$code, $clash, [$parts[0]], null]], null];
        }

        [$short, $needsImport] = $shortName;
        $fixed = $short . (isset($parts[1]) ? "::{$parts[1]}" : '');

        return [[[$code, $error, [$fixed, $target], $fixed]], $needsImport ? $parts[0] : null];
    }

    /**
     * Find the problems with a bare name in an `@see`: a member of the class without `self::`, or a method, function
     * or hook without `()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the tag.
     * @param ?int $classPtr The position of the class the docblock is in or documents.
     * @param string $name The name, without `()`.
     * @param bool $hasParentheses Whether it has `()` after it.
     * @return list<array{string, string, list<string>, ?string}> The problems.
     */
    private static function findBareIssues(
        File $phpcsFile,
        int $pointer,
        ?int $classPtr,
        string $name,
        bool $hasParentheses,
    ): array {
        $target = $name . ($hasParentheses ? '()' : '');
        $members = $classPtr === null ? null : self::findMembers($phpcsFile, $classPtr);
        $isMethod = $members !== null && in_array(strtolower($name), $members['methods'], true);
        $isProperty = $members !== null && str_starts_with($name, '$')
            && in_array(substr($name, 1), $members['properties'], true);
        $isConstant = $members !== null && !$hasParentheses && in_array($name, $members['constants'], true);
        $isFunction = self::isFunction($phpcsFile, $pointer, $name);
        $isGlobalConstant = !$hasParentheses && self::isConstant($phpcsFile, $pointer, $name);
        $selfError = 'A member of the same class is named with self:: in an @see; expected "%s", found "%s"';
        $ambiguous = '"%s" in an @see could be a member of the class or a function or constant, so write self:: for '
            . 'the member';
        if ($isProperty) {
            return [['SeeSelf', $selfError, ["self::{$name}", $target], "self::{$name}"]];
        }

        if (($isMethod && $isFunction) || ($isConstant && $isGlobalConstant)) {
            return [['SeeSelf', $ambiguous, [$target], null]];
        }

        if ($isMethod || $isConstant) {
            $fixed = "self::{$name}" . ($isMethod ? '()' : '');

            return [['SeeSelf', $selfError, [$fixed, $target], $fixed]];
        }

        $isCallable = $isFunction || str_starts_with($name, 'hook_');
        if (!$hasParentheses && $isCallable && preg_match('/^\w+$/', $name) === 1) {
            return [self::parenthesesIssue($target, "{$name}()")];
        }

        return [];
    }

    /**
     * Make the problem of a missing `()`.
     *
     * @param string $target The element as written.
     * @param string $fixed The element with `()`.
     * @return array{string, string, list<string>, ?string} The problem.
     */
    private static function parenthesesIssue(string $target, string $fixed): array
    {
        $error = 'A method, function or hook in an @see has () after its name; expected "%s", found "%s"';

        return ['SeeParentheses', $error, [$fixed, $target], $fixed];
    }

    /**
     * Check whether a name is a function: one PHP knows, one the file declares, or one a `use function` imports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position it's used at.
     * @param string $name The name.
     * @return bool True if it is.
     */
    private static function isFunction(File $phpcsFile, int $pointer, string $name): bool
    {
        if (preg_match('/^\w+$/', $name) !== 1) {
            return false;
        }

        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $pointer);
        if (
            function_exists($name)
            || isset($useStatements[UseStatement::getUniqueId(UseStatement::TYPE_FUNCTION, $name)])
        ) {
            return true;
        }

        $function = $phpcsFile->findNext(T_FUNCTION, 0);
        while ($function !== false) {
            $isGlobal = $phpcsFile->getTokens()[$function]['conditions'] === [];
            if ($isGlobal && strcasecmp((string) $phpcsFile->getDeclarationName($function), $name) === 0) {
                return true;
            }

            $function = $phpcsFile->findNext(T_FUNCTION, ($function + 1));
        }

        return false;
    }

    /**
     * Check whether a name is a global constant: one PHP knows, one the file declares with `const`, or one a
     * `use const` imports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position it's used at.
     * @param string $name The name.
     * @return bool True if it is.
     */
    private static function isConstant(File $phpcsFile, int $pointer, string $name): bool
    {
        if (preg_match('/^\w+$/', $name) !== 1) {
            return false;
        }

        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $pointer);
        if (defined($name) || isset($useStatements[UseStatement::getUniqueId(UseStatement::TYPE_CONSTANT, $name)])) {
            return true;
        }

        $tokens = $phpcsFile->getTokens();
        $const = $phpcsFile->findNext(T_CONST, 0);
        while ($const !== false) {
            $nameToken = $phpcsFile->findNext(T_STRING, ($const + 1));
            $isGlobal = $tokens[$const]['conditions'] === [];
            if ($isGlobal && $nameToken !== false && $tokens[$nameToken]['content'] === $name) {
                return true;
            }

            $const = $phpcsFile->findNext(T_CONST, ($const + 1));
        }

        return false;
    }

    /**
     * Find the members of a class, interface, trait or enum, with those of a parent and traits declared in the same
     * file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the declaration.
     * @param int $depth How many parents deep this is, so a loop of parents ends.
     * @return array{methods: list<string>, constants: list<string>, properties: list<string>} The methods' names in
     *     lower case, and the constants' (and enum cases') and properties' names as written.
     */
    private static function findMembers(File $phpcsFile, int $classPtr, int $depth = 0): array
    {
        $file = $phpcsFile->getFilename();
        if (isset(self::$members[$file][$classPtr])) {
            return self::$members[$file][$classPtr];
        }

        $members = ['methods' => [], 'constants' => [], 'properties' => []];
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$classPtr]['scope_opener'] ?? null;
        $closer = $tokens[$classPtr]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return $members;
        }

        $level = $tokens[$classPtr]['level'] + 1;
        for ($i = ($opener + 1); $i < $closer; $i++) {
            if ($tokens[$i]['level'] !== $level) {
                continue;
            }

            $code = $tokens[$i]['code'];
            if ($code === T_FUNCTION) {
                $members['methods'][] = strtolower((string) $phpcsFile->getDeclarationName($i));
            } elseif ($code === T_CONST || $code === T_ENUM_CASE) {
                $nameToken = $phpcsFile->findNext(T_STRING, ($i + 1));
                $assignment = $phpcsFile->findNext([T_EQUAL, T_SEMICOLON], ($i + 1));
                if ($nameToken !== false && ($assignment === false || $nameToken < $assignment)) {
                    $members['constants'][]
                        = self::lastName($phpcsFile, $i, $assignment === false ? $closer : $assignment);
                }
            } elseif ($code === T_VARIABLE && ($tokens[$i]['nested_parenthesis'] ?? []) === []) {
                $members['properties'][] = substr($tokens[$i]['content'], 1);
            }
        }

        if ($depth < 5) {
            foreach (self::findRelatedClasses($phpcsFile, $classPtr) as $related) {
                $relatedMembers = self::findMembers($phpcsFile, $related, $depth + 1);
                foreach ($relatedMembers as $kind => $names) {
                    $members[$kind] = [...$members[$kind], ...$names];
                }
            }
        }

        self::$members[$file][$classPtr] = $members;

        return $members;
    }

    /**
     * Get the last name before a constant's `=`, which is its name after any type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of `const` or `case`.
     * @param int $end The position of the `=` or `;`.
     * @return string The name.
     */
    private static function lastName(File $phpcsFile, int $start, int $end): string
    {
        $name = $phpcsFile->findPrevious(T_STRING, ($end - 1), $start);

        return $name === false ? '' : $phpcsFile->getTokens()[$name]['content'];
    }

    /**
     * Find the parent class and traits of a class that are declared in the same file.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPtr The position of the declaration.
     * @return list<int> The positions of their declarations.
     */
    private static function findRelatedClasses(File $phpcsFile, int $classPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        try {
            $parent = ObjectDeclarations::findExtendedClassName($phpcsFile, $classPtr);
            if (is_string($parent)) {
                $names[] = $parent;
            }
        } catch (Throwable) {
            // Not a class.
        }

        $opener = $tokens[$classPtr]['scope_opener'] ?? null;
        $closer = $tokens[$classPtr]['scope_closer'] ?? null;
        for ($i = (int) $opener; is_int($closer) && $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_USE && $tokens[$i]['level'] === $tokens[$classPtr]['level'] + 1) {
                $end = $phpcsFile->findNext([T_SEMICOLON, T_OPEN_CURLY_BRACKET], ($i + 1));
                $text = $phpcsFile->getTokensAsString($i + 1, (int) $end - $i - 1);
                $names = [...$names, ...array_map(trim(...), explode(',', $text))];
            }
        }

        $related = [];
        foreach ($names as $name) {
            $short = ltrim((string) strrchr("\\{$name}", '\\'), '\\');
            $declaration = $phpcsFile->findNext([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], 0);
            while ($declaration !== false) {
                if (
                    $declaration !== $classPtr
                    && strcasecmp((string) ObjectDeclarations::getName($phpcsFile, $declaration), $short) === 0
                ) {
                    $related[] = $declaration;
                }

                $declaration = $phpcsFile->findNext([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], ($declaration + 1));
            }
        }

        return $related;
    }

    /**
     * Find the class, interface, trait or enum a docblock is in, or documents.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return ?int The position of its declaration, or null if there's none.
     */
    public static function findClass(File $phpcsFile, int $opener): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if (DocBlockHelper::findTargetKind($phpcsFile, $opener) === 'structure') {
            $declaration = $phpcsFile->findNext(
                [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM],
                ($tokens[$opener]['comment_closer'] + 1),
            );

            return $declaration === false ? null : $declaration;
        }

        foreach (array_reverse($tokens[$opener]['conditions'], true) as $pointer => $code) {
            if (isset(Tokens::OO_SCOPE_TOKENS[$code]) && $code !== T_ANON_CLASS) {
                return $pointer;
            }
        }

        return null;
    }
}
