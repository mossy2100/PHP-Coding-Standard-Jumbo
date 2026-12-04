<?php

// phpcs:set Jumbo.Classes.RequireMultiLineMethodSignature maxLineLength 40

class Example
{
    // 40 characters: fits.
    public function fits(int $aaaaaaaaa)
    {
    }

    // 41 characters: split.
    public function split(int $aaaaaaaaa)
    {
    }
}

// phpcs:set Jumbo.Classes.RequireMultiLineMethodSignature maxLineLength 120
