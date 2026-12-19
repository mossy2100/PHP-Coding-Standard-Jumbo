<?php

// Tabs in the text are kept, after a word and at the start of a line.
$row = <<<'TSV'
id	name
1	Alice
TSV;

$makefile = <<<EOT
all:
	build {$target}	now
EOT;

// Indented with tabs, so the marker's tabs go, and the text's stay.
$tabs = <<<'EOT'
		id	name
			indented
		EOT;

// Lines of only white space: the text of the first is a tab, of the second is nothing.
$blank = <<<'EOT'
        id
        	
      
        EOT;
