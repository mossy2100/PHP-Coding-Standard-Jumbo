<?php

/**
 * The file docblock.
 */

declare(strict_types=1);

namespace App;

// === VALID ===

/**
 * A class.
 */
class Valid
{
    /**
     * A method.
     *
     * @param int $a The value.
     */
    public function method(int $a): void
    {
        /** @var list<int> $ids */
        $ids = [];

        /* A block comment in a body. */
        $b = 1;

        /**
         * A docblock with a tag in a body.
         *
         * @phpstan-ignore argument.type
         */
        foo($b);
    }

    /**
     * A constructor.
     *
     * @param list<int> $ids The ids.
     */
    public function __construct(
        /** @var list<int> */
        private array $ids,
    ) {}
}

// A section comment, after a blank line.

/**
 * A function.
 */
function valid(): void
{
    $object = new class {
        /**
         * Documents a member.
         */
        public int $a = 0;
    };
}

// $old = 1;
function commentedOut(): void {}

// phpcs:ignore Generic.PHP.Something
function annotated(): void {}

/* @phpstan-ignore-next-line */
function blockAnnotated(): void {}

// === INVALID ===

/** One line. */
function oneLine(): void {}

/** * @var int $a */
$a = 1;

/**
 * @var int $b
 */
$b = 2;

/**
 * Text before the closer. */
function closer(): void {}

/**
 * Code after the closer.
 */ function after(): void {}

/**
 *
 * A blank line at the start.
 */
function blankStart(): void {}

/**
 *  Two spaces before the summary.
 *
 *   Three before the description.
 *
 *  @param int $a Two before a tag.
 */
function starSpacing(int $a): void {}

function body(): void
{
    /** Text only, in a body. */
    $c = 3;
}

// A line comment before a function,
//
// over two paragraphs.
function lineComment(): void {}

/* A block comment before a function. */
function blockComment(): void {}

/**
 * The first docblock.
 *
 * @param int $a The value.
 */
/**
 * The second docblock.
 *
 * @return void
 */
function twoDocBlocks(int $a): void {}

/**
 * A docblock.
 */
// A comment between.
/**
 * Another.
 */
function commentBetween(): void {}

class Hooked
{
    /**
     * A property with a hook, whose body has a comment, which is not before a declaration.
     */
    public int $total {
        get {
            // A comment in a hook body.
            $sum = 0;

            return $sum;
        }
    }
}

// Valid: a comment between an attribute and its target, which Jumbo.Attributes.AttributeLayout reports.

#[Marker]
// Why.
final class AfterAttribute
{
    #[Marker]
    /* Why. */
    #[Label]
    // And why.
    public int $total = 0;
}
