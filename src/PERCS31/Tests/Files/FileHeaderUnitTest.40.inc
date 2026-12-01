<?php

declare(strict_types=1);

namespace Vendor\Package;

use Vendor\Other\Foo;

// The helpers.
use function Vendor\Other\helper;
/** @phpstan-ignore-next-line */
use function Vendor\Other\legacy;

/** @psalm-suppress MixedAssignment */
$a = helper(Foo::class);
