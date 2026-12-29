<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Helper class for Jumbo.Formatting.ExpressionFormat's string expressions: reading a chain of `.` operations, or a
 * string literal, into the fewest strings it can be written as, and laying them out.
 *
 * An expression is read into segments, each either text, as a list of atoms, or an operand that can't be interpolated,
 * as its code. Each pair of segments is joined by a `.`.
 */
class StringHelper
{
    /**
     * The number of atoms in each string literal read, by position.
     *
     * @var array<int, int>
     */
    private array $atomCounts = [];

    /**
     * The segments read.
     *
     * @var list<list<StringAtom>|string>
     */
    private array $segments = [];

    /**
     * The position of the first token of what was read.
     */
    private int $start = -1;

    /**
     * Whether layout() split a string inside a word, as the word is too long for its line.
     */
    public private(set) bool $hasSplitWord = false;

    /**
     * Constructor.
     *
     * @param File $phpcsFile The file being scanned.
     * @param InterpolationHelper $interpolation How the variables in a string are written.
     */
    public function __construct(
        private readonly File $phpcsFile,
        private readonly InterpolationHelper $interpolation = new InterpolationHelper(),
    ) {}

    /**
     * Read a chain of `.` operations, or a lone operand, into segments.
     *
     * @param ExpressionNode $node The node.
     * @return bool False if it can't be rewritten, as it has a string with `${` in it, or an operand with a closure,
     * `match` or anonymous class body over several lines.
     */
    public function read(ExpressionNode $node): bool
    {
        $this->start = $node->start;

        return $this->readNode($node);
    }

    /**
     * Get the segments read, with any text that's just one variable from an operand turned back into that operand.
     *
     * @return list<list<StringAtom>|string> The segments.
     */
    public function segments(): array
    {
        $segments = [];
        foreach ($this->segments as $segment) {
            if (is_array($segment) && count($segment) === 1 && $segment[0]->operand !== '') {
                $segment = $segment[0]->operand;
            }

            $segments[] = $segment;
        }

        return $segments;
    }

    /**
     * Write the segments read on one line.
     *
     * @return string The code.
     */
    public function flat(): string
    {
        $parts = [];
        foreach ($this->segments() as $segment) {
            $parts[] = is_string($segment) ? $segment : $this->render($segment);
        }

        return implode(' . ', $parts);
    }

    /**
     * Lay the segments read out over as few lines as they fit on, filling each line.
     *
     * Each line breaks before the last `.` that fits on it. A string that doesn't fit on a line of its own is split
     * after the last run of spaces, run of other characters, or variable that fits, or, if there's none, after the last
     * character that fits.
     *
     * @param int $column The number of characters before the expression on its first line.
     * @param int $indent The indent of each new line.
     * @param int $trailing The number of characters after the expression on its last line.
     * @param int $maxLineLength The maximum line length.
     * @return string The code.
     */
    public function layout(int $column, int $indent, int $trailing, int $maxLineLength): string
    {
        $heredoc = $this->layoutHeredoc($column, $indent, $trailing, $maxLineLength);
        if ($heredoc !== null) {
            return $heredoc;
        }

        $segments = $this->segments();
        $this->hasSplitWord = false;

        $code = '';
        $end = $column;
        $lineHasCode = false;
        $lastIndex = count($segments) - 1;
        $index = 0;
        while ($index <= $lastIndex) {
            $segment = $segments[$index];
            $text = is_string($segment) ? $segment : $this->render($segment);
            $joiner = $lineHasCode ? ' . ' : '';
            $needed = mb_strlen("{$joiner}{$text}") + ($index === $lastIndex ? $trailing : 0);
            $isUnsplittable = is_string($segment) || count($segment) < 2;
            if (($end + $needed) <= $maxLineLength || (!$lineHasCode && $isUnsplittable)) {
                $code .= "{$joiner}{$text}";
                $end += mb_strlen("{$joiner}{$text}");
                $lineHasCode = true;
                $index++;
                continue;
            }

            if (!$lineHasCode && is_array($segment)) {
                // A string too long for a line of its own is split, and the rest goes on the next line.
                $count = $this->splitPoint($segment, $end, $maxLineLength);
                $piece = self::piece(array_slice($segment, 0, $count));
                $code .= is_string($piece) ? $piece : $this->render($piece);
                $segments[$index] = self::piece(array_slice($segment, $count));
            }

            $code .= "\n" . str_repeat(' ', $indent) . '. ';
            $end = $indent + 2;
            $lineHasCode = false;
        }

        return $code;
    }

