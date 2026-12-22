<?php

// === VALID ===

switch ($a) {
    case 1:
        foo();
        break;
    default:
        bar();
        break;
}

switch ($a) {
    case 1:
        return 1;
    case 2:
    case 3:
}

switch ($a) {
    case 1:
        if ($b) {
            return 1;
        } else {
            throw new Exception();
        }
}

switch ($a) {
    default:
        // Nothing to do.
}

switch (true) {
    case (
        $a
        && $b
    ):
        foo();
        break;
    case ($a
        && $b
    ):
        exit(1);
}

switch ($a) {
    case 1:
        switch ($b) {
            case 2:
                return 2;
        }

        break;
}

// === INVALID ===

switch ($a) {
    case 1:
        foo();
        break;
    default:
        bar();
}

switch ($a) {
    case 1:
        foo();
}

switch ($a) {
    case 1:
        if ($b) {
            return 1;
        }
}

switch ($a) {
    default:
        bar(); }

switch (true) {
    case ($a
        && $b):
        foo();
        break;
    case ($a
        && $b    ):
        foo();
        break;
    case $isAdministratorWithFullAccessToEverything
        && $hasConfirmedTheirIdentityWithASecondFactorAuthenticationDeviceRecently:
        foo();
        break;
    case $a
        && $b /* Both. */:
        foo();
        break;
    case ($a
        && $b /* Both. */):
        foo();
        break;
}

// === DEFAULT BEFORE ANOTHER CASE, VALID ===

switch ($a) {
    default:
    case 1:
        foo();
        break;
}

switch ($a) {
    default:
        bar();
        break;
    case 1:
        foo();
        break;
}

switch ($a) {
    default:
        return 1;
    case 1:
        foo();
        break;
}

switch ($a) {
    default:
        bar();
        // No break.
    case 1:
        foo();
        break;
}

switch ($a) {
    default:
        if ($b) {
            return 1;
        } else {
            return 2;
        }
    case 1:
        foo();
        break;
}

// === DEFAULT BEFORE ANOTHER CASE, INVALID ===

switch ($a) {
    default:
        bar();
    case 1:
        foo();
        break;
}

switch ($a) {
    case 1:
        foo();
        break;
    default:
        if ($b) {
            return 1;
        }
    case 2:
        foo();
        break;
}

switch ($a) {
    case 1:
        switch ($b) {
            default:
                bar();
            case 2:
                foo();
                break;
        }

        break;
}

// A split condition: the first condition on the next line, and each line indented.
switch ($a) {
    case (
        $b
        && $c
    ):
        break;
    case (
            $b
            && $c
    ):
        break;
    case ( // A comment.
        $b

        && $c
    ):
        break;
    case (
        // A comment.
        foo(
            1,
        )
    ):
        break;
    case (
        $b === 'x
y'
        && $c
    ):
        break;
}

switch ($a) {
    case ($b
        && $c
    ):
        break;
    case ( $b
        && $c
    ):
        break;
    case (/* A comment. */ $b
        && $c
    ):
        break;
    case (
    $b
    && $c
    ):
        break;
}

if ($a) {
    switch ($b) {
        case (
        $c
        && $d
        ):
            break;
    }
}

// The closing parenthesis of a split condition: too far, and too little, which is left to ScopeIndent.
switch (true) {
    case (
        $a === 10
        && $b === 20
        ):
        break;
    case (
        $a === 30
        && $b === 40
):
        break;
}

// A condition on one line that fits on the case line isn't multi-line, so it's joined, not wrapped: after a line break,
// before one, and between two. One too long for the case line is wrapped.
switch ($a) {
    case
        0:
        break;
    case 1
        :
        break;
    case
        2
        :
        break;
    case
        $someLongConditionNameNumber0 || $someLongConditionNameNumber1 || $someLongConditionNameNumber2 || $someLongConditionNameNumber3 || $someLongConditionNameNumber4:
        break;
}

// A comment between case and its condition: not fixable, as it would be left before the parenthesis, on the case line.
switch ($a) {
    case // Why.
        4:
        break;
    case /* Why. */
        $b
        && $c:
        break;
}

// A throw or exit in an expression doesn't end a case.
switch ($size) {
    case 1:
        $label = $name ?? throw new InvalidArgumentException('No name.');
    case 2:
        $ready || exit();
    case 3:
        $label = $name ?? throw new InvalidArgumentException('No name.');
        break;
    case 4:
        $ready || exit();
}

// A match in a condition: split with no parentheses, then a fall-through, and a valid one.
switch ($b) {
    case match ($size) {
        1 => 'a',
        default => 'b',
    }:
        run();
    case (
        match ($size) {
            1 => 'a',
            default => 'b',
        }
    ):
        run();
        break;
    case (static fn(int $a): int => $a * 2)(4):
        run();
        break;
}

// A nested switch's own break doesn't end the outer case: with a fall-through, and in the last case.
switch ($a) {
    case 1:
        switch ($b) {
            case 2:
                run();
                break;
            default:
                stop();
                continue;
        }
    case 3:
        switch ($b) {
            case 2:
                run();
                break 1;
            default:
                return;
        }
}

// A nested switch that always leaves the outer one, two levels deep in the last case.
switch ($a) {
    case 1:
        switch ($b) {
            case 2:
                run();
                break 2;
            default:
                return;
        }
    case 3:
        switch ($b) {
            case 2:
                throw new LogicException();
            default:
                switch ($c) {
                    case 4:
                        continue 3;
                    default:
                        break 3;
                }
        }
}

// A nested switch two levels deep whose break only leaves one of them.
switch ($a) {
    case 1:
        switch ($b) {
            default:
                switch ($c) {
                    default:
                        break 2;
                }
        }
    case 3:
        break;
}

// Left to Jumbo.Formatting.RequireSingleLineStatement: a condition over several lines that fits once joined.
switch (true) {
    case $a
        && $b:
        foo();
        break;
}
