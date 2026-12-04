<?php
// phpcs:set Jumbo.Attributes.AttributeLayout indent 2

// With the indent set to 2, attribute blocks and a closure that continue a statement are indented 2.
$continued = #[A]
      #[B]
      static fn($x) => $x;

// phpcs:set Jumbo.Attributes.AttributeLayout indent 4