    /**
     * Get a piece of a string that's split: the variable's code, if it's just one, as the `.` next to it converts it to
     * a string anyway, or otherwise its atoms.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @return list<StringAtom>|string The variable's code, or the atoms.
     */
    private static function piece(array $atoms): array|string
    {
        return count($atoms) === 1 && $atoms[0]->kind === StringAtom::VARIABLE ? $atoms[0]->code() : $atoms;
    }

    /**
     * Find how many of a string's atoms go on the line, when it's too long to fit.
     *
     * The text is read as runs of spaces, runs of other characters, and variables. It breaks after the last of these
     * that fits, or, if there's none, after the last character that fits.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @param int $column The number of characters before the string.
     * @param int $maxLineLength The maximum line length.
     * @return int The number of atoms, from 1, and less than all of them.
     */
    private function splitPoint(array $atoms, int $column, int $maxLineLength): int
    {
        $lastFit = 0;
        $lastRunFit = 0;
        $count = count($atoms);
        for ($i = 1; $i < $count; $i++) {
            if (($column + mb_strlen($this->render(array_slice($atoms, 0, $i)))) > $maxLineLength) {
                break;
            }

            $lastFit = $i;
            $before = $atoms[$i - 1];
            $after = $atoms[$i];
            if (
                $before->kind === StringAtom::VARIABLE || $after->kind === StringAtom::VARIABLE
                || $before->isSpace() !== $after->isSpace()
            ) {
                $lastRunFit = $i;
            }
        }

        $fit = $lastRunFit > 0 ? $lastRunFit : $lastFit;
        $this->hasSplitWord = $this->hasSplitWord || $lastRunFit === 0;

        return max(1, $fit);
    }

    /**
     * Write a string's atoms as one string literal.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @return string The code.
     */
    public function render(array $atoms): string
    {
        return $this->isSingleQuoted($atoms, false) ? self::renderSingle($atoms) : self::renderDouble($atoms);
    }

    /**
     * Check whether a string's atoms are written single-quoted, or as a nowdoc rather than a heredoc.
     *
     * Only if every atom can be single-quoted: not an escape, and not a line break, unless it's a nowdoc. Then a string
     * that's exactly one literal as it's written keeps its quotes, as Squiz.Strings.DoubleQuoteUsage decides those, and
     * any other is single-quoted.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @param bool $isHeredoc Whether they're written as a heredoc or nowdoc.
     * @return bool True if they are.
     */
    private function isSingleQuoted(array $atoms, bool $isHeredoc): bool
    {
        $canBeSingle = array_all(
            $atoms,
            static fn(StringAtom $atom): bool => $atom->single !== null && ($isHeredoc || $atom->single !== "\n"),
        );
        if (!$canBeSingle) {
            return false;
        }

        $sources = array_unique(array_map(static fn(StringAtom $atom): int => $atom->source, $atoms));
        $source = count($sources) === 1 ? reset($sources) : -1;

        return $source < 0 || ($this->atomCounts[$source] ?? 0) !== count($atoms)
            || $this->phpcsFile->getTokens()[$source]['content'][0] === "'";
    }

    /**
     * Write atoms as a single-quoted string.
     *
     * @param list<StringAtom> $atoms The atoms, each of which can be single-quoted.
     * @return string The code.
     */
    private static function renderSingle(array $atoms): string
    {
        $code = '';
        foreach ($atoms as $index => $atom) {
            $text = (string) $atom->single;
            $next = isset($atoms[$index + 1]) ? (string) $atoms[$index + 1]->single : "'";

            // A backslash written alone would escape the next one, or the quote.
            if ($text === '\\' && ($next === '' || $next[0] === '\\' || $next[0] === "'")) {
                $text = '\\\\';
            }

            $code .= $text;
        }

        return "'{$code}'";
    }

    /**
     * Write atoms as a double-quoted string.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @return string The code.
     */
    private static function renderDouble(array $atoms): string
    {
        return '"' . self::renderDoubleBody($atoms, false) . '"';
    }

