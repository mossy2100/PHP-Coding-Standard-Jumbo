<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\Functions;

use Jumbo\Helpers\AttributeHelper;
use Jumbo\Helpers\EmptyBodyHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\VariableScopeHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Scopes;
use PHPCSUtils\Utils\TextStrings;
use SlevomatCodingStandard\Helpers\ScopeHelper;
use SlevomatCodingStandard\Sniffs\Functions\RequireArrowFunctionSniff as SlevomatSniff;

/**
 * Requires an arrow function for a closure with an empty body, or whose body is only a `return`, where that doesn't
 * change what it does.
 *
 * PER Coding Style 3.1 section 7 says an empty closure SHOULD be replaced with an arrow function, "if possible", as in
 * `fn() => null`. That's a warning, as EmptyClosure. It isn't possible for a closure with a `void` or `never` return
 * type, as an arrow function always returns a value, so that one is left alone. So is a closure that returns by
 * reference. The fix drops a `use` list, as an empty body doesn't use it.
 *
 * With checkEmptyOnly off, an extra rule, a closure whose body is only a `return` is an error too. The parent sniff
 * converts any such closure, which can change its meaning or break it:
 *
 * - An arrow function captures every outer variable it uses, so `function () { return $x; }`, which doesn't see an
 *   outer `$x`, would start returning it.
 * - A bare `return;` becomes `fn() =>`, which PHP rejects.
 *
 * So that closure is only converted when its `return` has an expression, and every variable in the expression is a
 * parameter, a `use` variable, `$this` or a superglobal.
 *
 * Neither kind is converted, or reported, where an arrow function can't take its place:
 *
 * - In a constant expression (PHP 8.5), such as a constant's value, which allows a closure but not an arrow function.
 * - With a variable by reference in its `use` list. Binding one creates the variable in the scope around the closure,
 *   even when the body is empty, and an arrow function captures by value.
 *
 * An arrow function's body runs to the end of the expression, so an operator after the closure would join it:
 * `function () { return 1; } ?? null` would become `fn() => 1 ?? null`, which returns `1 ?? null`. And PHP rejects an
 * arrow function on the right of `|>` without parentheses. So a converted closure with an operator before or after it
 * goes in parentheses, as in `(fn() => 1) ?? null`. Rather than list the operators, the sniff lists what isn't one,
 * such as an assignment before the closure or a comma after it, so an operator PHP adds later is covered.
 *
 * A closure with a comment in a part the fix would remove is reported, but not fixed, so the comment isn't lost.
 */
class RequireArrowFunctionSniff extends SlevomatSniff
{
    /**
     * The code for an empty closure. One that only returns has the parent's, RequiredArrowFunction.
     */
    public const string CODE_EMPTY_CLOSURE = 'EmptyClosure';

    /**
     * The tokens before a closure that aren't operators: an opening bracket, a comma, a `=>`, a `return` or `yield`, a
     * named argument's colon, and those that end the statement before. An assignment isn't one either.
     */
    private const array NOT_OPERATORS_BEFORE = [
        T_OPEN_PARENTHESIS,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_SHORT_ARRAY,
        T_COMMA,
        T_DOUBLE_ARROW,
        T_MATCH_ARROW,
        T_FN_ARROW,
        T_RETURN,
        T_YIELD,
        T_COLON,
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
    ];

    /**
     * The tokens after a closure that aren't operators: those that end the expression it's in.
     */
    private const array NOT_OPERATORS_AFTER = [
        T_SEMICOLON,
        T_COMMA,
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_SHORT_ARRAY,
        T_CLOSE_CURLY_BRACKET,
        T_CLOSE_TAG,
    ];

    /**
     * The function keywords whose parentheses hold parameters, where a closure can only be a default value.
     */
    private const array FUNCTION_KEYWORDS = [T_FUNCTION, T_CLOSURE, T_FN];

    /**
     * The closing braces, by their owner, that close part of an expression, rather than a block before it.
     */
    private const array EXPRESSION_BODY_OWNERS = [T_CLOSURE, T_MATCH, T_ANON_CLASS];

