<?php declare(strict_types=1) ?>
<?php

declare(ticks=1);

/**
 * A template.
 */

namespace Vendor\Package;

use function Foo\baz;

use Foo\Bar;

?>
<html>
<p><?= Bar::NAME, baz() ?></p>
</html>
