<?php

// phpcs:set Jumbo.Formatting.ExpressionFormat strict true
// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 60

// Valid: an empty body has its real length.
register_shutdown_function(static function (): void {});
$handlers = [static function (): void {}, new class {}];

// Valid: a goto label on a line of its own.
end:
stop();

// Valid: a promoted property's hook stays on one line.
class User
{
    public function __construct(
        public string $name { set => normaliseName($value, $this->normaliserOptions); },
    ) {}
}

// Invalid: split outside a throw first, and an empty body joined.
$customer = $this->findCustomer($region, $name) ?? throw new NotFoundException($region);
register_shutdown_function(
    static function (): void {},
);

// A condition split at an operator other than && or ||, then a && operand split at one: each line is indented once
// past the line with the (, as with && and ||.
if (
    $theFirstValueOfAll + $theSecondValueOfAll > $theMaximumValueAllowed
) {
    run();
}
if (
    $theFirstValue
    && $theSecondValueOfAll + $theThirdValueOfAll > $theMaximumValueAllowed
) {
    run();
}

// phpcs:set Jumbo.Formatting.ExpressionFormat maxLineLength 120
// phpcs:set Jumbo.Formatting.ExpressionFormat strict false
