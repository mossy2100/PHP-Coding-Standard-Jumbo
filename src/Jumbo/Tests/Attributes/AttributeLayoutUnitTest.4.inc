<?php
// phpcs:set Jumbo.Attributes.AttributeLayout indent 2

// With the indent set to 2, a closure put in parentheses, or already in them, is indented 2.
$added = #[A] #[B] static fn($x) => $x;
$deep = (
    #[A]
    static fn($x) => $x
);

// phpcs:set Jumbo.Attributes.AttributeLayout indent 4
