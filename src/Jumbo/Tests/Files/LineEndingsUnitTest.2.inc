<?php

// A CRLF on a line after an LF first line, wherever it is.
$a = 1;
// A comment.
/**
 * A docblock.
 */
function a(): void {}
$b = 'x
y';
$c = "x
y";
$d = <<<EOT
    $a
    EOT;
$e = <<<'EOT'
    x
    EOT;
?>
<p>Markup</p>
<?php

$f = 2;

// In a value, a CR is escaped: in the middle of a heredoc and of a nowdoc, which becomes a heredoc, in a single-
// quoted string, which becomes double-quoted, alone in a string, and after a backslash.
$g = <<<EOT
    x
    $f
    EOT;
$h = <<<'EOT'
    $x \ "y"
    z
    EOT;
$k = 'a $b \\ \' "c"
d';
$i = "lonecr";
$j = "p\
q";

// In an interpolated expression, a CR is code, but a string there is a value again.
$l = "<{$a
['k']}>";
$m = "{$a['xy']}";

// A CR alone in code is a line break, which ends a comment.
// Note.$n = 1;
$o =2;

// A CR alone in a heredoc's value is a line break, so when it's escaped, the next line's indent goes with it.
$p = <<<EOT
    one    two
    EOT;
