<?php

declare(strict_types=1);

namespace Example;

use ArrayIterator;
use Countable;
use Example\Text\Formatter;
use IteratorAggregate;
use JsonSerializable;
use Stringable;

/**
 * Laid out for a line length of 80, which every sniff that uses one reads.
 */
final class JumboLineLength80 implements
    Countable,
    IteratorAggregate,
    JsonSerializable,
    Stringable
{
    /**
     * The totals, by report name.
     *
     * @var array<string, int>
     */
    private array $totals = [];

    /**
     * Create the example.
     *
     * @param Formatter $formatter The formatter.
     */
    public function __construct(private Formatter $formatter) {}

    /**
     * Add a total, with lines too long for 80 characters.
     *
     * @param string $reportName The report's name.
     * @param int $firstValueToAdd The first value.
     * @param int $secondValueToAdd The second value.
     */
    public function add(
        string $reportName,
        int $firstValueToAdd,
        int $secondValueToAdd,
    ): void {
        if (
            $firstValueToAdd > 0 && $secondValueToAdd > 0
            && !isset($this->totals[$reportName])
        ) {
            $this->totals[$reportName]
                = $firstValueToAdd * $secondValueToAdd + $firstValueToAdd;
        }

        /**
         * @var array<string, int> $known The totals already known, by report.
         */
        $known = $this->totals;
        $this
            ->formatter
            ->write(
                $reportName,
                (string) $known[$reportName],
                'and a suffix too',
            );
    }

    /**
     * Count the totals.
     *
     * @return int The number of totals.
     */
    public function count(): int
    {
        return count($this->totals);
    }

    /**
     * The totals, to iterate over.
     *
     * @return ArrayIterator<string, int> The totals.
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->totals);
    }

    /**
     * The totals, for JSON.
     *
     * @return array<string, int> The totals.
     */
    public function jsonSerialize(): array
    {
        return $this->totals;
    }

    /**
     * The totals, as text.
     *
     * @return string The totals.
     */
    public function __toString(): string
    {
        return implode(
            ', ',
            array_map(
                static fn(int $total): string => (string) $total,
                $this->totals,
            ),
        );
    }
}
