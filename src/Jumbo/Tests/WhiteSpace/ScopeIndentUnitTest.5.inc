<?php if ($a) { ?>
<p>A tag level with the markup around it, in a scope that an earlier tag opened, isn't moved.</p>
<?php run(); ?>
<?php } ?>
<?php switch ($size) { ?>
<?php case 1: ?>
<p>White space before the first case would be a parse error.</p>
<?php break; ?>
<?php } ?>
<?php foreach ($users as $user) if ($user) { ?>
<p>b</p>
<?php } ?>
<?php if ($a) { ?>
<p>The code in a block is measured from its tag.</p>
<?php
run();
?>
  <?php
  run();
  ?>
<?php } ?>
<?php foreach ($users as $user) {
if ($user) { ?>
<p>The tag isn't moved with the scope it's in.</p>
<?php }
} ?>
