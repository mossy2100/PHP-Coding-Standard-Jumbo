<?php

#endregion

function foo(): void
{
    #region In a function

    $a = 1;

    #endregion
}

$f = function (): void {
    #region In a closure

    #endregion
};

$o = new class {
    #region In an anonymous class

    #endregion
};

class Item
{
    public int $price {
        get {
            #region In a hook

            return 1;

            #endregion
        }
    }

    public const array LIST = [
        #region In an array

        1,

        #endregion
    ];
}

#region Opened in the file

class Split
{
    #endregion
}

class Basket
{
    #region Traits

    use HasItems;

    #endregion

    #region A region with an ordinary comment in it

    // region names are in the settings, and must be unique.
    public int $a = 0;

    #endregion
}

// region names are in the settings, and must be unique.
$names = loadNames(
    #region In a call
    $a,
    #endregion
);

#region Never closed
