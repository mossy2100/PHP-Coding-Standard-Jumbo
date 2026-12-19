<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\PhpDoc\VarTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Helpers\AnnotationTypeHelper;
use SlevomatCodingStandard\Helpers\ClassHelper;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\PropertyHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\TypeHints\PropertyTypeHintSniff as SlevomatSniff;

/**
 * Requires a native type on a property, without adding one that a parent or child class can't match, or one that stops
 * the property being `null` until it's set.
 *
 * The parent adds the native type that a `@var` gives. That breaks:
 * - A property that may override one in a parent class, or be overridden in a child, as PHP requires both to have the
 *   same type, or none. So a property that isn't private, in a class that extends another, uses a trait, or isn't
 *   final, isn't fixed.
 * - A property with no default, or a `null` one, whose `@var` doesn't allow `null`. An untyped property with no value
 *   is `null`, but a typed one can't be read until it's set, and `string $a = null` is a fatal error.
 *
 * Those are reported without a fix, with the parent's message. The parent's methods are private, so to learn whether it
 * would report the missing type, it's run first on a copy of the file, with fixing off. Everything else is left to the
 * parent, as is a property whose docblock has a `@phpcsSuppress`.
 *
 * The parent also copies the `@var` type as it's written, so `@var double` gave `double $a`, a class name. So this
 * sniff waits while the doc comment has a type that Jumbo.PHP.CanonicalTypes fixes, and checks the property on phpcbf's
 * next pass.
 */
class PropertyTypeHintSniff extends SlevomatSniff
{
    /**
     * The enable settings, which the parent sets from the PHP version on each run.
     *
     * @var list<string>
     */
    private const array SETTINGS = [
        'enableNativeTypeHint',
        'enableMixedTypeHint',
        'enableUnionTypeHint',
        'enableIntersectionTypeHint',
        'enableStandaloneNullTrueFalseTypeHints',
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of a property modifier.
     */
    public function process(File $phpcsFile, int $pointer): void
    {
        if (self::isWaiting($phpcsFile, $pointer)) {
            return;
        }

        $unsafe = self::findUnsafeProperty($phpcsFile, $pointer);
        $error = $unsafe === null ? null : $this->findNativeTypeError($phpcsFile, $pointer, ...$unsafe);
        if ($error === null) {
            parent::process($phpcsFile, $pointer);

            return;
        }

        // Run the parent's other checks, with the native type turned off, and report the missing type without a fix.
        $settings = [];
        foreach (self::SETTINGS as $setting) {
            $settings[$setting] = $this->{$setting};
        }

        $this->enableNativeTypeHint = false;
        parent::process($phpcsFile, $pointer);
        foreach ($settings as $setting => $value) {
            $this->{$setting} = $value;
        }

        $phpcsFile->addError($error, $unsafe[0], self::CODE_MISSING_NATIVE_TYPE_HINT);
    }

    /**
     * Check whether a property's doc comment has a type that Jumbo.PHP.CanonicalTypes fixes, as the parent would copy
     * it into the declaration as it's written: `@var double` gave `double $a`, a class name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of a property modifier.
     * @return bool True if it has, so the property is checked on phpcbf's next pass.
     */
    private static function isWaiting(File $phpcsFile, int $pointer): bool
    {
        $property = SlevomatTokenHelper::findNext($phpcsFile, [T_FUNCTION, T_CONST, T_VARIABLE], $pointer + 1);
        $docComment = $property === null ? null : DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $property);

        return $docComment !== null && CanonicalTypesSniff::hasNonCanonicalDocType($phpcsFile, $docComment);
    }

    /**
     * Find the property that a modifier declares, where it has a `@var` and no native type, and adding the type might
     * break the code.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of a property modifier.
     * @return ?array{int, TypeNode} The position of the property's variable, and its `@var` type, or null if adding the
     *     type is safe, or there's none.
     */
    private static function findUnsafeProperty(File $phpcsFile, int $pointer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $property = SlevomatTokenHelper::findNext(
            $phpcsFile,
            [T_CLASS, T_ANON_CLASS, T_FUNCTION, T_CONST, T_VARIABLE],
            $pointer + 1,
        );
        $isUntyped = $property !== null && $tokens[$property]['code'] === T_VARIABLE
            && PropertyHelper::isProperty($phpcsFile, $property)
            && PropertyHelper::findTypeHint($phpcsFile, $property) === null;
        $docComment = $isUntyped ? DocCommentHelper::findDocCommentOpenPointer($phpcsFile, (int) $property) : null;
        $annotations = $docComment === null ? [] : AnnotationHelper::getAnnotations($phpcsFile, $docComment, '@var');
        $annotation = $annotations[0] ?? null;
        $suppress = $docComment === null
            ? null
            : SlevomatTokenHelper::findNextContent(
                $phpcsFile,
                T_DOC_COMMENT_TAG,
                '@phpcsSuppress',
                $docComment,
                (int) $tokens[$docComment]['comment_closer'],
            );
        $value = $annotation?->getValue();
        if ($property === null || !$value instanceof VarTagValueNode || $suppress !== null) {
            return null;
        }

        $type = $value->type;
        $canBeOverridden = self::canBeOverridden($phpcsFile, $property);
        $isUnsafe = $canBeOverridden || !self::keepsNullDefault($phpcsFile, $property, $type);

        return $isUnsafe ? [$property, $type] : null;
    }

