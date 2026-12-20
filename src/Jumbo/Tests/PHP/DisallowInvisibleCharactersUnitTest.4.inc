<?php

// A named argument, a label, and a shell command: reported, not fixed.
resize(width: 1, wid​th: 2);
goto e​nd;
e​nd:
$files = `ls -l {$path}`;

// After a heredoc's marker at the start of a line, an escape would end the heredoc: reported, not fixed.
$a = <<<TXT
    TXT files are plain text.
    TXT;

// Valid: the joiners and tag characters in an emoji, a flag, and a word, in a comment, strings, and markup.
// Thanks to the 👩‍💻 team in 🏴󠁧󠁢󠁥󠁮󠁧󠁿, and می‌خواهم.
$b = '👩‍💻';
$b = "{$a} 🏴󠁧󠁢󠁥󠁮󠁧󠁿";
$b = <<<'TXT'
    می‌خواهم
    TXT;

// A joiner in a name, and beside a character that's fixed.
$wid‍th = 1;
$b = "$wid‍th";
$b = '👩‍💻 x';
?>
<p>👩‍💻</p>
