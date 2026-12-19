<?php

namespace App;

use Vendor\Sales\Customer;
use Vendor\Sales\Invoice;
use Vendor\Sales\Order;
use Vendor\Sales\Returns;
use Vendor\Sales\Unused;
use https;

/**
 * Prints an invoice. For the numbers, see {@see Order::total()}, or {@link https://example.com the site}.
 */
final class Printer
{
    /**
     * Prints it.
     *
     * @param string $name The name, from {@link Customer}.
     * @param string $type The type, from {@see
     *     Invoice}, or {@see \Vendor\Sales\Unused}.
     * @return string The text, as {@see Returns\Text} has it.
     */
    public function print(string $name, string $type): string
    {
        return $name . $type;
    }
}
