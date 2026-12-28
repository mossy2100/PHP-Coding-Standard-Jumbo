<?php

declare(strict_types=1);

namespace Jumbo\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Tests of phpcbf with the full Jumbo ruleset on imports: that splitting, shortening, and removing them never changes
 * which name the code uses, or loses one.
 */
#[CoversNothing]
class RulesetImportFixerUnitTest extends TestCase
{
    use RunsToolsTrait;

    /**
     * The extra rules that every class snippet here would break, and have nothing to do with these tests.
     */
    private const string EXCLUDE_CLASS_RULES = '--exclude=Jumbo.Commenting.RequireDocBlock,Squiz.Classes.ClassFileName';

    #region Fixer tests.

    /**
     * Test that a compound namespace in a file with no namespace is split into imports of the right names. The Slevomat
     * sniff read `Http\Request` in the braces as a reference, and shortened it, so `Vendor\Package\Request`
     * was imported.
     */
    public function testCompoundNamespaceIsSplitIntoTheRightImports(): void
    {
        $sources = [
            'over lines' => "use Vendor\\Package\\{\n    Http\\Request,\n    Response,\n};",
            'on one line' => 'use Vendor\\Package\\{Http\\Request, Response};',
        ];
        foreach ($sources as $name => $imports) {
            $source = "<?php\n\ndeclare(strict_types=1);\n\n{$imports}\n\nnew Response(new Request());\n";
            $expected = <<<'TEXT'
                <?php

                declare(strict_types=1);

                use Vendor\Package\Http\Request;
                use Vendor\Package\Response;

                new Response(new Request());

                TEXT;
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
            } finally {
                unlink($file);
            }

            $this->assertSame($expected, $fixed, $name);
        }
    }

    /**
     * Test that a global attribute written in full, in a file with no namespace, loses its backslash and keeps its
     * `#[`. The Slevomat sniff dropped the `#`, a parse error.
     */
    public function testGlobalAttributeWithoutNamespaceKeepsItsOpener(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            /**
             * A marker.
             */
            final class Marker implements Countable
            {
                /**
                 * @inheritDoc
                 */
                #[\Override]
                public function count(): int
                {
                    return 1;
                }
            }

            PHP;
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', self::EXCLUDE_CLASS_RULES, $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame(str_replace('#[\Override]', '#[Override]', $source), $fixed);
    }

    /**
     * Test that a compound namespace or a list with a comment, in a file with no namespace, is left alone, as
     * `OneImportPerStatement` can't split it without moving the comment. The Slevomat sniff read only the first name,
     * as the global class, and its fix deleted the whole statement.
     */
    public function testImportsWithCommentAreKept(): void
    {
        $sources = [
            'a compound namespace' => "use Vendor\\Package\\{\n    // The request.\n    Request,\n    Response,\n};",
            'a list' => "use ArrayObject, // The list.\n    Vendor\\Package\\Response;",
        ];
        foreach ($sources as $name => $imports) {
            $source = <<<TEXT
                <?php

                declare(strict_types=1);

                {$imports}

                new Response(new Request(new ArrayObject()));

                TEXT;
            $file = $this->copyToTempFile(null, $source);

            try {
                $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
                $fixed = (string) file_get_contents($file);
                $after = $this->runTool('phpcs', ['-s', '--standard=Jumbo', '--report=emacs', $file]);
            } finally {
                unlink($file);
            }

            $this->assertSame($source, $fixed, $name);
            $this->assertStringNotContainsString('UseFromSameNamespace', $after['output'], $name);
        }
    }

    /**
     * Test that a global class with a type's long name is imported, and the import is kept. Slevomat took the name for
     * the type, so the import was removed, and the name then meant a class in the file's namespace.
     */
    public function testClassWithLongTypeNameKeepsItsImport(): void
    {
        $source = <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            /**
             * Show the total.
             *
             * @param \integer $amount The amount.
             */
            function total(\integer $amount): void
            {
                echo $amount;
            }

            PHP;
        $expected = str_replace(
            ["namespace App;\n", '\integer'],
            ["namespace App;\n\nuse integer;\n", 'integer'],
            $source,
        );
        $file = $this->copyToTempFile(null, $source);

        try {
            $this->runTool('phpcbf', ['--standard=Jumbo', $file]);
            $fixed = (string) file_get_contents($file);
        } finally {
            unlink($file);
        }

        $this->assertSame($expected, $fixed);
    }

    #endregion
}
