<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Helpers\DescriptionWordHelper;
use Jumbo\Helpers\NativeTypeHelper;
use Jumbo\Helpers\OverrideHelper;
use Jumbo\Helpers\ReturnThisHelper;
use Jumbo\Helpers\UnfixableMessageHelper;
use Jumbo\Sniffs\Functions\RequireArrowFunctionSniff;
use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use SlevomatCodingStandard\Helpers\AnnotationTypeHelper;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
use SlevomatCodingStandard\Helpers\FunctionHelper;
use SlevomatCodingStandard\Helpers\ScopeHelper;
use SlevomatCodingStandard\Helpers\SniffSettingsHelper;
use SlevomatCodingStandard\Helpers\SuppressHelper;
use SlevomatCodingStandard\Helpers\TokenHelper;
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
 * a type, as in `@return True on success, false on failure.`, where the parent took `True` for the type, or fixes
 * `@return self` to `@return $this`, where the parent deleted the tag.
 *
 * The parent's LessSpecificNativeTypeHint fix changes a native `bool` to the `@return`'s `true` or `false`, and `void`
 * to `never`, which makes the function throw a TypeError if the doc type is wrong. A fix never changes what code does
 * because of a doc comment, so this sniff reports it with the parent's message, without a fix.
 *
 * The parent adds a missing native return type where that breaks the code, so this sniff reports it without a fix:
 * - On a method that may be overridden, one that isn't private or final, in an interface, a trait, or a class that
 *   isn't final, as an override with no return type is then a fatal error. The parent only skips the override, where
 *   it has `#[\Override]` or `@inheritDoc`.
 * - On a function with a bare `return;`, unless it's only `void`. The parent only looks at the first `return`, so a
 *   function that also returns a value further down was given `void`. With no `@return`, that's reported as missing
 *   any type, as `return;` must become `return null;` before it can have one. A closure with both isn't reported.
 *
 * - Where the doc type isn't one PHP accepts as a native type, such as `value-of<Status>` or `object|Order`.
 *
 * A function with no body that PHP_CodeSniffer finds is skipped where it has one, as one with a heredoc in its
 * parameters has. The parent took it for an abstract method, and stopped the run where no `;` came after it.
 *
 * An empty closure that an arrow function can replace isn't reported. Jumbo.Functions.RequireArrowFunction asks for
 * `fn() => null`, which can't return `void`, so the result would depend on which of the two fixes came first.
 *
 * Everything else is left to the parent.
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
        if (
            $isWaiting || ($name !== $lower && in_array($lower, self::WITHOUT_VOID, true))
            || self::hasUnreadBody($phpcsFile, $pointer)
        ) {
            return;
        }

        $annotation = $isNamed ? FunctionHelper::findReturnAnnotation($phpcsFile, $pointer) : null;
        $value = $annotation === null || $annotation->isInvalid() ? null : $annotation->getValue();
        $nativeType = FunctionHelper::findReturnTypeHint($phpcsFile, $pointer);
        if ($nativeType === null && RequireArrowFunctionSniff::isReplaceableEmptyClosure($phpcsFile, $pointer)) {
            return;
        }

        $isSuppressed = SuppressHelper::isSniffSuppressed($phpcsFile, $pointer, self::PARENT_NAME);
        if ($value instanceof ReturnTagValueNode) {
            $start = $annotation->getStartPointer();
            if (
                DescriptionWordHelper::isUntypedReturn($phpcsFile, $start, $value, $nativeType?->getTypeHint() ?? '')
                || ReturnThisHelper::findFix($phpcsFile, $pointer, (string) $value->type) !== null
            ) {
                return;
            }

            if (
                $nativeType !== null && !$isSuppressed
                && $this->reportLessSpecific($phpcsFile, $pointer, $nativeType, $value)
            ) {
                return;
            }
        }

        $process = fn(File $file): null => parent::process($file, $pointer);
        if ($nativeType !== null || $isSuppressed) {
            $process($phpcsFile);

            return;
        }

        self::processUntyped($phpcsFile, $pointer, $value, $process);
    }

    /**
     * Check whether a function has a body that PHP_CodeSniffer doesn't find, as with a heredoc or nowdoc as a
     * parameter's default.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the `function` or closure keyword.
     * @return bool True if it has.
     */
    private static function hasUnreadBody(File $phpcsFile, int $pointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$pointer]['parenthesis_closer'] ?? null;
        if (isset($tokens[$pointer]['scope_opener']) || !is_int($closer)) {
            return false;
        }

        $end = $phpcsFile->findNext([T_OPEN_CURLY_BRACKET, T_SEMICOLON], $closer + 1);

        return $end !== false && $tokens[$end]['code'] === T_OPEN_CURLY_BRACKET;
    }

    /**
     * Check a function with no native return type, without adding one where it would break the code:
     * - A method that may be overridden, as the override would then need the same type.
     *
     * - A function whose `@return` type isn't one PHP accepts as a native type.
     *
     * - A function with a bare `return;`, unless it's only `void`. One that also returns a value can't be typed until
     *   the bare `return;` is `return null;`, so with no `@return`, it's reported as missing any type. A closure is
     *   only asked for `void`, so one with both isn't reported.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the `function` or closure keyword.
     * @param ?PhpDocTagValueNode $value The `@return` tag's value, if there's a valid one.
     * @param callable(File): null $process Runs the parent's checks on the file it's given.
     */
    private static function processUntyped(
        File $phpcsFile,
        int $pointer,
        ?PhpDocTagValueNode $value,
        callable $process,
    ): void {
        [$hasBareReturn, $hasValueReturn] = self::findReturns($phpcsFile, $pointer);
        $isVoid = $value instanceof ReturnTagValueNode && $value->type instanceof IdentifierTypeNode
            && strtolower($value->type->name) === 'void';
        $isVoidOnly = !$hasValueReturn && ($value === null || $isVoid);
        $isAccepted = !$value instanceof ReturnTagValueNode || NativeTypeHelper::isAccepted($value->type, true);
        $isUnsafe
            = !$isAccepted || ($hasBareReturn && !$isVoidOnly) || OverrideHelper::mayBeOverridden($phpcsFile, $pointer);
        if (!$isUnsafe) {
            $process($phpcsFile);

            return;
        }

        $line = $phpcsFile->getTokens()[$pointer]['line'];
        $code = self::CODE_MISSING_NATIVE_TYPE_HINT;
        $errors = UnfixableMessageHelper::findErrors($phpcsFile, $process, [$line], $code);
        if ($errors === []) {
            $process($phpcsFile);

            return;
        }

        UnfixableMessageHelper::processIgnoring($phpcsFile, $process, $errors);
        if (!$hasBareReturn || !$hasValueReturn || $value !== null) {
            UnfixableMessageHelper::report($phpcsFile, $errors);
        } elseif ($phpcsFile->getTokens()[$pointer]['code'] === T_FUNCTION) {
            $error = '%s %s() does not have return type hint nor @return annotation for its return value.';
            $data = [
                FunctionHelper::getTypeLabel($phpcsFile, $pointer),
                FunctionHelper::getFullyQualifiedName($phpcsFile, $pointer),
            ];
            $phpcsFile->addError($error, $pointer, self::CODE_MISSING_ANY_TYPE_HINT, $data);
        }
    }

    /**
     * Find which kinds of `return` a function has in its own body: a bare `return;`, and one with a value. A
     * generator's are ignored, as it may have both.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the `function` or closure keyword.
     * @return array{bool, bool} Whether it has a bare `return;`, and whether it has one with a value.
     */
    private static function findReturns(File $phpcsFile, int $pointer): array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$pointer]['scope_opener'] ?? null;
        if ($opener === null) {
            return [false, false];
        }

        $hasBare = false;
        $hasValue = false;
        for ($i = $opener + 1; $i < $tokens[$pointer]['scope_closer']; $i++) {
            $code = $tokens[$i]['code'];
            if (
                !in_array($code, [T_RETURN, T_YIELD, T_YIELD_FROM], true)
                || !ScopeHelper::isInSameScope($phpcsFile, $i, $opener + 1)
            ) {
                continue;
            }

            if ($code !== T_RETURN) {
                return [false, false];
            }

            $next = TokenHelper::findNextEffective($phpcsFile, $i + 1);
            $isBare = $next !== null && $tokens[$next]['code'] === T_SEMICOLON;
            $hasBare = $hasBare || $isBare;
            $hasValue = $hasValue || !$isBare;
        }

        return [$hasBare, $hasValue];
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
