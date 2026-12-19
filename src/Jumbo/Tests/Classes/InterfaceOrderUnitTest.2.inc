<?php
// phpcs:set Jumbo.Classes.InterfaceOrder orderby full

// Valid by the full names, and out of order.
class Ordered implements App\Zebra, \Core\Aardvark {}

class Unordered implements \Core\Aardvark, App\Zebra {}

// phpcs:set Jumbo.Classes.InterfaceOrder orderby name