    /**
     * Write atoms as the body of a double-quoted string or a heredoc, which needs no `\"`, and has its `\n` written as
     * line breaks.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @param bool $isHeredoc Whether it's a heredoc's body.
     * @return string The code.
     */
    private static function renderDoubleBody(array $atoms, bool $isHeredoc): string
    {
        $code = '';
        foreach ($atoms as $index => $atom) {
            $next = isset($atoms[$index + 1]) ? $atoms[$index + 1]->double : '';
            $text = $isHeredoc ? (['\\"' => '"', '\\n' => "\n"][$atom->double] ?? $atom->double) : $atom->double;
            if (
                $atom->kind === StringAtom::TEXT && $text === '$' && preg_match('/^[A-Za-z_\x80-\xff{]/', $next) === 1
            ) {
                $text = '\\$';
            }

            // An octal or hex escape before a digit it would take in, from a string merged after it, is written in
            // full, as in `\0005` for `"\0" . "5"`.
            if (preg_match('/^\\\\([0-7]{1,2})$/', $text, $match) === 1 && preg_match('/^[0-7]/', $next) === 1) {
                $text = '\\' . str_pad($match[1], 3, '0', STR_PAD_LEFT);
            } elseif (preg_match('/^\\\\x([0-9A-Fa-f])$/', $text, $match) === 1 && ctype_xdigit($next[0] ?? '')) {
                $text = "\\x0{$match[1]}";
            }

            // A variable without braces gets them where it needs them. A text atom holds one character, so a `?->` and
            // the start of a name take four.
            if ($atom->kind === StringAtom::VARIABLE && $atom->simple) {
                $following = array_slice($atoms, $index + 1, 4);
                $after = implode('', array_map(static fn(StringAtom $next): string => $next->double, $following));
                if (InterpolationHelper::needsBraces($text, $code, $after)) {
                    $code = InterpolationHelper::appendBraced($code, $atom->code());
                    continue;
                }
            }

            $code .= $text;
        }

        return $code;
    }

    /**
     * Write what was read as a heredoc or nowdoc, if it's one string with two or more line breaks that doesn't fit on
     * its line, its line breaks counted as `\n`, and every line of the heredoc fits.
     *
     * @param int $column The number of characters before it on its first line.
     * @param int $indent The indent of the heredoc's body and closing marker.
     * @param int $trailing The number of characters after it on its last line.
     * @param int $maxLineLength The maximum line length.
     * @return ?string The code, or null if it isn't written as a heredoc.
     */
    public function layoutHeredoc(int $column, int $indent, int $trailing, int $maxLineLength): ?string
    {
        $segments = $this->segments();
        if (count($segments) !== 1 || !is_array($segments[0]) || !$this->canBeHeredoc()) {
            return null;
        }

        $flat = str_replace("\n", '\n', $this->render($segments[0]));
        if (($column + mb_strlen($flat) + $trailing) <= $maxLineLength) {
            return null;
        }

        $code = $this->heredoc($segments[0], $indent);
        if ($code === null) {
            return null;
        }

        // Every line must fit: the first with the code before it, and the last with the code after it.
        $lines = explode("\n", $code);
        $lastIndex = count($lines) - 1;
        foreach ($lines as $index => $line) {
            $before = $index === 0 ? $column : 0;
            $after = $index === $lastIndex ? $trailing : 0;
            if (($before + mb_strlen($line) + $after) > $maxLineLength) {
                return null;
            }
        }

        return $code;
    }

