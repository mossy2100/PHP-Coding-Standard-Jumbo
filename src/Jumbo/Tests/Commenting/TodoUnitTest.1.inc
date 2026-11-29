<?php

// === VALID ===

// @todo Add support for right-to-left text.
/* @fixme Breaks on an empty string. */
// Clear the todo list.
// Todo items are cleared here.
$a = 1; // @todo After code.
/*
 * @todo In a block comment.
 */
/** @todo In a one-line docblock. */

// === INVALID ===

// TODO: Add support for right-to-left text.
/* FIXME - Breaks on an empty string. */
// Todo: Mixed case with a colon.
// @TODO Upper-case tag.
// @FixMe Mixed-case tag.
// @todo:  Colon after the tag.
# TODO With a hash.
$b = 2; // TODO After code.
/*
 * TODO In a block comment.
 */
/** TODO: In a one-line docblock. */
// TODO
// @todo
/* FIXME */
