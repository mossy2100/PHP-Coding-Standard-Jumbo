<?php

namespace App\Pricing;

use App\Models\Basket as Cart;

// === VALID ===

/**
 * Valid targets.
 *
 * @see Cart::total()
 * @see Cart::$items
 * @see Cart::MAX_ITEMS
 * @see Suit::Hearts
 * @see doc://Pricing.md
 * @see 'hook_name'
 * @see functions.php
 * @see hook_menu()
 * @see Foo::class
 * @link https://example.com/spec The spec.
 */
function valid(): void {}

// === INVALID ===

/**
 * URLs and targets in the wrong tag.
 *
 * @see https://example.com/spec The spec.
 * @link Cart::total()
 * @link doc://Pricing.md
 * @link www.example.com
 */
function wrongTags(): void {}

/**
 * Qualified names.
 *
 * @see \App\Models\Basket::total()
 * @see \App\Pricing\Discount
 * @see \DateTimeImmutable
 * @see \strlen()
 * @see \App\Helpers\format()
 * @see \Other\Cart
 */
function qualified(): void {}

class Basket
{
    public const int MAX_ITEMS = 10;

    public array $items = [];

    /**
     * Members of the same class, and parentheses.
     *
     * @see total()
     * @see $items
     * @see MAX_ITEMS
     * @see count()
     * @see Cart::subtotal
     * @see array_map
     * @see hook_menu
     */
    public function total(): int {}

    public function count(): int {}
}

/**
 * Summary.
 * @see Basket::total()
 *
 * @param int $a The value.
 */
function afterSummary(int $a): void {}

/**
 * Summary.
 *
 * Description.
 * @see Basket::total() The total.
 * @link https://example.com The spec.
 */
function afterDescription(): void {}

/**
 * Inline: see {@see https://example.com the spec} and {@see \DateTimeImmutable} and {@link Basket::total()}.
 */
function inline(): void {}

/**
 * Code in backticks, as in `{@link ...}` and `{@see https://example.com}`, is not an inline tag.
 */
function inBackticks(): void {}

/**
 * Logs a line.
 *
 * @see \Vendor\Log\Logger The code uses App\Pricing\Logger by its short name, so it can't be imported: not fixed.
 */
function writeLog(string $line): void
{
    $logger = new Logger();
    $logger->write($line);
}

/**
 * Prints the total, which the page reads with this code.
 *
 * ```js
 * /**
 * @type {number}
 * @returns {string} See {@ link foo}.
 * ```
 */
function printTotal(): void {}

/**
 * An @see over two lines has no clear place for its brace.
 * @see loadIt() for the number, which leaves
 * out the disabled ones.
 */
function seeOverTwoLines(): void {}

class Tally
{
    public string $label {
        get {
            $local = 'x';

            return $local;
        }
    }

    public function __construct(public int $count = 0, int $start = 0) {}

    /**
     * A promoted property is a member, but not a plain parameter or a variable in a hook.
     *
     * @see $count
     * @see $start
     * @see $local
     */
    public function show(): void {}
}
