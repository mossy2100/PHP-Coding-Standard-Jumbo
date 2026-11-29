<?php

class TagOrder
{
    // === VALID ===

    /**
     * Other tags before and after the block, and a blank line between its groups.
     *
     * @link https://www.php.net/manual/en/function.uasort.php
     * @todo Make it faster.
     *
     * @template T
     * @param int $a The value.
     * @phpstan-param positive-int $a
     * @param-out int $a
     * @param int $b The other value,
     *     described over two lines.
     *
     * @return int The result.
     * @phpstan-return positive-int
     * @throws Exception Sometimes.
     * @throws Error Other times.
     *
     * @see self::two()
     * @fixme Sometimes wrong.
     */
    public function one(int &$a, int $b): int {}

    /**
     * The block ending the docblock.
     *
     * @param int $a The value.
     */
    public function two(int $a): void {}

    /**
     * WordPress's hash notation isn't read as tags.
     *
     * @param array $args {
     *     Optional. Arguments.
     *
     *     @type int $number Number of items.
     * }
     * @return void
     */
    public function three(array $args): void {}

    // === INVALID ===

    /**
     * Out of order and apart.
     *
     * @param int $b The other value.
     * @throws Exception Sometimes.
     * @return int The result.
     * @param int $a The value.
     */
    public function four(int $a, int $b): int {}

    /**
     * A template after a param, and another tag inside the block.
     *
     * @param int $a The value.
     * @template T
     * @see self::two()
     * @return int The result.
     */
    public function five(int $a): int {}

    /**
     * Blank lines inside groups.
     *
     * @param int $a The value.
     *
     * @param int $b The other value.
     * @throws Exception Sometimes.
     *
     * @throws Error Other times.
     */
    public function six(int $a, int $b): void {}

    /**
     * No blank line around the block.
     * @param int $a The value.
     * @return int The result.
     * @since 2.0.0
     */
    public function seven(int $a): int {}

    /**
     * A static analysis tag away from its @param.
     *
     * @param int $a The value.
     * @param int $b The other value.
     * @phpstan-param positive-int $a
     */
    public function eight(int $a, int $b): void {}

    /**
     * A stray line among the tags stops the tags being moved.
     *
     * @param int $b The other value.
     * @param int $a The value.
     *
     * A paragraph that belongs in the description.
     */
    public function nine(int $a, int $b): void {}
}

/**
 * A stray line in a docblock that isn't a function's.
 *
 * @since 1.0.0
 *
 * More text.
 */
class Stray {}
