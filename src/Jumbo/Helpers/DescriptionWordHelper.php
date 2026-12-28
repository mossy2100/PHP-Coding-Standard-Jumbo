<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper;

/**
 * Helper class for telling whether the word after a doc tag is its type, or starts its description.
 *
 * For example, `@return The total.` has no type.
 */
class DescriptionWordHelper
{
    /**
     * The type names that, with a capital and followed by a lower-case word, start a `@return`'s description.
     */
    private const array SENTENCE_STARTS = ['True', 'False', 'Null', 'Array'];

    /**
     * Words that, with a capital, start a `@return`'s description, and are never a class's name.
     */
    private const array DESCRIPTION_STARTS = [
        'A',
        'All',
        'An',
        'Any',
        'Each',
        'If',
        'Return',
        'Returns',
        'The',
        'These',
        'This',
        'Whether',
    ];

    /**
     * The text of each file, by name, read when a tag's first word needs checking against its template types.
     *
     * @var array<string, string>
     */
    private static array $fileTexts = [];

    /**
     * Check whether a `@return`'s first word is the start of its description, not a type: it's followed by more words,
     * and it isn't in the native type, a type name, an imported class, a class in the file or in its directory, a
     * built-in class, or a template type or type alias. `True`, `False`, `Null`, or `Array` with a capital, followed by
     * a lower-case word, starts a sentence, as in `@return True on success, false on failure.`, and no class can have
     * those names.
     *
     * Jumbo.TypeHints.ReturnTypeHint waits while this is so, as it would take the word for the type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param ReturnTagValueNode $node The value, as parsed.
     * @param string $nativeType The function's native return type, or an empty string if there's none.
     * @return bool True if it's the start of the description.
     */
    public static function isUntypedReturn(
        File $phpcsFile,
        int $tag,
        ReturnTagValueNode $node,
        string $nativeType = '',
    ): bool {
        $type = $node->type;

        return $type instanceof IdentifierTypeNode && !self::isInNativeType($type->name, $nativeType)
            && self::startsDescription($phpcsFile, $tag, $type->name, $node->description);
    }

    /**
     * Check whether a name is one of a native type's classes, by its full name or its last part.
     *
     * @param string $name The name.
     * @param string $nativeType The native type, or an empty string if there's none.
     * @return bool True if it is.
     */
    private static function isInNativeType(string $name, string $nativeType): bool
    {
        foreach (preg_split('/[?|&()\s]+/', $nativeType, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $member) {
            $isSame = strcasecmp(ltrim($member, '\\'), $name) === 0
                || str_ends_with(strtolower($member), '\\' . strtolower($name));
            if ($isSame && !DocTypeMatchHelper::isTypeName($name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether the word that starts a `@return`'s description may be a class that can't be found, so adding the
     * native type before it could be wrong.
     *
     * @param string $word The word.
     * @param string $nativeType The function's native return type, or an empty string if there's none.
     * @return bool True if it may be.
     */
    public static function mayBeClass(string $word, string $nativeType): bool
    {
        $isDescription = preg_match('/^[A-Z]/', $word) !== 1
            || in_array($word, [...self::SENTENCE_STARTS, ...self::DESCRIPTION_STARTS], true);

        // No class fits a native type that only has these members.
        $pattern = '/^(?:[?|\s]|\b(?:array|bool|false|float|int|never|null|string|true|void)\b)+$/i';

        return !$isDescription && preg_match($pattern, $nativeType) !== 1;
    }

    /**
     * Check whether a tag's word, where its type would be, is the start of its description, as isUntypedReturn() says.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param string $name The word.
     * @param string $rest The text after it.
     * @return bool True if it's the start of the description.
     */
    public static function startsDescription(File $phpcsFile, int $tag, string $name, string $rest): bool
    {
        if (trim($rest) === '') {
            return false;
        }

        $startsSentence = in_array($name, self::SENTENCE_STARTS, true) && preg_match('/^\p{Ll}/u', ltrim($rest)) === 1;
        if ($startsSentence) {
            return true;
        }

        $isWord = preg_match('/^[A-Za-z_]\w*$/', $name) === 1 && !DocTypeMatchHelper::isTypeName($name);
        if (!$isWord) {
            return false;
        }

        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $tag);
        $isClass = isset($useStatements[UseStatement::getUniqueId(UseStatement::TYPE_CLASS, $name)])
            || class_exists($name, false) || interface_exists($name, false) || enum_exists($name, false)
            || is_file(dirname($phpcsFile->getFilename()) . "/{$name}.php");
        if ($isClass) {
            return false;
        }

        $file = $phpcsFile->getFilename();
        self::$fileTexts[$file] ??= $phpcsFile->getTokensAsString(0, $phpcsFile->numTokens);
        $quoted = preg_quote($name, '/');
        $declaration = "/(?:\\b(?:class|interface|trait|enum)\\s+{$quoted}"
            . "\\b|@(?:phpstan-|psalm-)?(?:template(?:-covariant|-contravariant)?|type|import-type)\\s+{$quoted}\\b)/";

        return preg_match($declaration, self::$fileTexts[$file]) !== 1;
    }
}
