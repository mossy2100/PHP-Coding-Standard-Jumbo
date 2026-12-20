<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

/**
 * The known docblock tag names: phpDocumentor's, PHPUnit's, and the static analysis tags, with their `phpstan-` and
 * `psalm-` forms.
 *
 * Used by Jumbo.Commenting.PhpDocTags to check a tag name's case. The names are from
 * SlevomatCodingStandard.Commenting.AnnotationName, without `@todo`, whose case Jumbo.Commenting.Todo checks.
 *
 * @copyright 2015 Slevomat.cz, s.r.o.
 * @license MIT
 */
class PhpDocTagNames
{
    /**
     * The tags phpDocumentor knows.
     */
    private const array STANDARD_TAGS = [
        'api',
        'author',
        'category',
        'copyright',
        'deprecated',
        'example',
        'filesource',
        'global',
        'ignore',
        'inheritDoc',
        'internal',
        'license',
        'link',
        'method',
        'package',
        'param',
        'property',
        'property-read',
        'property-write',
        'return',
        'see',
        'since',
        'source',
        'subpackage',
        'throws',
        'uses',
        'used-by',
        'var',
        'version',
    ];

    /**
     * The static analysis tags, without their `phpstan-` or `psalm-` prefix.
     */
    private const array STATIC_ANALYSIS_TAGS = [
        'api',
        'allow-private-mutation',
        'assert',
        'assert-if-true',
        'assert-if-false',
        'consistent-constructor',
        'consistent-templates',
        'extends',
        'external-mutation-free',
        'implements',
        'mixin',
        'ignore-falsable-return',
        'ignore-nullable-return',
        'ignore-var',
        'ignore-variable-method',
        'ignore-variable-property',
        'immutable',
        'import-type',
        'internal',
        'method',
        'mutation-free',
        'no-named-arguments',
        'param',
        'param-closure-this',
        'param-immediately-invoked-callable',
        'param-later-invoked-callable',
        'param-out',
        'property',
        'property-read',
        'property-write',
        'psalm-check-type',
        'psalm-check-type-exact',
        'psalm-suppress',
        'psalm-trace',
        'pure',
        'readonly',
        'readonly-allow-private-mutation',
        'require-extends',
        'require-implements',
        'return',
        'seal-properties',
        'self-out',
        'template',
        'template-covariant',
        'template-extends',
        'template-implements',
        'template-use',
        'this-out',
        'type',
        'var',
        'yield',
    ];

    /**
     * PHPUnit's annotations.
     */
    private const array PHPUNIT_TAGS = [
        'author',
        'after',
        'afterClass',
        'backupGlobals',
        'backupStaticAttributes',
        'before',
        'beforeClass',
        'codeCoverageIgnore',
        'codeCoverageIgnoreStart',
        'codeCoverageIgnoreEnd',
        'covers',
        'coversDefaultClass',
        'coversNothing',
        'dataProvider',
        'depends',
        'doesNotPerformAssertions',
        'group',
        'large',
        'medium',
        'preserveGlobalState',
        'requires',
        'runTestsInSeparateProcesses',
        'runInSeparateProcess',
        'small',
        'test',
        'testdox',
        'testWith',
        'ticket',
        'uses',
    ];

    /**
     * The prefixes added to each static analysis tag, except the ones starting with `psalm`.
     */
    private const array STATIC_ANALYSIS_PREFIXES = ['psalm', 'phpstan'];

    /**
     * Every known tag name, keyed by its lower-case form.
     *
     * @var array<string, string>|null
     */
    private static ?array $tagNames = null;

    /**
     * Returns every known tag name, keyed by its lower-case form.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        if (self::$tagNames !== null) {
            return self::$tagNames;
        }

        $names = [...self::STANDARD_TAGS, ...self::PHPUNIT_TAGS, ...self::STATIC_ANALYSIS_TAGS];
        foreach (self::STATIC_ANALYSIS_TAGS as $name) {
            if (str_starts_with($name, 'psalm')) {
                continue;
            }

            foreach (self::STATIC_ANALYSIS_PREFIXES as $prefix) {
                $names[] = "{$prefix}-{$name}";
            }
        }

        self::$tagNames = [];
        foreach ($names as $name) {
            self::$tagNames[strtolower($name)] = $name;
        }

        return self::$tagNames;
    }
}
