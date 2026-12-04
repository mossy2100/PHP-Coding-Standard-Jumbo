<?php

// Valid: every declared name is in ASCII. A name that's only used, such as a vendor's, isn't checked.
namespace Vendor\Package;

use Foo\Bär as Bar;
use function Foo\läuft as run;

echo namespace\run(), vendorFunctionÉ(), \Vendor\Café\LIMIT, $object->propriétéÉ, Klasse::$statiqueÉ;
