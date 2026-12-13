<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Requires parameters with default values to come after the required ones.
 *
 * PER Coding Style 3.1, section 4.5, says method and function parameters with default values MUST go at the end of the
 * argument list. A default before a required parameter can never be used, as the parameter can't be left out, and PHP
 * warns that it's treated as required. Each such default is reported, as NotAtEnd, `null` included, in a function,
 * method, closure, or arrow function. A variadic parameter isn't required, so a default before one is fine.
 *
 * It isn't fixable. Removing the default would hide what the author meant, as they may have wanted the parameter
 * optional, and moving the parameter would change the order every caller passes the arguments in. So a person decides.
 *
 * A `null` default on a type that doesn't allow null, as in `string $name = null`, is left to
 * SlevomatCodingStandard.TypeHints.NullableTypeForNullDefaultValue, as that makes the type nullable, which PHP also
 * warns about. Once it's `?string $name = null`, it's reported here.
 *
 * This replaces PEAR.Functions.ValidDefaultValue, which skips every typed `null` default, and
 * SlevomatCodingStandard.Functions.UselessParameterDefaultValue, which skips one on a type written with `|null` and
 * deletes the default, with any comment after it.
 */
class DefaultValuesLastSniff implements Sniff
{
    /**
     * The error code this sniff reports.
     */
    public const string CODE_NOT_AT_END = 'NotAtEnd';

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
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $parameters = $phpcsFile->getMethodParameters($stackPtr);

        // Walk back from the end, remembering the last required parameter seen, so each default before it is found in
        // one pass.
        $required = null;
        foreach (array_reverse($parameters) as $parameter) {
            if ($parameter['variable_length']) {
                continue;
            }

            if (!array_key_exists('default', $parameter)) {
                $required = $parameter;
                continue;
            }

            if ($required === null || self::isImplicitlyNullable($parameter)) {
                continue;
            }

            $error = 'The default value of %s can never be used, as required parameter %s comes after it';
            $data = [$parameter['name'], $required['name']];
            $phpcsFile->addError($error, $parameter['default_token'], self::CODE_NOT_AT_END, $data);
        }
    }

    /**
     * Check whether a parameter's `null` default makes a type that doesn't allow null nullable, as in
     * `string $name = null`.
     *
     * @param array<string, mixed> $parameter The parameter, as File::getMethodParameters() gives it.
     * @return bool True if it does.
     */
    private static function isImplicitlyNullable(array $parameter): bool
    {
        $default = $parameter['default'] ?? null;
        $type = $parameter['type_hint'] ?? null;
        if (!is_string($default) || !is_string($type) || $type === '' || $parameter['nullable_type'] === true) {
            return false;
        }

        if (ltrim(strtolower($default), '\\') !== 'null') {
            return false;
        }

        // A type that names null or mixed already allows null, as in `int|null` or `(A&B)|null`.
        $names = preg_split('/[|&()]/', strtolower($type), -1, PREG_SPLIT_NO_EMPTY);

        return array_intersect(['null', 'mixed'], $names === false ? [] : $names) === [];
    }
}
