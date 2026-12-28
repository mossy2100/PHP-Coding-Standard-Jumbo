<?php

declare(strict_types=1);

namespace Jumbo\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use WeakReference;

/**
 * Helper class for detecting PHP 8.4 property hooks.
 *
 * Property hooks have the syntax:
 *   public Type $propertyName {
 *       get { ... }
 *       set { ... }
 *   }
 *
 * Or with arrow functions:
 *   public Type $propertyName {
 *       get => expression;
 *       set => expression;
 *   }
 *
 * PHP_CodeSniffer's tokenizer doesn't recognise property hook braces as scope openers, so the sniffs that need to know
 * about hooks get them from findHookScopes().
 */
class PropertyHookHelper
{
    /**
     * The tokens PHP_CodeSniffer gives a `&`.
     *
     * @var list<int|string>
     */
    private const array AMPERSANDS = [
        T_BITWISE_AND,
        T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG,
        T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG,
    ];

    /**
     * Tokens that can come directly before a hook name, or its `&`, in a property's hook list.
     *
     * @var list<int|string>
     */
    private const array BEFORE_HOOK_NAME = [
        T_OPEN_CURLY_BRACKET,
        T_SEMICOLON,
        T_CLOSE_CURLY_BRACKET,
        T_FINAL,
        T_ATTRIBUTE_END,
    ];

    /**
     * Tokens that can follow a hook's name: its body, its `=>`, its parameter list, or the `;` of one with no body.
     *
     * @var list<int|string>
     */
    private const array AFTER_HOOK_NAME = [T_OPEN_CURLY_BRACKET, T_DOUBLE_ARROW, T_OPEN_PARENTHESIS, T_SEMICOLON];

    /**
     * The tokens PHP_CodeSniffer gives the symbols of a type in a `set` hook's parameter list, as it reads them as
     * operators: `|`, `&`, and the `?` of a nullable type.
     *
     * @var list<int|string>
     */
    private const array HOOK_TYPE_SYMBOLS = [T_BITWISE_OR, T_INLINE_THEN, ...self::AMPERSANDS];

    /**
     * The file whose hook scopes are cached, for isInsidePropertyHook().
     *
     * @var ?WeakReference<File>
     */
    private static ?WeakReference $cachedFile = null;

    /**
     * The last token position isInsidePropertyHook() was called with.
     */
    private static int $cachedStackPtr = -1;

    /**
     * The cached hook scopes, for isInsidePropertyHook().
     *
     * @var array<int, int>
     */
    private static array $cachedScopes = [];

    /**
     * Check whether a token is a hook's name, `get` or `set` in any case, in a property's hook list.
     *
     * PHP_CodeSniffer reads a hook's name as a plain name, so this goes by its position: after the list's opening
     * brace, the end of the previous hook, a modifier, an attribute or a by-reference `&`, and before the hook's body,
     * `=>`, parameter list, or the `;` of a hook with no body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if the token is a hook's name.
     */
    public static function isHookName(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        $name = strtolower($tokens[$stackPtr]['content']);
        if ($tokens[$stackPtr]['code'] !== T_STRING || ($name !== 'get' && $name !== 'set')) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($previous !== false && in_array($tokens[$previous]['code'], self::AMPERSANDS, true)) {
            $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $previous - 1, null, true);
        }

        if ($previous === false || !in_array($tokens[$previous]['code'], self::BEFORE_HOOK_NAME, true)) {
            return false;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next === false || !in_array($tokens[$next]['code'], self::AFTER_HOOK_NAME, true)) {
            return false;
        }

        // A call to a function named `set` in a hook's body isn't a hook.
        if ($tokens[$next]['code'] === T_OPEN_PARENTHESIS && !self::isHookParameterList($phpcsFile, $next)) {
            return false;
        }

