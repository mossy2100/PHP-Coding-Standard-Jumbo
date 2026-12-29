<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use Error;
use Exception;
use Jumbo\Helpers\DocBlockHelper;
use Jumbo\Helpers\DocTypeHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPStan\PhpDocParser\Ast\PhpDoc\ThrowsTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Helpers\NamespaceHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use Throwable;

/**
 * Requires an `@throws` tag for each exception a function throws itself, so a caller knows what to handle.
 *
 * PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. Only a docblock is checked: a function with
 * none is Jumbo.Commenting.RequireDocBlock's.
 *
 * - `throw new Foo()` needs a tag that names `Foo`, on its own or in a union, as in `@throws Foo|Bar`. So does
 *   `throw $e;` for each type in the `catch` it's in, if `$e` is what it caught.
 * - A `throw` of anything else, such as `throw $this->fail();`, needs an `@throws` tag, whatever its type.
 * - An exception caught in the same function needs none.
 * - A `throw` in a closure, an arrow function, or a class or function inside the function isn't the function's own.
 *
 * A tag for an exception passed up from a call is allowed, but not required. A docblock with `@inheritDoc` and no
 * `@throws` passes, as the parent's may have the tag.
 *
 * This replaces Squiz.Commenting.FunctionCommentThrowTag, which only looks for a missing tag where there are as many
 * tags as exceptions, and takes the name in `throw ExceptionFactory::make();` for a class.
 */
class ThrowsTagSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_MISSING = 'Missing';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $function = DocBlockHelper::isHeading($phpcsFile, $stackPtr)
            ? null
            : DocBlockHelper::findFunction($phpcsFile, $stackPtr);
        $thrown = $function === null ? [] : self::findThrown($phpcsFile, $function);
        if ($thrown === []) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $hasThrowsTag = false;
        $isInherited = false;
        for ($i = $stackPtr + 1; $i < $tokens[$stackPtr]['comment_closer']; $i++) {
            $isInherited = $isInherited || stripos($tokens[$i]['content'], '@inheritDoc') !== false;
        }

        foreach (DocBlockHelper::findTags($phpcsFile, $stackPtr) as $tag) {
            $hasThrowsTag = $hasThrowsTag || strtolower($tokens[$tag]['content']) === '@throws';
        }

        if ($isInherited && !$hasThrowsTag) {
            return;
        }

        $documented = self::findDocumented($phpcsFile, $stackPtr);
        $missing = array_filter(
            $thrown,
            static fn(string $name): bool => $name !== '' && !self::isDocumented($name, $documented),
        );
        $closer = $tokens[$stackPtr]['comment_closer'];
        foreach ($missing as $name) {
            $error = 'The function throws %s, so its docblock must have an @throws tag for it';
            $phpcsFile->addError($error, $closer, self::CODE_MISSING, [ltrim($name, '\\')]);
        }

        if ($missing === [] && !$hasThrowsTag) {
            $error = 'The function throws an exception, so its docblock must have an @throws tag';
            $phpcsFile->addError($error, $closer, self::CODE_MISSING);
        }
    }

    /**
     * Find what a function throws in its own body, apart from what it catches itself.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the `function` keyword.
     * @return list<string> The full name of each exception's class, once, and an empty string if it throws something
     *     whose class isn't known.
     */
    private static function findThrown(File $phpcsFile, int $function): array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$function]['scope_opener'] ?? null;
        $closer = $tokens[$function]['scope_closer'] ?? null;
        $thrown = [];
        for ($i = (int) $opener; is_int($opener) && $i < $closer; $i++) {
            // Skip the body of an inner scope, but not an anonymous class's arguments, which are the function's own.
            $owner = $i === $opener ? null : $tokens[$i]['scope_condition'] ?? null;
            $isInnerBody = is_int($owner) && $tokens[$owner]['scope_opener'] === $i
                && (isset(Tokens::OO_SCOPE_TOKENS[$tokens[$owner]['code']])
                    || in_array($tokens[$owner]['code'], [T_FUNCTION, T_CLOSURE, T_FN], true));
            if ($isInnerBody) {
                $i = $tokens[$i]['scope_closer'];
                continue;
            }

            if ($tokens[$i]['code'] === T_THROW) {
                $thrown = [...$thrown, ...self::readThrow($phpcsFile, $function, $i)];
            }
        }

        $unique = [];
        foreach ($thrown as $name) {
            $unique[strtolower($name)] ??= $name;
        }

        return array_values($unique);
    }

    /**
     * Read the exceptions a `throw` throws out of the function.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function's `function` keyword.
     * @param int $throw The position of the `throw`.
     * @return list<string> The full names of their classes, with an empty string for one that isn't known.
     */
    private static function readThrow(File $phpcsFile, int $function, int $throw): array
    {
        $tokens = $phpcsFile->getTokens();
        $value = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $throw + 1, null, true);
        $names = [''];
        if ($value !== false && $tokens[$value]['code'] === T_NEW) {
            $names = [self::readNew($phpcsFile, $value)];
        } elseif ($value !== false && $tokens[$value]['code'] === T_VARIABLE) {
            $names = self::readRethrow($phpcsFile, $function, $throw, $value);
        }

        $caught = self::findCaught($phpcsFile, $function, $throw);

        return array_values(array_filter($names, static fn(string $name): bool => !self::isCaught($name, $caught)));
    }

    /**
     * Read the class of a `new` that's thrown.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $new The position of the `new`.
     * @return string The class's full name, or an empty string if it isn't known: one in a variable, an anonymous
     *     class, or where a method is called on the object.
     */
    private static function readNew(File $phpcsFile, int $new): string
    {
        $tokens = $phpcsFile->getTokens();
        $class = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $new + 1, null, true);
        if ($class === false) {
            return '';
        }

        $end = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $class + 1, null, true);
        if ($end !== false && $tokens[$end]['code'] === T_OPEN_PARENTHESIS) {
            $end = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tokens[$end]['parenthesis_closer'] + 1, null, true);
        }

        $isRead = $end !== false && in_array(
            $tokens[$end]['code'],
            [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_OPEN_SQUARE_BRACKET],
            true,
        );
        $isName = isset(Tokens::NAME_TOKENS[$tokens[$class]['code']]) || $tokens[$class]['code'] === T_SELF;

        return $isName && !$isRead ? self::resolve($phpcsFile, $tokens[$class]['content'], $class) : '';
    }

    /**
     * Read the classes of a variable that's thrown, if it's what the `catch` around it caught.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function's `function` keyword.
     * @param int $throw The position of the `throw`.
     * @param int $variable The position of the variable.
     * @return list<string> The classes' full names, or one empty string if they aren't known.
     */
    private static function readRethrow(File $phpcsFile, int $function, int $throw, int $variable): array
    {
        $tokens = $phpcsFile->getTokens();
        $name = $tokens[$variable]['content'];
        $end = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $variable + 1, null, true);
        $isAlone = $end !== false
            && !in_array($tokens[$end]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true)
            && $tokens[$end]['code'] !== T_OPEN_SQUARE_BRACKET;
        foreach (array_reverse($tokens[$throw]['conditions'], true) as $catch => $code) {
            if (!$isAlone || $catch <= $function) {
                break;
            }

            $opener = $tokens[$catch]['parenthesis_opener'] ?? null;
            if ($code !== T_CATCH || !is_int($opener)) {
                continue;
            }

            $closer = $tokens[$opener]['parenthesis_closer'];
            $caught = $phpcsFile->findNext(T_VARIABLE, $opener + 1, $closer);
            if ($caught === false || $tokens[$caught]['content'] !== $name) {
                continue;
            }

            // It may hold something else since it was caught.
            for ($i = $closer + 1; $i < $throw; $i++) {
                $next = $tokens[$i]['content'] === $name
                    ? SlevomatTokenHelper::findNextEffective($phpcsFile, $i + 1)
                    : null;
                if ($next !== null && $tokens[$next]['code'] === T_EQUAL) {
                    return [''];
                }
            }

            return self::readCatch($phpcsFile, $catch);
        }

        return [''];
    }

    /**
     * Read the classes a `catch` catches.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $catch The position of the `catch`.
     * @return list<string> The classes' full names.
     */
    private static function readCatch(File $phpcsFile, int $catch): array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$catch]['parenthesis_opener'] ?? null;
        $names = [];
        for ($i = (int) $opener; is_int($opener) && $i < $tokens[$opener]['parenthesis_closer']; $i++) {
            if (isset(Tokens::NAME_TOKENS[$tokens[$i]['code']])) {
                $names[] = self::resolve($phpcsFile, $tokens[$i]['content'], $i);
            }
        }

        return $names;
    }

    /**
     * Find the classes caught by each `try` around a `throw`, in the same function.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the function's `function` keyword.
     * @param int $throw The position of the `throw`.
     * @return list<string> The classes' full names.
     */
    private static function findCaught(File $phpcsFile, int $function, int $throw): array
    {
        $tokens = $phpcsFile->getTokens();
        $names = [];
        foreach ($tokens[$throw]['conditions'] as $try => $code) {
            if ($code !== T_TRY || $try < $function) {
                continue;
            }

            $catch = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tokens[$try]['scope_closer'] + 1, null, true);
            while ($catch !== false && $tokens[$catch]['code'] === T_CATCH && isset($tokens[$catch]['scope_closer'])) {
                $names = [...$names, ...self::readCatch($phpcsFile, $catch)];
                $catch = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tokens[$catch]['scope_closer'] + 1, null, true);
            }
        }

        return $names;
    }

    /**
     * Check whether an exception is certain to be caught.
     *
     * A class outside PHP isn't loaded, so its parents aren't known. One that isn't named as an error is taken to be an
     * `Exception`.
     *
     * @param string $name The exception's full name, or an empty string if it isn't known.
     * @param list<string> $caught The full names of the classes that are caught.
     * @return bool True if it is.
     */
    private static function isCaught(string $name, array $caught): bool
    {
        $class = ltrim($name, '\\');
        foreach ($caught as $catch) {
            $caughtClass = ltrim($catch, '\\');
            $isException = strcasecmp($caughtClass, Exception::class) === 0 && $class !== ''
                && !is_a($class, Error::class, true) && preg_match('/Error$/i', $class) !== 1;
            if (
                strcasecmp($caughtClass, Throwable::class) === 0 || $isException
                || ($class !== '' && (strcasecmp($class, $caughtClass) === 0 || is_a($class, $caughtClass, true)))
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find the classes named in a docblock's `@throws` tags.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return list<string> The classes' full names.
     */
    private static function findDocumented(File $phpcsFile, int $opener): array
    {
        $names = [];
        foreach (DocTypeHelper::findAnnotations($phpcsFile, $opener, '@throws') as $annotation) {
            $value = $annotation->getValue();
            $nodes = $value instanceof ThrowsTagValueNode
                ? AnnotationHelper::getAnnotationNodesByType($annotation->getNode(), IdentifierTypeNode::class)
                : [];
            foreach ($nodes as $node) {
                if ($node instanceof IdentifierTypeNode) {
                    $names[] = self::resolve($phpcsFile, $node->name, $opener);
                }
            }
        }

        return $names;
    }

    /**
     * Check whether an exception is named in an `@throws` tag, by its full name or its short one.
     *
     * @param string $name The exception's full name.
     * @param list<string> $documented The full names in the tags.
     * @return bool True if it is.
     */
    private static function isDocumented(string $name, array $documented): bool
    {
        $short = strtolower(NamespaceHelper::getUnqualifiedNameFromFullyQualifiedName($name));

        return array_any(
            $documented,
            static fn(string $other): bool
                => strcasecmp($name, $other) === 0
                    || strtolower(NamespaceHelper::getUnqualifiedNameFromFullyQualifiedName($other)) === $short,
        );
    }

    /**
     * Find a class's full name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param string $name The name, as written.
     * @param int $pointer The position where it's used.
     * @return string The full name, with its leading backslash, or an empty string for `static` or `parent`.
     */
    private static function resolve(File $phpcsFile, string $name, int $pointer): string
    {
        $lower = strtolower($name);
        if ($lower === 'self') {
            $class = $phpcsFile->getCondition($pointer, T_CLASS);
            $name = $class === false ? '' : (string) $phpcsFile->getDeclarationName($class);
            $lower = strtolower($name);
        }

        if ($name === '' || $lower === 'static' || $lower === 'parent') {
            return '';
        }

        if (str_starts_with($lower, 'namespace\\')) {
            $namespace = NamespaceHelper::findCurrentNamespaceName($phpcsFile, $pointer);

            return ($namespace === null ? '' : "\\{$namespace}") . substr($name, strlen('namespace'));
        }

        return NamespaceHelper::resolveClassName($phpcsFile, $name, $pointer);
    }
}
