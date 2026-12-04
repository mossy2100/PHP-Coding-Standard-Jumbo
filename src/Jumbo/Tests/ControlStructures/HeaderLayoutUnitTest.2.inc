<?php
// phpcs:set Jumbo.ControlStructures.HeaderLayout indent 2
// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 40

// With the indent set to 2, a split header's condition is indented 2.
function headerTwo(): void
{
  if ($firstCondition && $secondCondition) {
    run();
  }
}

// phpcs:set Jumbo.ControlStructures.HeaderLayout indent 4
// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 120
