<?php
// phpcs:set Jumbo.PHP.DisallowInvisibleCharacters allowTabs true

// A tab outside a string is allowed, but not one in a string.
	$a = 1;	// Aligned.
$b = "tab	here";
// A heredoc's indent is code, so a tab there is allowed, but not one after it, in the value.
	$c = <<<TXT
		first
			second
		TXT;

?>
<ul>
	<li><?= $a ?></li>
</ul>
<?php

// phpcs:set Jumbo.PHP.DisallowInvisibleCharacters allowTabs false
