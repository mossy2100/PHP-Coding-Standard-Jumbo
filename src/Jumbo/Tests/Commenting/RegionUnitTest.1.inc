<?php

// === VALID ===

#region Constants

const A = 1;

#endregion

class Basket
{
    #region Static methods

    public static function empty(): self
    {
        return new self();
    }

    #region Nested

    public int $a = 0;

    #endregion

    #endregion
}

// Region lookups, an ordinary comment.

// regional prices, an ordinary comment.

$a = 1; // region after code, an ordinary comment.

// === INVALID ===

// region Lower case after slashes

//region

# region Spaced

#Region Upper case

#region	Tab before the description

#region  Two spaces before the description

#ENDREGION

#endregion   

#endregion

#endregion

#endregion

#endregion
