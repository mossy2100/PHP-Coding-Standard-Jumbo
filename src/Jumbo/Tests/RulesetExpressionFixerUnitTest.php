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
     * Test that a match arm's one condition, wrapped at an operator, goes on one line with its `=>` on the next, with
     * or without a trailing comma. With the comma, ExpressionFormat used to leave it as it was.
     */
    public function testWrappedMatchConditionIsLaidOut(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match (true) {
                $accountBalanceInCents > $creditLimitInCents
                    && $hasOverdueInvoicesOnAccount => 'Blocked until the overdue invoices are paid',
                default => 'Open',
            };

            PHP;
        $expected = <<<'PHP'
            <?php

            declare(strict_types=1);

            $label = match (true) {
                $accountBalanceInCents > $creditLimitInCents && $hasOverdueInvoicesOnAccount
                    => 'Blocked until the overdue invoices are paid',
                default => 'Open',
            };

            PHP;
        $this->assertFixed($expected, $source);
        $this->assertFixed($expected, str_replace("Account => 'Blocked", "Account, => 'Blocked", $source));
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
