<?php
// phpcs:set Jumbo.Functions.FunctionSignatureLayout indent 2
// phpcs:set Jumbo.Functions.FunctionSignatureLayout maxLineLength 40

// Invalid: split with its items indented 2.
class Shape
{
  public function area(int $wide, int $high): int
  {
    return $wide * $high;
  }
}

// phpcs:set Jumbo.Functions.FunctionSignatureLayout indent 4
// phpcs:set Jumbo.Functions.FunctionSignatureLayout maxLineLength 120
