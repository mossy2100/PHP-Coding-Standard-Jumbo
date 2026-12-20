<?php

declare(strict_types=1);

namespace Jumbo\Tests\Classes;

use PHP_CodeSniffer\Tests\Standards\AbstractSniffTestCase;

/**
 * Unit tests for Jumbo.Classes.PropertyHooks sniff.
 */
class PropertyHooksUnitTest extends AbstractSniffTestCase
{
    /**
     * Returns the lines where errors should occur.
     *
     * @param string $testFile The name of the fixture file.
     * @return array<int, int> Line number => error count.
     */
    protected function getErrorList(string $testFile = ''): array
    {
        if ($testFile === 'PropertyHooksUnitTest.3.inc') {
            // With the indent set to 2: a hook and its body on the list's opening line.
            return [7 => 3];
        }

        // A promoted constructor parameter's hooks.
        if ($testFile === 'PropertyHooksUnitTest.2.inc') {
            return [
                // A block body.
                40 => 1,
                // Two hooks.
                42 => 1,
                // Over several lines.
                44 => 1,
                // A block body over several lines.
                48 => 1,
            ];
        }

        return [
            // The opening brace on the next line.
            33 => 1,
            // Two spaces before the opening brace.
            37 => 1,
            // The closing brace after code.
            42 => 1,
            // Two spaces either side of =>.
            49 => 1,
            // The short hook's body on the next line.
            53 => 1,
            // An inline hook with no spaces inside its braces.
            57 => 1,
            // Bodiless lists: no spaces, a space before ;, double spaces, and over several lines.
            66 => 1,
            68 => 1,
            70 => 1,
            72 => 1,
            // A space before a bodiless hook's ; in a list with bodies.
            87 => 1,
            // A hook body on one line.
            115 => 2,
            // The whole list on one line: the hook, its body, and both closing braces.
            119 => 4,
            // A hook's closing brace after the body.
            124 => 1,
            // A hook's body after its opening brace.
            129 => 1,
            // A hook with parameters and a body on one line.
            135 => 2,
            // Two hooks on one line.
            140 => 5,
            // A short hook and a hook with a body, inline.
            144 => 5,
            // An empty body, inline: the hook, and the list's closing brace.
            147 => 2,
            // A body of only a comment.
            151 => 1,
            // A comment before the body, in the way of the fix (not fixable).
            156 => 1,
            // No space before a hook's own brace.
            203 => 1,
            // The space before a hook's own brace, when set.
            219 => 1,
            222 => 1,
            229 => 1,
            233 => 1,
            239 => 1,
            243 => 1,
            249 => 1,
            // More than one blank line between hooks.
            283 => 1,
            292 => 1,
            // A space after set, and just inside its parentheses.
            306 => 1,
            310 => 2,
            // A short hook on the opening brace's line, in a list over several lines.
            326 => 1,
            330 => 1,
            // HookOrder: bodiless, with &, and with an attribute.
            394 => 1,
            397 => 1,
            400 => 1,
            // HookOrder in a hook list with bodies.
            407 => 1,
            // HookOrder: arrow hooks, block hooks, and a comment between the hooks.
            418 => 1,
            424 => 1,
            434 => 1,
            // A bodiless list with an attribute on its own line, and the closing brace after a comment.
            457 => 1,
            471 => 1,
            // Two short hooks on one line, and a short hook and a bodiless one.
            479 => 3,
            481 => 3,
        ];
    }

    /**
     * Returns the lines where warnings should occur.
     *
     * @return array<int, int> Line number => warning count.
     */
    protected function getWarningList(): array
    {
        return [];
    }
}
