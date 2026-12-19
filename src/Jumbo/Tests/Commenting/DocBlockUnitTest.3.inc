<?php

// === VALID ===

/**
 * Indented code isn't checked.
 *
 * For example:
 *     $a = format(1);
 */
function indented(): void {}

/**
 * Points to a file.
 *
 * @example examples/format.php
 */
function exampleFile(): void {}

// === INVALID ===

/**
 * Formats the value.
 *
 * <code>
 * $a = format(1);
 * </code>
 */
function marked(): void {}

/**
 * Formats the value.
 *
 * @code
 * {"a": 1}
 * @endcode
 */
function drupal(): void {}

/**
 * Formats the value.
 *
 * ```
 * $a = format(1);
 * ```
 */
function untagged(): void {}

/**
 * A sequence.
 *
 * @example Basic usage
 * $strings = new Sequence('string');
 * $strings->append('hello');
 *
 * @example $a = format(1);
 *
 * @since 1.0.0
 */
function examples(): void {}

/**
 * Maps the value.
 *
 * @param int $a The value.
 *
 * @example
 *   $a = map(1);
 *
 *   // Then map it again.
 *   $b = map($a);
 */
function blankLineInExample(int $a): void {}

/**
 * Code that is not indented ends at the first blank line.
 *
 * @example
 * $a = format(1);
 *
 * $b = format(2);
 */
function unindentedExample(): void {}

/**
 * An example in the middle of the description stays there.
 *
 * @example
 *   $a = format(1);
 *
 * More of the description.
 *
 * @param int $a The value.
 */
function exampleInDescription(int $a): void {}

/**
 * Renders a list, whose example has lines that start like a tag.
 *
 * ```blade
 * <ul>
 * @foreach ($items as $item)
 *
 *
 * @endforeach
 * <code>
 * </code>
 * @example
 * $a = 1;
 * </ul>
 * ```
 */
function fencedTags(): void {}

/**
 * Deletes a file.
 *
 * ```php
 * @unlink($path);
 * ```
 */

/**
 * It may not exist.
 */
function fencedInMerged(string $path): void {}

/**
 * Has too many blank lines between its tags.
 *
 * @see a
 *
 *
 * @see b
 */
function tagsFarApart(): void {}
