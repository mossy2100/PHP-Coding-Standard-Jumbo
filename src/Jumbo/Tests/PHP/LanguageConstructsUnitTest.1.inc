<?php

// print: reported, apart from one whose value is used.
print 'Hello';
$h = print 'x';
print $h or exit('Nothing to print.');
print ($h or $i);
// After a label, print is a statement too.
switch ($a) {
    case 1:
        print 'One';
        break;
}
