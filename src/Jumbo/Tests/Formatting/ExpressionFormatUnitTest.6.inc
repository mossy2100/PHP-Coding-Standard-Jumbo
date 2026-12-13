<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// Valid: fits on its line. Invalid: written over lines, but not a heredoc, so it's written on one line, with its
// line breaks as `\n`, and a tab as it is, as Jumbo.PHP.DisallowInvisibleCharacters escapes that.
$short = "a\nb\nc";
$two = 'short
string';
$tab = 'first line long enough to not fit here
	tabbed
last';

// Invalid: two or more line breaks that do not fit: a heredoc, or a nowdoc for a single-quoted string, named
// JSON where it is certain, or TEXT2 where a line would end TEXT early; a trailing line break keeps an empty line.
$text = "First line\nSecond, \"quoted\"\nThird $name\n";
$json = "{\n    \"name\": \"Shaun\",\n    \"age\": 50\n}";
$doc = "Line\nTEXT is here\nand more text to be long";
$sql = 'SELECT name
    FROM users
    WHERE id = 1 AND \'x\' = 2';
$cat = 'First part of it' . "\n" . 'second part' . "\n" . 'third';
// A name straight after the string is kept apart from the closing marker.
$glued = "First line of it\nsecond\nthird"and $x;
// An escaped tab at the start of a line stays an escape.
$tabbed = "First line of it\n\tsecond line\nthird";

// Invalid: too long, but split, not written as a heredoc: in a function's parameters, or where a line of the
// heredoc would be too long too.
function f(string $s = "Default value of it\nb\nc"): void {}
$long = "a\nb\nThis line is far too long for a heredoc body";

// Valid: a carriage return is left to Jumbo.Files.LineEndings, so the string isn't rewritten until it's fixed.
$cr = 'First line of itsecond line
third' . $x;
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
