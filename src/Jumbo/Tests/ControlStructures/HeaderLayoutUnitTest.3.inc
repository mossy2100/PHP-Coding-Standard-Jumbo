<?php
// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 40

// A header too long for its line, whose array doesn't fit on a line of its own either, hugs the array.
foreach ([$alphaValue, $betaValue, $gammaValue] as $value) {
    run();
}

$result = match ([$alphaValue, $betaValue, $gammaValue]) {
    default => 'other',
};

// One that starts a longer expression too.
foreach ([$alphaValue, $betaValue, $gammaValue] + $more as $value) {
    run();
}

// An array that fits on a line of its own goes there.
foreach ([$alpha, $beta, $gamma, $delta] as $value) {
    run();
}

// phpcs:set Jumbo.ControlStructures.HeaderLayout maxLineLength 120
