<?php
// phpcs:set Jumbo.Classes.PropertyHooks indent 2

// With the indent set to 2, a hook in a list over several lines is indented 2, and its body 2 more.
class HooksTwo
{
  public string $name { get { return 'a'; }
  }
}

// phpcs:set Jumbo.Classes.PropertyHooks indent 4
