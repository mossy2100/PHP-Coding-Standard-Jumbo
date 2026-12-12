<?php

// The parent's BodyOnNextLine codes report code on a label's line, and a blank line straight after a label.
// A comment on a label's line is allowed.
// The Jumbo ruleset uses these codes, as that blank line is an extra rule.

switch ($a) {
    case 1:

        foo();
        break;
    case 2:


        foo();
        break;
    case 3:

        // Comment.
        foo();
        break;
    case 4:

    case 5:
        foo();

        break;
    case 6:
        // Comment.

        foo();
        break;
    default:

        break;
}
