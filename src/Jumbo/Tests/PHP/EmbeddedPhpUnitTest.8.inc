<?php // phpcs:set Jumbo.PHP.EmbeddedPhp indent 2 ?>
<?php // With the indent set to 2, code after markup on the opening tag's line is indented 2 past it. ?>
<div>
  <p><?php
      echo 'a';
  ?></p>
</div>
<?php // And an opening tag may be indented no more than 2 past the line before it. ?>
<div>
    <?php
    echo 'b';
    ?>
</div>
<?php // phpcs:set Jumbo.PHP.EmbeddedPhp indent 4 ?>
