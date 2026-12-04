<?php
// phpcs:set Jumbo.Strings.HeredocLayout indent 2

// With the indent set to 2, a heredoc's body and closing marker are indented 2 past the line it starts on.
function heredocTwo(): string
{
  return <<<EOT
      text
      EOT;
}

// phpcs:set Jumbo.Strings.HeredocLayout indent 4
