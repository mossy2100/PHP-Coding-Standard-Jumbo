<?php
// phpcs:set Jumbo.Functions.FunctionDeclaration indent 2
// phpcs:set Jumbo.Functions.FunctionDeclaration maxLineLength 40

// Invalid: split with its items indented 2.
class Shape
{
  public function area(int $wide, int $high): int
  {
    return $wide * $high;
  }
}

// phpcs:set Jumbo.Functions.FunctionDeclaration indent 4
// phpcs:set Jumbo.Functions.FunctionDeclaration maxLineLength 120