    /**
     * Check whether what was read can be written as a heredoc or nowdoc where it is.
     *
     * Not in a file whose line breaks aren't `\n`, as a heredoc's line breaks are the file's, so its value would
     * change. Nor in a function's parameters, where PHP_CodeSniffer loses track of the function's body after a heredoc.
     *
     * @return bool True if it can.
     */
    private function canBeHeredoc(): bool
    {
        if ($this->phpcsFile->eolChar !== "\n") {
            return false;
        }

        $tokens = $this->phpcsFile->getTokens();
        foreach (array_keys($tokens[$this->start]['nested_parenthesis'] ?? []) as $opener) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (is_int($owner) && in_array($tokens[$owner]['code'], [T_FUNCTION, T_CLOSURE, T_FN], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Find the last token of a string literal, which is one token per line when it's written over several.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of its first token.
     * @return int The position of its last token.
     */
    public static function findLiteralEnd(File $phpcsFile, int $ptr): int
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$ptr]['code'];
        if (!in_array($code, [T_CONSTANT_ENCAPSED_STRING, T_DOUBLE_QUOTED_STRING], true)) {
            return $ptr;
        }

        // Two strings are never next to each other, so a token of the same type is the same string's next line.
        while (isset($tokens[$ptr + 1]) && $tokens[$ptr + 1]['code'] === $code) {
            $ptr++;
        }

        return $ptr;
    }

    /**
     * Check whether a token is a later line of a string literal written over several lines.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $ptr The position of the token.
     * @return bool True if it is.
     */
    public static function isLiteralContinuation(File $phpcsFile, int $ptr): bool
    {
        $tokens = $phpcsFile->getTokens();

        return $ptr > 0 && $tokens[$ptr - 1]['code'] === $tokens[$ptr]['code'];
    }

    /**
     * Write a string with two or more line breaks as a heredoc, or as a nowdoc if it would be single-quoted, with its
     * body and closing marker at the given indent. The marker names the content's language only where that's certain:
     * JSON, XML or HTML, with no escape or variable in it. Otherwise it's TEXT, then TEXT2 and so on, if a line of the
     * content would end the heredoc early.
     *
     * @param list<StringAtom> $atoms The atoms.
     * @param int $indent The indent of the body and the closing marker.
     * @return ?string The code, or null if it has fewer than two line breaks.
     */
    public function heredoc(array $atoms, int $indent): ?string
    {
        $isNowdoc = $this->isSingleQuoted($atoms, true);
        $body = $isNowdoc
            ? implode(
                '',
                array_map(
                    static fn(StringAtom $atom): string
                        => ['\\\'' => "'", '\\\\' => '\\'][$atom->single] ?? (string) $atom->single,
                    $atoms,
                ),
            )
            : self::renderDoubleBody($atoms, true);
        $lines = explode("\n", $body);
        if (count($lines) < 3) {
            return null;
        }

        $isPlain = $isNowdoc
            || (!str_contains($body, '\\')
                && array_all($atoms, static fn(StringAtom $atom): bool => $atom->kind === StringAtom::TEXT));
        $marker = self::findMarker($body, $lines, $isPlain);
        $padding = str_repeat(' ', $indent);
        $code = $isNowdoc ? "<<<'{$marker}'\n" : "<<<{$marker}\n";
        foreach ($lines as $line) {
            $code .= ($line === '' ? '' : $padding . $line) . "\n";
        }

        return "{$code}{$padding}{$marker}";
    }

    /**
     * Find a heredoc's marker: the content's language where it's certain, or TEXT, with a number added if a line of the
     * content would end the heredoc early.
     *
     * @param string $body The heredoc's body.
     * @param list<string> $lines Its lines.
     * @param bool $isPlain Whether the body is the string's value, with no escape or variable in it.
     * @return string The marker.
     */
    private static function findMarker(string $body, array $lines, bool $isPlain): string
    {
        $name = $isPlain ? (self::findLanguage($body) ?? 'TEXT') : 'TEXT';
        $marker = $name;
        $number = 1;
        while (
            array_any(
                $lines,
                static fn(string $line): bool => preg_match("/^\\s*{$marker}(?![A-Za-z0-9_\\x80-\\xff])/", $line) === 1,
            )
        ) {
            $number++;
            $marker = "{$name}{$number}";
        }

        return $marker;
    }

    /**
     * Find the language of some text, where it's certain: JSON, XML or HTML.
     *
     * Used for a heredoc's marker, and for the language of a code block in a docblock.
     *
     * @param string $text The text.
     * @return ?string `JSON`, `XML` or `HTML`, or null if it's none of them for certain.
     */
    public static function findLanguage(string $text): ?string
    {
        $start = ltrim($text);

        return match (true) {
            in_array($start[0] ?? '', ['{', '['], true) && json_validate($text) => 'JSON',
            str_starts_with($start, '<?xml') && self::isXml($text) => 'XML',
            preg_match('/^(<!DOCTYPE\s+html|<html)/i', $start) === 1 => 'HTML',
            default => null,
        };
    }

    /**
     * Check whether text is well-formed XML.
     *
     * @param string $text The text.
     * @return bool True if it is.
     */
    private static function isXml(string $text): bool
    {
        $previous = libxml_use_internal_errors(true);
        $isXml = simplexml_load_string($text) !== false;
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $isXml;
    }

    /**
     * Read a node: a chain of `.` operations into its operands, or an operand.
     *
     * @param ExpressionNode $node The node.
     * @return bool False if it can't be rewritten.
     */
    private function readNode(ExpressionNode $node): bool
    {
        $tokens = $this->phpcsFile->getTokens();
        if ($node->kind === ExpressionNode::LEVEL && $tokens[$node->operators[0]]['code'] === T_STRING_CONCAT) {
            foreach ($node->children as $child) {
                if (!$this->readNode($child)) {
                    return false;
                }
            }

            return true;
        }

        return $this->readOperand($node->start, $node->end);
    }

    /**
     * Read an operand into text, if it can be written in a string, or as an operand.
     *
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return bool False if it can't be rewritten.
     */
    private function readOperand(int $start, int $end): bool
    {
        $tokens = $this->phpcsFile->getTokens();

        // A string conversion of the whole operand is redundant, as `.` converts its operands to strings.
        if ($tokens[$start]['code'] === T_STRING_CAST) {
            $castEnd = (int) $this->phpcsFile->findNext(T_WHITESPACE, $start + 1, $end + 1, true);
            $start = $this->isSingleOperand($castEnd, $end) ? $castEnd : $start;
        }

        if (
            TokenHelper::endsToStringCall($this->phpcsFile, $end) && ($end - 4) >= $start
            && $this->isSingleOperand($start, $end) && !isset(Tokens::CAST_TOKENS[$tokens[$start]['code']])
            && !in_array($tokens[$start]['code'], [T_MINUS, T_PLUS, T_BOOLEAN_NOT, T_BITWISE_NOT], true)
        ) {
            $end -= 4;
        }

        // Grouping parentheses around a chain of `.` operations aren't needed, as `.` is associative.
        if (
            $tokens[$start]['code'] === T_OPEN_PARENTHESIS && ($tokens[$start]['parenthesis_closer'] ?? null) === $end
            && ExpressionHelper::isGrouping($this->phpcsFile, $start)
        ) {
            $innerStart = $this->phpcsFile->findNext(T_WHITESPACE, $start + 1, $end, true);
            $innerEnd = $this->phpcsFile->findPrevious(T_WHITESPACE, $end - 1, $start, true);
            $inner = is_int($innerStart) && is_int($innerEnd)
                ? ExpressionParser::parse($this->phpcsFile, $innerStart, $innerEnd)
                : null;
            if (
                $inner !== null && $inner->kind === ExpressionNode::LEVEL
                && $tokens[$inner->operators[0]]['code'] === T_STRING_CONCAT
            ) {
                return $this->readNode($inner);
            }

            // Nor are they around one string literal or variable, or more parentheses, which are checked the same way.
            if (
                $inner !== null && $inner->kind !== ExpressionNode::LEVEL
                && ($inner->start === $inner->end || $inner->opener === $inner->start
                    || $this->readVariable($inner->start, $inner->end) !== null)
            ) {
                return $this->readOperand($inner->start, $inner->end);
            }
        }

        if ($start === $end || self::findLiteralEnd($this->phpcsFile, $start) === $end) {
            $atoms = $this->readLiteral($start);
            if ($atoms === null) {
                return false;
            }

            if ($atoms !== []) {
                $this->addText($atoms);
                return true;
            }
        }

        // An operand's code is written on one line, which a body over several lines can't be.
        if ($this->hasMultiLineBody($start, $end)) {
            return false;
        }

        $code = $this->code($start, $end);
        $variable = $this->readVariable($start, $end);
        if ($variable !== null) {
            [$written, $isSimple] = $this->interpolation->write($variable);
            $this->addText([new StringAtom(StringAtom::VARIABLE, null, $written, simple: $isSimple, operand: $code)]);
            return true;
        }

        $this->segments[] = $code;

        return true;
    }

    /**
     * Check whether an operand holds a closure, `match` or anonymous class whose body is over several lines, or a
     * closure or arrow function with attributes, each of which goes on a line of its own.
     *
     * @param int $start The position of the operand's first token.
     * @param int $end The position of its last token.
     * @return bool True if it does.
     */
    private function hasMultiLineBody(int $start, int $end): bool
    {
        $tokens = $this->phpcsFile->getTokens();
        for ($i = $start; $i <= $end; $i++) {
            $opener = $tokens[$i]['scope_opener'] ?? null;
            $closer = $tokens[$i]['scope_closer'] ?? null;
            if (
                in_array($tokens[$i]['code'], [T_CLOSURE, T_MATCH, T_ANON_CLASS], true) && is_int($opener)
                && is_int($closer) && $tokens[$opener]['line'] !== $tokens[$closer]['line']
            ) {
                return true;
            }

            if ($tokens[$i]['code'] === T_ATTRIBUTE && SingleLineHelper::isOnClosure($this->phpcsFile, $i)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether code is one operand, not an expression with an operator, such as `$a + $b` or `$a ? $b : $c`.
     *
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return bool True if it is.
     */
    private function isSingleOperand(int $start, int $end): bool
    {
        $node = ExpressionParser::parse($this->phpcsFile, $start, $end);

        return $node !== null && !in_array($node->kind, [ExpressionNode::LEVEL, ExpressionNode::TERNARY], true);
    }

    /**
     * Add text to the last segment, or start a new one.
     *
     * @param list<StringAtom> $atoms The text.
     */
    private function addText(array $atoms): void
    {
        $last = array_key_last($this->segments);
        if ($last !== null && is_array($this->segments[$last])) {
            $this->segments[$last] = [...$this->segments[$last], ...$atoms];
            return;
        }

        $this->segments[] = $atoms;
    }

    /**
     * Get code as it's written, but with the braces the variables in its strings should have.
     *
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @param bool $isOneLine Whether to write it on one line, with the white space between two tokens as one space.
     * @return string The code.
     */
    public function code(int $start, int $end, bool $isOneLine = true): string
    {
        $tokens = $this->phpcsFile->getTokens();
        $code = '';
        for ($i = $start; $i <= $end; $i++) {
            if ($tokens[$i]['code'] === T_DOUBLE_QUOTED_STRING) {
                $last = self::findLiteralEnd($this->phpcsFile, $i);
                $literal = $this->phpcsFile->getTokensAsString($i, $last - $i + 1);
                $code .= $this->interpolation->correctLiteral($literal);
                $i = $last;
                continue;
            }

            $code .= $isOneLine && $tokens[$i]['code'] === T_WHITESPACE ? ' ' : $tokens[$i]['content'];
        }

        return $code;
    }

    /**
     * Read a token as text, if it's a string literal.
     *
     * @param int $ptr The position of the token.
     * @return list<StringAtom>|null The atoms, an empty list if it isn't text, or null if it can't be rewritten.
     */
    private function readLiteral(int $ptr): ?array
    {
        // A literal written over several lines is one token per line.
        $tokens = $this->phpcsFile->getTokens();
        $token = $tokens[$ptr];
        $last = self::findLiteralEnd($this->phpcsFile, $ptr);
        // Its original content, as PHP_CodeSniffer replaces a tab at the start of a line with spaces.
        $content = $this->phpcsFile->getTokensAsString($ptr, $last - $ptr + 1, true);

        // A carriage return is left to Jumbo.Files.LineEndings, which fixes it as a line ending or escapes it.
        if (str_contains($content, "\r")) {
            return null;
        }

        if ($token['code'] === T_CONSTANT_ENCAPSED_STRING && $content[0] === "'") {
            $atoms = self::readSingleQuoted(substr($content, 1, -1), $ptr);
        } elseif ($token['code'] === T_CONSTANT_ENCAPSED_STRING && $content[0] === '"') {
            $atoms = self::readDoubleQuoted(substr($content, 1, -1), $ptr);
        } elseif ($token['code'] === T_DOUBLE_QUOTED_STRING) {
            $atoms = $this->readInterpolated($content, $ptr);
            if ($atoms === null) {
                return null;
            }
        } else {
            return [];
        }

        $this->atomCounts[$ptr] = count($atoms);

        return $atoms;
    }

    /**
     * Read the text of a single-quoted string.
     *
     * @param string $content The text between the quotes.
     * @param int $source The position of the literal.
     * @return list<StringAtom> The atoms.
     */
    private static function readSingleQuoted(string $content, int $source): array
    {
        $atoms = [];
        $length = strlen($content);
        for ($i = 0; $i < $length; $i++) {
            if ($content[$i] === '\\' && $i + 1 < $length && in_array($content[$i + 1], ['\\', "'"], true)) {
                $char = $content[$i + 1];
                $atoms[] = new StringAtom(StringAtom::TEXT, "\\{$char}", self::escapeDouble($char), $source);
                $i++;
                continue;
            }

            $char = self::character($content, $i);
            $atoms[] = self::characterAtom($char, $char, self::escapeDouble($char), $source);
            $i += strlen($char) - 1;
        }

        return $atoms;
    }

    /**
     * Read text from a double-quoted string, which has no variables in it.
     *
     * @param string $content The text.
     * @param int $source The position of the literal.
     * @return list<StringAtom> The atoms.
     */
    private static function readDoubleQuoted(string $content, int $source): array
    {
        $atoms = [];
        $pattern = '/\G(?:\\\\[0-7]{1,3}|\\\\x[0-9A-Fa-f]{1,2}|\\\\u\{[0-9A-Fa-f]+\}|\\\\?(?:[\x00-\x7f]|[\xc0-\xff][\x'
            . '80-\xbf]*))/';
        $offset = 0;
        $length = strlen($content);
        while ($offset < $length && preg_match($pattern, $content, $match, 0, $offset) === 1) {
            $text = $match[0];
            $offset += strlen($text);

            // A backslash before a line break isn't an escape, so it's a backslash of its own, as the line break is
            // written as `\n`.
            if ($text === "\\\n") {
                $atoms[] = new StringAtom(StringAtom::TEXT, '\\', '\\\\', $source);
                $text = "\n";
            }

            if ($text === "\n") {
                $atoms[] = self::characterAtom("\n", "\n", "\n", $source);
                continue;
            }

            $single = match ($text) {
                '\\\\' => '\\\\',
                '\\"' => '"',
                '\\$' => '$',
                "'" => "\\'",
                default => $text[0] === '\\' && strlen($text) > 1 ? null : $text,
            };
            $atoms[] = new StringAtom(StringAtom::TEXT, $single, $text, $source);
        }

        return $atoms;
    }

    /**
     * Make the atom for a character. A line break is written as `\n` in a double-quoted string, and as it is in a
     * nowdoc. Any other character is written as it is: an invisible one is left to
     * Jumbo.PHP.DisallowInvisibleCharacters, and a string with a carriage return isn't read at all.
     *
     * @param string $char The character.
     * @param ?string $single How it's written in a single-quoted string, or null if it can't be.
     * @param string $double How it's written in a double-quoted string.
     * @param int $source The position of the literal.
     * @return StringAtom The atom.
     */
    private static function characterAtom(string $char, ?string $single, string $double, int $source): StringAtom
    {
        return $char === "\n"
            ? new StringAtom(StringAtom::TEXT, "\n", '\n', $source)
            : new StringAtom(StringAtom::TEXT, $single, $double, $source);
    }

    /**
     * Read the text and variables of a double-quoted string with variables in it.
     *
     * @param string $content The string, with its quotes.
     * @param int $source The position of the literal.
     * @return list<StringAtom>|null The atoms, or null if it uses `${`.
     */
    private function readInterpolated(string $content, int $source): ?array
    {
        $parts = token_get_all("<?php {$content}");
        $atoms = [];
        $count = count($parts);
        for ($i = 1; $i < $count; $i++) {
            $part = $parts[$i];
            $id = is_array($part) ? $part[0] : null;
            $text = is_array($part) ? $part[1] : $part;
            if ($id === T_DOLLAR_OPEN_CURLY_BRACES) {
                return null;
            }

            if ($id === T_ENCAPSED_AND_WHITESPACE) {
                $atoms = [...$atoms, ...self::readDoubleQuoted($text, $source)];
                continue;
            }

            if ($id === T_CURLY_OPEN) {
                [$variable, $i] = self::readBracedInterpolation($parts, $i);
                $atoms[] = $this->variableAtom($variable, $source, false);
                continue;
            }

            if ($id === T_VARIABLE) {
                [$variable, $i] = self::readSimpleInterpolation($parts, $i);
                $atoms[] = $this->variableAtom($variable, $source, true);
            }
        }

        return $atoms;
    }

    /**
     * Make the atom for a variable already in a string, with the braces it should have, or as it's written if they
     * aren't checked.
     *
     * @param string $variable The variable, as it's written.
     * @param int $source The position of the literal.
     * @param bool $isSimple Whether it's written without braces.
     * @return StringAtom The atom.
     */
    private function variableAtom(string $variable, int $source, bool $isSimple): StringAtom
    {
        $atom = new StringAtom(StringAtom::VARIABLE, null, $variable, $source, $isSimple);
        if ($this->interpolation->keepsBraces()) {
            return $atom;
        }

        [$written, $isSimple] = $this->interpolation->write($atom->code());

        return new StringAtom(StringAtom::VARIABLE, null, $written, $source, $isSimple);
    }

    /**
     * Read a variable in braces in a double-quoted string, as in "{$a['b']}", from its { to the matching }.
     *
     * @param array<int, array{int, string, int}|string> $parts The string's tokens, from token_get_all().
     * @param int $index The position of its {.
     * @return array{string, int} The variable with its braces, and the position of its }.
     */
    private static function readBracedInterpolation(array $parts, int $index): array
    {
        $count = count($parts);
        $depth = 0;
        $variable = '';
        for (; $index < $count; $index++) {
            $piece = is_array($parts[$index]) ? $parts[$index][1] : $parts[$index];
            $variable .= $piece;
            $isOpener = is_array($parts[$index])
                ? $parts[$index][0] === T_CURLY_OPEN
                : in_array($piece, ['{', '['], true);
            $depth += $isOpener ? 1 : 0;
            $depth -= !is_array($parts[$index]) && in_array($piece, ['}', ']'], true) ? 1 : 0;
            if ($depth === 0) {
                break;
            }
        }

        return [$variable, $index];
    }

    /**
     * Read a variable without braces in a double-quoted string, as in "$a->b" or "$a[0]", with any property reads,
     * nullsafe property reads and array accesses after it.
     *
     * @param array<int, array{int, string, int}|string> $parts The string's tokens, from token_get_all().
     * @param int $index The position of its variable.
     * @return array{string, int} The variable as written, and the position of its last token.
     */
    private static function readSimpleInterpolation(array $parts, int $index): array
    {
        $count = count($parts);
        $variable = is_array($parts[$index]) ? $parts[$index][1] : $parts[$index];
        while (isset($parts[$index + 1])) {
            $next = $parts[$index + 1];
            $nextId = is_array($next) ? $next[0] : null;
            if (in_array($nextId, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)) {
                $variable .= "{$next[1]}{$parts[($index + 2)][1]}";
                $index += 2;
                continue;
            }

            if ($next === '[') {
                $index++;
                for (; $index < $count; $index++) {
                    $variable .= is_array($parts[$index]) ? $parts[$index][1] : $parts[$index];
                    if ($parts[$index] === ']') {
                        break;
                    }
                }

                continue;
            }

            break;
        }

        return [$variable, $index];
    }

    /**
     * Read an operand as a variable that can be interpolated: a variable, then any property reads, nullsafe property
     * reads, method calls and array accesses.
     *
     * @param int $start The position of its first token.
     * @param int $end The position of its last token.
     * @return ?string Its code, or null if it can't be interpolated.
     */
    private function readVariable(int $start, int $end): ?string
    {
        $tokens = $this->phpcsFile->getTokens();
        if ($tokens[$start]['code'] !== T_VARIABLE) {
            return null;
        }

        for ($i = $start + 1; $i <= $end; $i++) {
            $code = $tokens[$i]['code'];
            if (
                in_array($code, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)
                && ($tokens[$i + 1]['code'] ?? null) === T_STRING
            ) {
                $i++;
                if (($tokens[$i + 1]['code'] ?? null) === T_OPEN_PARENTHESIS && $i + 1 <= $end) {
                    $i = (int) $tokens[$i + 1]['parenthesis_closer'];
                }

                continue;
            }

            if ($code === T_OPEN_SQUARE_BRACKET && isset($tokens[$i]['bracket_closer'])) {
                $i = $tokens[$i]['bracket_closer'];
                continue;
            }

            return null;
        }

        return $this->code($start, $end);
    }

    /**
     * Write a character as it's written in a double-quoted string.
     *
     * @param string $char The character.
     * @return string The code.
     */
    private static function escapeDouble(string $char): string
    {
        return match ($char) {
            '\\' => '\\\\',
            '"' => '\\"',
            '$' => '\\$',
            default => $char,
        };
    }

    /**
     * Get the UTF-8 character at an offset.
     *
     * @param string $text The text.
     * @param int $offset The offset of its first byte.
     * @return string The character.
     */
    private static function character(string $text, int $offset): string
    {
        return preg_match('/\G(?:[\x00-\x7f]|[\xc0-\xff][\x80-\xbf]*|[\s\S])/', $text, $match, 0, $offset) === 1
            ? $match[0]
            : $text[$offset];
    }
}
