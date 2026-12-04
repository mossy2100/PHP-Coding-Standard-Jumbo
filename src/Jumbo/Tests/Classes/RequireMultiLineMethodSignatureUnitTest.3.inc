<?php

// phpcs:set Jumbo.Classes.RequireMultiLineMethodSignature minParametersCount 2

class Example
{
    // One parameter: left alone, however long.
    public function one(string $aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa): void
    {
    }

    // Two parameters: split, however short.
    public function two(int $a, int $b)
    {
    }
}

// phpcs:set Jumbo.Classes.RequireMultiLineMethodSignature minParametersCount null
