<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\NamingConventions;

use PERCS31\Helpers\NamingHelper;
use PERCS31\Helpers\PropertyHookHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHPCSUtils\Utils\Scopes;
use PHPCSUtils\Utils\TextStrings;
use PHPCSUtils\Utils\UseStatements;

/**
 * Requires every declared name to be in ASCII.
 *
 * PER Coding Style 3.1 has no rule for this, so this is an extra rule, widened from php-cs-fixer's
 * `no_homoglyph_names`. PHP accepts any byte from `\x80` in a name, so any Unicode character, including invisible ones
 * and look-alike letters, such as a Cyrillic `а` for a Latin `a`. Two names can then look the same and be different.
 *
 * It checks a namespace, class, interface, trait, enum, enum case, function, method, property, parameter, variable,
 * constant, `define()` name, import alias, trait method alias and goto label, where it's declared. A name that's only
 * used, such as a vendor's function, isn't checked, as it can't be renamed here. A variable is reported once in its
 * scope, at its first use: its function, method or closure, or the file. An arrow function shares its parent's scope.
 *
 * A name a case check also reports, such as `$prixCafé`, gets both. Reported as NonAscii, and not fixed: there's no
 * safe transliteration, and renaming a name breaks the code that uses it.
 */
class RequireAsciiNamesSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_NON_ASCII = 'NonAscii';

    /**
     * The file whose variables $reported holds.
     */
    private string $file = '';

    /**
     * The variables reported in the file, by scope and name.
     *
     * @var array<string, true>
     */
    private array $reported = [];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [...NamingHelper::DECLARATION_TOKENS, T_GOTO_LABEL];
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
        $namePtrs = $tokens[$stackPtr]['code'] === T_GOTO_LABEL
            ? [$stackPtr]
            : NamingHelper::findDeclaredNames($phpcsFile, $stackPtr);
        foreach ($namePtrs as $namePtr) {
            $content = (string) $tokens[$namePtr]['content'];
            if (preg_match('/[\x80-\xff]/', $content) !== 1) {
                continue;
            }

            $kind = self::findKind($phpcsFile, $stackPtr, $namePtr);
            $name = match ($tokens[$namePtr]['code']) {
                T_VARIABLE => ltrim($content, '$'),
                T_CONSTANT_ENCAPSED_STRING => TextStrings::stripQuotes($content),
                default => $content,
            };
            if ($tokens[$namePtr]['code'] === T_VARIABLE && !$this->isFirstInScope($phpcsFile, $namePtr)) {
                continue;
            }

            $phpcsFile->addError('%s "%s" must be in ASCII', $namePtr, self::CODE_NON_ASCII, [$kind, $name]);
        }
    }

    /**
     * Work out what kind of name a name is, as the message says it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token the sniff was called for.
     * @param int $namePtr The position of the name.
     * @return string The kind, such as `Method name` or `Import alias`.
     */
    private static function findKind(File $phpcsFile, int $stackPtr, int $namePtr): string
    {
        $tokens = $phpcsFile->getTokens();

        return match ($tokens[$stackPtr]['code']) {
            T_NAMESPACE => 'Namespace name',
            T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM
                => ucfirst(strtolower((string) $tokens[$stackPtr]['content'])) . ' name',
            T_ENUM_CASE => 'Enum case name',
            T_FUNCTION => Scopes::isOOMethod($phpcsFile, $stackPtr) ? 'Method name' : 'Function name',
            T_CONST => match (true) {
                Scopes::validDirectScope($phpcsFile, $stackPtr, T_ENUM) !== false => 'Enum constant name',
                Scopes::isOOConstant($phpcsFile, $stackPtr) => 'Class constant name',
                default => 'Global constant name',
            },
            T_AS => self::findAliasKind($phpcsFile, $stackPtr, $namePtr),
            T_VARIABLE => self::findVariableKind($phpcsFile, $stackPtr),
            T_GOTO_LABEL => 'Label',
            default => 'Global constant name',
        };
    }

    /**
     * Work out what kind of alias follows an `as`: a trait method's, or an import's of a class or namespace, function
     * or constant.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $asPtr The position of `as`.
     * @param int $namePtr The position of the alias.
     * @return string The kind.
     */
    private static function findAliasKind(File $phpcsFile, int $asPtr, int $namePtr): string
    {
        $usePtr = $phpcsFile->findPrevious(T_USE, ($asPtr - 1));
        if ($usePtr === false || !UseStatements::isImportUse($phpcsFile, $usePtr)) {
            return 'Trait method alias';
        }

        $alias = (string) $phpcsFile->getTokens()[$namePtr]['content'];
        $imports = UseStatements::splitImportUseStatement($phpcsFile, $usePtr);

        return match (true) {
            isset($imports['function'][$alias]) => 'Function alias',
            isset($imports['const'][$alias]) => 'Constant alias',
            default => 'Import alias',
        };
    }

    /**
     * Work out what kind of name a variable is: a property, including a promoted parameter, a parameter, or a
     * variable.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return string The kind.
     */
    private static function findVariableKind(File $phpcsFile, int $stackPtr): string
    {
        if (
            Scopes::isOOProperty($phpcsFile, $stackPtr) || PropertyHookHelper::isPropertyVariable($phpcsFile, $stackPtr)
        ) {
            return 'Property name';
        }

        $owner = self::findParenthesisOwner($phpcsFile, $stackPtr);
        $isParameter
            = $owner !== null && in_array($phpcsFile->getTokens()[$owner]['code'], [T_FUNCTION, T_CLOSURE, T_FN], true);

        return $isParameter ? 'Parameter name' : 'Variable name';
    }

    /**
     * Check whether a variable is the first use of its name in its scope, and record it if it is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return bool True if it is.
     */
    private function isFirstInScope(File $phpcsFile, int $stackPtr): bool
    {
        if ($phpcsFile->getFilename() !== $this->file) {
            $this->file = $phpcsFile->getFilename();
            $this->reported = [];
        }

        $key = self::findScope($phpcsFile, $stackPtr) . ":{$phpcsFile->getTokens()[$stackPtr]['content']}";
        if (isset($this->reported[$key])) {
            return false;
        }

        $this->reported[$key] = true;

        return true;
    }

    /**
     * Find a variable's scope: the function, method or closure it belongs to, or the file. A parameter, or a closure's
     * `use` variable, belongs to its function or closure. An arrow function shares its parent's scope.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the variable.
     * @return int The position of the function or closure's keyword, or 0 for the file.
     */
    private static function findScope(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $owner = self::findParenthesisOwner($phpcsFile, $stackPtr);
        if ($owner !== null && in_array($tokens[$owner]['code'], [T_FUNCTION, T_CLOSURE], true)) {
            return $owner;
        }

        if ($owner !== null && $tokens[$owner]['code'] === T_USE) {
            $closure = $phpcsFile->findPrevious(T_CLOSURE, ($owner - 1));
            if ($closure !== false) {
                return $closure;
            }
        }

        foreach (array_reverse($tokens[$stackPtr]['conditions'], true) as $pointer => $code) {
            if ($code === T_FUNCTION || $code === T_CLOSURE) {
                return $pointer;
            }
        }

        return 0;
    }

    /**
     * Find the owner of the innermost parentheses a token is in, such as a function whose parameter it is.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return ?int The owner's position, or null if the parentheses have none, or there are none.
     */
    private static function findParenthesisOwner(File $phpcsFile, int $stackPtr): ?int
    {
        $tokens = $phpcsFile->getTokens();
        if (!isset($tokens[$stackPtr]['nested_parenthesis'])) {
            return null;
        }

        $opener = array_key_last($tokens[$stackPtr]['nested_parenthesis']);
        $owner = $tokens[$opener]['parenthesis_owner'] ?? null;

        return is_int($owner) ? $owner : null;
    }
}
