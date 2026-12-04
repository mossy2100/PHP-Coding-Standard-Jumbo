<?php

class Example
{
    // 120 characters: fits, so it's left on one line.
    public function fits(string $first, string $sssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss): void
    {
    }

    // 121 characters: split.
    public function tooLong(string $first, string $sssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss): void
    {
    }
}
