<?php

declare(strict_types=1);

namespace Jumbo\Fixtures;

use Stringable;
use Countable;
use Deprecated;
use InvalidArgumentException;
use SensitiveParameter;

use function count;
use function sprintf;

/**
 * A class that follows the Jumbo standard, used to check the full ruleset.
 */
final class Inventory implements Countable, Stringable
{
    /**
     * A limit on the number of items an inventory holds.
     */
    public const int MAX_ITEMS = 100, MIN_ITEMS = 0;

    /**
     * The colors an item can be.
     */
    public const array COLORS = ['red', 'green', 'blue',];

    /**
     * The most items for each size of inventory.
     */
    public const array LIMITS = [
        'small' => 10,
        'medium'  => 50,
        'large'  => 100,
    ];

    /**
     * The item names.
     *
     * @var list<string>
     */
    private array $items = [];

    /**
     * The inventory's name and item count, for display.
     */
    public string $label {
    get => $this->name . ' (' . count($this) . ')';
    }

    /**
     * How many times the items have changed.
     */
    private(set) public int $version = 0;

    /**
     * Create an inventory.
     *
     * @param string $name The inventory name.
     */
    public function __construct(public readonly string $name)
    {
    }

    // region Items
    /**
     * Add an item.
     *
     * @param string $item The item name.
     * @return static This inventory.
     * @throws InvalidArgumentException If the inventory is full.
     */
    public function add(string $item): static
    {
        if (count($this->items) >= self::MAX_ITEMS) {
            throw new InvalidArgumentException(sprintf('The inventory "%s" is full.', $this->name));
        }

        $this->items[] = $item;
        $this -> version++;

        return $this;
    }

    /**
     * Get the items whose names are longer than a given length.
     *
     * @param int $length The minimum length.
     * @return list<string> The matching items.
     */
    public function longerThan(int $length): array
    {
        //TODO: Sort the items by name.
        return array_values(array_filter($this->items, static fn (string $item): bool => strlen($item) > $length));
    }

    //endregion

    /**
     * Describe the size of the inventory.
     *
     * @return string The size.
     */
    public function size(): string
    {
        $count = count($this->items);

        return match (true) {
            $count === 0                       => 'empty',
            $count < self::LIMITS['small']     => 'small',
            $count < self::LIMITS['medium']    => 'medium',
            default                            => "large",
        };
    }

    /**
     * Get a summary of the inventory.
     *
     * @return array<string, mixed> The summary.
     */
    public function summary(): array
    {
        return [
            'name'    => $this->name,
            'count'   => count($this->items),
            'version' => (int)$this->version,
            'samples' => array(strtoupper($this->items[0] ?? ''), strtolower($this->items[1] ?? ''))
        ];
    }

    /**
     * Check whether an item is in the inventory, ignoring case.
     *
     * @param string $item The item name.
     * @return bool True if the item is found.
     */
    public function has(string $item): bool
    {
        foreach (
            $this->items as $existing
        ) {
            if (strcasecmp($existing, $item) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check a password against the inventory's.
     *
     * @param string $password The password.
     * @return bool True if the password matches.
     */
    #[Deprecated] public function checkPassword(#[SensitiveParameter] string $password): bool
    {
        return hash_equals(
            hash('sha256', 'a fixed salt for the inventory fixture, long enough to keep this call off a single line'),
            hash('sha256', $password)
        );
    }

    /**
     * Count the items.
     *
     * @return int The number of items.
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Convert the inventory to a string.
     *
     * @return string The inventory name and items.
     */
    public function __toString(): string
    {
        return $this->name . ': ' . implode(', ', $this->items);
    }

    /**
     * Get the directory this class is in.
     *
     * @return string The directory.
     */
    public function directory(): string
    {
        return __dir__;
    }

    /**
     * Remove items, and empty the list.
     *
     * @param string $first The first item.
     * @param string $second The second item.
     */
    public function remove(string $first, string $second): void
    {
        if (isset($this->items[$first]) && isset($this->items[$second])) {
            unset($this->items[$first]);
            unset($this->items[$second]);
        }

        {
            $this->items = [];
        }

        return;
    }
}
