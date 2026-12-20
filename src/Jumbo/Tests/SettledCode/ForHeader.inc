<?php

declare(strict_types=1);

for (
    $i = 0; $i < 10 // The limit.
    ; $i++
) {
    run($i);
}

{
    run(1);
}
while (next($b)) run(2);

if ($a > 1) {
    run(3);
} else // Why.
{
    run(4);
}
