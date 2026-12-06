<?php

// White space between a closing tag and a later opening tag is markup, as it's output, so the closing tags may stay.
echo $a ?>

<?= $b ?>
<?= $c ?>
 <?php echo $d ?>
