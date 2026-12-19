<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Sniffs\PHP\CanonicalTypesSniff;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\DocCommentHelper;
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
 * function on phpcbf's next pass. Everything else is left to the parent.
 */
class ReturnTypeHintSniff extends SlevomatSniff
{
    /**
     * The magic methods the parent doesn't require a `void` return type on.
     */
    private const array WITHOUT_VOID = ['__construct', '__destruct', '__clone'];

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

        parent::process($phpcsFile, $pointer);
    }
}
