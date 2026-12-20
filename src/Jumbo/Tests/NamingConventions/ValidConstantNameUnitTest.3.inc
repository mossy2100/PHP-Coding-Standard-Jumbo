<?php

namespace App;

use function Lib\Settings\define;

// The function imported above, which doesn't declare a constant.
define('cache_dir', '/tmp/cache');
$settings->define('cache_dir', '/tmp/cache');

// PHP's own function.
\define('cache_dir', '/tmp/cache');
