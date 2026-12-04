<?php
// phpcs:set Jumbo.Formatting.ExpressionFormat indent 2
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 40

// With the indent set to 2, an expression split across lines is indented 2.
function expressionTwo(): void
{
  $result = someFunction($argument, $other);
}

// phpcs:set Jumbo.Formatting.ExpressionFormat indent 4
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
