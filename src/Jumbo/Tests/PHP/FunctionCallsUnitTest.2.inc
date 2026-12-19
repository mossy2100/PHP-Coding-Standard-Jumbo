<?php

namespace Vendor;

use function Other\sizeof;
use function intval;

function strlen(string $a): int
{
    return 0;
}

// Imported from elsewhere, and declared here: not PHP's.
$a = sizeof($x);
$b = strlen($s) === 0;

// A global function imported as itself, and a fully qualified call: PHP's.
$c = intval($x);
$d = \strlen($s) === 0;

// A string callable becomes a fully qualified call in a namespace.
call_user_func('foo', $a);

// Without php_version set, the project may run on PHP before 8.5, so array_first() isn't required.
$e = $list[array_key_first($list)];

// A new name that's imported from elsewhere gets a leading backslash, and one that's declared here does too.
use function Other\count;
$f = key_exists('a', $x);
$g = is_integer(join(',', $x));
$h = user_error('a');
use function Other\implode as is_int;

function trigger_error(string $a): void
{
    // This would call itself.
    user_error($a);
}

class A
{
    public function trigger_error(string $a): void
    {
        user_error($a);
    }
}
