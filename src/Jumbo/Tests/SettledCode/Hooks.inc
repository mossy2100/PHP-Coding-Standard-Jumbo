<?php

declare(strict_types=1);

final class Hooks
{
    public string $name { get => 'a'; set => trim($value); }

    /**
     * The first.
     */
    public string $first = 'b';

    public string $second {
        get => 'a';
    }

            /**
             * The third.
             */
    public string $third {
        get {
            return 'a';
        }

                // Trimmed.
        set => trim($value);
    }

        // The fourth.
    public string $fourth = 'b';
}
