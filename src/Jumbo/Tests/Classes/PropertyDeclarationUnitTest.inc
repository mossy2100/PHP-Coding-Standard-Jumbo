<?php

// Valid.
class Valid
{
    final protected private(set) string $name;

    public /* Why. */ static int $count = 0;
}

// The modifiers out of order, which isn't fixed with a comment between them.
class Order
{
    static public int $total = 0;

    static /* Shared. */ public int $size = 1;

    static // Shared.
    public int $width = 1;

    // The space before the name is still fixed.
    readonly /* Why. */ private int  $height;
}
