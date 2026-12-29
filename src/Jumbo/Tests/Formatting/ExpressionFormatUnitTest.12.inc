<?php

// Valid: every variable in braces, or no variables.
$a = "Hi {$name}";
$a = "City: {$user->address->city}, key {$row['id']}, call {$obj->get()}";
$a = 'Single $quoted';
$a = "Escaped \$price and {$total}";
$a = "Variable {${$name}}";
$a = <<<'NOW'
    Nowdoc $name
    NOW;
$a = <<<EOT
    Heredoc {$name}
    EOT;

// Invalid: a variable without braces.
$a = "Hi $name";
$a = "Age $user->age and $user?->nickname";
$a = "Index $row[0], key $row[id], variable key $row[$key], last $row[-1]";
$a = "Mixed {$a} and $b";
$a = "Escaped \$price and $total";
$a = "Line one $first
line two $second";
$a = <<<EOT
    Heredoc $name
    and {$done} and $user->age
    EOT;
$a = "Keys that are strings: $row[01] and $row[-0]";

// Valid: a string that's just a variable, where it isn't converted to a string anyway.
$a = "{$b}";
foo("{$b}");
$a = ["{$b}", 'x'];
$a = $c ? "{$b}" : 'x';
$a = $x + "{$b}";
$a = (int) "{$b}";
$a = "{$b}"[0];
$a = "{$b}"::create();
// An operand of `.` is only joined to the strings beside it, with reflowStringExpressions on.
$a = 'Hi ' . "{$name}";
$a = "{$user->name}" . '!';
$a .= "{$b}" . 'c';
echo "{$b}" . 'c';
$s .= "{$b}" ?: 'x';
echo foo("{$b}"), 'x';
echo "{$b}" ?: 'x';
$a = match ($x) {
    1, "{$b}", 3 => 'y',
    default => 'n',
};
$a = <<<EOT
    {$b}
    EOT;

// Invalid: a string that's just a variable, where it's converted to a string anyway.
$s .= "{$b}";
$s .= "$row[id]";
$s .= "$row[01]";
$s .= "$user?->age";
$s .= "{$obj->get()}";
echo "{$b}";
echo 'x', "{$b}", 'y';
print "{$b}";
echo match ($x) {
    default => 1,
}, "{$b}";
?>
<?= "{$b}" ?>
<?= 'x', "$b" ?>
<?php

// Each check turned off.
// phpcs:set Jumbo.Formatting.ExpressionFormat removeUnnecessaryQuotes false
$a .= "$name";
// phpcs:set Jumbo.Formatting.ExpressionFormat removeUnnecessaryQuotes true
// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces false
$a = "Hi $name";
$a .= "$name";
// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces true

// ${...}: a name, a name with a key, a variable variable, an expression, in a heredoc, and with another variable.
$a = "Old ${name}";
$a = "Old ${name['key']}";
$a = "Old ${$name}";
$a = "Old ${'na' . 'me'}";
$a = <<<EOT
    Heredoc ${name}
    EOT;
$a = "Old ${name} and $other";
// A tab in the string is kept.
$a = "Name:	$name";
$a = <<<EOT
    x	$name
    EOT;
// A `$` before a variable is escaped, as `${` starts a variable variable.
$a = "Cost $$name, \$$name, \\$$name, and $${name}";
$a = <<<EOT
    Cost $$name
    EOT;
