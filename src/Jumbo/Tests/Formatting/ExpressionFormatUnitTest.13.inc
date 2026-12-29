<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions true
// Braces are required.
// Invalid: missing braces are reported alone, and with a string expression that isn't the fewest strings.
$a = "Hi $name";
$a = "Hi $name" . ', welcome';
$a = foo("Hi $name")
    . bar();
// Invalid: a variable with a key, next to a brace.
$a = "{" . "$row[id]" . '}';

// phpcs:set Jumbo.Formatting.ExpressionFormat requireBracesForInterpolatedVariables false
// Braces only where they're needed.
// Valid: a variable that needs its braces, or has none.
$a = "{$size}px, {$row}[0], {$a}->b, {$a}?->b, {$a->b}s, {{$a}}";
$a = "{$a->b->c}, {$a->b()}, {$row['a b']}, {$row['01']}, {$row[01]}, {$row['a']['b']}, {$row[$a->b]}, {$$name}";
$a = "Hi $name, $user->age, $user?->age, $row[id], $row[0], $row[$key]";
// Invalid: braces that aren't needed.
$a = "Hi {$name}, {$user->age}. {$user?->age}-{$row['id']}s {$row["id"]} {$row[0]} {$row[-1]} {$row[$key]}";
$a = "{$a}{$b} {$a}-> {$a}-size {$a->b}[0] \${$a}";
$a = <<<EOT
    Heredoc {$name} and {$size}px
    EOT;
// Invalid: joined with only the braces that are needed.
$a = 'Hi ' . $name;
$a = $size . 'px';
$a = 'Key ' . $row['id'] . 's';
$a = 'Cost $' . $a . 's';
$a = "Cost $" . $a . 's';
$a = 'Cannot read ' . $class . '?->size';
$a = 'City: ' . $user->address->city;
$a = "Old ${name}";

// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces false
// Variables already in a string are left as they are, and one that's joined gets braces only if it needs them.
$a = "Hi {$name} and $name";
$a = "Hi {$name} and $name, " . $name . ', ' . $size . 'px';
// phpcs:set Jumbo.Formatting.ExpressionFormat requireBracesForInterpolatedVariables true
// The same, but one that's joined always gets braces.
$a = "Hi {$name} and $name";
$a = "Hi {$name} and $name, " . $name . ', ' . $size . 'px';
$a = "{" . "$row[id]" . '}';
// phpcs:set Jumbo.Formatting.ExpressionFormat checkInterpolatedVariablesBraces true
// phpcs:set Jumbo.Formatting.ExpressionFormat reflowStringExpressions false
