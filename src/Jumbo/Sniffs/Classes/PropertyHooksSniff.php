<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Classes;

use Jumbo\Helpers\ClassMembersHelper;
use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\LayoutHelper;
use Jumbo\Helpers\PropertyHookHelper;
use Jumbo\Helpers\TokenHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Checks a property's hooks: the layout of the hook list, its braces and a short hook's `=>`, `get` before `set`, and
 * which hooks a promoted constructor parameter may have.
 *
 * PER Coding Style 3.1, section 4.9, says:
 * - The opening brace MUST be on the same line as the property, after a single space.
 * - In the long form, the closing brace MUST be on its own line.
 * - The entire body of the hook definition, and the body of each hook, MUST be indented one level, and hooks MUST be
 *   separated by a line break. So in a list with a `{}` body, each hook starts on its own line, each body starts on
 *   the line after its `{`, and each `}` is first on its line. An empty body, `{}`, has nothing to move.
 * - Hooks MAY be separated by an additional blank line, so more than one blank line between them is reported.
 * - A short hook's `=>` MUST have a single space on either side, and its body MUST begin on the same line.
 * - A short hook listed inline MUST have a single space after the opening brace and before the closing one. Only a
 *   single hook whose expression doesn't wrap may be inline, so in a list of short hooks over several lines, each hook
 *   starts on its own line too.
 *
 * Section 4.10 requires `get` before `set` on an abstract or interface property, and every example in section 4.9 has
 * `get` first too, so every hook list is checked for it, as HookOrder.
 *
 * Section 4.10 says a list with no hook bodies, as on an interface or abstract property, MUST be on one line, as
 * `{ get; set; }`: a single space inside each brace, no space before each `;`, and a single space between operations.
 * A bodiless hook in a list with bodies also has no space before its `;`.
 *
 * Section 4.9's text doesn't say where a hook's own `{` goes, or how a `set` hook's parameter list is spaced. Its
 * examples show `get {` and `set(string $value)`, so both are checked: one space before a hook's `{`, and a `set`
 * hook's parameter list spaced like a method's. A space after a by-reference hook's `&`, as in `& get`, is reported by
 * Jumbo.Operators.UnaryOperatorSpacing.
 *
 * Section 4.9 also says hooks on a constructor-promoted property MUST be only a single hook, with a short-syntax body,
 * defined on a single line, e.g. `public string $name { set => ucfirst($value); }`. Anything else is reported as
 * TooComplex, with no fix, and the property should be declared in the class body. Such a hook list's bodies aren't
 * checked any further.
 *
 * Indentation is checked by Jumbo.WhiteSpace.ScopeIndent, an empty body and a blank line just inside a brace by
 * Jumbo.WhiteSpace.BlockBody, several statements on a line by Jumbo.Formatting.DisallowMultipleStatements, and a
 * comment or code after the closing brace by Jumbo.Formatting.AfterClosingBrace.
 */
class PropertyHooksSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_OPENER_NOT_ON_SAME_LINE = 'OpenerNotOnSameLine';
    public const string CODE_SPACE_BEFORE_OPENER = 'SpaceBeforeOpener';
    public const string CODE_CLOSER_NOT_ON_OWN_LINE = 'CloserNotOnOwnLine';
    public const string CODE_ARROW_SPACING = 'ArrowSpacing';
    public const string CODE_BODY_NOT_ON_SAME_LINE = 'BodyNotOnSameLine';
    public const string CODE_INLINE_SPACING = 'InlineSpacing';
    public const string CODE_BODILESS_LAYOUT = 'BodilessLayout';
    public const string CODE_SPACE_BEFORE_SEMICOLON = 'SpaceBeforeSemicolon';
    public const string CODE_HOOK_NOT_ON_OWN_LINE = 'HookNotOnOwnLine';
    public const string CODE_HOOK_BODY_NOT_ON_NEW_LINE = 'HookBodyNotOnNewLine';
    public const string CODE_HOOK_CLOSER_NOT_ON_OWN_LINE = 'HookCloserNotOnOwnLine';
    public const string CODE_SPACE_BEFORE_HOOK_BRACE = 'SpaceBeforeHookBrace';
    public const string CODE_TOO_MANY_BLANK_LINES_BETWEEN_HOOKS = 'TooManyBlankLinesBetweenHooks';
    public const string CODE_SPACE_BEFORE_HOOK_PARAMETERS = 'SpaceBeforeHookParameters';
    public const string CODE_SPACE_INSIDE_HOOK_PARAMETERS = 'SpaceInsideHookParameters';
    public const string CODE_HOOK_ORDER = 'HookOrder';
    public const string CODE_TOO_COMPLEX = 'TooComplex';

    /**
     * The number of spaces in one indent.
     */
    public int $indent = 4;

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_VARIABLE];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (!ClassMembersHelper::isPropertyVariable($phpcsFile, $stackPtr)) {
            return;
        }

        $hookList = PropertyHookHelper::findHookList($phpcsFile, $stackPtr);
        if ($hookList === null) {
            return;
        }

        [$opener, $closer] = $hookList;

        self::checkPromoted($phpcsFile, $stackPtr, $opener, $closer);
        self::checkOpener($phpcsFile, $opener);
        self::checkHookOrder($phpcsFile, $opener, $closer);

        self::checkHookParameters($phpcsFile, $opener, $closer);

        $arrows = self::findArrows($phpcsFile, $opener, $closer);
        $hasBlockBody = $phpcsFile->findNext(T_OPEN_CURLY_BRACKET, $opener + 1, $closer) !== false;
        if ($arrows === [] && !$hasBlockBody) {
            self::checkBodiless($phpcsFile, $opener, $closer);
            return;
        }

        foreach ($arrows as $arrow) {
            self::checkArrow($phpcsFile, $arrow);
        }

        self::checkBodilessSemicolons($phpcsFile, $opener, $closer);
        $tokens = $phpcsFile->getTokens();

        $isPromoted = ClassMembersHelper::isPromotedParameter($phpcsFile, $stackPtr);
        $hasHookBodies = !$isPromoted && $this->checkHookBodies($phpcsFile, $opener, $closer);

        // A list on one line with a `{}` body is long form too. Its closing brace moves in the same pass as the rest,
        // as ScopeIndent and ConsistentIndent can't agree on the indentation after a line with two closing braces.
        // Only a single hook may be inline, so a list of two is as well.
        $hasSeveral = !$isPromoted && count(PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? []) > 1;
        if ($hasHookBodies || $hasSeveral || $tokens[$opener]['line'] !== $tokens[$closer]['line']) {
            // A list of short hooks that isn't inline has each hook on its own line too.
            if (!$hasHookBodies && !$isPromoted) {
                $this->checkHookStarts($phpcsFile, $opener, $closer);
            }

            self::checkLongFormCloser($phpcsFile, $opener, $closer);
            if (!$isPromoted) {
                self::checkBlankLinesBetweenHooks($phpcsFile, $opener, $closer);
            }
        } elseif ($arrows !== []) {
            self::checkInlineSpacing($phpcsFile, $opener, $closer);
        }
    }

    /**
     * Report hooks on a promoted constructor parameter that aren't a single short hook on one line.
     *
     * It isn't fixed, as moving the property and its hooks into the class body is a bigger rewrite than a fixer should
     * risk.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the property's variable.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkPromoted(File $phpcsFile, int $stackPtr, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        if (!ClassMembersHelper::isPromotedParameter($phpcsFile, $stackPtr)) {
            return;
        }

        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer);
        $isSingleShortHook = $hooks !== null && count($hooks) === 1 && $hooks[0]['bodyOpener'] === null;
        if ($isSingleShortHook && $tokens[$opener]['line'] === $tokens[$closer]['line']) {
            return;
        }

        $phpcsFile->addError(
            'A hook on a promoted constructor parameter must be a single hook with a short body, on one line; declare '
                . 'the property "%s" in the class body instead.',
            $stackPtr,
            self::CODE_TOO_COMPLEX,
            [$tokens[$stackPtr]['content']],
        );
    }

    /**
     * Check that the opening brace is on the property's line, after a single space.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     */
    private static function checkOpener(File $phpcsFile, int $opener): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        if ($previous === false) {
            return;
        }

        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $previous + 1, $opener) !== false;
        if ($tokens[$previous]['line'] !== $tokens[$opener]['line']) {
            $error = 'The opening brace of a property\'s hooks must be on the same line as the property';
            $code = self::CODE_OPENER_NOT_ON_SAME_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, !$hasComment, $error, $opener, $code)) {
                FixerHelper::replaceBetween($phpcsFile, $previous, $opener, ' ');
            }

            return;
        }

        if ($hasComment || $phpcsFile->getTokensAsString($previous + 1, $opener - $previous - 1) === ' ') {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Expected 1 space before the opening brace of a property\'s hooks',
            $opener,
            self::CODE_SPACE_BEFORE_OPENER,
        );
        if ($fix) {
            FixerHelper::replaceBetween($phpcsFile, $previous, $opener, ' ');
        }
    }

    /**
     * Check that a short hook's `=>` has a single space on either side, with the body starting on its line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $arrow The position of the `=>`.
     */
    private static function checkArrow(File $phpcsFile, int $arrow): void
    {
        $tokens = $phpcsFile->getTokens();
        $name = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $arrow - 1, null, true);
        $body = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $arrow + 1, null, true);
        if ($name === false || $body === false) {
            return;
        }

        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $name + 1, $body) !== false;
        if ($tokens[$body]['line'] !== $tokens[$arrow]['line']) {
            $error = 'The body of a short property hook must begin on the same line as its "=>"';
            $code = self::CODE_BODY_NOT_ON_SAME_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, !$hasComment, $error, $arrow, $code)) {
                FixerHelper::replaceBetween($phpcsFile, $arrow, $body, ' ');
            }

            return;
        }

        $before = $phpcsFile->getTokensAsString($name + 1, $arrow - $name - 1);
        $after = $phpcsFile->getTokensAsString($arrow + 1, $body - $arrow - 1);
        if ($hasComment || ($before === ' ' && $after === ' ')) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Expected 1 space either side of a property hook\'s "=>"',
            $arrow,
            self::CODE_ARROW_SPACING,
        );
        if ($fix) {
            $phpcsFile->fixer->beginChangeset();
            FixerHelper::setBetween($phpcsFile, $name, $arrow, ' ');
            FixerHelper::setBetween($phpcsFile, $arrow, $body, ' ');
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check that the closing brace of a hook list over several lines is on its own line. A comment or code after it is
     * reported by Jumbo.Formatting.AfterClosingBrace.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkLongFormCloser(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        if ($previous !== false && $tokens[$previous]['line'] === $tokens[$closer]['line']) {
            $error = 'The closing brace of a property\'s hooks must be on its own line';
            if ($phpcsFile->addFixableError($error, $closer, self::CODE_CLOSER_NOT_ON_OWN_LINE)) {
                $indent = str_repeat(' ', LayoutHelper::lineIndent($phpcsFile, $opener));
                FixerHelper::replaceBetween($phpcsFile, $previous, $closer, "{$phpcsFile->eolChar}{$indent}");
            }
        }
    }

    /**
     * Check a `set` hook's parameter list as a method's: no space after `set`, and none just inside the parentheses. A
     * line break just inside them is left alone, as in a split list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkHookParameters(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        foreach (PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? [] as $hook) {
            $parenOpener = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $hook['namePtr'] + 1, null, true);
            if ($parenOpener === false || $tokens[$parenOpener]['code'] !== T_OPEN_PARENTHESIS) {
                continue;
            }

            $parenCloser = $tokens[$parenOpener]['parenthesis_closer'] ?? null;
            if (!is_int($parenCloser)) {
                continue;
            }

            if ($parenOpener !== ($hook['namePtr'] + 1)) {
                self::reportHookParameterSpace(
                    $phpcsFile,
                    $hook['namePtr'],
                    $parenOpener,
                    'There must be no space between a hook\'s name and its parameter list',
                    self::CODE_SPACE_BEFORE_HOOK_PARAMETERS,
                );
            }

            $first = $parenOpener + 1;
            if ($tokens[$first]['code'] === T_WHITESPACE && !str_contains($tokens[$first]['content'], "\n")) {
                $next = $phpcsFile->findNext(T_WHITESPACE, $first, null, true);
                if ($next !== false && $next !== $parenCloser) {
                    self::reportHookParameterSpace(
                        $phpcsFile,
                        $parenOpener,
                        $next,
                        'There must be no space just inside a hook\'s parameter list',
                        self::CODE_SPACE_INSIDE_HOOK_PARAMETERS,
                    );
                }
            }

            $last = $parenCloser - 1;
            $previous = $phpcsFile->findPrevious(T_WHITESPACE, $last, null, true);
            $isSameLine = $previous !== false && $tokens[$previous]['line'] === $tokens[$parenCloser]['line'];
            if ($tokens[$last]['code'] === T_WHITESPACE && $isSameLine && $previous !== $parenOpener) {
                self::reportHookParameterSpace(
                    $phpcsFile,
                    $previous,
                    $parenCloser,
                    'There must be no space just inside a hook\'s parameter list',
                    self::CODE_SPACE_INSIDE_HOOK_PARAMETERS,
                );
            }
        }
    }

    /**
     * Report whitespace in a hook's parameter list, and fix it by removing it, unless a comment is in the way.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $before The position of the token before the whitespace.
     * @param int $after The position of the token after the whitespace.
     * @param string $error The message.
     * @param string $code The error code.
     */
    private static function reportHookParameterSpace(
        File $phpcsFile,
        int $before,
        int $after,
        string $error,
        string $code,
    ): void {
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $before + 1, $after) === false;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $after, $code)) {
            FixerHelper::replaceBetween($phpcsFile, $before, $after, '');
        }
    }

    /**
     * Check that the hooks of a list over several lines have at most one blank line between them.
     *
     * Section 4.9 says hooks in the long form MUST be separated by at least a single line break, and MAY be separated
     * by an additional blank line, and its example shows both. So one blank line is allowed, and more isn't. Hooks on
     * the same line are left to HookNotOnOwnLine.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkBlankLinesBetweenHooks(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? [];
        $previousEnd = null;
        foreach ($hooks as $hook) {
            $start = $hook['start'];
            if ($previousEnd === null || $tokens[$previousEnd]['line'] === $tokens[$start]['line']) {
                $previousEnd = $hook['end'];
                continue;
            }

            if (LayoutHelper::countBlankLinesBetween($phpcsFile, $previousEnd, $start) > 1) {
                self::reportTooManyBlankLines($phpcsFile, $previousEnd, $start);
            }

            $previousEnd = $hook['end'];
        }
    }

    /**
     * Report more than one blank line between hooks, and fix it to one if there's nothing but whitespace between them.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $previousEnd The position of the end of the first hook.
     * @param int $start The position of the start of the second hook.
     */
    private static function reportTooManyBlankLines(File $phpcsFile, int $previousEnd, int $start): void
    {
        $error = 'There must be no more than one blank line between hooks';
        $isFixable = $phpcsFile->findNext(T_WHITESPACE, $previousEnd + 1, $start, true) === false;
        $code = self::CODE_TOO_MANY_BLANK_LINES_BETWEEN_HOOKS;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $start, $code)) {
            $indent = str_repeat(' ', $phpcsFile->getTokens()[$start]['column'] - 1);
            $eol = $phpcsFile->eolChar;
            FixerHelper::replaceBetween($phpcsFile, $previousEnd, $start, "{$eol}{$eol}{$indent}");
        }
    }

    /**
     * Check that an inline hook list has a single space after its opening brace and before its closing one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkInlineSpacing(File $phpcsFile, int $opener, int $closer): void
    {
        $first = $phpcsFile->findNext(T_WHITESPACE, $opener + 1, $closer, true);
        $last = $phpcsFile->findPrevious(T_WHITESPACE, $closer - 1, $opener, true);
        if ($first === false || $last === false) {
            return;
        }

        $after = $phpcsFile->getTokensAsString($opener + 1, $first - $opener - 1);
        $before = $phpcsFile->getTokensAsString($last + 1, $closer - $last - 1);
        if ($after === ' ' && $before === ' ') {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'Expected 1 space after the opening brace and before the closing brace of an inline property hook',
            $opener,
            self::CODE_INLINE_SPACING,
        );
        if ($fix) {
            $phpcsFile->fixer->beginChangeset();
            FixerHelper::setBetween($phpcsFile, $opener, $first, ' ');
            FixerHelper::setBetween($phpcsFile, $last, $closer, ' ');
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check that a list with no hook bodies is written as `{ get; set; }`, on one line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkBodiless(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        $operations = [];
        $start = $opener + 1;
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_SEMICOLON) {
                $operations[] = self::joinOperation($phpcsFile, $start, $i) . ';';
                $start = $i + 1;
            }
        }

        $expected = ' ' . implode(' ', $operations) . ' ';
        $actual = $phpcsFile->getTokensAsString($opener + 1, $closer - $opener - 1);
        if ($operations === [] || $actual === $expected) {
            return;
        }

        $error = 'A property hook list with no bodies must be written on one line, with single spaces, e.g. "{ get; '
            . 'set; }"';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $opener + 1, $closer) === false;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $opener, self::CODE_BODILESS_LAYOUT)) {
            FixerHelper::replaceBetween($phpcsFile, $opener, $closer, $expected);
        }
    }

    /**
     * Write a hook with no body on one line: one space in place of a line break, or of whatever follows an attribute
     * block. The content of an attribute block is kept.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the hook's first token.
     * @param int $end The position of its `;`.
     * @return string The hook, without its `;`.
     */
    private static function joinOperation(File $phpcsFile, int $start, int $end): string
    {
        $tokens = $phpcsFile->getTokens();
        $result = '';
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i]['code'] === T_ATTRIBUTE && is_int($tokens[$i]['attribute_closer'] ?? null)) {
                $attributeEnd = $tokens[$i]['attribute_closer'];
                $result .= "{$phpcsFile->getTokensAsString($i, $attributeEnd - $i + 1)} ";
                $i = $phpcsFile->findNext(T_WHITESPACE, $attributeEnd + 1, null, true) - 1;
                continue;
            }

            if ($tokens[$i]['code'] !== T_WHITESPACE) {
                $result .= $tokens[$i]['content'];
                continue;
            }

            $next = (int) $phpcsFile->findNext(T_WHITESPACE, $i, null, true);
            $space = $phpcsFile->getTokensAsString($i, $next - $i);
            $result .= str_contains($space, $phpcsFile->eolChar) ? ' ' : $space;
            $i = $next - 1;
        }

        return trim($result);
    }

    /**
     * Check that a bodiless hook, in a list that also has bodies, has no space before its `;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkBodilessSemicolons(File $phpcsFile, int $opener, int $closer): void
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $opener + 1; $i < $closer; $i++) {
            $jumpTo = TokenHelper::findCloser($tokens[$i]);
            if (is_int($jumpTo) && $jumpTo > $i && $jumpTo < $closer) {
                $i = $jumpTo;
                continue;
            }

            if ($tokens[$i]['code'] !== T_SEMICOLON || $tokens[$i - 1]['code'] !== T_WHITESPACE) {
                continue;
            }

            // Only a bodiless hook's `;` follows its name directly.
            $name = $phpcsFile->findPrevious(T_WHITESPACE, $i - 1, $opener, true);
            if ($name === false || !in_array(strtolower($tokens[$name]['content']), ['get', 'set'], true)) {
                continue;
            }

            // A member named `get` or `set`, as in `get => $this->set ;`, isn't a hook's name.
            $beforeName = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $name - 1, $opener, true);
            $accesses = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON];
            if ($beforeName !== false && in_array($tokens[$beforeName]['code'], $accesses, true)) {
                continue;
            }

            $fix = $phpcsFile->addFixableError(
                'There must be no space before the ";" of a property hook with no body',
                $i,
                self::CODE_SPACE_BEFORE_SEMICOLON,
            );
            if ($fix) {
                FixerHelper::replaceBetween($phpcsFile, $name, $i, '');
            }
        }
    }

    /**
     * Check the layout of a list with at least one `{}` body: each hook starts on its own line, and each body is on its
     * own lines, between its braces.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     * @return bool True if the list has a `{}` body.
     */
    private function checkHookBodies(File $phpcsFile, int $opener, int $closer): bool
    {
        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? [];
        $bodies = array_values(array_filter(array_column($hooks, 'bodyOpener'), is_int(...)));

        // A short hook may be inline, and a list with no bodies must be, so only a `{}` body rules them out.
        if ($bodies === []) {
            return false;
        }

        $hookIndent = LayoutHelper::lineIndent($phpcsFile, $opener) + $this->indent;
        $this->checkHookStarts($phpcsFile, $opener, $closer);

        foreach ($bodies as $body) {
            self::checkHookBrace($phpcsFile, $body);

            $this->checkHookBody($phpcsFile, $body, $hookIndent);
        }

        return true;
    }

    /**
     * Check that each hook in a list that isn't inline starts on its own line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private function checkHookStarts(File $phpcsFile, int $opener, int $closer): void
    {
        // Where a hook can end, so another can start: the list's opening brace, a `;`, or a body's closing brace.
        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? [];
        $hookIndent = LayoutHelper::lineIndent($phpcsFile, $opener) + $this->indent;
        foreach ([$opener, ...array_column($hooks, 'end')] as $boundary) {
            self::checkHookStart($phpcsFile, $boundary, $closer, $hookIndent);
        }
    }

    /**
     * Check that whatever follows the end of a hook, or the list's opening brace, isn't a hook on the same line.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $boundary The position of the token before the hook.
     * @param int $closer The position of the hook list's closing brace.
     * @param int $hookIndent The number of spaces a hook is indented.
     */
    private static function checkHookStart(File $phpcsFile, int $boundary, int $closer, int $hookIndent): void
    {
        $tokens = $phpcsFile->getTokens();
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $boundary + 1, $closer, true);
        if ($next === false || $tokens[$next]['line'] !== $tokens[$boundary]['line']) {
            return;
        }

        $error = 'A property hook must start on its own line, unless the list is a single short hook on one line';
        $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $boundary + 1, $next) === false;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $next, self::CODE_HOOK_NOT_ON_OWN_LINE)) {
            FixerHelper::replaceBetween(
                $phpcsFile,
                $boundary,
                $next,
                $phpcsFile->eolChar . str_repeat(' ', $hookIndent),
            );
        }
    }

    /**
     * Check that a hook's opening brace is exactly one space after its name or parameters.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $bodyOpener The position of the hook's opening brace.
     */
    private static function checkHookBrace(File $phpcsFile, int $bodyOpener): void
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $bodyOpener - 1, null, true);
        if ($previous === false) {
            return;
        }

        $isOneSpace = ($bodyOpener - $previous) === 2 && $tokens[$bodyOpener - 1]['content'] === ' ';
        if ($isOneSpace && !isset(Tokens::COMMENT_TOKENS[$tokens[$previous]['code']])) {
            return;
        }

        $error = "A property hook's opening brace must be one space after its name or parameters";
        $isFixable = !isset(Tokens::COMMENT_TOKENS[$tokens[$previous]['code']]);
        $code = self::CODE_SPACE_BEFORE_HOOK_BRACE;
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $bodyOpener, $code)) {
            FixerHelper::replaceBetween($phpcsFile, $previous, $bodyOpener, ' ');
        }
    }

    /**
     * Check that a hook's body starts on the line after its opening brace, and that its closing brace is first on its
     * line. An empty body has nothing to move. A comment may follow the opening brace.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $bodyOpener The position of the hook's opening brace.
     * @param int $hookIndent The number of spaces a hook is indented.
     */
    private function checkHookBody(File $phpcsFile, int $bodyOpener, int $hookIndent): void
    {
        $tokens = $phpcsFile->getTokens();
        $bodyCloser = $tokens[$bodyOpener]['bracket_closer'] ?? null;
        if (!is_int($bodyCloser)) {
            return;
        }

        $last = $phpcsFile->findPrevious(T_WHITESPACE, $bodyCloser - 1, $bodyOpener, true);
        if ($last === false || $last === $bodyOpener) {
            return;
        }

        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $bodyOpener + 1, $bodyCloser, true);
        if ($first !== false && $tokens[$first]['line'] === $tokens[$bodyOpener]['line']) {
            $error = 'The body of a property hook must start on the line after its opening brace';
            $isFixable = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $bodyOpener + 1, $first) === false;
            $code = self::CODE_HOOK_BODY_NOT_ON_NEW_LINE;
            if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $first, $code)) {
                $indent = str_repeat(' ', $hookIndent + $this->indent);
                FixerHelper::replaceBetween($phpcsFile, $bodyOpener, $first, "{$phpcsFile->eolChar}{$indent}");
            }
        }

        if ($tokens[$last]['line'] !== $tokens[$bodyCloser]['line']) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            'The closing brace of a property hook must be on its own line',
            $bodyCloser,
            self::CODE_HOOK_CLOSER_NOT_ON_OWN_LINE,
        );
        if ($fix) {
            FixerHelper::replaceBetween(
                $phpcsFile,
                $last,
                $bodyCloser,
                $phpcsFile->eolChar . str_repeat(' ', $hookIndent),
            );
        }
    }

    /**
     * Check that the `get` hook comes before the `set` hook, when a property has both.
     *
     * PER Coding Style 3.1, section 4.10, requires this order for an abstract or interface property with no hook
     * bodies, and every example in section 4.9 follows it, so every hook list is checked, including ones with bodies,
     * `&` or attributes. The fix swaps the two hooks, with their attributes, modifiers and bodies. It isn't offered if
     * there's a comment between the hooks.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     */
    private static function checkHookOrder(File $phpcsFile, int $opener, int $closer): void
    {
        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer);
        if ($hooks === null) {
            return;
        }

        $getIndex = null;
        $setIndex = null;
        foreach ($hooks as $index => $hook) {
            if ($hook['name'] === 'get') {
                $getIndex = $index;
            } elseif ($hook['name'] === 'set') {
                $setIndex = $index;
            }
        }

        if ($getIndex === null || $setIndex === null || $getIndex < $setIndex) {
            return;
        }

        $error = 'The get hook must come before the set hook';
        $setHook = $hooks[$setIndex];
        $getHook = $hooks[$getIndex];
        $isFixable = !self::hasCommentBetweenHooks($phpcsFile, $opener, $closer, $hooks);
        $code = self::CODE_HOOK_ORDER;
        if (!FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $setHook['namePtr'], $code)) {
            return;
        }

        $setText = $phpcsFile->getTokensAsString($setHook['start'], $setHook['end'] - $setHook['start'] + 1);
        $getText = $phpcsFile->getTokensAsString($getHook['start'], $getHook['end'] - $getHook['start'] + 1);
        $phpcsFile->fixer->beginChangeset();
        foreach ([[$setHook, $getText], [$getHook, $setText]] as [$hook, $text]) {
            $phpcsFile->fixer->replaceToken($hook['start'], $text);
            for ($i = $hook['start'] + 1; $i <= $hook['end']; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether there's a comment in the hook list outside the hooks themselves.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     * @param list<array{name: string, start: int, end: int, namePtr: int, hasBody: bool, arrowPtr: ?int,
     *     bodyOpener: ?int}> $hooks The hooks.
     * @return bool True if there's a comment between, before or after the hooks.
     */
    private static function hasCommentBetweenHooks(File $phpcsFile, int $opener, int $closer, array $hooks): bool
    {
        $from = $opener + 1;
        foreach ([...$hooks, ['start' => $closer, 'end' => $closer]] as $hook) {
            if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $from, $hook['start']) !== false) {
                return true;
            }

            $from = $hook['end'] + 1;
        }

        return false;
    }

    /**
     * Find the `=>` of each short hook in a hook list, skipping any inside a hook's parameters or body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     * @return list<int> The positions.
     */
    private static function findArrows(File $phpcsFile, int $opener, int $closer): array
    {
        $hooks = PropertyHookHelper::parseHooks($phpcsFile, $opener, $closer) ?? [];

        return array_values(array_filter(array_column($hooks, 'arrowPtr'), is_int(...)));
    }
}
