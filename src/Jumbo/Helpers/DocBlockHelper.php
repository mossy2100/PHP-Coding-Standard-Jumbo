<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Constants;
use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamClosureThisTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamImmediatelyInvokedCallableTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamLaterInvokedCallableTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamOutTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\TypelessParamTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\VarTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use SlevomatCodingStandard\Helpers\PhpDocParserHelper;
use Throwable;

/**
 * Helper class for reading a docblock: what it documents, the lines of its tags, and a tag's value.
 *
 * Used by the Jumbo.Commenting docblock sniffs.
 */
class DocBlockHelper
{
    /**
     * The kinds of declaration, from findKindAfter().
     */
    public const array DECLARATIONS = ['function', 'structure', 'constant', 'property', 'case'];

    /**
     * The tags about a parameter, by main name: without their `phpstan-` or `psalm-` prefix.
     */
    public const array PARAM_TAGS = [
        'param',
        'param-out',
        'param-closure-this',
        'param-immediately-invoked-callable',
        'param-later-invoked-callable',
    ];

    /**
     * The tokens that open a pair of brackets.
     */
    private const array OPENERS = [T_OPEN_CURLY_BRACKET, T_OPEN_PARENTHESIS, T_OPEN_SHORT_ARRAY, T_OPEN_SQUARE_BRACKET];

    /**
     * Find the parameter a tag about a parameter names, such as `@param` or `@phpstan-param-out`.
     *
     * @param string $name The tag's name, in lower case, without the `@`.
     * @param string $value The tag's value.
     * @return ?string The parameter's name, with its `$`, or null if the tag names none.
     */
    public static function findParameterName(string $name, string $value): ?string
    {
        $lexTokens = PhpDocParserHelper::getLexer()->tokenize($value);
        $node = PhpDocParserHelper::getParser()->parseTagValue(new TokenIterator($lexTokens), "@{$name}");
        if (
            $node instanceof ParamTagValueNode || $node instanceof TypelessParamTagValueNode
            || $node instanceof ParamOutTagValueNode || $node instanceof ParamClosureThisTagValueNode
            || $node instanceof ParamImmediatelyInvokedCallableTagValueNode
            || $node instanceof ParamLaterInvokedCallableTagValueNode
        ) {
            return $node->parameterName;
        }

        return null;
    }

