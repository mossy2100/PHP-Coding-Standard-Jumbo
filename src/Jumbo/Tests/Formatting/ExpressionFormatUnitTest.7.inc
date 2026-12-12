<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// Invalid: written over lines, so it's written on one line, as a heredoc's line breaks would be \r\n.
$sql = 'SELECT name, email, phone, address
    FROM users
    WHERE id = 1';

// Invalid: too long, but split, not written as a heredoc, for the same reason.
$text = "First line\nSecond line\nThird line here";
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