    /**
     * The variables every scope sees, so using one in an arrow function captures nothing.
     */
    private const array SUPERGLOBALS = [
        '$this',
        '$GLOBALS',
        '$_SERVER',
        '$_GET',
        '$_POST',
        '$_FILES',
        '$_COOKIE',
        '$_SESSION',
        '$_REQUEST',
        '$_ENV',
    ];

    /**
     * The message for a closure that only returns, which Jumbo's ruleset gives the parent's own report too.
     */
    private const string ONLY_RETURNS_MESSAGE = 'A closure that only returns should be an arrow function, as in fn($x) '
        . '=> $x * 2';

    /**
     * Whether only an empty closure is checked, as PER Coding Style 3.1 says nothing about a closure that only returns.
     *
     * Turn it off to require an arrow function for that one too, an extra rule.
     */
    public bool $checkEmptyOnly = true;

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     */
    public function process(File $phpcsFile, int $closurePointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$closurePointer]['scope_opener'] ?? null;
        $closer = $tokens[$closurePointer]['scope_closer'] ?? null;
        $parametersCloser = $tokens[$closurePointer]['parenthesis_closer'] ?? null;
        if (
            !is_int($opener) || !is_int($closer) || !is_int($parametersCloser)
            || self::isInConstantExpression($phpcsFile, $closurePointer)
            || self::hasReferenceUse($phpcsFile, $parametersCloser, $opener)
        ) {
            return;
        }

        if (EmptyBodyHelper::isEmpty($phpcsFile, $closurePointer)) {
            if (self::isReplaceableEmptyClosure($phpcsFile, $closurePointer)) {
                self::processEmpty($phpcsFile, $closurePointer);
            }

            return;
        }

