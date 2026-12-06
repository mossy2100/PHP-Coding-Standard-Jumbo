<?php declare(strict_types=1) ?>
<?php

// Imports in a later PHP block, after a namespace: the parent's checks run.

namespace Vendor\Package;

use Vendor\Other\Alpha;
use Vendor\Other\Unused;

?>
<p><?= Alpha::A ?></p>
