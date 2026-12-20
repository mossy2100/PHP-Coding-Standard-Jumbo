<?php

declare(strict_types=1);

namespace Vendor\Package;

use DateTimeImmutable;

// Two blank lines after a comment.


if (!function_exists('greet')) {

    /**
     * Greets someone.
     */
    function greet(string $name): string
    {
        return "Hello {$name}"; // With a name.


    }

}

$name = 'count';
$batch = new Batch();
$batch->{$name} ++;
$class = DateTimeImmutable::class;
$date = new($class)();
$year = DateTimeImmutable // The clock.
    ::createFromFormat('Y', '2026');

/**
 * A batch of names.
 */
final class Batch
{
    /**
     * Creates a batch.
     *
     * @param list<string> $names The names.
     * @param int $count How many there are.
     */
    public function __construct(
        /**
         * The names to batch.
         *
         * @var list<string>
         */

        public array $names = [],
        public int $count = 0,
    ) {}
}
