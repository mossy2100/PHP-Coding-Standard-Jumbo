<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Helpers\DocTypeHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Helpers\AnnotationTypeHelper;

/**
 * Requires the generic syntax for an array type in a doc comment, as in `array<int>`, not `int[]`.
 *
 * It replaces SlevomatCodingStandard.TypeHints.DisallowArrayTypeHintSyntax, whose fix takes the generic's name from the
 * native type, even where the `T[]` is inside another type. So `callable(string[]): bool` became
 * `callable(callable<string>): bool`, and `?int[]` became `??array<int>`. This one always writes `array<T>`.
 */
class DisallowArrayTypeHintSyntaxSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_DISALLOWED_ARRAY_TYPE_HINT_SYNTAX = 'DisallowedArrayTypeHintSyntax';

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
     * @param int $stackPtr The position of the doc comment's `/**`.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $fixed = [];
        foreach (DocTypeHelper::findAnnotations($phpcsFile, $stackPtr) as $annotation) {
            $nodes = AnnotationHelper::getAnnotationNodesByType($annotation->getNode(), ArrayTypeNode::class);

            // `int[][]` is an array type in another, and is reported once.
            $inner = array_map(static fn(ArrayTypeNode $node): int => spl_object_id($node->type), $nodes);
            foreach ($nodes as $node) {
                if (in_array(spl_object_id($node), $inner, true)) {
                    continue;
                }

                $fix = $phpcsFile->addFixableError(
                    'Usage of array type hint syntax in "%s" is disallowed, use generic type hint syntax instead.',
                    $annotation->getStartPointer(),
                    self::CODE_DISALLOWED_ARRAY_TYPE_HINT_SYNTAX,
                    [AnnotationTypeHelper::print($node)],
                );
                for ($type = $node; $fix && $type instanceof ArrayTypeNode; $type = $type->type) {
                    $fixed[spl_object_id($type)] = true;
                }
            }
        }

        if ($fixed === []) {
            return;
        }

        $content = DocTypeHelper::transformTypes(
            $phpcsFile,
            $stackPtr,
            static function (TypeNode $type) use ($fixed): ?TypeNode {
                $original = $type->getAttribute(Attribute::ORIGINAL_NODE);

                return $type instanceof ArrayTypeNode && is_object($original) && isset($fixed[spl_object_id($original)])
                    ? new GenericTypeNode(new IdentifierTypeNode('array'), [$type->type])
                    : null;
            },
        );
        if ($content !== null) {
            DocTypeHelper::replace($phpcsFile, $stackPtr, $content);
        }
    }
}
