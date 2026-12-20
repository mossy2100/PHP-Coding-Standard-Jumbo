<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use SlevomatCodingStandard\Helpers\AnnotationHelper;
use SlevomatCodingStandard\Helpers\DocCommentHelper;

/**
 * Helper class for the spaces in a generic doc type, such as `array<string, int>`.
 */
class DocTypeSpacingHelper
{
    /**
     * The brackets a type may have, by opener.
     */
    private const array BRACKETS = [
        Lexer::TOKEN_OPEN_ANGLE_BRACKET => Lexer::TOKEN_CLOSE_ANGLE_BRACKET,
        Lexer::TOKEN_OPEN_CURLY_BRACKET => Lexer::TOKEN_CLOSE_CURLY_BRACKET,
        Lexer::TOKEN_OPEN_PARENTHESES => Lexer::TOKEN_CLOSE_PARENTHESES,
        Lexer::TOKEN_OPEN_SQUARE_BRACKET => Lexer::TOKEN_CLOSE_SQUARE_BRACKET,
    ];

    /**
     * Report each tag with a generic type that doesn't have one space after each comma, and none before a comma or
     * inside the angle brackets, and fix it. The rest of the tag isn't read, and a type over several lines isn't
     * checked.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the docblock's `/**`.
     * @param string $errorCode The error's code.
     */
    public static function check(File $phpcsFile, int $opener, string $errorCode): void
    {
        $parsed = DocCommentHelper::parseDocComment($phpcsFile, $opener);
        if ($parsed === null) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $docTokens = $parsed->getTokens()->getTokens();
        $values = array_column($docTokens, Lexer::VALUE_OFFSET);
        $fencedLines = DocBlockHelper::findFencedLines($phpcsFile, $opener);
        $isFixing = false;
        foreach ($parsed->getNode()->getTags() as $tag) {
            $docLine = $tag->getAttribute(Attribute::START_LINE);
            $line = $tokens[$opener]['line'] + (is_int($docLine) ? $docLine - 1 : 0);
            $changes = [];
            foreach (AnnotationHelper::getAnnotationNodesByType($tag, GenericTypeNode::class) as $type) {
                $start = $type->getAttribute(Attribute::START_INDEX);
                $end = $type->getAttribute(Attribute::END_INDEX);
                if (is_int($start) && is_int($end)) {
                    $changes += self::findChanges($docTokens, $start, $end);
                }
            }

            if ($changes === [] || !is_int($line) || isset($fencedLines[$line])) {
                continue;
            }

            $pointer = $opener;
            while ($tokens[$pointer]['line'] < $line || $tokens[$pointer]['code'] !== T_DOC_COMMENT_TAG) {
                $pointer++;
            }

            $error = 'A generic type must have one space after each comma, and none inside its brackets, as in '
                . 'array<string, int>';
            if ($phpcsFile->addFixableError($error, $pointer, $errorCode)) {
                $isFixing = true;
                $values = array_replace($values, $changes);
            }
        }

        if ($isFixing) {
            DocTypeHelper::replace($phpcsFile, $opener, implode('', $values));
        }
    }

    /**
     * Find the changes to the spaces in a generic type.
     *
     * @param list<array{string, int, int}> $docTokens The docblock's tokens, from the doc parser.
     * @param int $start The index of the type's first token.
     * @param int $end The index of its last token.
     * @return array<int, string> The new value of each token that changes, by its index.
     */
    private static function findChanges(array $docTokens, int $start, int $end): array
    {
        $changes = [];
        $closers = [];
        for ($i = $start; $i <= $end; $i++) {
            $type = $docTokens[$i][Lexer::TYPE_OFFSET];
            if (isset(self::BRACKETS[$type])) {
                $closers[] = self::BRACKETS[$type];
            } elseif (end($closers) === $type) {
                array_pop($closers);
            }

            if ($i === $end || end($closers) !== Lexer::TOKEN_CLOSE_ANGLE_BRACKET) {
                continue;
            }

            // The gap after this token, which may have no token of its own.
            $isGap = $docTokens[$i + 1][Lexer::TYPE_OFFSET] === Lexer::TOKEN_HORIZONTAL_WS;
            $next = $docTokens[$isGap ? $i + 2 : $i + 1][Lexer::TYPE_OFFSET];
            if ($type === Lexer::TOKEN_HORIZONTAL_WS || in_array(Lexer::TOKEN_PHPDOC_EOL, [$type, $next], true)) {
                continue;
            }

            $isInside = $type === Lexer::TOKEN_OPEN_ANGLE_BRACKET
                || in_array($next, [Lexer::TOKEN_CLOSE_ANGLE_BRACKET, Lexer::TOKEN_COMMA], true);
            $expected = match (true) {
                $isInside => '',
                $type === Lexer::TOKEN_COMMA => ' ',
                default => null,
            };
            $found = $isGap ? $docTokens[$i + 1][Lexer::VALUE_OFFSET] : '';
            if ($expected === null || $found === $expected) {
                continue;
            }

            if ($isGap) {
                $changes[$i + 1] = $expected;
            } else {
                $changes[$i] = "{$docTokens[$i][Lexer::VALUE_OFFSET]}{$expected}";
            }
        }

        return $changes;
    }
}
