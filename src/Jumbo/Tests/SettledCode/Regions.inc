<?php

declare(strict_types=1);

namespace App;

final class Basket
{
    #region Traits

    use HasItems;

    #endregion
}

$prices = [
    #region Fruit
    'apple' => 1,
    'pear' => 2,
    #endregion
];

// region names are in the settings, and must be unique.
$names = loadNames($prices);

load(
    #region In a call
    $names,
    #endregion
);
