<?php

// php_version is 7.4, which has no str_contains(), str_starts_with() or str_ends_with().
$a = strpos($b, $c) !== false;
$a = strncmp($b, $c, strlen($c)) === 0;
$a = substr($b, -strlen('.php')) === '.php';
