<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Helpers\NativeTypeHelper;
use Jumbo\Helpers\OverrideHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use PHPCSUtils\Utils\FunctionDeclarations;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamTagValueNode;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\FunctionHelper;
use SlevomatCodingStandard\Sniffs\TypeHints\ParameterTypeHintSniff as SlevomatSniff;

/**
 * Requires a type hint on each parameter, skipping a function with a hook on a promoted constructor parameter, or a
 * type in its doc comment that isn't canonical yet.
 *
 * SlevomatCodingStandard.TypeHints.ParameterTypeHint treats every variable between a function's parentheses as a
 * parameter, so a variable in the body of a hook on a promoted constructor parameter, such as `$value` or `$this`, is
 * reported as a parameter with no type hint. PER Coding Style 3.1, section 4.9, allows a single short hook there. This
 * sniff skips a function with such a hook. The other parameters of that function aren't checked either.
 *
 * The parent also copies a doc type into the declaration as it's written, so `@param double $a` gave `double $a`, a
 * class name. So this sniff waits while the doc comment has a type that Jumbo.PHP.CanonicalTypes fixes, and checks the
 * function on phpcbf's next pass.
 *
 * PHP requires a method's parameter to accept what the parameter it overrides accepts, so where the overridden one has
 * no native type, adding one is a fatal error. The class it overrides may be in another file, or another package, so
 * the missing type is reported without a fix on a method that may override another: one that isn't private or a
 * constructor, in a trait, or in a class, interface, or enum that extends, implements, or uses another. The parent only
 * skips a method with `#[\Override]` or `@inheritDoc`.
 *
 * The parent's fix also writes a doc type that PHP rejects as a native one, such as `value-of<Status>` or
 * `object|Order`, so the missing types of a function with one are reported without a fix too. Everything else is left
 * to the parent.
 */
class ParameterTypeHintSniff extends SlevomatSniff
{
    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the function keyword.
     */
    public function process(File $phpcsFile, int $functionPointer): void
    {
        $docComment = DocCommentHelper::findDocCommentOpenPointer($phpcsFile, $functionPointer);
        $isWaiting = $docComment !== null && CanonicalTypesSniff::hasNonCanonicalDocType($phpcsFile, $docComment);
        if ($isWaiting || PropertyHookHelper::hasPromotedPropertyHook($phpcsFile, $functionPointer)) {
            return;
        }

        $process = fn(File $file): null => parent::process($file, $functionPointer);
        if (!self::hasUntypedParameter($phpcsFile, $functionPointer)) {
            $process($phpcsFile);

            return;
        }

        $line = $phpcsFile->getTokens()[$functionPointer]['line'];
        $code = self::CODE_MISSING_NATIVE_TYPE_HINT;
        $mayOverride = OverrideHelper::mayOverride($phpcsFile, $functionPointer);
        $rejected = self::findRejectedParameters($phpcsFile, $functionPointer);
        $errors = $mayOverride || $rejected !== []
            ? UnfixableMessageHelper::findErrors($phpcsFile, $process, [$line], $code)
            : [];
        $isRejected = array_any(
            $errors,
            static fn(array $error): bool => array_any(
                $rejected,
                static fn(string $name): bool => str_contains($error['message'], " parameter {$name} "),
            ),
        );
        if (!$isRejected && (!$mayOverride || $errors === [])) {
            $process($phpcsFile);

            return;
        }

        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        UnfixableMessageHelper::report($phpcsFile, $errors);
    }

    /**
     * Find the parameters whose doc type isn't one PHP accepts as a native type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the function keyword.
     * @return list<string> Their names, such as `$status`.
     */
    private static function findRejectedParameters(File $phpcsFile, int $functionPointer): array
    {
        $rejected = [];
        foreach (FunctionHelper::getParametersAnnotations($phpcsFile, $functionPointer) as $annotation) {
            $value = $annotation->getValue();
            if ($value instanceof ParamTagValueNode && !NativeTypeHelper::isAccepted($value->type)) {
                $rejected[] = $value->parameterName;
            }
        }

        return $rejected;
    }

    /**
     * Check whether a function has a parameter with no native type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPointer The position of the function keyword.
     * @return bool True if it has.
     */
    private static function hasUntypedParameter(File $phpcsFile, int $functionPointer): bool
    {
        foreach (FunctionDeclarations::getParameters($phpcsFile, $functionPointer) as $parameter) {
            if ($parameter['type_hint'] === '') {
                return true;
            }
        }

        return false;
    }
}