        // A bare `return;` has nothing to put after `=>`.
        $return = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $opener + 1, $closer, true);
        $first = $return === false ? false : $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $return + 1, $closer, true);
        if ($this->checkEmptyOnly || $return === false || $tokens[$return]['code'] !== T_RETURN || $first === false) {
            return;
        }

        $semicolon = self::findReturnEnd($phpcsFile, $return, $closer);
        if (
            $tokens[$first]['code'] === T_SEMICOLON || $semicolon === null
            || $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $semicolon + 1, $closer, true) !== false
            || !self::usesOnlyItsOwnVariables($phpcsFile, $closurePointer, $first, $semicolon)
        ) {
            return;
        }

        // The parent's allowNested setting, which it only checks before its own report.
        if (!$this->allowNested && $phpcsFile->findNext([T_CLOSURE, T_FN], $opener + 1, $closer) !== false) {
            return;
        }

        // The fix removes what's between the parameters and the expression, and after the `return`'s semicolon.
        $hasComment = $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $parametersCloser + 1, $first) !== false
            || $phpcsFile->findNext(Tokens::COMMENT_TOKENS, $semicolon + 1, $closer) !== false;
        if ($hasComment) {
            $phpcsFile->addError(self::ONLY_RETURNS_MESSAGE, $closurePointer, self::CODE_REQUIRED_ARROW_FUNCTION);

            return;
        }

        if (!self::needsParentheses($phpcsFile, $closurePointer)) {
            parent::process($phpcsFile, $closurePointer);

            return;
        }

        // Once it's in parentheses, the parent converts it on the fixer's next pass.
        if (
            $phpcsFile->addFixableError(self::ONLY_RETURNS_MESSAGE, $closurePointer, self::CODE_REQUIRED_ARROW_FUNCTION)
        ) {
            self::addParentheses($phpcsFile, $closurePointer);
        }
    }

    /**
     * Check whether a closure is empty, and an arrow function can take its place.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     * @return bool True if it can.
     */
    public static function isReplaceableEmptyClosure(File $phpcsFile, int $closurePointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$closurePointer]['scope_opener'] ?? null;
        $parametersCloser = $tokens[$closurePointer]['parenthesis_closer'] ?? null;
        if (
            $tokens[$closurePointer]['code'] !== T_CLOSURE || !is_int($opener) || !is_int($parametersCloser)
            || !EmptyBodyHelper::isEmpty($phpcsFile, $closurePointer)
            || self::isInConstantExpression($phpcsFile, $closurePointer)
            || self::hasReferenceUse($phpcsFile, $parametersCloser, $opener)
        ) {
            return false;
        }

        // An arrow function always returns a value, so it can't be void or never. One that returns by reference is
        // left alone.
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closurePointer + 1, null, true);
        $returnType = strtolower($phpcsFile->getMethodProperties($closurePointer)['return_type']);

        return $next !== false && $tokens[$next]['code'] !== T_BITWISE_AND
            && !in_array($returnType, ['void', 'never'], true);
    }

    /**
     * Report an empty closure that could be an arrow function, as section 7 says it SHOULD be, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     */
    private static function processEmpty(File $phpcsFile, int $closurePointer): void
    {
        $tokens = $phpcsFile->getTokens();
        $opener = (int) $tokens[$closurePointer]['scope_opener'];
        $parametersCloser = (int) $tokens[$closurePointer]['parenthesis_closer'];
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closurePointer + 1, null, true);

        // A comment anywhere before the body is left to a person, so the fix can't lose or misplace it.
        $message = 'An empty closure should be replaced with an arrow function, as in fn() => null';
        if ($phpcsFile->findNext(Tokens::COMMENT_TOKENS, $closurePointer + 1, $opener) !== false) {
            $phpcsFile->addWarning($message, $closurePointer, self::CODE_EMPTY_CLOSURE);

            return;
        }

        if (!$phpcsFile->addFixableWarning($message, $closurePointer, self::CODE_EMPTY_CLOSURE)) {
            return;
        }

        // The fix removes the use list, and puts `=> null` after the last token before the body.
        $use = $phpcsFile->findNext(T_USE, $parametersCloser + 1, $opener);
        $useCloser = $use === false ? null : ($tokens[$use]['parenthesis_closer'] ?? null);
        $previous = $phpcsFile->findPrevious(T_WHITESPACE, $opener - 1, null, true);

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken($closurePointer, 'fn');
        if ($next === ($closurePointer + 2)) {
            // `fn` has no space before its parenthesis.
            $phpcsFile->fixer->replaceToken($closurePointer + 1, '');
        }

        if (is_int($useCloser)) {
            for ($i = $parametersCloser + 1; $i <= $useCloser; $i++) {
                $phpcsFile->fixer->replaceToken($i, '');
            }
        }

        $last = $previous === $useCloser ? $parametersCloser : (int) $previous;
        for ($i = $last + 1; $i <= $tokens[$closurePointer]['scope_closer']; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        $isParenthesised = self::needsParentheses($phpcsFile, $closurePointer);
        $phpcsFile->fixer->addContent($last, $isParenthesised ? ' => null)' : ' => null');
        if ($isParenthesised) {
            $phpcsFile->fixer->addContentBefore(self::findStart($phpcsFile, $closurePointer), '(');
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Check whether a closure has an operator before or after it, so the arrow function that replaces it goes in
     * parentheses. Anything is an operator unless it's a token that can't be one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     * @return bool True if it has.
     */
    private static function needsParentheses(File $phpcsFile, int $closurePointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $start = self::findStart($phpcsFile, $closurePointer);
        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $tokens[$closurePointer]['scope_closer'] + 1, null, true);
        $isOperatorBefore = $before !== false && !isset(Tokens::ASSIGNMENT_TOKENS[$tokens[$before]['code']])
            && !in_array($tokens[$before]['code'], self::NOT_OPERATORS_BEFORE, true);

        return $isOperatorBefore
            || ($after !== false && !in_array($tokens[$after]['code'], self::NOT_OPERATORS_AFTER, true));
    }

    /**
     * Put a closure in parentheses, with its `static` and its attributes.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     */
    private static function addParentheses(File $phpcsFile, int $closurePointer): void
    {
        $closer = (int) $phpcsFile->getTokens()[$closurePointer]['scope_closer'];
        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->addContentBefore(self::findStart($phpcsFile, $closurePointer), '(');
        $phpcsFile->fixer->addContent($closer, ')');
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Find a closure's first token: its first attribute, its `static`, or its `function` keyword.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     * @return int The position of the first token.
     */
    private static function findStart(File $phpcsFile, int $closurePointer): int
    {
        $tokens = $phpcsFile->getTokens();
        $start = $closurePointer;
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        if ($previous !== false && $tokens[$previous]['code'] === T_STATIC) {
            $start = $previous;
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $start - 1, null, true);
        }

        if ($previous === false || $tokens[$previous]['code'] !== T_ATTRIBUTE_END) {
            return $start;
        }

        return AttributeHelper::findFirstAttribute($phpcsFile, (int) $tokens[$previous]['attribute_opener']);
    }

    /**
     * Find the semicolon that ends a closure's `return` statement.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $return The position of the `return`.
     * @param int $closer The position of the closure's closing brace.
     * @return ?int The position of the semicolon, or null if there's none.
     */
    private static function findReturnEnd(File $phpcsFile, int $return, int $closer): ?int
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $return + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] === T_SEMICOLON && ScopeHelper::isInSameScope($phpcsFile, $return, $i)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Check whether every variable in a closure's `return` expression is one the closure has of its own: a parameter, a
     * `use` variable, `$this` or a superglobal. A closure nested in the expression has its own scope, so only its
     * `use` variables count. Code that reaches a variable by its name, such as `compact()`, `eval()`, `include`, or a
     * variable variable, or a nested arrow function, which captures from the scope around it, isn't checked, so it
     * never counts as safe.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     * @param int $start The position of the expression's first token.
     * @param int $end The position of the semicolon after it.
     * @return bool True if it uses no other variable.
     */
    private static function usesOnlyItsOwnVariables(File $phpcsFile, int $closurePointer, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        $own = self::SUPERGLOBALS;
        $parametersOpener = (int) $tokens[$closurePointer]['parenthesis_opener'];
        $headEnd = (int) $tokens[$closurePointer]['scope_opener'];
        for ($i = $parametersOpener; $i < $headEnd; $i++) {
            if ($tokens[$i]['code'] === T_VARIABLE) {
                $own[] = $tokens[$i]['content'];
            }
        }

        for ($i = $start; $i < $end; $i++) {
            $code = $tokens[$i]['code'];
            if ($code === T_FN || VariableScopeHelper::readsByName($phpcsFile, $i)) {
                return false;
            }

            // A nested closure's parameters and body are its own; its `use` list is read from this scope.
            if ($code === T_CLOSURE) {
                $i = (int) $tokens[$i]['parenthesis_closer'];
                continue;
            }

            $condition = $tokens[$i]['scope_condition'] ?? null;
            if ($code === T_OPEN_CURLY_BRACKET && is_int($condition) && $tokens[$condition]['code'] === T_CLOSURE) {
                $i = (int) $tokens[$i]['scope_closer'];
                continue;
            }

            if (
                $code === T_VARIABLE && !in_array($tokens[$i]['content'], $own, true)
                && !self::isStaticProperty($phpcsFile, $i)
            ) {
                return false;
            }

            $isInterpolated = in_array($code, [T_DOUBLE_QUOTED_STRING, T_HEREDOC], true);
            if ($isInterpolated && !self::stringUsesOnly($tokens[$i]['content'], $own)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check whether a variable is the name of a static property, as in `self::$items`, not a variable of that name, as
     * in `self::$method()`, which calls the method it names.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it is.
     */
    private static function isStaticProperty(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);

        return $previous !== false && $tokens[$previous]['code'] === T_DOUBLE_COLON
            && ($next === false || $tokens[$next]['code'] !== T_OPEN_PARENTHESIS);
    }

    /**
     * Check whether every variable in a double-quoted string or a line of a heredoc is in a list. A `${...}`, which
     * reads a variable by name, never counts as safe.
     *
     * @param string $content The string's content.
     * @param list<string> $own The names of the variables, each with its `$`.
     * @return bool True if it uses no other variable.
     */
    private static function stringUsesOnly(string $content, array $own): bool
    {
        foreach (TextStrings::getEmbeds($content) as $embed) {
            // An embed such as `{$a[$b]}` can have more than one variable. `{$a->{$b}}` and `{$$a}` are matched too.
            preg_match_all('/\$\w+/', $embed, $variables);
            if (str_starts_with($embed, '${') || array_diff($variables[0], $own) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check whether a closure is in a constant expression, where PHP 8.5 allows a closure but not an arrow function: a
     * constant's value, a property's or parameter's default, an attribute's argument, or a static variable's value.
     *
     * It looks back from the closure, past any brackets it's in, to the start of its statement, or to the parameter
     * list or attribute it's in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $closurePointer The position of the `function` keyword.
     * @return bool True if it is.
     */
    private static function isInConstantExpression(File $phpcsFile, int $closurePointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $closurePointer - 1; $i >= 0; $i--) {
            $code = $tokens[$i]['code'];

            // Skip a whole group before the closure in the same expression, such as an earlier argument or element.
            if (in_array($code, [T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_SHORT_ARRAY], true)) {
                $i = TokenHelper::findOpener($tokens[$i]) ?? $i;
                continue;
            }

            if ($code === T_CLOSE_CURLY_BRACKET) {
                $owner = $tokens[$i]['scope_condition'] ?? null;
                if (!is_int($owner) || !in_array($tokens[$owner]['code'], self::EXPRESSION_BODY_OWNERS, true)) {
                    return self::startsConstantExpression($phpcsFile, $i, $closurePointer);
                }

                $i = $owner;
                continue;
            }

            // An attribute before the closure, or an earlier one's, isn't one the closure is in.
            if ($code === T_ATTRIBUTE_END) {
                $i = (int) $tokens[$i]['attribute_opener'];
                continue;
            }

            if ($code === T_ATTRIBUTE) {
                return true;
            }

            // A parenthesis it's in: a parameter list, a call's, `new`'s or `array()`'s, which are part of the
            // expression, or a control structure's, which isn't a constant expression.
            if ($code === T_OPEN_PARENTHESIS) {
                $owner = $tokens[$i]['parenthesis_owner'] ?? null;
                if (!is_int($owner) || $tokens[$owner]['code'] === T_ARRAY) {
                    continue;
                }

                return in_array($tokens[$owner]['code'], self::FUNCTION_KEYWORDS, true);
            }

            if (in_array($code, [T_SEMICOLON, T_OPEN_CURLY_BRACKET, T_OPEN_TAG], true)) {
                return self::startsConstantExpression($phpcsFile, $i, $closurePointer);
            }
        }

        return false;
    }

    /**
     * Check whether the statement after a token is a constant, a property, or a static variable.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $boundary The position of the token before the statement, such as a `;` or `{`.
     * @param int $closurePointer The position of the closure in it.
     * @return bool True if it is.
     */
    private static function startsConstantExpression(File $phpcsFile, int $boundary, int $closurePointer): bool
    {
        $tokens = $phpcsFile->getTokens();
        if ($phpcsFile->findNext(T_CONST, $boundary + 1, $closurePointer) !== false) {
            return true;
        }

        $variable = $phpcsFile->findNext(T_VARIABLE, $boundary + 1, $closurePointer);
        if ($variable === false) {
            return false;
        }

        $first = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $boundary + 1, null, true);

        return Scopes::isOOProperty($phpcsFile, $variable)
            || ($first !== false && $tokens[$first]['code'] === T_STATIC && $first < $variable
                && $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $first + 1, null, true) === $variable);
    }

    /**
     * Check whether a closure has a `use` list with a variable by reference.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $parametersCloser The position of the closing parenthesis of its parameters.
     * @param int $opener The position of its opening brace.
     * @return bool True if it has.
     */
    private static function hasReferenceUse(File $phpcsFile, int $parametersCloser, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $use = $phpcsFile->findNext(T_USE, $parametersCloser + 1, $opener);
        $useCloser = $use === false ? null : ($tokens[$use]['parenthesis_closer'] ?? null);

        return is_int($useCloser) && $phpcsFile->findNext(T_BITWISE_AND, (int) $use, $useCloser) !== false;
    }
}
