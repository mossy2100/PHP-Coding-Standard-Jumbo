<?php

// A closing tag after a colon, a brace or a semicolon needs no semicolon. One after a closure's brace does.
if ($a): ?>
<?= $b ?>
<?php endif ?>
<?php foreach ($list as $item) { ?>
<?= $item ?>
<?php } ?>
<?php $f = function () { return 1; } ?>
<?php echo $f() // A comment before the closing tag keeps its place.
?>
<?php echo $g; // And so does one on the tag's line. ?>
<?php ?>
<?php
    echo $h;
    ?>
<?php echo $i;
