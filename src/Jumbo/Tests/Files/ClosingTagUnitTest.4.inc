<?php

// A closing tag with white space before the next opening tag is reported, not fixed, as the white space is output.
echo $a ?>

<?= $b ?>
<?= $c ?>
 <?php echo $d ?>
