<?php

// === VALID ===

/**
 * Formats the label.
 *
 * @todo Add support for right-to-left text.
 *
 * @param string $label The label.
 */
function valid(string $label): void {}

/**
 * A todo in a code block isn't read.
 *
 * ```php
 * TODO: not a marker.
 * ```
 */
function inFence(): void {}

/**
 * Nor is one in an indented code block.
 *
 * Each task is printed in this form:
 *
 *     TODO: Buy the milk.
 *
 *     TODO: Sell the eggs.
 *
 * The closed tasks are left out.
 */
function inIndentedCode(): void {}

// === INVALID ===

/**
 * Formats the label.
 *
 * TODO: Add support for right-to-left text.
 */
function lastInDescription(): void {}

/**
 * TODO: Rewrite.
 *
 * Formats the label.
 */
function inSummary(): void {}

/**
 * Formats the label.
 *
 * @todo Add support for right-to-left text.
 *
 * More description.
 *
 * @param string $label The label.
 */
function beforeDescription(string $label): void {}

/**
 * Formats the label.
 *
 * Description.
 * FIXME: Breaks on an empty string.
 * More of the same paragraph.
 *
 * @return void
 */
function midParagraph(): void {}

/**
 * Formats the label.
 *
 * @param string $label The label.
 *     TODO: check the length.
 */
function inTags(string $label): void {}
