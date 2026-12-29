<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of phpcbf with the full Jumbo ruleset on expressions: that the sniffs which lay them out agree on the result.
 */
#[CoversNothing]
class RulesetExpressionFixerUnitTest extends TestCase
{
    use RunsToolsTrait;

    #region Fixer tests.

    /**
     * Test that a match arm's one condition, wrapped at an operator, goes on one line with its `=>`, and the value is
     * split, with or without a trailing comma.
     */
    public function testWrappedMatchConditionIsLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match (true) {
                $accountBalanceInCents > $creditLimitInCents
                    && $hasOverdueInvoicesOnAccount => 'Blocked until paid at www.example.com/billing/overdue',
                default => 'Open',
            };

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match (true) {
                $accountBalanceInCents > $creditLimitInCents && $hasOverdueInvoicesOnAccount => 'Blocked until paid at '
                    . 'www.example.com/billing/overdue',
                default => 'Open',
            };

            PHP;
        $this->assertFixed($expected, $source);
        $this->assertFixed($expected, str_replace("Account => 'Blocked", "Account, => 'Blocked", $source));
    }

    /**
     * Test that phpcbf finishes on a match arm whose conditions are split, but not one per line. They go on one line if
     * they fit, and one per line if not.
     */
    public function testPartlySplitMatchConditionsAreLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $size = match ($code) {
                1, 2,
                3 => 'small',
                4,
                5, 6, => 'medium',
                default => 'large',
            };

            PHP;
        $this->assertFixed(str_replace(["2,\n    3", "4,\n    5, 6,"], ['2, 3', '4, 5, 6'], $source), $source);

        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match ($status) {
                OrderStatus::WaitingForPayment, OrderStatus::WaitingForStock,
                OrderStatus::WaitingForCourier, OrderStatus::WaitingForCustomer => 'Waiting',
                default => 'Done',
            };

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match ($status) {
                OrderStatus::WaitingForPayment,
                OrderStatus::WaitingForStock,
                OrderStatus::WaitingForCourier,
                OrderStatus::WaitingForCustomer,
                    => 'Waiting',
                default => 'Done',
            };

            PHP;
        $this->assertFixed($expected, $source);
    }

    /**
     * Test that a value split after an `=` or `=>` that starts a line is indented once past that line, whether it's
     * split at an operator or as a string.
     */
    public function testValueAfterLeadingAssignmentIsIndentedOnceMore(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $messages = [
                'KEY' => 'TEXT, so please pay it now, or call us if you need more time.',
            ];
            $totals = [
                'KEY' => SUM + $shippingCharge + $insurancePremium + $handlingCharge + $giftWrappingCharge,
            ];

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $messages = [
                'KEY'
                    => 'TEXT, so please pay it now, or call us if you '
                        . 'need more time.',
            ];
            $totals = [
                'KEY'
                    => SUM + $shippingCharge + $insurancePremium + $handlingCharge
                        + $giftWrappingCharge,
            ];

            PHP;
        $replacements = [
            'KEY' => str_repeat('overdue_invoice_', 6) . 'key',
            'TEXT' => 'Unfortunately, your account has an invoice that is now overdue',
            'SUM' => '$subtotalBeforeTax + $salesTax + $importDuty',
        ];
        $this->assertFixed(strtr($expected, $replacements), strtr($source, $replacements));
    }

    /**
     * Test that phpcbf finishes on variables that fit their line as one string only without the braces they need. They
     * stay as they are.
     */
    public function testVariablesThatOnlyFitWithoutBracesAreNotJoined(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $labels = [
                $prefix . $customerName . $separator => $amount,
            ];

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $labels = [
                $prefix . $customerName . $separator
                    => $amount,
            ];

            PHP;

        // The names make the key 116 characters long as written, and 118 as a string with braces.
        $names = [
            '$prefix' => '$prefix' . str_repeat('a', 30),
            '$customerName' => '$customerName' . str_repeat('b', 24),
            '$separator' => '$separator' . str_repeat('c', 26),
        ];
        $this->assertFixed(strtr($expected, $names), strtr($source, $names));
    }

    /**
     * Test that a promoted property's hook stays on one line, however long, as PER requires, so only the line's length
     * is reported.
     */
    public function testPromotedPropertyHookIsNotSplit(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace Acme;

            /**
             * A user.
             */
            class User
            {
                /**
                 * Create a user.
                 *
                 * @param string $name The user's name.
                 */
                public function __construct(
                    public string $name { set => normaliseName($value, $options); },
                ) {}
            }

            PHP;
        $options = '$this->normaliserOptions, $this->userLocale, $this->fallbackName';
        $source = str_replace('$options', $options, $source);
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $check = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame($source, $fixed);
        $this->assertStringNotContainsString('Jumbo.Formatting.ExpressionFormat', $check['output']);
        $this->assertStringNotContainsString('Jumbo.Classes.PropertyHooks', $check['output']);
    }

    #endregion

    #region Helper methods.

    /**
     * Assert that phpcbf fixes a file to the expected code, and that phpcs then reports nothing.
     *
     * @param string $expected The expected code.
     * @param string $source The file's code.
     */
    private function assertFixed(string $expected, string $source): void
    {
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $check = $this->runTool('phpcs', ['--standard=Jumbo', $file]);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
        $this->assertSame(0, $check['exitCode'], $check['output']);
    }

    #endregion
}
