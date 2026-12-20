<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Commenting;

use Jumbo\Helpers\DescriptionWordHelper;
use Jumbo\Helpers\DocBlockHelper;
use Jumbo\Helpers\DocTypeMatchHelper;
use Jumbo\Helpers\DocTypeSpacingHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\ImportHelper;
use Jumbo\Helpers\PhpDocTagNames;
use Jumbo\Helpers\ReturnThisHelper;
use Jumbo\Helpers\SeeTagHelper;
use PHP_CodeSniffer\Exceptions\RuntimeException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\PassedParameters;
use PHPCSUtils\Utils\TextStrings;
use PHPStan\PhpDocParser\Ast\PhpDoc\ParamTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\ReturnTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\TypelessParamTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\VarTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use SlevomatCodingStandard\Helpers\PhpDocParserHelper;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper;
use Throwable;

/**
 * Checks the tags in a docblock: their names, the format of inline tags, and the `@param` and `@return` tags of a
 * function.
 *
 * PER Coding Style 3.1 has no rule for docblocks, so this is an extra rule. Each check has its own code:
 *
 * - Casing: a known tag name in its usual case, such as `return` for `Return`. The names are the ones
 *   SlevomatCodingStandard.Commenting.AnnotationName knows, so `inheritDoc` is written in camel case.
 * - Alias: an alias replaced by its main tag, in any case: `inheritDocs` by `inheritDoc`, `returns` by `return`, `type`
 *   and `const` by `var`, `deprec` by `deprecated`, `exception` and `throw` by `throws`, `licence` by `license`, and
 *   `examples` by `example`.
 * - InlineFormat: an inline tag written as `{@name description}`, with the `@` inside a single brace at each end, and
 *   no space after the opening brace or before the closing one. Only the tags that can be inline are checked.
 * - InheritDocAlone and InheritDocInTags: a docblock holding only `{@inheritDoc}`, made the `@inheritDoc` tag, which
 *   inherits the summary and tags too, and an inline `{@inheritDoc}` among the tags, where it inherits nothing.
 * - VarMisplaced, ParamMisplaced, ThrowsMisplaced and ClassTagMisplaced: a tag in the docblock of something it can't
 *   describe, such as a `@param` on a property. Not fixed.
 * - Spacing: exactly one space after every tag, and between the parts of the tags whose parts are known.
 * - MissingDeprecated: an element with a `#[\Deprecated]` attribute and no `@deprecated` tag, which is added.
 * - TypeSpacing: a generic type, in any tag, with no space or several after a comma, or any inside its brackets, such
 *   as `array< string,int >`. Only the type is read, not the tag's description or a string in the type.
 * - ExampleTarget: a warning for an `@example` that points to neither a file nor a URL, and isn't code.
 *
 * - The `@param` and `@return` tags of a function or method, each read by its main name, so `@returns` is checked as
 *   `@return`:
 *   - UnknownParam and DuplicateParam: a `@param` whose name matches no parameter, or repeats one. Only an identical
 *     repeat is fixed, as the description may be worth keeping, or the parameter may be what's missing.
 *   - ParamTypeMismatch and ReturnTypeMismatch: a type that doesn't match the native type, allowing the more specific
 *     PHPStan types, such as `list<int>` for `array`. A class, template or alias can't be compared without loading
 *     code, so a type with one isn't reported. Not fixed.
 *   - MissingType: a `@param` or `@return` without a type, as in `@param $x The value.`, fixed to the native type,
 *     or `mixed`. A `@return` whose first word starts its description, as in `@return The total.`, has no type. It
 *     isn't fixed where the word may be a class that can't be found.
 *   - Spacing: more than one space, or none, between the tag, its type, the variable and the description. The
 *     description itself isn't touched.
 *   - SelfReference: `this` or `@this` in a `@return`, fixed to `$this`, and `$self` or `@self`, fixed to `self`.
 *   - ReturnThis: `self` or the class's name in a `@return`, where every `return` is `return $this;`, fixed to `$this`.
 *   - ReturnVariable: a `@return` description that starts with a variable, usually a copied `@param` line, as in
 *     `@return int $count The count.` The variable is removed when the rest is empty or starts with a capital, and
 *     otherwise reported. It replaces PhpCollective.Commenting.DocBlockReturnTag, which has no fix.
 * - A `@var` tag, on a property, a constant or an inline variable:
 *   - VarTypeMismatch: a property's or typed constant's type that doesn't match the native type, as above. Not fixed.
 *   - MissingType and Spacing, as above, one-line doc comments included: `/**@var int*\/` becomes `/** @var int *\/`.
 *   - VarName: a variable name in a property's or constant's `@var`, which is redundant, and removed. An inline `@var`
 *     keeps its name.
 *   - VarNameOrder: an inline `@var` with the name before the type, as in `@var $a int`, reordered. Where the word
 *     after the name isn't a type, as in `@var $count The number.`, the type is missing, which is reported instead.
 *   - VarInBlockComment: an inline `@var` in a `/* *\/` comment, which tools ignore, made a doc comment.
 * - An `@see` or `@link` tag, inline ones included:
 *   - SeeUrl and LinkNotUrl: an `@see` that holds a web page's URL, made an `@link`, and an `@link` that holds anything
 *     else, made an `@see` where its target is clear.
 *   - SeeQualifiedName, SeeSelf and SeeParentheses: an element named by its fully qualified name, a member of the same
 *     class without `self::`, and a method, function or Drupal hook without `()`.
 *   - SeeAfterDescription: one straight after the description, made inline, unless it's over several lines.
 * - The order of the tags is checked by Jumbo.Commenting.PhpDocTagOrder.
 *
 * Block tags and inline tags are both checked. A block tag that a `use` statement imports, such as a Doctrine or JMS
 * annotation, is left alone, as is a name followed by `(` or `\`. Text that only looks like a tag, in the middle of a
 * sentence, isn't checked, nor is an inline tag split over two lines.
 *
 * The tag names are from SlevomatCodingStandard.Commenting.AnnotationName, which this sniff replaces in Jumbo, as its
 * block tag check skips every tag in a namespaced file. The inline format check is adapted from PHP-CS-Fixer's
 * phpdoc_inline_tag_normalizer.
 *
 * @copyright 2015 Slevomat.cz, s.r.o. (the tag names)
 * @copyright Fabien Potencier and Dariusz Rumiński (the inline format check)
 * @license MIT
 */
class PhpDocTagsSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_CASING = 'Casing';
    public const string CODE_ALIAS = 'Alias';
    public const string CODE_INLINE_FORMAT = 'InlineFormat';
    public const string CODE_UNKNOWN_PARAM = 'UnknownParam';
    public const string CODE_DUPLICATE_PARAM = 'DuplicateParam';
    public const string CODE_PARAM_TYPE_MISMATCH = 'ParamTypeMismatch';
    public const string CODE_RETURN_TYPE_MISMATCH = 'ReturnTypeMismatch';
    public const string CODE_MISSING_TYPE = 'MissingType';
    public const string CODE_SPACING = 'Spacing';
    public const string CODE_SELF_REFERENCE = 'SelfReference';
    public const string CODE_RETURN_THIS = 'ReturnThis';
    public const string CODE_TYPE_SPACING = 'TypeSpacing';
    public const string CODE_RETURN_VARIABLE = 'ReturnVariable';
    public const string CODE_VAR_TYPE_MISMATCH = 'VarTypeMismatch';
    public const string CODE_VAR_NAME = 'VarName';
    public const string CODE_VAR_NAME_ORDER = 'VarNameOrder';
    public const string CODE_VAR_IN_BLOCK_COMMENT = 'VarInBlockComment';
    public const string CODE_INHERIT_DOC_ALONE = 'InheritDocAlone';
    public const string CODE_INHERIT_DOC_IN_TAGS = 'InheritDocInTags';
    public const string CODE_VAR_MISPLACED = 'VarMisplaced';
    public const string CODE_PARAM_MISPLACED = 'ParamMisplaced';
    public const string CODE_THROWS_MISPLACED = 'ThrowsMisplaced';
    public const string CODE_CLASS_TAG_MISPLACED = 'ClassTagMisplaced';
    public const string CODE_MISSING_DEPRECATED = 'MissingDeprecated';
    public const string CODE_EXAMPLE_TARGET = 'ExampleTarget';
    public const string CODE_SEE_URL = 'SeeUrl';
    public const string CODE_LINK_NOT_URL = 'LinkNotUrl';
    public const string CODE_SEE_AFTER_DESCRIPTION = 'SeeAfterDescription';

    /**
     * The malformed self-references in a `@return`, with their fixes.
     *
     * @var array<string, string>
     */
    private const array SELF_REFERENCES = ['this' => '$this', '@this' => '$this', '$self' => 'self', '@self' => 'self'];

    /**
     * Aliases, in lower case, and the main tag that replaces each one.
     */
    private const array ALIASES = [
        'const' => 'var',
        'deprec' => 'deprecated',
        'examples' => 'example',
        'exception' => 'throws',
        'inheritdocs' => 'inheritDoc',
        'licence' => 'license',
        'returns' => 'return',
        'throw' => 'throws',
        'type' => 'var',
    ];

    /**
     * The tags in a function's block of tags, by main name, which a blank line separates from the other tags.
     */
    private const array BLOCK_TAGS = [
        'template',
        'template-covariant',
        'template-contravariant',
        ...DocBlockHelper::PARAM_TAGS,
        'return',
        'throws',
    ];

    /**
     * The tags whose first part, before the description, is always there: a type, a target or a URL.
     */
    private const array ONE_PART_TAGS = ['throws', 'see', 'link', 'uses', 'used-by'];

    /**
     * The tags whose first part is a version, when it starts with a digit.
     */
    private const array VERSION_TAGS = ['since', 'deprecated', 'version'];

    /**
     * Where a tag belongs, by main name: the kinds of docblock it doesn't belong in, and where it does.
     *
     * @var array<string, array{list<string>, string, string}>
     */
    private const array PLACES = [
        'var' => [['function', 'structure'], 'a property, a constant or a variable', self::CODE_VAR_MISPLACED],
        'param' => [['structure', 'property', 'constant'], 'a function or method', self::CODE_PARAM_MISPLACED],
        'return' => [['structure', 'property', 'constant'], 'a function or method', self::CODE_PARAM_MISPLACED],
        'throws' => [['structure', 'constant'], 'a function, a method or a property hook', self::CODE_THROWS_MISPLACED],
        'method' => [
            ['function', 'property', 'constant'],
            'a class, interface, trait or enum',
            self::CODE_CLASS_TAG_MISPLACED,
        ],
        'property' => [
            ['function', 'property', 'constant'],
            'a class, interface, trait or enum',
            self::CODE_CLASS_TAG_MISPLACED,
        ],
        'property-read' => [
            ['function', 'property', 'constant'],
            'a class, interface, trait or enum',
            self::CODE_CLASS_TAG_MISPLACED,
        ],
        'property-write' => [
            ['function', 'property', 'constant'],
            'a class, interface, trait or enum',
            self::CODE_CLASS_TAG_MISPLACED,
        ],
        'mixin' => [
            ['function', 'property', 'constant'],
            'a class, interface, trait or enum',
            self::CODE_CLASS_TAG_MISPLACED,
        ],
    ];

    /**
     * The tags whose inline format is checked. A longer name comes before a shorter one it starts with.
     */
    private const array INLINE_TAGS
        = ['example', 'id', 'inheritdocs', 'inheritdoc', 'internal', 'link', 'see', 'source', 'toc', 'tutorial'];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_DOC_COMMENT_OPEN_TAG, T_COMMENT];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        if ($tokens[$stackPtr]['code'] === T_COMMENT) {
            self::processBlockComment($phpcsFile, $stackPtr);
            return;
        }

        $closer = $tokens[$stackPtr]['comment_closer'];
        if (
            DocBlockHelper::isHeading($phpcsFile, $stackPtr)
            || self::checkInheritDocAlone($phpcsFile, $stackPtr, $closer)
        ) {
            return;
        }

        $fencedLines = DocBlockHelper::findFencedLines($phpcsFile, $stackPtr);
        $braceLines = DocBlockHelper::findBraceLines($phpcsFile, $stackPtr) + $fencedLines;
        $first = null;
        $last = null;
        for ($i = $stackPtr + 1; $i < $closer; $i++) {
            $isText = in_array($tokens[$i]['code'], [T_DOC_COMMENT_TAG, T_DOC_COMMENT_STRING], true);
            if (!$isText || isset($fencedLines[$tokens[$i]['line']])) {
                continue;
            }

            if ($first !== null && $last !== null && $tokens[$first]['line'] !== $tokens[$i]['line']) {
                self::processLine($phpcsFile, $first, $last, isset($braceLines[$tokens[$first]['line']]));
                $first = null;
            }

            $first ??= $i;
            $last = $i;
        }

        if ($first !== null && $last !== null) {
            self::processLine($phpcsFile, $first, $last, isset($braceLines[$tokens[$first]['line']]));
        }

        self::processSeeTags($phpcsFile, $stackPtr, $closer, $braceLines);
        self::checkSeeAfterDescription($phpcsFile, $stackPtr);
        $kind = DocBlockHelper::findTargetKind($phpcsFile, $stackPtr);
        $function = $kind === 'function' ? DocBlockHelper::findFunction($phpcsFile, $stackPtr) : null;
        if ($function !== null) {
            self::processFunctionTags($phpcsFile, $stackPtr, $function);
        }

        self::processVarTags($phpcsFile, $stackPtr, $braceLines);
        foreach (DocBlockHelper::findTags($phpcsFile, $stackPtr) as $tag) {
            if (isset($braceLines[$tokens[$tag]['line']])) {
                continue;
            }

            $name = self::mainName($tokens[$tag]['content']);
            self::checkPlacement($phpcsFile, $tag, $name, $kind);
            self::checkTagSpacing($phpcsFile, $tag, $name);
            if ($name === 'example') {
                self::checkExample($phpcsFile, $tag);
            }
        }

        DocTypeSpacingHelper::check($phpcsFile, $stackPtr, self::CODE_TYPE_SPACING);
        self::checkInheritDocInTags($phpcsFile, $stackPtr, $closer);
        self::checkDeprecated($phpcsFile, $stackPtr, $closer);
    }

    /**
     * Report an inline `@var` in a `/* *\/` comment, which tools ignore, and make it a doc comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the comment.
     */
    private static function processBlockComment(File $phpcsFile, int $stackPtr): void
    {
        $content = $phpcsFile->getTokens()[$stackPtr]['content'];
        if (preg_match('~^/\*(?!\*)\s*@var\s~', $content) !== 1 || !str_contains($content, '*/')) {
            return;
        }

        $error = 'An inline @var must be in a doc comment, /** */, which tools read';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_VAR_IN_BLOCK_COMMENT)) {
            $phpcsFile->fixer->replaceToken($stackPtr, '/**' . substr($content, 2));
        }
    }

    /**
     * Check the `@var` tags in a docblock.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param array<int, true> $braceLines The lines in a `{ ... }` block, where WordPress uses `@type` on purpose.
     */
    private static function processVarTags(File $phpcsFile, int $opener, array $braceLines): void
    {
        $tokens = $phpcsFile->getTokens();
        [$nativeType, $isDeclaration] = DocBlockHelper::findVarTarget($phpcsFile, $opener);
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            if (isset($braceLines[$tokens[$tag]['line']])) {
                continue;
            }

            $lower = strtolower(substr($tokens[$tag]['content'], 1));
            if ((self::ALIASES[$lower] ?? $lower) !== 'var') {
                continue;
            }

            $stringPtr = $tag + 2;
            $hasValue = ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
                && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
            [$value, $trailing] = $hasValue ? DocBlockHelper::splitValue($phpcsFile, $stringPtr) : ['', ''];
            if (trim($value) === '') {
                $phpcsFile->addError('The @%s tag must have a type', $tag, self::CODE_MISSING_TYPE, ['var']);
                continue;
            }

            if (!$isDeclaration && preg_match('/^(&?\$\w+)\s+(\S.*)$/s', $value, $match) === 1) {
                self::checkVarNameOrder($phpcsFile, $tag, $stringPtr, $match[1], $match[2], $trailing);
                continue;
            }

            $lexTokens = PhpDocParserHelper::getLexer()->tokenize($value);
            $node = PhpDocParserHelper::getParser()->parseTagValue(new TokenIterator($lexTokens), '@var');
            if (!$node instanceof VarTagValueNode) {
                continue;
            }

            if ($nativeType !== '') {
                self::checkType($phpcsFile, $tag, $node->type, $nativeType, self::CODE_VAR_TYPE_MISMATCH);
            }

            self::checkVarLayout($phpcsFile, $tag, $stringPtr, $node, $lexTokens, $isDeclaration);
        }

        self::checkOneLineSpacing($phpcsFile, $opener);
    }

    /**
     * Report an inline `@var` with its variable before the type, and move the type before it. The type is read with
     * PHPStan's parser, so `array<int, string>` is moved whole, and isn't fixed if it can't be read. A word that isn't
     * a type, as in `@var $count The number of users.`, starts the description, so the type is missing, and that's
     * reported instead.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param int $stringPtr The position of the tag's value.
     * @param string $variable The variable, as written.
     * @param string $rest The text after the variable, with no space at the start.
     * @param string $trailing The space after the value, which is kept.
     */
    private static function checkVarNameOrder(
        File $phpcsFile,
        int $tag,
        int $stringPtr,
        string $variable,
        string $rest,
        string $trailing,
    ): void {
        $lexTokens = PhpDocParserHelper::getLexer()->tokenize($rest);
        $node = PhpDocParserHelper::getParser()->parseTagValue(new TokenIterator($lexTokens), '@var');
        $type = $node instanceof VarTagValueNode ? DocBlockHelper::typeSource($node->type, $lexTokens) : null;
        $after = $type !== null && str_starts_with($rest, $type) ? substr($rest, strlen($type)) : null;
        $isWord = $node instanceof VarTagValueNode && $node->type instanceof IdentifierTypeNode && $after !== null;
        if ($isWord && DescriptionWordHelper::startsDescription($phpcsFile, $tag, (string) $type, $after)) {
            $phpcsFile->addError('The @%s tag must have a type', $tag, self::CODE_MISSING_TYPE, ['var']);
            return;
        }

        $error = 'An inline @var must have its type before the variable; found "%s"';
        $data = ["{$variable} {$rest}"];
        if ($after === null) {
            $phpcsFile->addError($error, $tag, self::CODE_VAR_NAME_ORDER, $data);
            return;
        }

        if ($phpcsFile->addFixableError($error, $tag, self::CODE_VAR_NAME_ORDER, $data)) {
            $phpcsFile->fixer->replaceToken($stringPtr, "{$type} {$variable}{$after}{$trailing}");
        }
    }

    /**
     * Report a `@var` without exactly one space between its parts, or with a redundant variable name on a declaration,
     * and fix both at once.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param int $stringPtr The position of the tag's value.
     * @param VarTagValueNode $node The value, as parsed.
     * @param list<array{string, int, int}> $lexTokens The value's tokens.
     * @param bool $isDeclaration Whether it's on a property or constant.
     */
    private static function checkVarLayout(
        File $phpcsFile,
        int $tag,
        int $stringPtr,
        VarTagValueNode $node,
        array $lexTokens,
        bool $isDeclaration,
    ): void {
        $tokens = $phpcsFile->getTokens();
        [$value, $trailing] = DocBlockHelper::splitValue($phpcsFile, $stringPtr);
        $type = DocBlockHelper::typeSource($node->type, $lexTokens);
        if ($type === null || !str_starts_with($value, $type)) {
            return;
        }

        $rest = substr($value, strlen($type));
        if (preg_match('/^(?:\s+(&?(?:\.\.\.)?\$\w+))?(?:\s+(.*))?$/s', $rest, $match) !== 1) {
            return;
        }

        $variable = $match[1] ?? '';
        $hasName = $variable !== '' && $isDeclaration;
        if ($hasName) {
            $error = 'The variable name in a property\'s or constant\'s @var is redundant; found "%s"';
            $fix = $phpcsFile->addFixableError($error, $tag, self::CODE_VAR_NAME, [$variable]);
            $variable = '';
        }

        $parts = array_filter([$type, $variable, $match[2] ?? ''], static fn(string $part): bool => $part !== '');
        $expected = implode(' ', $parts);
        $gap = $tokens[$tag + 1]['content'];
        $isSpaced = ($expected !== $value && !$hasName) || $gap !== ' ';
        if ($isSpaced) {
            $error = 'Expected one space between the parts of a @var tag';
            $fix = $phpcsFile->addFixableError($error, $tag, self::CODE_SPACING, []);
        }

        if (($hasName || $isSpaced) && ($fix ?? false)) {
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($tag + 1, ' ');
            $phpcsFile->fixer->replaceToken($stringPtr, "{$expected}{$trailing}");
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Report a one-line doc comment without one space after its `/**` and before its `*\/`, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     */
    private static function checkOneLineSpacing(File $phpcsFile, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$opener]['comment_closer'];
        if ($tokens[$opener]['line'] !== $tokens[$closer]['line'] || ($closer - $opener) < 2) {
            return;
        }

        $after = $tokens[$opener + 1];
        $before = $tokens[$closer - 1];
        $isAfterOk = $after['code'] === T_DOC_COMMENT_WHITESPACE && $after['content'] === ' ';
        $isBeforeOk = $before['code'] === T_DOC_COMMENT_WHITESPACE
            ? $before['content'] === ' '
            : str_ends_with($before['content'], ' ') && !str_ends_with($before['content'], '  ');
        if ($isAfterOk && $isBeforeOk) {
            return;
        }

        $error = 'Expected one space after the /** and before the */ of a one-line doc comment';
        if (!$phpcsFile->addFixableError($error, $opener, self::CODE_SPACING)) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        if (!$isAfterOk) {
            $after['code'] === T_DOC_COMMENT_WHITESPACE
                ? $phpcsFile->fixer->replaceToken($opener + 1, ' ')
                : $phpcsFile->fixer->addContent($opener, ' ');
        }

        if (!$isBeforeOk) {
            $phpcsFile
                ->fixer
                ->replaceToken(
                    $closer - 1,
                    $before['code'] === T_DOC_COMMENT_WHITESPACE ? ' ' : rtrim($before['content']) . ' ',
                );
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check a function's `@param` and `@return` tags.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $function The position of the `function` keyword.
     */
    private static function processFunctionTags(File $phpcsFile, int $opener, int $function): void
    {
        try {
            $parameters = [];
            foreach ($phpcsFile->getMethodParameters($function) as $parameter) {
                $parameters[$parameter['name']] = $parameter;
            }

            $returnType = $phpcsFile->getMethodProperties($function)['return_type'];
        } catch (RuntimeException) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $firstTags = [];
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            $name = self::mainName($tokens[$tag]['content'], false);
            $unprefixed = self::mainName($tokens[$tag]['content']);
            $isOtherParamTag = $name !== 'param' && in_array($unprefixed, DocBlockHelper::PARAM_TAGS, true);
            if ($name !== 'param' && $name !== 'return' && !$isOtherParamTag) {
                continue;
            }

            $stringPtr = $tag + 2;
            $hasValue = ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
                && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
            $value = $hasValue ? DocBlockHelper::splitValue($phpcsFile, $stringPtr)[0] : '';
            if ($isOtherParamTag) {
                $variable = DocBlockHelper::findParameterName($name, $value);
                if ($variable !== null) {
                    self::checkParamName($phpcsFile, $tag, $variable, $parameters);
                }

                continue;
            }

            if (
                $name === 'return' && $hasValue
                && (self::checkSelfReference($phpcsFile, $stringPtr, $value)
                    || self::checkReturnThis($phpcsFile, $function, $stringPtr, $value))
            ) {
                continue;
            }

            if (trim($value) === '') {
                $error = 'The @%s tag must have a type';
                if ($name === 'param') {
                    $phpcsFile->addError($error, $tag, self::CODE_MISSING_TYPE, [$name]);
                } elseif ($phpcsFile->addFixableError($error, $tag, self::CODE_MISSING_TYPE, [$name])) {
                    $phpcsFile->fixer->addContent($tag, ' ' . ($returnType !== '' ? $returnType : 'mixed'));
                }

                continue;
            }

            $lexTokens = PhpDocParserHelper::getLexer()->tokenize($value);
            $node = PhpDocParserHelper::getParser()->parseTagValue(new TokenIterator($lexTokens), "@{$name}");
            if ($node instanceof TypelessParamTagValueNode) {
                $type = $parameters[$node->parameterName]['type_hint'] ?? null;
                self::reportMissingType($phpcsFile, $tag, $stringPtr, $name, is_string($type) ? $type : null);
            }

            if (
                $node instanceof ReturnTagValueNode
                && DescriptionWordHelper::isUntypedReturn($phpcsFile, $tag, $node, $returnType)
            ) {
                $type = DescriptionWordHelper::mayBeClass((string) $node->type, $returnType) ? null : $returnType;
                self::reportMissingType($phpcsFile, $tag, $stringPtr, $name, $type);
                continue;
            }

            if ($node instanceof ParamTagValueNode || $node instanceof TypelessParamTagValueNode) {
                $variable = $node->parameterName;
                if (isset($firstTags[$variable])) {
                    self::reportDuplicateParam($phpcsFile, $tag, $firstTags[$variable], $variable);
                    continue;
                }

                self::checkParamName($phpcsFile, $tag, $variable, $parameters);
                $firstTags[$variable] = $tag;
            }

            if ($node instanceof ParamTagValueNode && isset($parameters[$node->parameterName])) {
                $parameter = $parameters[$node->parameterName];
                if (!$node->isVariadic && $parameter['variable_length'] !== true && $parameter['type_hint'] !== '') {
                    self::checkType(
                        $phpcsFile,
                        $tag,
                        $node->type,
                        $parameter['type_hint'],
                        self::CODE_PARAM_TYPE_MISMATCH,
                    );
                }
            }

            if ($node instanceof ReturnTagValueNode && $returnType !== '') {
                self::checkType($phpcsFile, $tag, $node->type, $returnType, self::CODE_RETURN_TYPE_MISMATCH);
            }

            if ($hasValue && $node instanceof ReturnTagValueNode && $node->description !== '') {
                if (self::checkReturnVariable($phpcsFile, $tag, $stringPtr, $node, $lexTokens)) {
                    continue;
                }
            }

            if ($hasValue && ($node instanceof ParamTagValueNode || $node instanceof ReturnTagValueNode)) {
                self::checkSpacing($phpcsFile, $tag, $stringPtr, $node, $lexTokens);
            }
        }
    }

    /**
     * Report a `@return` whose type is a malformed self-reference, such as `this` for `$this`, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stringPtr The position of the tag's value.
     * @param string $value The value.
     * @return bool True if it was reported.
     */
    private static function checkSelfReference(File $phpcsFile, int $stringPtr, string $value): bool
    {
        if (preg_match('/^(@?this|[@$]self)(?=\s|$)/', $value, $match) !== 1) {
            return false;
        }

        $expected = self::SELF_REFERENCES[$match[1]];
        $error = 'Use "%s", not "%s", in a @return tag';
        if ($phpcsFile->addFixableError($error, $stringPtr, self::CODE_SELF_REFERENCE, [$expected, $match[1]])) {
            $content = $phpcsFile->getTokens()[$stringPtr]['content'];
            $phpcsFile->fixer->replaceToken($stringPtr, $expected . substr($content, strlen($match[1])));
        }

        return true;
    }

    /**
     * Report a `@return` with `self` or the class's name, on a method that always returns `$this`, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $function The position of the `function` keyword.
     * @param int $stringPtr The position of the tag's value.
     * @param string $value The value.
     * @return bool True if it was reported.
     */
    private static function checkReturnThis(File $phpcsFile, int $function, int $stringPtr, string $value): bool
    {
        $fix = ReturnThisHelper::findFix($phpcsFile, $function, $value);
        if ($fix === null) {
            return false;
        }

        [$type, $expected] = $fix;
        $error = 'The method always returns $this, so write @return %s, not @return %s';
        if ($phpcsFile->addFixableError($error, $stringPtr, self::CODE_RETURN_THIS, [$expected, $type])) {
            $content = $phpcsFile->getTokens()[$stringPtr]['content'];
            $phpcsFile->fixer->replaceToken($stringPtr, $expected . substr($content, strlen($type)));
        }

        return true;
    }

    /**
     * Report a tag about a parameter, such as `@param` or `@param-out`, whose name matches no parameter.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param string $variable The parameter's name in the tag, with its `$`.
     * @param array<string, mixed> $parameters The function's parameters, by name.
     */
    private static function checkParamName(File $phpcsFile, int $tag, string $variable, array $parameters): void
    {
        if (!isset($parameters[$variable])) {
            $error = 'The @%s tag for %s matches no parameter';
            $data = [substr($phpcsFile->getTokens()[$tag]['content'], 1), $variable];
            $phpcsFile->addError($error, $tag, self::CODE_UNKNOWN_PARAM, $data);
        }
    }

    /**
     * Report a doc type that doesn't match the native type.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param TypeNode $docType The doc type.
     * @param string $nativeType The native type.
     * @param string $code The error code.
     */
    private static function checkType(
        File $phpcsFile,
        int $tag,
        TypeNode $docType,
        string $nativeType,
        string $code,
    ): void {
        if (DocTypeMatchHelper::matches($docType, $nativeType) !== false) {
            return;
        }

        $error = 'The type "%s" doesn\'t match the native type "%s"';
        $phpcsFile->addError($error, $tag, $code, [PhpDocParserHelper::getPrinter()->print($docType), $nativeType]);
    }

    /**
     * Report a `@param` or `@return` without exactly one space between its parts, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param int $stringPtr The position of the tag's value.
     * @param ParamTagValueNode|ReturnTagValueNode $node The value, as parsed.
     * @param list<array{string, int, int}> $lexTokens The value's tokens.
     */
    private static function checkSpacing(
        File $phpcsFile,
        int $tag,
        int $stringPtr,
        PhpDocTagValueNode $node,
        array $lexTokens,
    ): void {
        $tokens = $phpcsFile->getTokens();
        [$value, $trailing] = DocBlockHelper::splitValue($phpcsFile, $stringPtr);
        $type = DocBlockHelper::typeSource($node->type, $lexTokens);
        if ($type === null || !str_starts_with($value, $type)) {
            return;
        }

        $rest = substr($value, strlen($type));
        $pattern
            = $node instanceof ParamTagValueNode ? '/^\s+(&?(?:\.\.\.)?\$\S+)(?:\s+(.*))?$/s' : '/^()(?:\s+(.*))?$/s';
        if (preg_match($pattern, $rest, $match) !== 1) {
            return;
        }

        $parts = array_filter([$type, $match[1], $match[2] ?? ''], static fn(string $part): bool => $part !== '');
        $expected = implode(' ', $parts);
        $gap = $tokens[$tag + 1]['content'];
        if ($expected === $value && $gap === ' ') {
            return;
        }

        $error = 'Expected one space between the parts of a @%s tag';
        $name = $node instanceof ParamTagValueNode ? 'param' : 'return';
        if ($phpcsFile->addFixableError($error, $tag, self::CODE_SPACING, [$name])) {
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($tag + 1, ' ');
            $phpcsFile->fixer->replaceToken($stringPtr, "{$expected}{$trailing}");
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Report a `@return` description that starts with a variable, as in `@return int $count The count.`, and fix it by
     * removing the variable, when the rest is empty or starts with a capital, so reads as a sentence.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param int $stringPtr The position of the tag's value.
     * @param ReturnTagValueNode $node The parsed value.
     * @param list<array{string, int, int}> $lexTokens The value's tokens.
     * @return bool True if it was reported.
     */
    private static function checkReturnVariable(
        File $phpcsFile,
        int $tag,
        int $stringPtr,
        ReturnTagValueNode $node,
        array $lexTokens,
    ): bool {
        if (!str_starts_with($node->description, '$')) {
            return false;
        }

        $error = 'A @return description must not start with a variable; write a sentence instead';
        [$value, $trailing] = DocBlockHelper::splitValue($phpcsFile, $stringPtr);
        $type = DocBlockHelper::typeSource($node->type, $lexTokens);
        $rest = ($type !== null && str_starts_with($value, $type)) ? substr($value, strlen($type)) : '';
        $isFixable = preg_match('/^\s+\$\w+(?:\s+(.*))?$/s', $rest, $match) === 1
            && preg_match('/^(?:[A-Z]|$)/', $match[1] ?? '') === 1;
        if (!$isFixable) {
            $phpcsFile->addError($error, $tag, self::CODE_RETURN_VARIABLE);
            return true;
        }

        if ($phpcsFile->addFixableError($error, $tag, self::CODE_RETURN_VARIABLE)) {
            $description = $match[1] ?? '';
            $expected = ($description === '') ? $type : "{$type} {$description}";
            $phpcsFile->fixer->replaceToken($stringPtr, "{$expected}{$trailing}");
        }

        return true;
    }

    /**
     * Checks the text of one docblock line, and fixes it in one change.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $first The line's first tag or string token.
     * @param int $last The line's last tag or string token.
     * @param bool $isInBraces Whether the line is in a `{ ... }` block, where a block tag's name isn't checked.
     */
    private static function processLine(File $phpcsFile, int $first, int $last, bool $isInBraces): void
    {
        $tokens = $phpcsFile->getTokens();
        $text = '';
        for ($i = $first; $i <= $last; $i++) {
            $text .= $tokens[$i]['content'];
        }

        $fixed = self::fixInlineFormat($phpcsFile, $first, $text);
        if ($tokens[$first]['code'] === T_DOC_COMMENT_TAG && !$isInBraces) {
            $fixed = self::fixBlockTagName($phpcsFile, $first, $fixed);
        }

        $fixed = self::fixInlineTagNames($phpcsFile, $first, $fixed);
        if ($fixed === $text) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($first, $fixed);
        for ($i = $first + 1; $i <= $last; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Reports each badly formatted inline tag in the text, and returns the text with the fixes made.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The token to report on.
     * @param string $text The line's text.
     * @return string The text, fixed.
     */
    private static function fixInlineFormat(File $phpcsFile, int $stackPtr, string $text): string
    {
        // The description may have braces, in pairs.
        $pattern = '/(?:@\{+|\{+\h*@)\h*(' . implode('|', self::INLINE_TAGS)
            . ')\b((?:[^{}]|(\{(?:[^{}]|(?3))*\}))*)(\}+)/i';
        $callback = static function (array $matches) use ($phpcsFile, $stackPtr, $text): string {
            $found = (string) $matches[0][0];
            $expected = self::expectedInlineTag($matches, $text);
            if ($expected === $found) {
                return $found;
            }

            $error = 'Expected inline tag %s; found %s';
            $data = [$expected, $found];
            $fix = $phpcsFile->addFixableError($error, $stackPtr, self::CODE_INLINE_FORMAT, $data);

            return $fix ? $expected : $found;
        };

        return preg_replace_callback($pattern, $callback, $text, flags: PREG_OFFSET_CAPTURE) ?? $text;
    }

    /**
     * Get an inline tag's text as it should be written.
     *
     * @param array<int, array{?string, int}> $matches The parts of the tag, each with its offset: all of it, its
     *     name, its description, a pair of braces in that, and its closing braces.
     * @param string $text The line's text.
     * @return string The tag's text.
     */
    private static function expectedInlineTag(array $matches, string $text): string
    {
        $description = trim((string) $matches[2][0]);

        // A brace after the tag's may close one before it, as in `{"a": {@see b}}`.
        $before = substr($text, 0, $matches[0][1]);
        $open = max(0, substr_count($before, '{') - substr_count($before, '}'));
        $extra = str_repeat('}', min($open, strlen((string) $matches[4][0]) - 1));

        return "{@{$matches[1][0]}" . ($description === '' ? '' : " {$description}") . "}{$extra}";
    }

    /**
     * Reports a block tag's name if it's in the wrong case or an alias, and returns the text with the fix made.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The tag token.
     * @param string $text The line's text, starting with the tag.
     * @return string The text, fixed.
     */
    private static function fixBlockTagName(File $phpcsFile, int $stackPtr, string $text): string
    {
        if (preg_match('/^@([A-Za-z][\w-]*)(?=\s|$)/', $text, $matches) !== 1) {
            return $text;
        }

        $name = $matches[1];
        $expected = self::expectedName($name);
        if ($expected === null || self::isImported($phpcsFile, $stackPtr, $name)) {
            return $text;
        }

        if (!self::reportName($phpcsFile, $stackPtr, $name, $expected)) {
            return $text;
        }

        return "@{$expected}" . substr($text, strlen($matches[0]));
    }

    /**
     * Reports each inline tag name in the text that's in the wrong case or an alias, and returns the text with the
     * fixes made.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The token to report on.
     * @param string $text The line's text.
     * @return string The text, fixed.
     */
    private static function fixInlineTagNames(File $phpcsFile, int $stackPtr, string $text): string
    {
        $callback = static function (array $matches) use ($phpcsFile, $stackPtr): string {
            $expected = self::expectedName($matches[1]);
            if ($expected === null || !self::reportName($phpcsFile, $stackPtr, $matches[1], $expected)) {
                return $matches[0];
            }

            return "{@{$expected}";
        };

        return preg_replace_callback('/\{@([A-Za-z][\w-]*)(?=[\s}]|$)/', $callback, $text) ?? $text;
    }

    /**
     * Returns the name a tag should have, or null if it's correct or unknown.
     *
     * @param string $name The tag's name, without the `@`.
     * @return ?string The expected name, without the `@`.
     */
    private static function expectedName(string $name): ?string
    {
        $lower = strtolower($name);
        $expected = self::ALIASES[$lower] ?? PhpDocTagNames::all()[$lower] ?? null;

        return $expected === $name ? null : $expected;
    }

    /**
     * Reports a tag name that's in the wrong case or an alias.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The token to report on.
     * @param string $name The tag's name, without the `@`.
     * @param string $expected The expected name, without the `@`.
     * @return bool Whether to fix it.
     */
    private static function reportName(File $phpcsFile, int $stackPtr, string $name, string $expected): bool
    {
        if (isset(self::ALIASES[strtolower($name)])) {
            $error = 'Expected @%s; found the alias @%s';

            return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_ALIAS, [$expected, $name]);
        }

        $error = 'Expected @%s; found @%s';

        return $phpcsFile->addFixableError($error, $stackPtr, self::CODE_CASING, [$expected, $name]);
    }

    /**
     * Checks whether a `use` statement imports a tag's name, as for a Doctrine or JMS annotation.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The tag token.
     * @param string $name The tag's name, without the `@`.
     * @return bool True if the name is imported.
     */
    private static function isImported(File $phpcsFile, int $stackPtr, string $name): bool
    {
        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $stackPtr);

        return isset($useStatements[UseStatement::getUniqueId(UseStatement::TYPE_CLASS, $name)]);
    }

    /**
     * Get a tag's main name, in lower case: its alias resolved, and without a `phpstan-` or `psalm-` prefix.
     *
     * @param string $tag The tag, with its `@`.
     * @param bool $isPrefixDropped Whether to drop a `phpstan-` or `psalm-` prefix.
     * @return string The main name.
     */
    private static function mainName(string $tag, bool $isPrefixDropped = true): string
    {
        $lower = strtolower(substr($tag, 1));
        $unprefixed = preg_replace('/^(?:phpstan|psalm)-(?!suppress|check-type|trace)/', '', $lower) ?? $lower;
        if ($unprefixed !== $lower) {
            // A prefixed tag is never an alias: @phpstan-type defines a type alias, and isn't @type.
            return $isPrefixDropped ? $unprefixed : $lower;
        }

        return self::ALIASES[$lower] ?? $lower;
    }

    /**
     * Report a tag in the docblock of something it doesn't belong to.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param string $name The tag's main name.
     * @param string $kind The kind of thing the docblock documents.
     */
    private static function checkPlacement(File $phpcsFile, int $tag, string $name, string $kind): void
    {
        if (!isset(self::PLACES[$name])) {
            return;
        }

        [$wrongKinds, $place, $code] = self::PLACES[$name];
        if (in_array($kind, $wrongKinds, true)) {
            $error = 'The @%s tag belongs in the docblock of %s';
            $phpcsFile->addError($error, $tag, $code, [$name, $place]);
        }
    }

    /**
     * Report a tag without exactly one space between its parts, other than a `@param`, `@return` or `@var`, which have
     * their own checks, and fix it.
     *
     * The space after the tag is checked for every tag, and the space after the first part for a tag whose first part
     * is always there, or is a version. The description itself isn't touched.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param string $name The tag's main name.
     */
    private static function checkTagSpacing(File $phpcsFile, int $tag, string $name): void
    {
        $tokens = $phpcsFile->getTokens();
        $stringPtr = $tag + 2;
        $isValue = ($tokens[$tag + 1]['code'] ?? null) === T_DOC_COMMENT_WHITESPACE
            && ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
            && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
        if (in_array($name, ['param', 'return', 'var'], true) || !$isValue) {
            return;
        }

        [$value, $trailing] = DocBlockHelper::splitValue($phpcsFile, $stringPtr);
        $expected = $value;
        $hasFirstPart = in_array($name, self::ONE_PART_TAGS, true)
            || (in_array($name, self::VERSION_TAGS, true) && preg_match('/^v?\d/', $value) === 1);
        if ($hasFirstPart) {
            $expected = preg_replace('/^(\S+)\s+/', '$1 ', $value) ?? $value;
        }

        if ($expected === $value && $tokens[$tag + 1]['content'] === ' ') {
            return;
        }

        $error = 'Expected one space between the parts of a @%s tag';
        if ($phpcsFile->addFixableError($error, $tag, self::CODE_SPACING, [$name])) {
            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($tag + 1, ' ');
            $phpcsFile->fixer->replaceToken($stringPtr, "{$expected}{$trailing}");
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Report an `@example` tag that points to neither a file nor a URL, and isn't followed by code, which
     * Jumbo.Commenting.DocBlock turns into a fenced code block.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     */
    private static function checkExample(File $phpcsFile, int $tag): void
    {
        $tokens = $phpcsFile->getTokens();
        $stringPtr = $tag + 2;
        $hasValue = ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
            && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
        $value = $hasValue ? trim(DocBlockHelper::splitValue($phpcsFile, $stringPtr)[0]) : '';
        if (preg_match('~^(?:https?://\S+|[\w./-]+\.\w+)(?:\s|$)~', $value) === 1) {
            return;
        }

        if ($value !== '' && preg_match('/[;($=]|->/', $value) === 1) {
            return;
        }

        // Code on the next line, after a title or nothing, as in `@example Basic usage` then `$a = foo();`.
        $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $tag + ($hasValue ? 3 : 1));
        $isCodeAfter = $next !== false && $tokens[$next]['code'] === T_DOC_COMMENT_STRING
            && $tokens[$next]['line'] === $tokens[$tag]['line'] + 1
            && ($value === '' || preg_match('/[;($=]|->/', $tokens[$next]['content']) === 1);
        if ($isCodeAfter) {
            return;
        }

        $error = 'An @example tag must point to a file or a URL holding the example';
        $phpcsFile->addWarning($error, $tag, self::CODE_EXAMPLE_TARGET);
    }

    /**
     * Report a docblock whose only content is `{@inheritDoc}`, and make it the `@inheritDoc` tag.
     *
     * The inline form inherits only the parent's description, and the tag inherits its summary and tags too.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @return bool True if it was reported.
     */
    private static function checkInheritDocAlone(File $phpcsFile, int $opener, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $content = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if (in_array($tokens[$i]['code'], [T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], true)) {
                $content[] = $i;
            }
        }

        $string = $content[0] ?? null;
        $isAlone = count($content) === 1 && $string !== null && $tokens[$string]['code'] === T_DOC_COMMENT_STRING
            && trim($tokens[$string]['content']) === '{@inheritDoc}';
        if (!$isAlone) {
            return false;
        }

        $error = 'A docblock holding only {@inheritDoc} must use the @inheritDoc tag, which inherits the summary and '
            . 'tags too';
        if ($phpcsFile->addFixableError($error, $string, self::CODE_INHERIT_DOC_ALONE)) {
            $phpcsFile
                ->fixer
                ->replaceToken($string, str_replace('{@inheritDoc}', '@inheritDoc', $tokens[$string]['content']));
        }

        return true;
    }

    /**
     * Report an inline `{@inheritDoc}` among the tags, where it inherits nothing.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private static function checkInheritDocInTags(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $firstTag = DocBlockHelper::findTags($phpcsFile, $opener)[0] ?? null;
        if ($firstTag === null) {
            return;
        }

        for ($i = $firstTag; $i < $closer; $i++) {
            if (
                $tokens[$i]['code'] === T_DOC_COMMENT_STRING
                && stripos($tokens[$i]['content'], '{@inheritDoc}') !== false
            ) {
                $error = 'An inline {@inheritDoc} belongs in the description, not among the tags';
                $phpcsFile->addError($error, $i, self::CODE_INHERIT_DOC_IN_TAGS);
            }
        }
    }

    /**
     * Report a missing type in a `@param` or `@return`, and add the native type, or `mixed` if there's none.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the tag.
     * @param int $stringPtr The position of the tag's value.
     * @param string $name The tag's main name.
     * @param ?string $nativeType The native type, an empty string if there's none, or null if it can't be told.
     */
    private static function reportMissingType(
        File $phpcsFile,
        int $tag,
        int $stringPtr,
        string $name,
        ?string $nativeType,
    ): void {
        $error = 'The @%s tag must have a type';
        if ($nativeType === null) {
            $phpcsFile->addError($error, $tag, self::CODE_MISSING_TYPE, [$name]);

            return;
        }

        if ($phpcsFile->addFixableError($error, $tag, self::CODE_MISSING_TYPE, [$name])) {
            $content = $phpcsFile->getTokens()[$stringPtr]['content'];
            $phpcsFile->fixer->replaceToken($stringPtr, ($nativeType !== '' ? $nativeType : 'mixed') . " {$content}");
        }
    }

    /**
     * Report a `@param` that repeats one before it, and remove it if it's identical and on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $tag The position of the repeated tag.
     * @param int $firstTag The position of the first tag for the same parameter.
     * @param string $variable The parameter's name, with its `$`.
     */
    private static function reportDuplicateParam(File $phpcsFile, int $tag, int $firstTag, string $variable): void
    {
        $error = 'The @param tag for %s repeats one before it';
        $isIdentical = DocBlockHelper::lineText($phpcsFile, $tag) === DocBlockHelper::lineText($phpcsFile, $firstTag)
            && DocBlockHelper::isOneLineTag($phpcsFile, $tag);
        if (!$isIdentical) {
            $phpcsFile->addError($error, $tag, self::CODE_DUPLICATE_PARAM, [$variable]);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $tag, self::CODE_DUPLICATE_PARAM, [$variable])) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $line = $tokens[$tag]['line'];
        $start = $tag;
        while ($tokens[$start - 1]['line'] === $line) {
            $start--;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $start; $tokens[$i]['line'] === $line; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report an element with a `#[\Deprecated]` attribute and no `@deprecated` tag, and add the tag, built from the
     * attribute's `since` and message.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     */
    private static function checkDeprecated(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            if (self::mainName($tokens[$tag]['content']) === 'deprecated') {
                return;
            }
        }

        $attribute = self::findDeprecatedAttribute($phpcsFile, $closer);
        if ($attribute === null) {
            return;
        }

        $error = 'An element with a #[\Deprecated] attribute must have a @deprecated tag';
        if ($tokens[$opener]['line'] === $tokens[$closer]['line']) {
            $phpcsFile->addError($error, $attribute, self::CODE_MISSING_DEPRECATED);

            return;
        }

        if (!$phpcsFile->addFixableError($error, $attribute, self::CODE_MISSING_DEPRECATED)) {
            return;
        }

        $parts = ['@deprecated'];
        foreach (self::readDeprecatedArguments($phpcsFile, $attribute) as $part) {
            if ($part !== null && $part !== '') {
                $parts[] = $part;
            }
        }

        $tags = DocBlockHelper::findTags($phpcsFile, $opener);
        $lastTag = $tags === [] ? null : $tags[array_key_last($tags)];
        $isBlankNeeded
            = $lastTag === null || in_array(self::mainName($tokens[$lastTag]['content']), self::BLOCK_TAGS, true);
        $indentPtr = $closer - 1;
        $hasIndent = $tokens[$indentPtr]['code'] === T_DOC_COMMENT_WHITESPACE
            && $tokens[$indentPtr]['line'] === $tokens[$closer]['line'];
        $indent = $hasIndent ? $tokens[$indentPtr]['content'] : '';
        $lines = ($isBlankNeeded ? "{$indent}*\n" : '') . "{$indent}* " . implode(' ', $parts) . "\n";
        $phpcsFile->fixer->addContentBefore($hasIndent ? $indentPtr : $closer, $lines);
    }

    /**
     * Find a `#[\Deprecated]` attribute between a docblock and the declaration it documents.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closer The position of the docblock's `*\/`.
     * @return ?int The position of the attribute's name, or null if there's none.
     */
    private static function findDeprecatedAttribute(File $phpcsFile, int $closer): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(T_WHITESPACE, $closer + 1, null, true);
        while ($next !== false && $tokens[$next]['code'] === T_ATTRIBUTE && isset($tokens[$next]['attribute_closer'])) {
            $attributeCloser = $tokens[$next]['attribute_closer'];
            for ($i = $next + 1; $i < $attributeCloser; $i++) {
                $isTopLevel = ($tokens[$i]['nested_parenthesis'] ?? []) === [];
                $content = ltrim($tokens[$i]['content'], '\\');
                $isName = in_array($tokens[$i]['code'], [T_STRING, T_NAME_FULLY_QUALIFIED], true)
                    && $content === 'Deprecated';
                if ($isTopLevel && $isName && self::isGlobalDeprecated($phpcsFile, $i)) {
                    return $i;
                }
            }

            $next = $phpcsFile->findNext(T_WHITESPACE, $attributeCloser + 1, null, true);
        }

        return null;
    }

    /**
     * Check whether an attribute's name `Deprecated` means PHP's own `\Deprecated`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the name.
     * @return bool True if it does.
     */
    private static function isGlobalDeprecated(File $phpcsFile, int $namePtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $isQualified
            = $tokens[$namePtr]['code'] === T_NAME_FULLY_QUALIFIED || $tokens[$namePtr - 1]['code'] === T_NS_SEPARATOR;
        if ($isQualified || $phpcsFile->findPrevious(T_NAMESPACE, $namePtr) === false) {
            return true;
        }

        $useStatements = UseStatementHelper::getUseStatementsForPointer($phpcsFile, $namePtr);
        $useStatement = $useStatements[UseStatement::getUniqueId(UseStatement::TYPE_CLASS, 'Deprecated')] ?? null;

        return $useStatement !== null && $useStatement->getFullyQualifiedTypeName() === 'Deprecated';
    }

    /**
     * Read a `#[\Deprecated]` attribute's `since` and message, where each is a plain string.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the attribute's name.
     * @return array{?string, ?string} The `since` and the message, or null for one that isn't there.
     */
    private static function readDeprecatedArguments(File $phpcsFile, int $namePtr): array
    {
        try {
            $arguments = PassedParameters::getParameters($phpcsFile, $namePtr);
        } catch (Throwable) {
            return [null, null];
        }

        $message = null;
        $since = null;
        foreach ($arguments as $position => $argument) {
            $name = $argument['name'] ?? null;
            $isMessage = $name === 'message' || ($name === null && $position === 1);
            $isSince = $name === 'since' || ($name === null && $position === 2);
            $clean = (string) ($argument['clean'] ?? '');
            $isString = preg_match('/^(?:\'[^\']*\'|"[^"$\\\\]*")$/', $clean) === 1;
            if ($isString && $isMessage) {
                $message = TextStrings::stripQuotes($clean);
            } elseif ($isString && $isSince) {
                $since = TextStrings::stripQuotes($clean);
            }
        }

        return [$since, $message];
    }

    /**
     * Check the `@see` and `@link` tags in a docblock, and their inline forms: a URL in an `@link` and anything else in
     * an `@see`, and an element named as the file's code would.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param int $closer The position of its `*\/`.
     * @param array<int, true> $braceLines The lines in a `{ ... }` block, which aren't checked.
     */
    private static function processSeeTags(File $phpcsFile, int $opener, int $closer, array $braceLines): void
    {
        $tokens = $phpcsFile->getTokens();
        $classPtr = SeeTagHelper::findClass($phpcsFile, $opener);
        foreach (DocBlockHelper::findTags($phpcsFile, $opener) as $tag) {
            $name = $tokens[$tag]['content'];
            $stringPtr = $tag + 2;
            $hasValue = ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
                && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
            if (($name !== '@see' && $name !== '@link') || !$hasValue || isset($braceLines[$tokens[$tag]['line']])) {
                continue;
            }

            [$value, $trailing] = DocBlockHelper::splitValue($phpcsFile, $stringPtr);
            preg_match('/^(\S+)(.*)$/s', $value, $matches);
            [$fixedName, $fixedTarget, $import, $isFixing]
                = self::checkSeeTarget($phpcsFile, $tag, $classPtr, substr($name, 1), $matches[1] ?? '');
            if (!$isFixing) {
                continue;
            }

            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($tag, "@{$fixedName}");
            $phpcsFile->fixer->replaceToken($stringPtr, $fixedTarget . ($matches[2] ?? '') . $trailing);
            if ($import !== null) {
                ImportHelper::addImport($phpcsFile, $tag, $import);
            }

            $phpcsFile->fixer->endChangeset();
        }

        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_DOC_COMMENT_STRING && !isset($braceLines[$tokens[$i]['line']])) {
                self::processInlineSeeTags($phpcsFile, $i, $classPtr);
            }
        }
    }

    /**
     * Check the inline `{@see ...}` and `{@link ...}` tags in a docblock's text, outside backticks.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stringPtr The position of the text.
     * @param ?int $classPtr The position of the class the docblock is in or documents.
     */
    private static function processInlineSeeTags(File $phpcsFile, int $stringPtr, ?int $classPtr): void
    {
        $content = $phpcsFile->getTokens()[$stringPtr]['content'];
        $isFixing = false;
        $imports = [];
        $callback
            = static function (array $matches) use ($phpcsFile, $stringPtr, $classPtr, &$isFixing, &$imports): string {
                [$name, $target, $import, $isFix]
                    = self::checkSeeTarget($phpcsFile, $stringPtr, $classPtr, $matches[1], $matches[3]);
                $isFixing = $isFixing || $isFix;
                if ($isFix && $import !== null) {
                    $imports[] = $import;
                }

                return $isFix ? "{@{$name}{$matches[2]}{$target}" : $matches[0];
            };
        // An inline tag in backticks is code, so it's skipped.
        $pattern = '/`[^`]*`(*SKIP)(*FAIL)|\{@(see|link)(\s+)([^\s}]+)/';
        $fixed = preg_replace_callback($pattern, $callback, $content) ?? $content;
        if (!$isFixing) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($stringPtr, $fixed);
        foreach ($imports as $import) {
            ImportHelper::addImport($phpcsFile, $stringPtr, $import);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Report the problems with an `@see` or `@link` tag's target.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $pointer The position to report at.
     * @param ?int $classPtr The position of the class the docblock is in or documents.
     * @param string $name The tag's name, `see` or `link`.
     * @param string $target The target.
     * @return array{string, string, ?string, bool} The fixed name, the fixed target, a class to import, and whether
     *     to fix now.
     */
    private static function checkSeeTarget(
        File $phpcsFile,
        int $pointer,
        ?int $classPtr,
        string $name,
        string $target,
    ): array {
        $kind = SeeTagHelper::findKind($target);
        $fixedName = $name;
        $isFixing = false;
        if ($name === 'see' && $kind === 'url') {
            $error = 'An @see points to code or a file, so a web page is an @link; found "%s"';
            $isFixing = $phpcsFile->addFixableError($error, $pointer, self::CODE_SEE_URL, [$target]);
            $fixedName = 'link';
        } elseif ($name === 'link' && $kind !== 'url') {
            $error = 'An @link holds a complete http:// or https:// URL, so "%s" is an @see';
            if (in_array($kind, ['element', 'doc', 'hook', 'file'], true)) {
                $isFixing = $phpcsFile->addFixableError($error, $pointer, self::CODE_LINK_NOT_URL, [$target]);
                $fixedName = 'see';
            } else {
                $error = 'An @link must hold a complete http:// or https:// URL; found "%s"';
                $phpcsFile->addError($error, $pointer, self::CODE_LINK_NOT_URL, [$target]);
            }
        }

        if ($fixedName !== 'see' || $kind !== 'element') {
            return [$fixedName, $target, null, $isFixing];
        }

        [$issues, $import] = SeeTagHelper::findIssues($phpcsFile, $pointer, $classPtr, $target);
        $fixedTarget = $target;
        foreach ($issues as [$code, $error, $data, $fixed]) {
            if ($fixed === null) {
                $phpcsFile->addError($error, $pointer, $code, $data);
            } elseif ($phpcsFile->addFixableError($error, $pointer, $code, $data)) {
                $isFixing = true;
                $fixedTarget = $fixed;
            }
        }

        return [$fixedName, $fixedTarget, $fixedTarget === $target ? null : $import, $isFixing];
    }

    /**
     * Report the `@see` and `@link` tags straight after the description, with no blank line between, which are meant as
     * part of it, and make them inline, where they are. One straight after the summary, with no description, also gets
     * a blank line before it, so it starts the description.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     */
    private static function checkSeeAfterDescription(File $phpcsFile, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $tags = DocBlockHelper::findTags($phpcsFile, $opener);
        $first = $tags[0] ?? null;
        $before = $first === null
            ? false
            : $phpcsFile->findPrevious([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $first - 1, $opener);
        $isAfterText = $first !== null && $before !== false && $tokens[$before]['code'] === T_DOC_COMMENT_STRING
            && $tokens[$before]['line'] === $tokens[$first]['line'] - 1;
        if (!$isAfterText) {
            return;
        }

        // The run of @see and @link tags, each on the line after the one before.
        $run = [];
        foreach ($tags as $index => $tag) {
            $isNextLine = $index === 0 || $tokens[$tag]['line'] === $tokens[$tags[$index - 1]]['line'] + 1;
            $stringPtr = $tag + 2;
            $hasValue = ($tokens[$stringPtr]['code'] ?? null) === T_DOC_COMMENT_STRING
                && $tokens[$stringPtr]['line'] === $tokens[$tag]['line'];
            if (!$isNextLine || !in_array($tokens[$tag]['content'], ['@see', '@link'], true) || !$hasValue) {
                break;
            }

            $run[] = $tag;
        }

        $paragraphStart = $before;
        $previous = $phpcsFile->findPrevious([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $paragraphStart - 1, $opener);
        while ($previous !== false && $tokens[$previous]['line'] === $tokens[$paragraphStart]['line'] - 1) {
            $paragraphStart = $previous;
            $previous
                = $phpcsFile->findPrevious([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $paragraphStart - 1, $opener);
        }

        $isAfterSummary = $previous === false;
        $error = 'An @see or @link straight after the description is part of it, so it must be inline';
        foreach ($run as $index => $tag) {
            // One whose description goes on to the next line has no clear place for the closing brace.
            $next = $phpcsFile->findNext([T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG], $tag + 3);
            $isOneLine = $next === false || $tokens[$next]['code'] === T_DOC_COMMENT_TAG
                || $tokens[$next]['line'] > $tokens[$tag]['line'] + 1;
            $code = self::CODE_SEE_AFTER_DESCRIPTION;
            if (!FixerHelper::addFixableErrorIf($phpcsFile, $isOneLine, $error, $tag, $code)) {
                continue;
            }

            $phpcsFile->fixer->beginChangeset();
            $phpcsFile->fixer->replaceToken($tag, "{{$tokens[$tag]['content']}");
            $phpcsFile->fixer->replaceToken($tag + 2, rtrim($tokens[$tag + 2]['content']) . '}');
            if ($index === 0 && $isAfterSummary) {
                $lineStart = $tag;
                while ($tokens[$lineStart - 1]['line'] === $tokens[$tag]['line']) {
                    $lineStart--;
                }

                $indent
                    = $tokens[$lineStart]['code'] === T_DOC_COMMENT_WHITESPACE ? $tokens[$lineStart]['content'] : '';
                $phpcsFile->fixer->addContentBefore($lineStart, "{$indent}*\n");
            }

            $phpcsFile->fixer->endChangeset();
        }
    }
}
