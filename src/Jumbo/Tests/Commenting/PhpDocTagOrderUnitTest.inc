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
     * No blank line after the block. One before its first tag is Jumbo.Commenting.DocBlock's.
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

class ParamTags
{
    // === VALID ===

    /**
     * Each parameter's tags together, with its @param first, and the others in any order.
     *
     * @param callable(int $x): void $callback The callback.
     * @param-later-invoked-callable $callback
     * @phpstan-param-closure-this Foo $callback
     * @psalm-param callable(int): void $callback
     * @param int $count The count.
     * @param-out positive-int $count
     * @phpstan-param int<0, max> $count
     */
    public function one(callable $callback, int &$count): void {}

    /**
     * A parameter with no @param keeps its place.
     *
     * @param int $a The value.
     * @phpstan-param positive-int $b
     * @param-out int $b
     * @param int $c The last value.
     */
    public function two(int $a, int &$b, int $c): void {}

    /**
     * A tag that names no parameter goes last.
     *
     * @param int $a The value.
     * @param-out int
     */
    public function three(int &$a): void {}

    // === INVALID ===

    /**
     * A @param after another tag about its parameter.
     *
     * @phpstan-param positive-int $a
     * @param int $a The value.
     * @param-immediately-invoked-callable $b
     * @param callable $b The callback.
     */
    public function four(int $a, callable $b): void {}

    /**
     * A parameter with no @param out of order, and a tag that names no parameter before the others.
     *
     * @param-out int
     * @param int $c The last value.
     * @phpstan-param positive-int $b
     * @param int $a The value.
     */
    public function five(int $a, int &$b, int $c): void {}

    /**
     * Out of order, and a @param after another tag about its parameter.
     *
     * @param int $b The other value.
     * @param-out int $a
     * @param int $a The value.
     */
    public function six(int &$a, int $b): void {}

    /**
     * A tag that names a parameter the function doesn't have stops the tags being moved.
     *
     * @param int $b The other value.
     * @param int $a The value.
     * @param-out int $vaule
     */
    public function seven(int &$a, int $b): void {}

    /**
     * A brace in the text, such as `{` or {, doesn't start a block.
     *
     * @return int The position.
     * @param int $a The value.
     */
    public function eight(int $a): int {}

    /**
     * A block with braces in its lines, then tags out of order.
     *
     * @param array $args {
     *     Optional. Arguments.
     *
     *     @type string $open The opener, such as `{`.
     *     @type array $more {
     *         @type int $number Number of items.
     *     }
     * }
     * @throws Exception Sometimes.
     * @return int The result.
     */
    public function nine(array $args): int {}

    /**
     * No blank line before the block, after another tag.
     *
     * @since 2.0.0
     * @param int $a The value.
     */
    public function ten(int $a): void {}
}

/**
 * A fenced code block with a blank line in it, then tags out of order.
 *
 * @return int The count.
 * @param list<int> $items The items, as in:
 * ```php
 * $items = [1, 2];
 *
 * @countItems($items);
 * ```
 */
function countItems(array $items): int {}
