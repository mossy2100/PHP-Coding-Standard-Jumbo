<?php

namespace App;

use Countable;
use Stringable;
use Traversable;
use Unused;

// A class named in a set hook's parameter type is used, before or between the other types.
class Holder
{
    public int|string $value {
        set(string|Stringable|int $value) {
            $this->value = (string) $value;
        }
    }

    public int $count {
        set(Countable|array $value) {
            $this->count = count($value);
        }
    }

    public ?iterable $items {
        set(?Traversable $value) {
            $this->items = $value;
        }
    }
}