    /**
     * Check whether a property may override one in a parent class, or be overridden in a child: it isn't private, and
     * its class extends another, uses a trait, or isn't final.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $property The position of the property's variable.
     * @return bool True if it may.
     */
    private static function canBeOverridden(File $phpcsFile, int $property): bool
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = $phpcsFile->getMemberProperties($property);
        $class = ClassHelper::getClassPointer($phpcsFile, $property);
        if ($modifiers['scope'] === 'private' || $class === null) {
            return false;
        }

        $code = $tokens[$class]['code'];
        $opener = (int) $tokens[$class]['scope_opener'];
        $extends = SlevomatTokenHelper::findNext($phpcsFile, T_EXTENDS, $class, $opener);
        $usesTrait = false;
        for ($i = $opener + 1; $i < $tokens[$class]['scope_closer']; $i++) {
            if ($tokens[$i]['code'] === T_USE && $tokens[$i]['level'] === $tokens[$class]['level'] + 1) {
                $usesTrait = true;

                break;
            }
        }

        $isFinal = $code === T_ANON_CLASS || ($code === T_CLASS && $phpcsFile->getClassProperties($class)['is_final']);

        return $extends !== null || $usesTrait || !$isFinal;
    }

    /**
     * Check whether the type the parent adds keeps a property readable before it's set: the property has a default that
     * isn't `null`, or the `@var` allows `null`, so the parent makes it nullable, and adds `= null` where there's no
     * default.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $property The position of the property's variable.
     * @param TypeNode $type The `@var` type.
     * @return bool True if it does.
     */
    private static function keepsNullDefault(File $phpcsFile, int $property, TypeNode $type): bool
    {
        $tokens = $phpcsFile->getTokens();
        $isNullable = $type instanceof NullableTypeNode;
        if ($type instanceof UnionTypeNode) {
            foreach ($type->types as $inner) {
                $isNullable
                    = $isNullable || ($inner instanceof IdentifierTypeNode && strtolower($inner->name) === 'null');
            }
        }

        if ($isNullable) {
            return true;
        }

        $equal = SlevomatTokenHelper::findNextEffective($phpcsFile, $property + 1);
        if ($equal === null || $tokens[$equal]['code'] !== T_EQUAL) {
            return false;
        }

        $value = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $equal + 1);
        $after = SlevomatTokenHelper::findNextEffective($phpcsFile, $value + 1);
        $isNull = $tokens[$value]['code'] === T_NULL && $after !== null
            && in_array($tokens[$after]['code'], [T_SEMICOLON, T_COMMA], true);

        return !$isNull;
    }

    /**
     * Find the message the parent would report for a property's missing native type, by running it on a copy of the
     * file with fixing off.
     *
     * In the copy, the property has no native type, so the only fixable message the parent can add is the missing
     * native type, as long as the docblock has no `@phpcsSuppress`, whose own message is fixable too. Messages aren't
     * kept while phpcbf runs, so the copy's count of fixable errors tells whether it was added.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the property modifier.
     * @param int $property The position of the property's variable.
     * @param TypeNode $type The `@var` type.
     * @return ?string The message, or null if the parent wouldn't report one.
     */
    private function findNativeTypeError(File $phpcsFile, int $pointer, int $property, TypeNode $type): ?string
    {
        $copy = clone($phpcsFile);
        $fixableCount = $copy->getFixableErrorCount();
        $isFixing = $phpcsFile->fixer->enabled;
        $phpcsFile->fixer->enabled = false;
        try {
            parent::process($copy, $pointer);
        } finally {
            $phpcsFile->fixer->enabled = $isFixing;
        }

        if ($copy->getFixableErrorCount() === $fixableCount) {
            return null;
        }

        $printed = AnnotationTypeHelper::print($type instanceof NullableTypeNode ? $type->type : $type);

        return sprintf(
            'Property %s does not have native type hint for its value but it should be possible to add it based on @var'
                . ' annotation "%s".',
            PropertyHelper::getFullyQualifiedName($phpcsFile, $property),
            $printed,
        );
    }
}
