<?php

declare(strict_types=1);

namespace App;

final class User
{
    private string $name = '';

    /**
     * Sets the name.
     *
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Sets the first name.
     *
     * @return \App\User
     */
    #[Pure]
    public function setFirst(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}

/**
 * Print the totals.
 *
 * @param array< string,int > $totals The totals, as "a,b".
 * @param list<array<string,int>>|int $sizes The sizes.
 * @throws \DomainException|\LengthException If there are none.
 */
function printTotals(array $totals, int|array $sizes): void
{
    if ($totals === []) {
        throw new \DomainException('There are no totals.');
    }

    throw new \LengthException("There are too many: {$sizes}.");
}
