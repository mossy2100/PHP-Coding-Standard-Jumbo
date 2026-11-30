<?php

// phpcs:set PERCS31.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set PERCS31.Formatting.ExpressionFormat maxLineLength 40
// Valid: a string written over lines is left alone, as a heredoc's line breaks would be \r\n.
$sql = 'SELECT name, email, phone, address
    FROM users
    WHERE id = 1';

// Invalid: too long, but split, not written as a heredoc, for the same reason.
$text = "First line\nSecond line\nThird line here";
// phpcs:set PERCS31.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set PERCS31.Formatting.ExpressionFormat reflowStringExpressions false
