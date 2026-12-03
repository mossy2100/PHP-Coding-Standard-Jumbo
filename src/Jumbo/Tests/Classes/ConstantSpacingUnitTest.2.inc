<?php
// phpcs:set Jumbo.Classes.ConstantSpacing allowGroups false

class Example
{
    /**
     * Two constants that share a docblock.
     */
    public const A = 1;
    public const B = 2;
}
// phpcs:set Jumbo.Classes.ConstantSpacing allowGroups true

// With allowGroups on, the default, they may be grouped.
class Grouped
{
    /**
     * Two constants that share a docblock.
     */
    public const A = 1;
    public const B = 2;
}