        // Scanning for hook scopes is the expensive part, so it comes last.
        return self::isInsidePropertyHook($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a `&` marks a by-reference `get` hook, e.g. `&get => $this->items;`, rather than an operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `&`.
     * @return bool True if the `&` comes before a `get` hook name in a property's hook list.
     */
    public static function isHookReference(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (!in_array($tokens[$stackPtr]['code'], self::AMPERSANDS, true)) {
            return false;
        }

        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        if ($next === false || $tokens[$next]['code'] !== T_STRING || strtolower($tokens[$next]['content']) !== 'get') {
            return false;
        }

        // A hook name follows the list's opening brace, the end of the previous hook, a modifier or an attribute.
        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($previous === false || !in_array($tokens[$previous]['code'], self::BEFORE_HOOK_NAME, true)) {
            return false;
        }

        // Scanning for hook scopes is the expensive part, so it comes last.
        return self::isInsidePropertyHook($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a token is a symbol in a `set` hook's parameter type, e.g. the `|` in `set(int|string $value)`, not
     * an operator.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if the token is a `|`, `&` or `?` in a `set` hook's parameter type.
     */
    public static function isHookParameterType(File $phpcsFile, int $stackPtr): bool
    {
        $code = $phpcsFile->getTokens()[$stackPtr]['code'];

        return in_array($code, self::HOOK_TYPE_SYMBOLS, true) && self::isInHookParameterList($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a token is in a `set` hook's parameter list, but not in an attribute there, whose arguments are
     * expressions.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if the token is inside the parentheses of a `set` hook's parameter list.
     */
    public static function isInHookParameterList(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        if (!isset($tokens[$stackPtr]['nested_parenthesis']) || isset($tokens[$stackPtr]['nested_attributes'])) {
            return false;
        }

        return self::findHookParameterListOpener($phpcsFile, $stackPtr) !== null;
    }

    /**
     * Find the opening parenthesis of the `set` hook parameter list a token is in.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The position of the parenthesis, or null if the token isn't in one.
     */
    public static function findHookParameterListOpener(File $phpcsFile, int $stackPtr): ?int
    {
        $nested = $phpcsFile->getTokens()[$stackPtr]['nested_parenthesis'] ?? [];
        foreach (array_reverse(array_keys($nested)) as $opener) {
            if (is_int($opener) && self::isHookParameterList($phpcsFile, $opener)) {
                return $opener;
            }
        }

        return null;
    }

    /**
     * Check if a token is inside a property hook, i.e. between the braces of a property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token to check.
     * @param bool $ofOwnClass Whether to only count a hook of the innermost class the token is in, not one that an
     *     anonymous class around the token is in.
     * @return bool True if the token is inside a property hook.
     */
    public static function isInsidePropertyHook(File $phpcsFile, int $stackPtr, bool $ofOwnClass = false): bool
    {
        // Scanning the file is O(n), and this is called for every member variable, so cache the scopes. PHPCS visits
        // tokens in order within a run, so a pointer that doesn't move forward means a new run (e.g. a phpcbf pass
        // after the file was changed), and the cache is rebuilt.
        if (self::$cachedFile?->get() !== $phpcsFile || $stackPtr <= self::$cachedStackPtr) {
            self::$cachedFile = WeakReference::create($phpcsFile);
            self::$cachedScopes = self::findHookScopes($phpcsFile);
        }
        self::$cachedStackPtr = $stackPtr;

        $start = $ofOwnClass ? ClassMembersHelper::findClassOpener($phpcsFile, $stackPtr) : 0;
        foreach (self::$cachedScopes as $opener => $closer) {
            if ($opener > $start && $opener < $stackPtr && $stackPtr < $closer) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a map of property hook opener to closer positions.
     *
     * The map includes both the hook list braces (`{ get ... set ... }`) and the braces of each hook body
     * (`get { ... }`). It works by finding property declarations and looking forward for hooks, rather than looking at
     * each brace and trying to determine if it's a hook.
     *
     * @param File $phpcsFile The file being scanned.
     * @return array<int, int> Map of opener => closer positions.
     */
    public static function findHookScopes(File $phpcsFile): array
    {
        $scopes = [];

        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            if (!ClassMembersHelper::isPropertyVariable($phpcsFile, $i)) {
                continue;
            }

            $opener = self::findHookListOpener($phpcsFile, $i);
            if ($opener === false) {
                continue;
            }

            $closer = self::findCloser($phpcsFile, $opener);
            $scopes[$opener] = $closer;

            // Each hook body in braces is a scope too.
            foreach (self::parseHooks($phpcsFile, $opener, $closer) ?? [] as $hook) {
                if ($hook['bodyOpener'] !== null) {
                    $scopes[$hook['bodyOpener']] = self::findCloser($phpcsFile, $hook['bodyOpener']);
                }
            }
        }

        return $scopes;
    }

    /**
     * Find the braces of a property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $varPtr The position of the property's T_VARIABLE token.
     * @return array{int, int}|null The positions of the opening and closing braces, or null if the property has no
     *     hooks.
     */
    public static function findHookList(File $phpcsFile, int $varPtr): ?array
    {
        $opener = self::findHookListOpener($phpcsFile, $varPtr);
        $closer = $opener === false ? null : ($phpcsFile->getTokens()[$opener]['bracket_closer'] ?? null);

        return $opener === false || !is_int($closer) ? null : [$opener, $closer];
    }

    /**
     * Find the opening brace of a property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $varPtr The position of the property's T_VARIABLE token.
     * @return false|int The position of the hook list's opening brace, or false if the property has no hooks.
     */
    public static function findHookListOpener(File $phpcsFile, int $varPtr): false|int
    {
        $tokens = $phpcsFile->getTokens();
        $depth = 0;

        // Look forward for { or ;, skipping past any default value assignment.
        for ($next = $varPtr + 1; $next < $phpcsFile->numTokens; $next++) {
            $code = $tokens[$next]['code'];

            // A closure in a default value (PHP 8.5) has braces of its own, which aren't a hook list's.
            if ($code === T_CLOSURE && isset($tokens[$next]['scope_closer'])) {
                $next = $tokens[$next]['scope_closer'];
                continue;
            }

            // Track nesting.
            if ($code === T_OPEN_PARENTHESIS || $code === T_OPEN_SQUARE_BRACKET || $code === T_OPEN_SHORT_ARRAY) {
                $depth++;
            } elseif (
                $code === T_CLOSE_PARENTHESIS || $code === T_CLOSE_SQUARE_BRACKET || $code === T_CLOSE_SHORT_ARRAY
            ) {
                $depth--;
            }

            // Found semicolon - no hooks. For a promoted parameter, a comma or the closing parenthesis of the
            // parameter list also means no hooks.
            if ($depth < 0 || ($depth === 0 && ($code === T_SEMICOLON || $code === T_COMMA))) {
                return false;
            }

            // Found opening brace at base level - this is the hook list opener.
            if ($depth === 0 && $code === T_OPEN_CURLY_BRACKET) {
                return $next;
            }
        }

        return false;
    }

    /**
     * Check whether a token is in a promoted property's hook list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    public static function isInPromotedPropertyHook(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach ($tokens[$stackPtr]['nested_parenthesis'] ?? [] as $opener => $closer) {
            $owner = $tokens[$opener]['parenthesis_owner'] ?? null;
            if (!is_int($owner) || $tokens[$owner]['code'] !== T_FUNCTION) {
                continue;
            }

            // A `{` directly in a method's parameter list opens a hook list, unless it's a closure's or class's body.
            for ($i = $opener + 1; $i < $closer && $i < $stackPtr; $i++) {
                $end = TokenHelper::findCloser($tokens[$i]);
                if ($end === null || $end <= $i) {
                    continue;
                }

                if ($end > $stackPtr) {
                    return $tokens[$i]['code'] === T_OPEN_CURLY_BRACKET && !isset($tokens[$i]['scope_condition']);
                }

                $i = $end;
            }
        }

        return false;
    }

    /**
     * Check whether a function's parameter list has a promoted constructor parameter with a hook list over several
     * lines, which Jumbo.Classes.PropertyHooks reports.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the function keyword.
     * @return bool True if a parameter in the list has one.
     */
    public static function hasMultiLinePromotedPropertyHook(File $phpcsFile, int $functionPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        foreach (self::findPromotedHookLists($phpcsFile, $functionPtr) as [$opener, $closer]) {
            if (is_int($closer) && $tokens[$opener]['line'] !== $tokens[$closer]['line']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a function's parameter list has a promoted constructor parameter with hooks.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the function keyword.
     * @return bool True if a parameter in the list has a hook list.
     */
    public static function hasPromotedPropertyHook(File $phpcsFile, int $functionPtr): bool
    {
        return self::findPromotedHookLists($phpcsFile, $functionPtr) !== [];
    }

    /**
     * Find the hook lists of the promoted constructor parameters in a function's parameter list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $functionPtr The position of the function keyword.
     * @return list<array{int, ?int}> Each hook list's opening brace, and its closing brace if it has one.
     */
    private static function findPromotedHookLists(File $phpcsFile, int $functionPtr): array
    {
        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$functionPtr]['parenthesis_opener'] ?? null;
        $closer = $tokens[$functionPtr]['parenthesis_closer'] ?? null;
        if (!is_int($opener) || !is_int($closer)) {
            return [];
        }

        $lists = [];
        for ($i = $opener + 1; $i < $closer; $i++) {
            if ($tokens[$i]['code'] !== T_VARIABLE || !ClassMembersHelper::isPropertyVariable($phpcsFile, $i)) {
                continue;
            }

            $hookOpener = self::findHookListOpener($phpcsFile, $i);
            if ($hookOpener !== false) {
                $hookCloser = $tokens[$hookOpener]['bracket_closer'] ?? null;
                $lists[] = [$hookOpener, is_int($hookCloser) ? $hookCloser : null];
            }
        }

        return $lists;
    }

    /**
     * Check whether a parenthesis opens a `set` hook's parameter list, not a call to a function named `set`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the opening parenthesis.
     * @return bool True if `set` is in a hook name's position, and a hook body follows the closing parenthesis, or the
     *     `;` of a hook with no body.
     */
    public static function isHookParameterList(File $phpcsFile, int $opener): bool
    {
        $tokens = $phpcsFile->getTokens();
        $name = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $opener - 1, null, true);
        if ($name === false || $tokens[$name]['code'] !== T_STRING || strtolower($tokens[$name]['content']) !== 'set') {
            return false;
        }

        $closer = $tokens[$opener]['parenthesis_closer'] ?? null;
        $after = is_int($closer) ? $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true) : false;
        $afterCodes = [T_OPEN_CURLY_BRACKET, T_DOUBLE_ARROW, T_SEMICOLON];
        if ($after === false || !in_array($tokens[$after]['code'], $afterCodes, true)) {
            return false;
        }

        $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $name - 1, null, true);
        if ($previous === false || !in_array($tokens[$previous]['code'], self::BEFORE_HOOK_NAME, true)) {
            return false;
        }

        // Scanning for hook scopes is the expensive part, so it comes last.
        if (!self::isInsidePropertyHook($phpcsFile, $name)) {
            return false;
        }

        // In a hook's body, `set($value);` is a call.
        return $tokens[$after]['code'] !== T_SEMICOLON || self::isDirectlyInHookList($phpcsFile, $name);
    }

    /**
     * Check whether a token is directly in a property's hook list, such as the `;` that ends a hook, not in a hook's
     * body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if it is.
     */
    public static function isInHookList(File $phpcsFile, int $stackPtr): bool
    {
        return self::isInsidePropertyHook($phpcsFile, $stackPtr) && self::isDirectlyInHookList($phpcsFile, $stackPtr);
    }

    /**
     * Check whether a token inside a property hook is directly in the hook list, not in a hook's body.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return bool True if the innermost braces around it are the hook list's.
     */
    private static function isDirectlyInHookList(File $phpcsFile, int $stackPtr): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $stackPtr - 1; $i > 0; $i--) {
            if ($tokens[$i]['code'] === T_CLOSE_CURLY_BRACKET) {
                $i = $tokens[$i]['bracket_opener'] ?? $i;
            } elseif ($tokens[$i]['code'] === T_OPEN_CURLY_BRACKET) {
                // A list's brace follows the property's name or default value, and is cached with the bodies' braces.
                $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $i - 1, null, true);
                $isBody = $before === false || $tokens[$before]['code'] === T_CLOSE_PARENTHESIS
                    || in_array(strtolower($tokens[$before]['content']), ['get', 'set'], true);

                return isset(self::$cachedScopes[$i]) && !$isBody;
            }
        }

        return false;
    }

    /**
     * Find the closing brace that matches an opening brace.
     *
     * The tokenizer matches every curly brace. A property's braces are inside its class's braces, which the tokenizer
     * could only match if everything between them is balanced, so the closer is always set.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $openPtr Position of the opening brace.
     * @return int Position of the closing brace.
     */
    private static function findCloser(File $phpcsFile, int $openPtr): int
    {
        $closer = $phpcsFile->getTokens()[$openPtr]['bracket_closer'];
        assert(is_int($closer));

        return $closer;
    }

    /**
     * Find the hooks in a hook list, from the first token of each (an attribute, modifier, `&` or the name) to its last
     * (the `;` or the closing brace of its body), skipping anything in brackets, such as a parameter list.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $opener The position of the hook list's opening brace.
     * @param int $closer The position of the hook list's closing brace.
     * @return list<array{name: string, start: int, end: int, namePtr: int, hasBody: bool, arrowPtr: ?int,
     *     bodyOpener: ?int}>|null The hooks, with the `=>` of a short hook and the `{` of a block body, or null
     *     if the list can't be parsed.
     */
    public static function parseHooks(File $phpcsFile, int $opener, int $closer): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $hooks = [];
        $i = $opener + 1;
        while (true) {
            $i = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $i, $closer, true);
            if ($i === false) {
                return $hooks;
            }

            $start = $i;
            $name = null;
            $namePtr = null;
            $arrowPtr = null;
            $bodyOpener = null;
            $end = null;
            while ($i < $closer) {
                $code = $tokens[$i]['code'];
                $jumpTo = TokenHelper::findCloser($tokens[$i]);
                if ($code === T_STRING && $name === null) {
                    $name = strtolower($tokens[$i]['content']);
                    $namePtr = $i;
                } elseif ($code === T_DOUBLE_ARROW && $arrowPtr === null) {
                    $arrowPtr = $i;
                } elseif ($code === T_SEMICOLON || ($code === T_OPEN_CURLY_BRACKET && $arrowPtr === null)) {
                    $bodyOpener = $code === T_SEMICOLON ? null : $i;
                    $end = $code === T_SEMICOLON ? $i : $jumpTo;
                    break;
                }

                // Skip over attributes, parameter lists, and brackets inside an expression.
                $i = is_int($jumpTo) && $jumpTo > $i ? $jumpTo + 1 : $i + 1;
            }

            if ($name === null || !is_int($namePtr) || !is_int($end)) {
                return null;
            }

            $hooks[] = [
                'name' => $name,
                'start' => $start,
                'end' => $end,
                'namePtr' => $namePtr,
                'hasBody' => $arrowPtr !== null || $bodyOpener !== null,
                'arrowPtr' => $arrowPtr,
                'bodyOpener' => $bodyOpener,
            ];
            $i = $end + 1;
        }
    }
}
