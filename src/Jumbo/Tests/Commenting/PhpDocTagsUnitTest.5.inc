<?php

namespace Foo;

use Deprecated;

// === VALID ===

/**
 * @param array $args {
 *     Optional. Arguments.
 *
 *     @type int    $number Number of items.
 *     @type string $order  Sort order.
 * }
 */
function wordpress(array $args): void {}

class Chain
{
    /**
     * Returns itself.
     *
     * @return $this
     */
    public function chain(): self
    {
        return $this;
    }
}

/**
 * A template type isn't a description.
 *
 * @template T
 * @return T The value.
 */
function template() {}

/**
 * A built-in class isn't a description.
 *
 * @return Exception The error.
 */
function builtIn() {}

/**
 * Deprecated, with a tag already.
 *
 * @deprecated
 */
#[\Deprecated]
function tagged(): void {}

/**
 * @example examples/color.php 10 15 Converting RGB to HSL.
 * @example https://example.com/example
 * @example $a = foo();
 * @example Basic usage
 * $strings = new Sequence('string');
 * @since Version  2 isn't a version, so the description isn't touched.
 */
function examples(): void {}

// === INVALID ===

/**
 * @deprec 2.0.0 Use format().
 * @exception DomainException
 * @throw DomainException
 * @licence MIT
 * @examples examples/a.php
 */

/**
 * {@inheritDoc}
 */
function alone(): void {}

/**
 * Summary.
 *
 * @param int $a The value.
 * {@inheritDoc}
 */
function inTags(int $a): void {}

/**
 * A structure.
 *
 * @var int
 * @param int $a
 * @return int
 * @throws DomainException
 */
class Misplaced
{
    /**
     * A constant.
     *
     * @throws DomainException
     * @method int foo()
     */
    public const int A = 1;

    /**
     * A property.
     *
     * @param int $a
     * @property int $b
     */
    public int $b = 0;

    /**
     * A method.
     *
     * @var int
     * @mixin Chain
     */
    public function method(): void {}
}

/**
 * Spacing.
 *
 * @throws  DomainException   If it fails.
 * @see  Chain::chain()   The chain.
 * @since  2.0.0   First added.
 * @author  Shaun
 */
function spacing(): void {}

/**
 * Duplicates.
 *
 * @param int $a The value.
 * @param int $a The value.
 * @param int $b The other.
 * @param string $b Different.
 */
function duplicates(int $a, int $b): void {}

/**
 * Missing types.
 *
 * @param $a The value.
 * @param ...$rest The rest.
 * @return The total.
 */
function missingTypes(int $a, string ...$rest): int {}

/**
 * No native types.
 *
 * @param $a The value.
 * @return the total
 */
function untyped($a) {}

/**
 * Deprecated.
 */
#[Deprecated('Use format() instead.', since: '2.0.0')]
function deprecated(): void {}

/**
 * Deprecated, after the function's tags.
 *
 * @param int $a The value.
 */
#[\Deprecated(message: 'Gone.')]
function deprecatedAfterTags(int $a): void {}

/**
 * @example Converting RGB to HSL.
 */
function badExample(): void {}

/**
 * A type alias is not an @var, so it is not misplaced.
 *
 * @phpstan-type Pair array{int, int}
 */
class Aliases {}

/**
 * True, False, Null, or Array with a capital, then a lower-case word, starts a sentence, so the type is missing.
 *
 * @return True on success, false on failure.
 */
function saved(string $path): bool {}

/**
 * @return Array of names.
 */
function names(): array {}

/**
 * In lower case, or followed by a capital, they're types.
 *
 * @return true on success, false on failure.
 */
function savedLower(): bool {}

/**
 * @return Null When there's none.
 */
function nothing(): null {}

/**
 * A class in the native type is the type, though its file isn't found.
 *
 * @return Visitor The visitor.
 */
function findVisitor(): Visitor {}

/**
 * The same, for a nullable, qualified type.
 *
 * @return Visitor The visitor.
 */
function findNullable(): ?\App\Visitor {}

/**
 * A word that may be a class isn't fixed, with no native type, or with one that has a class.
 *
 * @return Visitor The visitor.
 */
function untypedVisitor() {}

/**
 * @return Visitor The visitor.
 */
function visitorInterface(): VisitorInterface {}

/**
 * A word that starts a sentence is, as no class has that name.
 *
 * @return The visitor.
 */
function startsSentence(): VisitorInterface {}

/**
 * No class is an int.
 *
 * @return Number of visitors.
 */
function countVisitors(): int {}
