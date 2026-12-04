<?php

declare(strict_types=1);

namespace Vendor\Package;

use Vendor\Attributes\Flag;

/**
 * A constant's docblock, after the imports.
 */
const LIMIT = 10;

/**
 * Another, with an attribute.
 */
#[Flag]
const OTHER = 20;
