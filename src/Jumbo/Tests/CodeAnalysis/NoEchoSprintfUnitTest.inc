<?php

use function App\Html\vsprintf;

echo sprintf('%d items', $count);
echo \sprintf('%d items', $count);
echo \vsprintf('%d items', $counts);

// Valid: an imported function that isn't PHP's, and a longer expression.
echo vsprintf('%d items', $counts);
echo sprintf('%d items', $count) . '.';
