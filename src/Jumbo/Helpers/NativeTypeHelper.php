<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use SlevomatCodingStandard\Helpers\AnnotationTypeHelper;
use SlevomatCodingStandard\Helpers\TypeHintHelper;

/**
 * Helper class for a doc type that a Slevomat sniff's fix copies into the code as a native type.
 *
 * Slevomat checks that each part of the type could be a native one, but not that PHP accepts them together, or there.
 * So `value-of<Status>` became `value - of`, a parse error, and `object|Order` a fatal one.
 */
final class NativeTypeHelper
{
    /**
     * The native types that aren't a class's name, so they can't be in an intersection.
     *
     * @var list<string>
     */
    private const array KEYWORDS = [
        'array',
        'bool',
        'callable',
        'false',
        'float',
        'int',
        'iterable',
        'mixed',
        'never',
        'null',
        'object',
        'string',
        'true',
        'void',
    ];

    /**
     * The pairs of types PHP rejects in one union, as the first covers the second.
     *
     * @var list<array{string, string}>
     */
    private const array CONFLICTS = [
        ['bool', 'false'],
        ['bool', 'true'],
        ['true', 'false'],
        ['iterable', 'array'],
        ['iterable', 'traversable'],
    ];

    /**
     * Check whether PHP accepts the native type that Slevomat's fix makes of a doc type.
     *
     * @param TypeNode $type The doc type.
     * @param bool $isReturn Whether it's a return type, which can be `static`, `void` or `never`.
     * @return bool True if PHP accepts it, or if Slevomat makes no native type of it.
     */
    public static function isAccepted(TypeNode $type, bool $isReturn = false): bool
    {
        $isNullable = $type instanceof NullableTypeNode;
        $type = $type instanceof NullableTypeNode ? $type->type : $type;
        $isIntersection = $type instanceof IntersectionTypeNode;
        $members = $type instanceof UnionTypeNode || $type instanceof IntersectionTypeNode ? $type->types : [$type];
        $names = [];
        foreach ($members as $member) {
            if (!AnnotationTypeHelper::containsOneType($member)) {
                return true;
            }

            $name = strtolower(ltrim(AnnotationTypeHelper::getTypeHintFromOneType($member, true, true), '\\'));
            $names = [
                ...$names,
                ...(TypeHintHelper::isUnofficialUnionTypeHint($name)
                    ? TypeHintHelper::convertUnofficialUnionTypeHintToOfficialTypeHints($name)
                    : [$name]),
            ];
        }

        $names = array_values(array_unique($names));
        $isOnly = count($names) === 1 && !$isNullable;

        return array_all(
            $names,
            static fn(string $name): bool => match ($name) {
                'void', 'never' => $isReturn && $isOnly,
                'static' => $isReturn,
                default => !str_contains($name, '-') && !($isIntersection && in_array($name, self::KEYWORDS, true)),
            },
        ) && ($isIntersection || !self::hasConflict($names));
    }

    /**
     * Check whether a union has two types that PHP rejects together.
     *
     * @param list<string> $names The types' names, in lower case.
     * @return bool True if it has.
     */
    private static function hasConflict(array $names): bool
    {
        $hasClass = array_diff($names, self::KEYWORDS) !== [];

        return ($hasClass && in_array('object', $names, true))
            || array_any(self::CONFLICTS, static fn(array $pair): bool => array_diff($pair, $names) === []);
    }
}
