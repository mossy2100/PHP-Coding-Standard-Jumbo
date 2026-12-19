<?php

// die and print: reported, apart from a print whose value is used, and exit.
die('Stopped');
DIE;
print 'Hello';
$h = print 'x';
exit(1);
// After a label, print is a statement too.
switch ($a) {
    case 1:
        print 'One';
        break;
}
