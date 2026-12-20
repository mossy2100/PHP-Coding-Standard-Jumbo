<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\TypeHints;

use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\ClassHelper;
use SlevomatCodingStandard\Helpers\SniffSettingsHelper;
use SlevomatCodingStandard\Helpers\TokenHelper as SlevomatTokenHelper;
use SlevomatCodingStandard\Sniffs\TypeHints\ClassConstantTypeHintSniff as SlevomatSniff;

/**
 * Requires a native type on a class constant, only adding one that's certainly right.
 *
 * The parent takes the type from the first token of the value, so it typed `1 / 3` as `int`, which PHP rejects. It
 * typed `false` as `false`, so a child class can't set the constant to `true`, and `null` as `null`. This sniff only
 * fixes a value that's one literal, one array, or a negative number, and types `true` and `false` as `bool`. A `null`
 * constant is only fixed where it can't be overridden: where it's private or final, or its class is final. Everything
 * else is reported without a fix, as is a statement that declares more than one constant.
 *
 * The `@var` checks are left to the parent, once the constant has a native type. Until then, the parent takes any
 * `@var` for useless, and deletes it, even `@var array<string, int>`, or the only type of a constant that isn't fixed.
 */
class ClassConstantTypeHintSniff extends SlevomatSniff
{
    /**
     * The type of each value that's one token.
     *
     * @var array<int|string, string>
     */
    private const array LITERAL_TYPES = [
        T_FALSE => 'bool',
        T_TRUE => 'bool',
        T_DNUMBER => 'float',
        T_LNUMBER => 'int',
        T_NULL => 'null',
        T_CONSTANT_ENCAPSED_STRING => 'string',
    ];

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constantPointer The position of the `const` keyword.
     */
    public function process(File $phpcsFile, int $constantPointer): void
    {
        $classPointer = ClassHelper::getClassPointer($phpcsFile, $constantPointer);
        if ($classPointer === null) {
            return;
        }

        $enable = $this->enableNativeTypeHint;
        if (SniffSettingsHelper::isEnabledByPhpVersion($enable, 80300)) {
            $this->checkNativeType($phpcsFile, $constantPointer, $classPointer);
        }

        // The parent then only checks the docblock.
        if (!self::hasNativeType($phpcsFile, $constantPointer)) {
            return;
        }

        $this->enableNativeTypeHint = false;
        parent::process($phpcsFile, $constantPointer);
        $this->enableNativeTypeHint = $enable;
    }

    /**
     * Check whether a constant has a native type: something other than its name between its `const` and its `=`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constantPointer The position of the `const` keyword.
     * @return bool True if it has.
     */
    private static function hasNativeType(File $phpcsFile, int $constantPointer): bool
    {
        $equal = (int) SlevomatTokenHelper::findNext($phpcsFile, T_EQUAL, $constantPointer + 1);
        $name = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $equal - 1);

        return SlevomatTokenHelper::findPreviousEffective($phpcsFile, $name - 1) !== $constantPointer;
    }

    /**
     * Report a constant with no native type, and add one where it's certainly right.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constantPointer The position of the `const` keyword.
     * @param int $classPointer The position of the class, interface, trait, or enum keyword.
     */
    private function checkNativeType(File $phpcsFile, int $constantPointer, int $classPointer): void
    {
        if (self::hasNativeType($phpcsFile, $constantPointer)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $equal = (int) SlevomatTokenHelper::findNext($phpcsFile, T_EQUAL, $constantPointer + 1);
        $name = (int) SlevomatTokenHelper::findPreviousEffective($phpcsFile, $equal - 1);

        $error = sprintf('Constant %s does not have native type hint.', $tokens[$name]['content']);
        $type = self::findType($phpcsFile, $equal);
        $modifiers = self::findModifiers($phpcsFile, $constantPointer);
        $isPrivate = in_array(T_PRIVATE, $modifiers, true);
        $canBeOverridden
            = !$isPrivate && !in_array(T_FINAL, $modifiers, true) && !self::isFinalClass($phpcsFile, $classPointer);
        $isFixable = $type !== null && ($type !== 'null' || !$canBeOverridden)
            && ($this->fixableNativeTypeHint === 'yes' || ($this->fixableNativeTypeHint === 'private' && $isPrivate));
        if (!$isFixable) {
            $phpcsFile->addError($error, $constantPointer, self::CODE_MISSING_NATIVE_TYPE_HINT);

            return;
        }

        if ($phpcsFile->addFixableError($error, $constantPointer, self::CODE_MISSING_NATIVE_TYPE_HINT)) {
            $phpcsFile->fixer->addContent($constantPointer, " {$type}");
        }
    }

    /**
     * Find the type of a constant's value, where it's one literal, one array, or a negative number.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $equal The position of the constant's `=`.
     * @return ?string The type, or null if the value is anything else, or the statement declares more than one
     * constant.
     */
    private static function findType(File $phpcsFile, int $equal): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $end = (int) SlevomatTokenHelper::findNext($phpcsFile, T_SEMICOLON, $equal + 1);
        $comma = TokenHelper::findNextAtLevel(
            $phpcsFile,
            $equal + 1,
            $end,
            static fn(array $token): bool => $token['code'] === T_COMMA,
        );
        $first = SlevomatTokenHelper::findNextEffective($phpcsFile, $equal + 1);
        $last = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $end - 1);
        if ($comma !== null || $first === null || $last === null) {
            return null;
        }

        $code = $tokens[$first]['code'];
        if ($code === T_MINUS) {
            $first = (int) SlevomatTokenHelper::findNextEffective($phpcsFile, $first + 1);
            $code = $tokens[$first]['code'];
            $isNumber = $code === T_LNUMBER || $code === T_DNUMBER;

            return $isNumber && $first === $last ? self::LITERAL_TYPES[$code] : null;
        }

        if ($first === $last && (is_int($code) || is_string($code))) {
            return self::LITERAL_TYPES[$code] ?? null;
        }

        $isArray = $code === T_OPEN_SHORT_ARRAY && ($tokens[$first]['bracket_closer'] ?? null) === $last;
        $isHeredoc = in_array($code, [T_START_HEREDOC, T_START_NOWDOC], true)
            && in_array($tokens[$last]['code'], [T_END_HEREDOC, T_END_NOWDOC], true)
            && SlevomatTokenHelper::findNext($phpcsFile, [T_END_HEREDOC, T_END_NOWDOC], $first) === $last;
        if ($isArray) {
            return 'array';
        }

        return $isHeredoc ? 'string' : null;
    }

    /**
     * Find the modifiers before a `const` keyword.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $constantPointer The position of the `const` keyword.
     * @return list<int|string> The modifiers' token codes.
     */
    private static function findModifiers(File $phpcsFile, int $constantPointer): array
    {
        $tokens = $phpcsFile->getTokens();
        $modifiers = [];
        $i = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $constantPointer - 1);
        while ($i !== null && in_array($tokens[$i]['code'], [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_FINAL], true)) {
            $modifiers[] = $tokens[$i]['code'];
            $i = SlevomatTokenHelper::findPreviousEffective($phpcsFile, $i - 1);
        }

        return $modifiers;
    }

    /**
     * Check whether a class can't be extended: a final class or an enum.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $classPointer The position of the class, interface, trait, or enum keyword.
     * @return bool True if it can't.
     */
    private static function isFinalClass(File $phpcsFile, int $classPointer): bool
    {
        $code = $phpcsFile->getTokens()[$classPointer]['code'];
        if ($code === T_ENUM) {
            return true;
        }

        return $code === T_CLASS && $phpcsFile->getClassProperties($classPointer)['is_final'];
    }
}
