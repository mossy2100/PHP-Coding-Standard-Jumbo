<?php
// phpcs:set Jumbo.TypeHints.CompoundType indent 2

// With the indent set to 2, a split type's lines are indented 2 past the line it starts on.
class CompoundTwo
{
  public AVeryLongInterfaceName
      |BVeryLongInterfaceName
      |CVeryLongInterfaceName
      |DVeryLongInterfaceName
      |EVeryLongInterfaceName $value;
}

// phpcs:set Jumbo.TypeHints.CompoundType indent 4