    /**
     * Check whether a comment that starts with `/***` is a heading or a divider, not a docblock with a star too many.
     *
     * PHP takes it for a block comment, but PHP_CodeSniffer gives it a docblock's tokens. It's only likely to be meant
     * as a docblock on the line before a declaration that has no other.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the comment's opening marker.
     * @return bool True if it is.
     */
    public static function isHeading(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['comment_closer'] ?? null;
        if (!is_int($closer) || !str_starts_with($tokens[$opener]['content'], '/***')) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);
        $next = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, null, true);
        $hasText = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $opener + 1, $closer) !== false;
        $isBeforeDeclaration = $next !== false && $tokens[$next]['line'] === $tokens[$closer]['line'] + 1
            && self::findTargetKind($phpcsFile, $opener) !== 'other';
        $hasDocBlock = $previous !== false && $tokens[$previous]['code'] === T_DOC_COMMENT_CLOSE_TAG
            && !str_starts_with($tokens[$tokens[$previous]['comment_opener']]['content'], '/***');

        return !$hasText || !$isBeforeDeclaration || $hasDocBlock
            || ($tokens[$opener]['nested_parenthesis'] ?? []) !== [];
    }

    /**
     * Find the kind of thing a docblock documents.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return string `function`, `structure` (a class, interface, trait or enum), `constant`, `property`, `case` (an
     *     enum case), or `other`.
     */
    public static function findTargetKind(File $phpcsFile, int $opener): string
    {
        return self::findKindAfter($phpcsFile, $phpcsFile->getTokens()[$opener]['comment_closer']);
    }

    /**
     * Find the kind of declaration that comes after a comment or docblock, past any attributes and modifiers.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $end The position of the comment's or docblock's last token.
     * @return string `function`, `structure`, `constant`, `property`, `case`, or `other`.
     */
    public static function findKindAfter(File $phpcsFile, int $end): string
    {
        $tokens = $phpcsFile->getTokens();
        // A // comment or phpcs annotation may come between a docblock and what it documents.
        $skip = [
            T_WHITESPACE,
            T_COMMENT,
            ...array_keys(Tokens::PHPCS_ANNOTATION_TOKENS),
            T_STATIC,
            T_FINAL,
            T_ABSTRACT,
            T_READONLY,
            T_VAR,
            ...array_keys(Tokens::SCOPE_MODIFIERS),
        ];
        for ($i = $end + 1; isset($tokens[$i]); $i++) {
            $attributeCloser = $tokens[$i]['code'] === T_ATTRIBUTE ? ($tokens[$i]['attribute_closer'] ?? null) : null;
            if (is_int($attributeCloser)) {
                $i = $attributeCloser;
                continue;
            }

            if (in_array($tokens[$i]['code'], $skip, true)) {
                continue;
            }

            return match ($tokens[$i]['code']) {
                T_FUNCTION => 'function',
                T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM => 'structure',
                T_CONST => 'constant',
                T_ENUM_CASE => 'case',
                default => self::isPropertyAt($phpcsFile, $i) ? 'property' : 'other',
            };
        }

        return 'other';
    }

    /**
     * Check whether a docblock is the file docblock: the first thing after the opening tag, and not before a
     * declaration it would document instead.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return bool True if it is.
     */
    public static function isFileDocBlock(File $phpcsFile, int $opener): bool
    {
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);

        return $previous !== false && $phpcsFile->getTokens()[$previous]['code'] === T_OPEN_TAG
            && $phpcsFile->findPrevious(T_OPEN_TAG, $previous - 1) === false
            && self::findTargetKind($phpcsFile, $opener) === 'other';
    }

    /**
     * Check whether a token starts a property declaration: it's directly in a class, trait or similar, and a variable
     * comes before the end of the statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position of the token after the modifiers.
     * @return bool True if it does.
     */
    private static function isPropertyAt(File $phpcsFile, int $pointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $conditions = $tokens[$pointer]['conditions'];
        $scope = $conditions === [] ? null : $conditions[array_key_last($conditions)];
        if ($scope === null || !isset(Tokens::OO_SCOPE_TOKENS[$scope])) {
            return false;
        }

        // A property hook's body isn't a scope, so check the class's braces are the innermost ones. A token inside
        // other brackets is in a value, such as an array's, unless they're a method's parameter list.
        $classOpener = $tokens[(int) array_key_last($conditions)]['scope_opener'] ?? null;
        for ($i = $pointer - 1; is_int($classOpener) && $i > $classOpener; $i--) {
            $opener = TokenHelper::findOpener($tokens[$i]);
            $owner = $tokens[$i]['parenthesis_owner'] ?? null;
            $isParameterList = is_int($owner) && $tokens[$owner]['code'] === T_FUNCTION;
            if ($opener !== null) {
                $i = $opener;
            } elseif (in_array($tokens[$i]['code'], self::OPENERS, true) && !$isParameterList) {
                return false;
            }
        }

        $end = [T_VARIABLE, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_OPEN_PARENTHESIS, T_EQUAL, T_CLOSE_CURLY_BRACKET];
        $next = $phpcsFile->findNext($end, $pointer);

        return $next !== false && $tokens[$next]['code'] === T_VARIABLE;
    }

    /**
     * Find the function or method a docblock is for.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return ?int The position of the `function` keyword, or null if the docblock isn't for one.
     */
    public static function findFunction(File $phpcsFile, int $opener): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $skip = [
            T_WHITESPACE,
            T_COMMENT,
            ...array_keys(Tokens::PHPCS_ANNOTATION_TOKENS),
            T_STATIC,
            T_FINAL,
            T_ABSTRACT,
            ...array_keys(Tokens::SCOPE_MODIFIERS),
        ];
        $closer = $tokens[$opener]['comment_closer'];
        if (!is_int($closer)) {
            return null;
        }

        for ($i = $closer + 1; isset($tokens[$i]); $i++) {
            $attributeCloser = $tokens[$i]['code'] === T_ATTRIBUTE ? ($tokens[$i]['attribute_closer'] ?? null) : null;
            if (is_int($attributeCloser)) {
                $i = $attributeCloser;
                continue;
            }

            if (!in_array($tokens[$i]['code'], $skip, true)) {
                return $tokens[$i]['code'] === T_FUNCTION ? $i : null;
            }
        }

        return null;
    }

    /**
     * Find what a docblock's `@var` is for: a property's or constant's declaration, or an inline variable.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return array{string, bool} The declaration's native type, if any, and whether it's a property or constant.
     */
    public static function findVarTarget(File $phpcsFile, int $opener): array
    {
        $tokens = $phpcsFile->getTokens();
        $conditions = $tokens[$opener]['conditions'];
        $scope = $conditions === [] ? null : $conditions[array_key_last($conditions)];
        $targets = [T_CONST, T_VARIABLE, T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_FUNCTION];
        $target = $phpcsFile->findNext($targets, $tokens[$opener]['comment_closer'] + 1);
        if ($target === false || $scope === null || !isset(Tokens::OO_SCOPE_TOKENS[$scope])) {
            return ['', false];
        }

        try {
            if ($tokens[$target]['code'] === T_CONST) {
                return [(string) Constants::getProperties($phpcsFile, $target)['type'], true];
            }

            if (
                $tokens[$target]['code'] === T_VARIABLE && PropertyHookHelper::isPropertyVariable($phpcsFile, $target)
            ) {
                return [$phpcsFile->getMemberProperties($target)['type'], true];
            }
        } catch (Throwable) {
            return ['', false];
        }

        return ['', false];
    }

    /**
     * Find a docblock's tags: each line that starts with `@` and a letter, apart from one in a fenced code block.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return list<int> The positions of the tags.
     */
    public static function findTags(File $phpcsFile, int $opener): array
    {
        $tokens = $phpcsFile->getTokens();
        $tags = $tokens[$opener]['comment_tags'];
        $fencedLines = $tags === [] ? [] : self::findFencedLines($phpcsFile, $opener);

        return array_values(array_filter(
            $tags,
            static fn(int $tag): bool => !isset($fencedLines[$tokens[$tag]['line']])
                && preg_match('/^@[A-Za-z]/', $tokens[$tag]['content']) === 1,
        ));
    }

    /**
     * Find the lines of a docblock in a fenced code block, with its fences.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return array<int, true> The line numbers.
     */
    public static function findFencedLines(File $phpcsFile, int $opener): array
    {
        return CodeBlockHelper::findFencedLines(self::readLines($phpcsFile, $opener));
    }

    /**
     * Find the lines of a docblock inside a `{ ... }` block, such as WordPress's hash notation for an array's keys.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return array<int, true> The line numbers, without the line that opens the block.
     */
    public static function findBraceLines(File $phpcsFile, int $opener): array
    {
        return array_filter(CodeBlockHelper::findBraceLines(self::readLines($phpcsFile, $opener)));
    }

    /**
     * Read a docblock's lines of content: each line's text after its `*`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @return array<int, string> The text of each line that has some, by line number.
     */
    private static function readLines(File $phpcsFile, int $opener): array
    {
        $tokens = $phpcsFile->getTokens();
        $lines = [];
        for ($i = $opener; $i < $tokens[$opener]['comment_closer']; $i++) {
            if (in_array($tokens[$i]['code'], [T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], true)) {
                $lines[$tokens[$i]['line']] = ($lines[$tokens[$i]['line']] ?? '') . $tokens[$i]['content'];
            }
        }

        return $lines;
    }

    /**
     * Split a tag's value from the space before a one-line doc comment's `*\/`, which PHP_CodeSniffer keeps in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stringPtr The position of the value.
     * @return array{string, string} The value, and the space after it, which is kept as it is.
     */
    public static function splitValue(File $phpcsFile, int $stringPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $content = $tokens[$stringPtr]['content'];
        $next = $tokens[$stringPtr + 1] ?? null;
        if ($next === null || $next['code'] !== T_DOC_COMMENT_CLOSE_TAG) {
            return [$content, ''];
        }

        $value = rtrim($content);

        return [$value, substr($content, strlen($value))];
    }

    /**
     * Split the value of an `@var` tag into its type, as written, and the rest.
     *
     * @param string $value The value.
     * @return array{string, string} The type and the rest, or two empty strings if it has no type that can be read.
     */
    public static function splitVarType(string $value): array
    {
        $lexTokens = PhpDocParserHelper::getLexer()->tokenize($value);
        $node = PhpDocParserHelper::getParser()->parseTagValue(new TokenIterator($lexTokens), '@var');
        $type = $node instanceof VarTagValueNode ? self::typeSource($node->type, $lexTokens) : null;

        return $type === null ? ['', ''] : [$type, trim(substr($value, strlen($type)))];
    }

    /**
     * Get a doc type's code as written in a tag's value.
     *
     * @param TypeNode $type The type.
     * @param list<array{string, int, int}> $lexTokens The value's tokens.
     * @return ?string The code, or null if the parser gave no position.
     */
    public static function typeSource(TypeNode $type, array $lexTokens): ?string
    {
        $start = $type->getAttribute(Attribute::START_INDEX);
        $end = $type->getAttribute(Attribute::END_INDEX);
        if (!is_int($start) || !is_int($end)) {
            return null;
        }

        return implode(
            '',
            array_map(
                static fn(array $token): string => $token[Lexer::VALUE_OFFSET],
                array_slice($lexTokens, $start, $end - $start + 1),
            ),
        );
    }

    /**
     * Get the text of a tag's line, from the tag to the end of the line, without the space at either end.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @return string The text.
     */
    public static function lineText(File $phpcsFile, int $tag): string
    {
        $tokens = $phpcsFile->getTokens();
        $text = '';
        for ($i = $tag; isset($tokens[$i]) && $tokens[$i]['line'] === $tokens[$tag]['line']; $i++) {
            if ($tokens[$i]['code'] !== T_DOC_COMMENT_CLOSE_TAG) {
                $text .= $tokens[$i]['content'];
            }
        }

        return trim($text);
    }

    /**
     * Check whether a tag is on a line of its own in a multi-line docblock, with no description on the lines after it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @return bool True if it is.
     */
    public static function isOneLineTag(File $phpcsFile, int $tag): bool
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG, T_DOC_COMMENT_CLOSE_TAG], $tag + 1);
        while ($next !== false && $tokens[$next]['line'] === $tokens[$tag]['line']) {
            if ($tokens[$next]['code'] === T_DOC_COMMENT_CLOSE_TAG) {
                return false;
            }

            $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG, T_DOC_COMMENT_CLOSE_TAG], $next + 1);
        }

        return $next !== false && $tokens[$next]['code'] !== T_DOC_COMMENT_STRING;
    }
}
