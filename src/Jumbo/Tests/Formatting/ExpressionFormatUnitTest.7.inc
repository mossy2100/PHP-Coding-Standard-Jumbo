<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40
// Valid: written over lines that end in CRLF, which are left to Jumbo.Files.LineEndings.
$sql = 'SELECT name, email, phone, address
    FROM users
    WHERE id = 1';

// Invalid: too long, but split, not written as a heredoc, as a heredoc's line breaks would be \r\n.
$text = "First line\nSecond line\nThird line here";
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
