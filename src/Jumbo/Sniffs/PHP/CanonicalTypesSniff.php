<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\DescriptionWordHelper;
use Jumbo\Helpers\DocTypeHelper;
use Jumbo\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Exceptions\RuntimeException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPCSUtils\Utils\Namespaces;
use PHPCSUtils\Utils\UseStatements;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use Throwable;

/**
 * Requires the canonical spelling of a type, wherever it's written: the short name, and PHP's own types in lower case.
 *
 * PER Coding Style 3.1, section 2.5, says "Short form of type keywords MUST be used i.e. `bool` instead of `boolean`,
 * `int` instead of `integer` etc.", and "All PHP reserved keywords and types MUST be in lower case." So:
 * - `boolean`, `integer`, `double`, and `binary` are reported as LongName, and fixed to `bool`, `int`, `float`, and
 *   `string`. PHP 8.5 deprecates all four as casts.
 * - PHP's own types written in another case, such as `INT`, `Bool`, or `NULL`, are reported as NotLowerCase, and
 *   lowered. A class name is left alone. In a doc comment, an imported `Resource`, `Scalar`, or long name, matched in
 *   any case, is a class's, and so is `Resource` or `Scalar` in PascalCase, which may be in the same namespace.
 *
 * Both are checked in a cast, every native type declaration (a parameter, including a `set` hook's, a return type, a
 * property, a typed constant, and a backed enum's type), and every type in a doc comment, including inside generics, as
 * section 2.5 isn't limited to native types.
 *
 * In a type declaration, `integer $x` names a class called `integer`, so fixing it to `int` would change the code. Only
 * an import or a qualified name shows the class is meant, as PHP's own warning says, so an imported name, matched in
 * any case, and a qualified one such as `\integer` aren't reported. Any other long name in a declaration is reported,
 * but not fixed, as the class may be in another file of the same namespace, which needs no import. An enum's backing
 * type can only be `int` or `string`, so a long name there is fixed.
 *
 * A type that PHP_CodeSniffer reads as a keyword, such as `SELF`, `STATIC`, or `CALLABLE`, is left to
 * Jumbo.PHP.LowerCaseKeyword, which reports it.
 *
 * It replaces Generic.PHP.LowerCaseType, which doesn't see a `set` hook's parameter or an enum's type, and
 * PSR12.Keywords.ShortFormTypeKeywords, which only knows `(boolean)` and `(integer)`. In Jumbo, it also replaces
 * SlevomatCodingStandard.TypeHints.LongTypeHints, which only knows `integer` and `boolean` in doc comments.
 */
class CanonicalTypesSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_LONG_NAME = 'LongName';
    public const string CODE_NOT_LOWER_CASE = 'NotLowerCase';

    /**
     * The long type names, with their short forms.
     *
     * @var array<string, string>
     */
    private const array LONG_NAMES = [
        'boolean' => 'bool',
        'integer' => 'int',
        'double' => 'float',
        'binary' => 'string',
    ];

    /**
     * PHP's types, in native declarations and casts.
     *
     * @var array<string, true>
     */
    private const array NATIVE_TYPES = [
        'array' => true,
        'bool' => true,
        'callable' => true,
        'false' => true,
        'float' => true,
        'int' => true,
        'iterable' => true,
        'mixed' => true,
        'never' => true,
        'null' => true,
        'object' => true,
        'parent' => true,
        'self' => true,
        'static' => true,
        'string' => true,
        'true' => true,
        'void' => true,
    ];

    /**
     * PHP's types in a doc comment: the native ones, and `resource` and `scalar`, as php-cs-fixer's `phpdoc_types` has.
     *
     * @var array<string, true>
     */
    private const array DOC_TYPES = [...self::NATIVE_TYPES, 'resource' => true, 'scalar' => true];

    /**
     * The tokens a type name in a declaration can be.
     *
     * @var list<int|string>
     */
    private const array NAME_TOKENS = [T_STRING, T_NULL, T_FALSE, T_TRUE, T_ARRAY];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [
            ...array_keys(Tokens::CAST_TOKENS),
            ...array_keys(Tokens::OO_SCOPE_TOKENS),
            T_FUNCTION,
            T_CLOSURE,
            T_FN,
            T_STRING,
            T_DOC_COMMENT_OPEN_TAG,
        ];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];
        match (true) {
            isset(Tokens::CAST_TOKENS[$code]) => self::processCast($phpcsFile, $stackPtr),
            isset(Tokens::OO_SCOPE_TOKENS[$code]) => self::processClass($phpcsFile, $stackPtr),
            in_array($code, [T_FUNCTION, T_CLOSURE, T_FN], true) => self::processFunction($phpcsFile, $stackPtr),
            $code === T_STRING => self::processHook($phpcsFile, $stackPtr),
            default => self::processDocComment($phpcsFile, $stackPtr),
        };
    }

    /**
     * Check a cast, such as `(INTEGER)`, which becomes `(int)`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the cast.
     */
    private static function processCast(File $phpcsFile, int $stackPtr): void
    {
        // A binary string's prefix, as in b'abc', has the same token as the cast, so go by the content.
        $content = $phpcsFile->getTokens()[$stackPtr]['content'];
        if (preg_match('/^(\(\s*)([A-Za-z]+)(\s*\))$/', $content, $match) !== 1) {
            return;
        }

        $expected = self::canonical($match[2], self::NATIVE_TYPES);
        if ($expected === null) {
            return;
        }

        if (self::report($phpcsFile, $stackPtr, $match[2], $expected, 'a cast')) {
            $phpcsFile->fixer->replaceToken($stackPtr, "{$match[1]}{$expected}{$match[3]}");
        }
    }

    /**
     * Check a function's, closure's or arrow function's return type and parameter types.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` or `fn` keyword.
     */
    private static function processFunction(File $phpcsFile, int $stackPtr): void
    {
        try {
            $properties = $phpcsFile->getMethodProperties($stackPtr);
            $parameters = $phpcsFile->getMethodParameters($stackPtr);
        } catch (RuntimeException) {
            return;
        }

        if ($properties['return_type_token'] !== false && $properties['return_type_end_token'] !== false) {
            $start = $properties['return_type_token'];
            self::processRange($phpcsFile, $start, $properties['return_type_end_token'], 'a return type');
        }

        foreach ($parameters as $parameter) {
            if ($parameter['type_hint_token'] !== false && $parameter['type_hint_end_token'] !== false) {
                $start = $parameter['type_hint_token'];
                self::processRange($phpcsFile, $start, $parameter['type_hint_end_token'], 'a parameter type');
            }
        }
    }

    /**
     * Check the types in a class, interface, trait or enum: its constants', its properties', and an enum's backing
     * type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the keyword.
     */
    private static function processClass(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_ENUM) {
            self::processBackingType($phpcsFile, $stackPtr);
        }

        $opener = $tokens[$stackPtr]['scope_opener'] ?? null;
        $closer = $tokens[$stackPtr]['scope_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return;
        }

        for ($i = $opener + 1; $i < $closer; $i++) {
            $code = $tokens[$i]['code'];
            // A function's body, and an anonymous class, which is checked on its own, as in a property hook's body.
            if ($code === T_DOC_COMMENT_OPEN_TAG || $code === T_FUNCTION || $code === T_ANON_CLASS) {
                $i = $tokens[$i]['comment_closer'] ?? $tokens[$i]['scope_closer'] ?? $i;
                continue;
            }

            if ($code === T_CONST) {
                self::processConstant($phpcsFile, $i);
            } elseif ($code === T_VARIABLE && ClassMembersHelper::isPropertyVariable($phpcsFile, $i)) {
                self::processProperty($phpcsFile, $i);
            }
        }
    }

    /**
     * Check a typed class constant's type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `const` keyword.
     */
    private static function processConstant(File $phpcsFile, int $stackPtr): void
    {
        try {
            $properties = Constants::getProperties($phpcsFile, $stackPtr);
        } catch (Throwable) {
            return;
        }

        $start = $properties['type_token'];
        $end = $properties['type_end_token'];
        if (is_int($start) && is_int($end)) {
            self::processRange($phpcsFile, $start, $end, 'a constant type');
        }
    }

    /**
     * Check a property's type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     */
    private static function processProperty(File $phpcsFile, int $stackPtr): void
    {
        try {
            $properties = $phpcsFile->getMemberProperties($stackPtr);
        } catch (RuntimeException) {
            return;
        }

        if ($properties['type_token'] !== false && $properties['type_end_token'] !== false) {
            $start = $properties['type_token'];
            self::processRange($phpcsFile, $start, $properties['type_end_token'], 'a property type');
        }
    }

    /**
     * Check a backed enum's type, as in `enum Suit: STRING`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $enumPtr The position of the `enum` keyword.
     */
    private static function processBackingType(File $phpcsFile, int $enumPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $name = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $enumPtr + 1, null, true);
        $colon = $name === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $name + 1, null, true);
        if ($colon === false || $tokens[$colon]['code'] !== T_COLON) {
            return;
        }

        $type = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $colon + 1, null, true);
        if ($type !== false) {
            self::processRange($phpcsFile, $type, $type, 'an enum\'s backing type', true);
        }
    }

    /**
     * Check a `set` hook's parameter type, as in `set(INT $value)`, which PHP_CodeSniffer reads as an expression.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of a name, which may be the hook's.
     */
    private static function processHook(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if (strtolower($tokens[$stackPtr]['content']) !== 'set') {
            return;
        }

        $opener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($opener === false || !PropertyHookHelper::isHookParameterList($phpcsFile, $opener)) {
            return;
        }

        $closer = $tokens[$opener]['parenthesis_closer'];
        $variable = $phpcsFile->findNext(T_VARIABLE, $opener + 1, $closer);
        if ($variable !== false) {
            self::processRange($phpcsFile, $opener + 1, $variable - 1, 'a parameter type');
        }
    }

    /**
     * Check the type names in a range of a type declaration.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the range's first token.
     * @param int $end The position of its last token.
     * @param string $place Where the type is, for the error message.
     * @param bool $canOnlyBeNative Whether the type can only be PHP's, as an enum's backing type can, so a long name in
     * it is never a class.
     */
    private static function processRange(
        File $phpcsFile,
        int $start,
        int $end,
        string $place,
        bool $canOnlyBeNative = false,
    ): void {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            // An attribute's arguments are expressions.
            $i = $tokens[$i]['attribute_closer'] ?? $i;
            if (!in_array($tokens[$i]['code'], self::NAME_TOKENS, true)) {
                continue;
            }

            $name = $tokens[$i]['content'];
            $expected = self::canonical($name, self::NATIVE_TYPES);
            if ($expected === null) {
                continue;
            }

            // A long name may be a class. An import shows it's meant, and otherwise the class may be in another file.
            $isLongName = isset(self::LONG_NAMES[strtolower($name)]);
            if ($isLongName && !$canOnlyBeNative && self::isImported($phpcsFile, $i, $name)) {
                continue;
            }

            $canFix = !$isLongName || $canOnlyBeNative;
            if (self::report($phpcsFile, $i, $name, $expected, $place, $canFix)) {
                $phpcsFile->fixer->replaceToken($i, $expected);
            }
        }
    }

    /**
     * Check whether a name is imported by a `use` statement before it, in its namespace. PHP matches an import in any
     * case.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the name.
     * @param string $name The name.
     * @return bool True if it is.
     */
    private static function isImported(File $phpcsFile, int $stackPtr, string $name): bool
    {
        $namespace = Namespaces::findNamespacePtr($phpcsFile, $stackPtr);
        $start = $namespace === false ? 0 : $namespace;
        for ($use = $phpcsFile->findNext(T_USE, $start, $stackPtr); $use !== false;) {
            if (UseStatements::isImportUse($phpcsFile, $use)) {
                $aliases = array_keys(UseStatements::splitImportUseStatement($phpcsFile, $use)['name']);
                if (in_array(strtolower($name), array_map(strtolower(...), $aliases), true)) {
                    return true;
                }
            }

            $use = $phpcsFile->findNext(T_USE, $use + 1, $stackPtr);
        }

        return false;
    }

    /**
     * Check the types in a doc comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the doc comment's `/**`.
     */
    private static function processDocComment(File $phpcsFile, int $stackPtr): void
    {
        $fix = false;
        foreach (
            DocTypeHelper::findIdentifiers($phpcsFile, $stackPtr)
            as ['annotation' => $annotation, 'node' => $node]
        ) {
            $expected = self::canonicalDocType($phpcsFile, $stackPtr, $node->name, $annotation->getValue());
            if ($expected !== null) {
                $place = "a {$annotation->getName()} tag";
                $fix = self::report($phpcsFile, $annotation->getStartPointer(), $node->name, $expected, $place) || $fix;
            }
        }

        if (!$fix) {
            return;
        }

        $content = DocTypeHelper::renameIdentifiers(
            $phpcsFile,
            $stackPtr,
            static fn(string $name, PhpDocTagValueNode $value): string
                => self::canonicalDocType($phpcsFile, $stackPtr, $name, $value) ?? $name,
        );
        if ($content !== null) {
            DocTypeHelper::replace($phpcsFile, $stackPtr, $content);
        }
    }

    /**
     * Check whether a doc comment has a type name that isn't canonical, which this sniff fixes. A sniff that copies a
     * doc type into a declaration waits for that, as it would copy the name as it's written.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the doc comment's `/**`.
     * @return bool True if it has.
     */
    public static function hasNonCanonicalDocType(File $phpcsFile, int $stackPtr): bool
    {
        foreach (
            DocTypeHelper::findIdentifiers($phpcsFile, $stackPtr)
            as ['annotation' => $annotation, 'node' => $node]
        ) {
            if (self::canonicalDocType($phpcsFile, $stackPtr, $node->name, $annotation->getValue()) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the canonical spelling of a type name in a doc comment, if it isn't already, and isn't a class's name.
     *
     * PHP lets a class be named `Resource`, `Scalar`, or one of the long names, such as `Integer`. An imported name,
     * matched in any case, is a class's, as in a declaration. So is `Resource` or `Scalar` in PascalCase, as neither is
     * a native type that PHP would have read it as, and the class may be in the same namespace, which needs no import.
     *
     * A `@return` whose first word starts its description, as in `@return True on success, false on failure.`, has no
     * type, so the word is left for Jumbo.Commenting.PhpDocTags to report.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the doc comment's `/**`.
     * @param string $name The name, as written.
     * @param PhpDocTagValueNode $value The value of the tag it's in.
     * @return ?string The canonical spelling, or null if the name is already canonical, a class's, or isn't PHP's.
     */
    private static function canonicalDocType(
        File $phpcsFile,
        int $stackPtr,
        string $name,
        PhpDocTagValueNode $value,
    ): ?string {
        if (
            $value instanceof ReturnTagValueNode
            && DescriptionWordHelper::isUntypedReturn($phpcsFile, $stackPtr, $value)
        ) {
            return null;
        }

        $expected = self::canonical($name, self::DOC_TYPES);
        $lower = strtolower($name);
        if ($expected === null || (!isset(self::LONG_NAMES[$lower]) && $lower !== 'resource' && $lower !== 'scalar')) {
            return $expected;
        }

        $isPascalCase = ($lower === 'resource' || $lower === 'scalar') && $name === ucfirst($lower);

        return $isPascalCase || self::isImported($phpcsFile, $stackPtr, $name) ? null : $expected;
    }

    /**
     * Get the canonical spelling of a type name, if it isn't already.
     *
     * @param string $name The name, as written.
     * @param array<string, true> $types PHP's types, which are lowered.
     * @return ?string The canonical spelling, or null if the name is already canonical, or isn't PHP's.
     */
    private static function canonical(string $name, array $types): ?string
    {
        $lower = strtolower($name);
        $expected = self::LONG_NAMES[$lower] ?? (isset($types[$lower]) ? $lower : null);

        return $expected === $name ? null : $expected;
    }

    /**
     * Report a type name that isn't canonical.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position to report at.
     * @param string $name The name, as written.
     * @param string $expected Its canonical spelling.
     * @param string $place Where the type is, for the message.
     * @param bool $canFix Whether it can be fixed.
     * @return bool True if it's to be fixed now.
     */
    private static function report(
        File $phpcsFile,
        int $stackPtr,
        string $name,
        string $expected,
        string $place,
        bool $canFix = true,
    ): bool {
        if (isset(self::LONG_NAMES[strtolower($name)])) {
            $error = 'Use the short type name "%s", not "%s", in %s';
            if (!$canFix) {
                $error .= '. If "%s" is a class, import it or write its qualified name';
                $phpcsFile->addError($error, $stackPtr, self::CODE_LONG_NAME, [$expected, $name, $place, $name]);

                return false;
            }

            return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_LONG_NAME, [$expected, $name, $place]);
        }

        $error = 'PHP types must be in lower case; expected "%s" but found "%s" in %s';

        return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_NOT_LOWER_CASE, [$expected, $name, $place]);
    }
}
