<?php
// phpcs:set Jumbo.Classes.TraitUseLayout indent 2

// With the indent set to 2, a conflict resolution block's statements are indented 2.
class TraitsTwo
{
  use A, B { A::foo insteadof B;
  }
}

// phpcs:set Jumbo.Classes.TraitUseLayout indent 4
