<?php

// Valid.
$a = $values[$name];
$a = "Total: {$total}";
$a = "Total: $total and {$row['key']}";
$a = "Old ${name} and ${name['key']}";
$a = "Escaped: \$\$name";
$a = 'Single: {$$name}';

// Invalid: in code.
$a = $$name;
$a = ${'na' . 'me'};

// Invalid: in a string, and in a heredoc.
$a = "Total: {$$name}";
$a = "Total: {${'name'}}";
$a = "Total: ${$name}";
$a = "Total: ${'na' . 'me'}";
$a = <<<EOT
    Total: {$$name}
    EOT;
$a = "Two: {$$first} and {$$second}";
