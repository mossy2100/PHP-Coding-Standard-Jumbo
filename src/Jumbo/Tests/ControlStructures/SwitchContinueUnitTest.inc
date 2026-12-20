<?php

// === VALID ===

foreach ($a as $b) {
    switch ($b) {
        case 1:
            continue 2;
        case 2:
            foreach ($c as $d) {
                if ($d) {
                    continue;
                }
            }

            break;
        case 3:
            $e = function () use ($c) {
                foreach ($c as $d) {
                    continue;
                }
            };
            break;
        case 4:
            // Checked once Jumbo.ControlStructures.InlineControlStructure has added the loop's braces.
            foreach ($c as $d) if ($d) { continue; }

            break;
        default:
            break;
    }

    continue;
}

// === INVALID ===

foreach ($a as $b) {
    switch ($b) {
        case 1:
            continue;
        case 2:
            if ($b > $c) {
                continue;
            } else {
                continue 1;
            }
        case 3:
            try {
                run();
            } catch (Exception) {
                continue;
            } finally {
                while (next($c));
                continue;
            }
        case 4:
            foreach ($c as $d) {
                switch ($d) {
                    case 1:
                        continue 3;
                    default:
                        continue 2;
                }
            }

            switch ($c) {
                default:
                    if ($d) continue 2;
            }
    }
}
