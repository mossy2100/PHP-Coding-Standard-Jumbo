<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Sniffs\Commenting\PhpDocTagsSniff;
use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use SlevomatCodingStandard\Helpers\AnnotationTypeHelper;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\FunctionHelper;
use SlevomatCodingStandard\Helpers\SniffSettingsHelper;
use SlevomatCodingStandard\Helpers\SuppressHelper;
use SlevomatCodingStandard\Helpers\TypeHint;
use SlevomatCodingStandard\Helpers\TypeHintHelper;
use SlevomatCodingStandard\Sniffs\TypeHints\ReturnTypeHintSniff as SlevomatSniff;

/**
 * Requires a return type hint, skipping a constructor, destructor or `__clone` whose name isn't in lower case, or a
 * function with a type in its doc comment that isn't canonical yet.
 *
 * SlevomatCodingStandard.TypeHints.ReturnTypeHint knows that `__construct`, `__destruct` and `__clone` take no `void`
 * return type, but it compares the name as it's written. PHP's method names aren't case-sensitive, so `__Construct()`
 * is a constructor too. The parent reports it as missing a `void` return type, and its fix adds one, which is a fatal
 * error: "Method Foo::__construct() cannot declare a return type". The names are listed in the parent's process(), with
 * no property to change them, so only a subclass can.
 *
 * This sniff skips such a method. Jumbo.PHP.BuiltInNameCase reports the name and fixes it, and on phpcbf's next pass
 * the parent reads it correctly.
 *
 * The parent also copies a doc type into the declaration as it's written, so `@return double` gave `: double`, a class
 * name. So this sniff waits while the doc comment has a type that Jumbo.PHP.CanonicalTypes fixes, and checks the
 * function on phpcbf's next pass.
 *
 * It waits too while Jumbo.Commenting.PhpDocTags reads the `@return`'s first word as the start of its description, not
 * a type, as in `@return True on success, false on failure.`, where the parent took `True` for the type.
 *
 * The parent's LessSpecificNativeTypeHint fix changes a native `bool` to the `@return`'s `true` or `false`, and `void`
 * to `never`, which makes the function throw a TypeError if the doc type is wrong. A fix never changes what code does
 * because of a doc comment, so this sniff reports it with the parent's message, without a fix. Everything else is left
 * to the parent.
 */
class ReturnTypeHintSniff extends SlevomatSniff
{
    /**
     * The magic methods the parent doesn't require a `void` return type on.
     */
    private const array WITHOUT_VOID = ['__construct', '__destruct', '__clone'];

    /**
     * The parent's name, for `@phpcsSuppress`, which the parent keeps private.
     */
    private const string PARENT_NAME = 'SlevomatCodingStandard.TypeHints.ReturnTypeHint';

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the `function` keyword.
     */
    public function process(File $phpcsFile, int $pointer): void
    {
        $isNamed = $phpcsFile->getTokens()[$pointer]['code'] === T_FUNCTION;
        $name = $isNamed ? (string) $phpcsFile->getDeclarationName($pointer) : '';
        $lower = strtolower($name);
        $docComment = DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $pointer);
        $isWaiting = $docComment !== null && CanonicalTypesSniff::hasNonCanonicalDocType($phpcsFile, $docComment);
        if ($isWaiting || ($name !== $lower && in_array($lower, self::WITHOUT_VOID, true))) {
            return;
        }

        $annotation = $isNamed ? FunctionHelper::findReturnAnnotation($phpcsFile, $pointer) : null;
        $value = $annotation === null || $annotation->isInvalid() ? null : $annotation->getValue();
        if ($value instanceof ReturnTagValueNode) {
            if (PhpDocTagsSniff::isUntypedReturn($phpcsFile, $annotation->getStartPointer(), $value)) {
                return;
            }

            $nativeType = FunctionHelper::findReturnTypeHint($phpcsFile, $pointer);
            $isSuppressed = SuppressHelper::isSniffSuppressed($phpcsFile, $pointer, self::PARENT_NAME);
            if (
                $nativeType !== null && !$isSuppressed
                && $this->reportLessSpecific($phpcsFile, $pointer, $nativeType, $value)
            ) {
                return;
            }
        }

        parent::process($phpcsFile, $pointer);
    }

    /**
     * Report a native type that's less specific than the `@return` type, without a fix, as the parent's fix trusts the
     * doc type: `@return True on success, false on failure.` changed `bool` to `true`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the `function` keyword.
     * @param TypeHint $nativeType The native return type.
     * @param ReturnTagValueNode $value The `@return` tag's value.
     * @return bool True if it was reported, so the parent is skipped, as that's all it would report.
     */
    private function reportLessSpecific(
        File $phpcsFile,
        int $pointer,
        TypeHint $nativeType,
        ReturnTagValueNode $value,
    ): bool {
        $docType = $value->type;
        if (!$docType instanceof IdentifierTypeNode) {
            return false;
        }

        $native = $nativeType->getTypeHint();
        $lower = strtolower($docType->name);
        $isNever = $native === 'void' && TypeHintHelper::isNeverTypeHint($lower)
            && SniffSettingsHelper::isEnabledByPhpVersion($this->enableNeverTypeHint, 80100);
        $isTrueOrFalse = $native === 'bool' && in_array($lower, ['true', 'false'], true)
            && SniffSettingsHelper::isEnabledByPhpVersion($this->enableStandaloneNullTrueFalseTypeHints, 80200);
        if (!$isNever && !$isTrueOrFalse) {
            return false;
        }

        $error = '%s %s() has return type hint "%s" but it should be possible to %s "%s" based on @return annotation '
            . '"%s".';
        $data = [
            FunctionHelper::getTypeLabel($phpcsFile, $pointer),
            FunctionHelper::getFullyQualifiedName($phpcsFile, $pointer),
            $native,
            $isNever ? 'add' : 'use',
            $isNever ? 'never' : $lower,
            AnnotationTypeHelper::print($docType),
        ];
        $phpcsFile->addError($error, $pointer, self::CODE_LESS_SPECIFIC_NATIVE_TYPE_HINT, $data);

        return true;
    }
}
