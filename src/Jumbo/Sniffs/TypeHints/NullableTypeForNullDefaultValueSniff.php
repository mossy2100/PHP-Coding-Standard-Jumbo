<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\FunctionDeclarations;

/**
 * Requires a nullable type on a parameter with a `null` default, as PHP 8.4 deprecates the implicit one.
 *
 * It replaces SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue, whose fix put a `?` before an
 * intersection, which PHP can't parse. This one writes `(A&B)|null`.
 */
class NullableTypeForNullDefaultValueSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_NULLABILITY_TYPE_MISSING = 'NullabilityTypeMissing';

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_FUNCTION, T_CLOSURE, T_FN];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `function` or `fn` keyword.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        foreach (FunctionDeclarations::getParameters($phpcsFile, $stackPtr) as $parameter) {
            ['type_hint' => $type, 'type_hint_token' => $start, 'type_hint_end_token' => $end] = $parameter;
            $variable = $parameter['token'];
            $default = $parameter['default'] ?? null;
            if (!is_string($type) || !is_int($start) || !is_int($end) || !is_int($variable) || !is_string($default)) {
                continue;
            }

            $type = strtolower($type);
            if (
                strtolower(ltrim($default, '\\')) !== 'null' || $type === '' || $type === 'mixed'
                || $parameter['nullable_type'] || in_array('null', array_map(trim(...), explode('|', $type)), true)
            ) {
                continue;
            }

            $fix = $phpcsFile->addFixableError(
                'Parameter %s has null default value, but is not marked as nullable.',
                $variable,
                self::CODE_NULLABILITY_TYPE_MISSING,
                [$parameter['name']],
            );
            if (!$fix) {
                continue;
            }

            [$before, $after] = match (true) {
                str_contains($type, '|') => ['', '|null'],
                str_contains($type, '&') => ['(', ')|null'],
                default => ['?', ''],
            };
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->addContentBefore($start, $before);
            $phpcsFile->fixer->addContent($end, $after);
            $phpcsFile->fixer->endChangeset();
        }
    }
}
