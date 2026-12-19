<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of phpcbf with the full Jumbo ruleset on native types: that a fix never adds or changes a native type where the
 * code would then break, because of a doc comment, an override, or a `return`.
 */
#[CoversNothing]
class RulesetTypeHintFixerUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The extra rules that every class snippet here would break, and have nothing to do with these tests.
     */
    private const string EXCLUDE_CLASS_RULES = '--exclude=Jumbo.Commenting.RequireDocBlock,Squiz.Classes.ClassFileName';

    #region Fixer tests.

    /**
     * Test that phpcbf never changes a native `bool` return type to the `@return`'s `true`. A capitalized `True`
     * followed by a lower-case word starts the description, so the native type is added to the tag. In lower case,
     * `true` is a type, and the less specific native type is reported, but not fixed, as the doc type may be wrong.
     */
    public function testReturnTrueOnSuccessKeepsBoolReturnType(): void
    {
        $sources = [
            'True' => ['True on success, false on failure.', 'bool True on success, false on failure.', 0],
            'true' => ['true on success, false on failure.', 'true on success, false on failure.', 1],
        ];
        foreach ($sources as $name => [$description, $expected, $errors]) {
            $source = <<<PHP
                <?php

                declare(strict_types=1);

                namespace Acme;

                /**
                 * Save the settings.
                 *
                 * @param string \$path The file to save them in.
                 * @return {$description}
                 */
                function saveSettings(string \$path): bool
                {
                    return file_put_contents(\$path, 'a') !== false;
                }

                PHP;
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
                $after = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            $this->assertStringContainsString("@return {$expected}", $fixed, $name);
            $this->assertStringContainsString('function saveSettings(string $path): bool', $fixed, $name);
            $code = 'Jumbo.TypeHints.ReturnTypeHint.LessSpecificNativeTypeHint';
            $this->assertSame($errors, substr_count($after['output'], $code), $after['output']);
        }
    }

    /**
     * Test that phpcbf finishes when a comment comes after a type's `|`, and leaves it there. The `|` is reported
     * without a fix, so the space before the comment isn't removed and added back in turn.
     */
    public function testCommentAfterTypeSymbolIsLeftAlone(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            /**
             * Find a record.
             */
            function findRecord(
                int| // The ID.
                string $id,
                bool $isActive = TRUE,
            ): void {}

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $result = $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $after = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('FAILED TO FIX', $result['output']);
        $this->assertSame(str_replace('TRUE', 'true', $source), $fixed);
        $this->assertSame(1, substr_count($after['output'], ' error - '), $after['output']);
        $this->assertStringContainsString('Jumbo.TypeHints.CompoundType.OperatorAtEndOfLine', $after['output']);
    }

    /**
     * Test that an empty closure is only asked to be an arrow function, not to have a `void` return type too, which an
     * arrow function can't have, so it doesn't matter which fix comes first.
     */
    public function testEmptyClosureIsNotGivenVoid(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            $noOp = function () {};
            $handlers = [function () {}];

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $before = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
            $after = $this->runTool('phpcs', ['--standard=Jumbo', $file]);
        } finally {
            unlink($file);
        }

        $this->assertStringNotContainsString('ReturnTypeHint', $before['output']);
        $this->assertSame(2, substr_count($before['output'], 'RequireArrowFunction.EmptyClosure'), $before['output']);
        $this->assertSame(str_replace('function () {}', 'fn() => null', $source), $fixed);
        $this->assertSame(0, $after['exitCode'], $after['output']);
    }

    /**
     * Test that phpcbf adds no native type that breaks an override or a `return`: a parameter of a method that may
     * override another, a return type on a method that may be overridden, or `void` on a function that returns a value
     * after a bare `return;`. Each is reported without a fix.
     */
    public function testNoNativeTypeIsAddedThatBreaksTheCode(): void
    {
        $sources = [
            'an override\'s parameter' => [
                <<<'PHP'
                    class Order extends Model
                    {
                        /**
                         * Sets the value.
                         *
                         * @param string $value The value.
                         */
                        public function setValue($value): void {}
                    }
                    PHP,
                'public function setValue($value): void {}',
                'Jumbo.TypeHints.ParameterTypeHint.MissingNativeTypeHint',
            ],
            'an overridable method\'s return type' => [
                <<<'PHP'
                    class Base
                    {
                        /**
                         * Gets the name.
                         *
                         * @return string The name.
                         */
                        public function name()
                        {
                            return 'base';
                        }
                    }
                    PHP,
                "public function name()\n",
                'Jumbo.TypeHints.ReturnTypeHint.MissingNativeTypeHint',
            ],
            'a bare return before a value' => [
                <<<'PHP'
                    /**
                     * Finds the first even number.
                     *
                     * @param list<int> $numbers The numbers.
                     */
                    function firstEven(array $numbers)
                    {
                        if ($numbers === []) {
                            return;
                        }

                        return $numbers[0];
                    }
                    PHP,
                "function firstEven(array \$numbers)\n",
                'Jumbo.TypeHints.ReturnTypeHint.MissingAnyTypeHint',
            ],
        ];
        foreach ($sources as $name => [$code, $declaration, $error]) {
            $file = $this->copyToTempFile(null, "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\n{$code}\n");

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_RULES, $file]);
                $fixed = (string) file_get_contents($file);
                $args = ['-s', '--standard=Jumbo', '--report=emacs', self::EXCLUDE_CLASS_RULES, $file];
                $after = $this->runTool('phpcs', $args);
            } finally {
                unlink($file);
            }

            $this->assertStringContainsString($declaration, $fixed, $name);
            $this->assertSame(1, substr_count($after['output'], ' - '), $after['output']);
            $this->assertStringContainsString($error, $after['output'], $name);
        }
    }

    #endregion
}
