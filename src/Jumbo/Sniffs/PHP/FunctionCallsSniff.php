<?php

declare(strict_types=1);

namespace Jumbo\Sniffs\PHP;

use Jumbo\Helpers\FixerHelper;
use Jumbo\Helpers\FunctionCallHelper;
use Jumbo\Helpers\StringTypeHelper;
use Jumbo\Helpers\TokenHelper;
use Jumbo\Helpers\VariableUseHelper;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Reports calls to PHP's functions that have a better form, and fixes them where the fix keeps what the code does.
 *
 * PER Coding Style 3.1 has no rule for which functions to call, so this is an extra rule. Each check has its own code:
 * - CastFunction: `strval()`, `intval()`, `floatval()` and `boolval()` to a cast. A call with a base, or a first-class
 *   callable, is left alone.
 * - SetType: `settype($a, 'int');` to `$a = (int) $a;`, as a statement with a literal type.
 * - FunctionAlias: a function's alias to its main name, such as `sizeof()` to `count()`.
 * - DedicatedIniFunction: `ini_set()` for a setting with a function of its own, such as `set_time_limit()` for
 *   `max_execution_time`. Fixed only as a statement with a literal value, as the return values and types differ.
 * - ModernStringFunction: `strpos()`, `substr()`, `strncmp()` and `substr_compare()` comparisons to `str_contains()`,
 *   `str_starts_with()` and `str_ends_with()`. ArrayFirstLast: `$a[array_key_first($a)]` to `array_first($a)`, from
 *   PHP 8.5, going by PHP_CodeSniffer's `php_version`, which must be set. StringLength: `strlen($a) === 0` to
 *   `$a === ''`. These are only fixed where that's certain to keep the behaviour.
 * - ArrayPush: `array_push($a, $b);` with one value, as a statement, to `$a[] = $b;`. ImplodeSeparator:
 *   `implode($pieces)` to `implode('', $pieces)`. UnnecessarySprintf and UnnecessaryPrintf: `sprintf('text')` to
 *   `'text'`, and `printf('text');` to `echo 'text';`, for a literal with no `%`. Pow: `pow($a, $b)` to `$a ** $b`.
 *   CallUserFunc: `call_user_func()` and `call_user_func_array()` to a direct call.
 * - FopenTextMode: a warning for `t` in a literal `fopen()` mode, Windows-only text mode. Not fixed.
 *
 * Only calls to PHP's global functions are checked: an unqualified name that a `use function` statement imports from
 * elsewhere, or that the file declares a function by, is left alone. Language constructs, such as `die` and `print`,
 * are Jumbo.PHP.LanguageConstructs'.
 */
class FunctionCallsSniff implements Sniff
{
    /**
     * The error codes this sniff reports.
     */
    public const string CODE_CAST_FUNCTION = 'CastFunction';
    public const string CODE_SET_TYPE = 'SetType';
    public const string CODE_FUNCTION_ALIAS = 'FunctionAlias';
    public const string CODE_DEDICATED_INI_FUNCTION = 'DedicatedIniFunction';
    public const string CODE_MODERN_STRING_FUNCTION = 'ModernStringFunction';
    public const string CODE_ARRAY_FIRST_LAST = 'ArrayFirstLast';
    public const string CODE_STRING_LENGTH = 'StringLength';
    public const string CODE_ARRAY_PUSH = 'ArrayPush';
    public const string CODE_IMPLODE_SEPARATOR = 'ImplodeSeparator';
    public const string CODE_UNNECESSARY_SPRINTF = 'UnnecessarySprintf';
    public const string CODE_UNNECESSARY_PRINTF = 'UnnecessaryPrintf';
    public const string CODE_POW = 'Pow';
    public const string CODE_CALL_USER_FUNC = 'CallUserFunc';
    public const string CODE_FOPEN_TEXT_MODE = 'FopenTextMode';

    /**
     * The functions that become casts.
     *
     * @var array<string, string>
     */
    private const array CASTS = ['strval' => 'string', 'intval' => 'int', 'floatval' => 'float', 'boolval' => 'bool'];

    /**
     * The types `settype()` takes, with their casts, or null for `null`.
     *
     * @var array<string, ?string>
     */
    private const array SET_TYPES = [
        'int' => 'int',
        'integer' => 'int',
        'float' => 'float',
        'double' => 'float',
        'string' => 'string',
        'bool' => 'bool',
        'boolean' => 'bool',
        'array' => 'array',
        'object' => 'object',
        'null' => null,
    ];

    /**
     * PHP's function aliases, from https://www.php.net/manual/en/aliases.php, with their main functions.
     *
     * @var array<string, string>
     */
    private const array ALIASES = [
        'chop' => 'rtrim',
        'diskfreespace' => 'disk_free_space',
        'dns_check_record' => 'checkdnsrr',
        'dns_get_mx' => 'getmxrr',
        'doubleval' => 'floatval',
        'fputs' => 'fwrite',
        'ftp_quit' => 'ftp_close',
        'gzputs' => 'gzwrite',
        'ini_alter' => 'ini_set',
        'is_double' => 'is_float',
        'is_integer' => 'is_int',
        'is_long' => 'is_int',
        'is_writeable' => 'is_writable',
        'join' => 'implode',
        'key_exists' => 'array_key_exists',
        'ldap_close' => 'ldap_unbind',
        'mysqli_escape_string' => 'mysqli_real_escape_string',
        'mysqli_set_opt' => 'mysqli_options',
        'openssl_get_privatekey' => 'openssl_pkey_get_private',
        'openssl_get_publickey' => 'openssl_pkey_get_public',
        'pcntl_errno' => 'pcntl_get_last_error',
        'pos' => 'current',
        'posix_errno' => 'posix_get_last_error',
        'session_commit' => 'session_write_close',
        'set_file_buffer' => 'stream_set_write_buffer',
        'show_source' => 'highlight_file',
        'sizeof' => 'count',
        'socket_get_status' => 'stream_get_meta_data',
        'socket_getopt' => 'socket_get_option',
        'socket_set_blocking' => 'stream_set_blocking',
        'socket_set_timeout' => 'stream_set_timeout',
        'socket_setopt' => 'socket_set_option',
        'stream_register_wrapper' => 'stream_wrapper_register',
        'strchr' => 'strstr',
        'user_error' => 'trigger_error',
    ];

    /**
     * The settings with a function of their own, with the function and the type of its argument, or null if it isn't
     * fixed.
     *
     * @var array<string, array{string, ?string}>
     */
    private const array INI_FUNCTIONS = [
        'max_execution_time' => ['set_time_limit', 'int'],
        'error_reporting' => ['error_reporting', 'int'],
        'date.timezone' => ['date_default_timezone_set', 'string'],
        'include_path' => ['set_include_path', 'string'],
        'bcmath.scale' => ['bcscale', 'int'],
        'ignore_user_abort' => ['ignore_user_abort', 'bool'],
        'mbstring.language' => ['mb_language', 'string'],
        'mbstring.substitute_character' => ['mb_substitute_character', 'int|string'],
        'mbstring.regex_encoding' => ['mb_regex_encoding', 'string'],
        'session.name' => ['session_name', 'string'],
        'session.save_path' => ['session_save_path', 'string'],
        'session.cache_limiter' => ['session_cache_limiter', 'string'],
    ];

    /**
     * The tokens that can come before a comparison that's a whole operand, as `===` binds more tightly than they do.
     *
     * @var list<int|string>
     */
    private const array LOOSER_BEFORE = [
        T_OPEN_PARENTHESIS,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_SHORT_ARRAY,
        T_COMMA,
        T_SEMICOLON,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        T_RETURN,
        T_ECHO,
        T_PRINT,
        T_YIELD,
        T_BOOLEAN_AND,
        T_BOOLEAN_OR,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_LOGICAL_XOR,
        T_COALESCE,
        T_INLINE_THEN,
        T_INLINE_ELSE,
        T_DOUBLE_ARROW,
        T_MATCH_ARROW,
        T_FN_ARROW,
    ];

    /**
     * The tokens that can come after a comparison that's a whole operand.
     *
     * @var list<int|string>
     */
    private const array LOOSER_AFTER = [
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_SHORT_ARRAY,
        T_COMMA,
        T_SEMICOLON,
        T_CLOSE_TAG,
        T_BOOLEAN_AND,
        T_BOOLEAN_OR,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_LOGICAL_XOR,
        T_COALESCE,
        T_INLINE_THEN,
        T_INLINE_ELSE,
        T_DOUBLE_ARROW,
        T_MATCH_ARROW,
    ];

    /**
     * Returns an array of tokens this test wants to listen for.
     *
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_STRING, T_NAME_FULLY_QUALIFIED];
    }

    /**
     * Processes this test, when one of its tokens is encountered.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the current token in the stack.
     */
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $name = FunctionCallHelper::globalFunctionName($phpcsFile, $stackPtr);
        $arguments = $name === null ? null : FunctionCallHelper::arguments($phpcsFile, $stackPtr);
        if ($name === null || $arguments === null) {
            return;
        }

        match (true) {
            isset(self::CASTS[$name]) => $this->processCast($phpcsFile, $stackPtr, $name, $arguments),
            $name === 'settype' => self::processSetType($phpcsFile, $stackPtr, $arguments),
            in_array($name, ['ini_set', 'ini_alter'], true)
                => self::processIniSet($phpcsFile, $stackPtr, $name, $arguments),
            isset(self::ALIASES[$name]) => self::processAlias($phpcsFile, $stackPtr, $name),
            $name === 'strpos' => $this->processStrpos($phpcsFile, $stackPtr, $arguments),
            $name === 'substr', $name === 'strncmp', $name === 'substr_compare'
                => $this->processStartsOrEnds($phpcsFile, $stackPtr, $name, $arguments),
            $name === 'array_key_first', $name === 'array_key_last'
                => $this->processArrayKey($phpcsFile, $stackPtr, $name, $arguments),
            $name === 'strlen' => $this->processStrlen($phpcsFile, $stackPtr, $arguments),
            $name === 'array_push' => $this->processArrayPush($phpcsFile, $stackPtr, $arguments),
            $name === 'implode' => self::processImplode($phpcsFile, $stackPtr, $arguments),
            $name === 'sprintf', $name === 'printf' => self::processSprintf($phpcsFile, $stackPtr, $name, $arguments),
            $name === 'pow' => $this->processPow($phpcsFile, $stackPtr, $arguments),
            $name === 'call_user_func', $name === 'call_user_func_array'
                => $this->processCallUserFunc($phpcsFile, $stackPtr, $name, $arguments),
            $name === 'fopen' => self::processFopen($phpcsFile, $stackPtr, $arguments),
            default => null,
        };
    }

    /**
     * Report `strval()`, `intval()`, `floatval()` or `boolval()`, and fix it to a cast.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name The function, in lower case.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processCast(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        if (count($arguments) !== 1) {
            return;
        }

        $cast = self::CASTS[$name];
        $error = 'Use %s (%s) cast, not %s()';
        $data = [$cast === 'int' ? 'an' : 'a', $cast, $name];
        $code = "({$cast}) {$this->operand($phpcsFile, $arguments[0])}";
        $code = self::wrapBeforeTighter($phpcsFile, $stackPtr, $code);
        self::reportCall($phpcsFile, $stackPtr, $code, $arguments, self::CODE_CAST_FUNCTION, $error, $data);
    }

    /**
     * Report `settype()` as a statement with a literal type, and fix it to a cast.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private static function processSetType(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        $type = count($arguments) === 2
            ? FunctionCallHelper::stringValue($phpcsFile, $arguments[1]['start'], $arguments[1]['end'])
            : null;
        $type = $type === null ? null : strtolower($type);
        $variable = $arguments[0]['clean'] ?? '';
        if (
            $type === null || !array_key_exists($type, self::SET_TYPES) || preg_match('/^\$\w+$/', $variable) !== 1
            || !FunctionCallHelper::isStatement(
                $phpcsFile,
                $stackPtr,
                FunctionCallHelper::closer($phpcsFile, $stackPtr),
            )
        ) {
            return;
        }

        $cast = self::SET_TYPES[$type];
        $code = $cast === null ? "{$variable} = null" : "{$variable} = ({$cast}) {$variable}";
        self::reportCall($phpcsFile, $stackPtr, $code, [], self::CODE_SET_TYPE, 'Use %s, not settype()', [$code]);
    }

    /**
     * Report a function's alias, and fix it to the main name.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name The alias, in lower case.
     */
    private static function processAlias(File $phpcsFile, int $stackPtr, string $name): void
    {
        $content = $phpcsFile->getTokens()[$stackPtr]['content'];
        $main = FunctionCallHelper::replacementName($phpcsFile, $stackPtr, self::ALIASES[$name]);
        if ($main === null) {
            return;
        }

        $error = 'Use %s(), not its alias %s()';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_FUNCTION_ALIAS, [$main, $content])) {
            $phpcsFile->fixer->replaceToken($stackPtr, $main);
        }
    }

    /**
     * Report `ini_set()` for a setting with a function of its own, or `ini_alter()` as an alias.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name `ini_set` or `ini_alter`.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private static function processIniSet(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        $setting = count($arguments) === 2
            ? FunctionCallHelper::stringValue($phpcsFile, $arguments[0]['start'], $arguments[0]['end'])
            : null;
        $function = $setting === null ? null : (self::INI_FUNCTIONS[$setting] ?? null);
        if ($function === null && $setting !== null && str_starts_with($setting, 'session.cookie_')) {
            $function = ['session_set_cookie_params', null];
        }

        if ($function === null) {
            if ($name === 'ini_alter') {
                self::processAlias($phpcsFile, $stackPtr, $name);
            }

            return;
        }

        [$replacement, $type] = $function;
        $call = FunctionCallHelper::replacementName($phpcsFile, $stackPtr, $replacement);
        if ($call === null) {
            return;
        }

        $value = $type === null ? null : self::convertIniValue($phpcsFile, $arguments[1], $type);
        $isFixable = $value !== null && FunctionCallHelper::isStatement(
            $phpcsFile,
            $stackPtr,
            FunctionCallHelper::closer($phpcsFile, $stackPtr),
        );
        $error = 'Use %s() instead of %s(\'%s\')';
        $data = [$replacement, $name, (string) $setting];
        $code = $isFixable ? "{$call}({$value})" : null;
        self::reportCall($phpcsFile, $stackPtr, $code, [], self::CODE_DEDICATED_INI_FUNCTION, $error, $data);
    }

    /**
     * Convert an `ini_set()` value to the type a setting's function takes, if it's a literal.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, end: int, clean: string} $argument The value.
     * @param string $type `int`, `string`, `bool` or `int|string`.
     * @return ?string The value's code, or null if it isn't a literal that converts.
     */
    private static function convertIniValue(File $phpcsFile, array $argument, string $type): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $code = $tokens[$argument['start']]['code'];
        if ($argument['start'] !== $argument['end']) {
            return null;
        }

        $string = FunctionCallHelper::stringValue($phpcsFile, $argument['start'], $argument['end']);
        $literal = $tokens[$argument['start']]['content'];
        $integer = $code === T_LNUMBER ? $literal : null;
        // With a leading 0, as in '030', PHP reads some settings as octal and others as decimal.
        if ($string !== null && preg_match('/^(0|-?[1-9]\d*)$/', $string) === 1) {
            $integer = $string;
        }

        return match ($type) {
            'int' => $integer,
            'string' => $string !== null ? $literal : null,
            'int|string' => $integer ?? ($string !== null ? $literal : null),
            'bool' => match (true) {
                $code === T_TRUE, $code === T_FALSE => strtolower($literal),
                $string !== null && in_array(strtolower($string), ['1', 'on', 'true', 'yes'], true) => 'true',
                $string !== null && in_array(strtolower($string), ['0', 'off', 'false', 'no', ''], true) => 'false',
                $code === T_LNUMBER && in_array($literal, ['0', '1'], true) => $literal === '1' ? 'true' : 'false',
                default => null,
            },
            default => null,
        };
    }

    /**
     * Report `strpos($h, $n) === false` and the like, and fix them to `str_contains()` or `str_starts_with()`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processStrpos(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        $comparison = count($arguments) === 2 ? self::findComparison($phpcsFile, $stackPtr) : null;
        if ($comparison === null) {
            return;
        }

        ['operator' => $operator, 'other' => $other] = $comparison;
        $value = strtolower($other['clean']);
        $function = match ($value) {
            'false' => 'str_contains',
            '0' => 'str_starts_with',
            default => null,
        };
        if ($function === null || !in_array($operator, ['===', '!=='], true)) {
            return;
        }

        $isPositive = ($operator === '!==') === ($value === 'false');
        $range = [$comparison['start'], $comparison['end']];
        $this->reportModern($phpcsFile, $stackPtr, $range, $function, $arguments, $isPositive);
    }

    /**
     * Report a `substr()`, `strncmp()` or `substr_compare()` comparison that's a `str_starts_with()` or
     * `str_ends_with()`, and fix it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name The function, in lower case.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processStartsOrEnds(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        $comparison = self::findComparison($phpcsFile, $stackPtr);
        if ($comparison === null || !in_array($comparison['operator'], ['===', '!=='], true)) {
            return;
        }

        $other = $comparison['other'];
        $count = count($arguments);
        $normalized = self::normalize($other['clean']);
        $needle = null;
        $function = null;
        if ($name === 'substr' && $count === 3 && $arguments[1]['clean'] === '0') {
            $length = self::strlenArgument($phpcsFile, $arguments[2], false);
            $needle = $length === $normalized ? $other : null;
            $function = 'str_starts_with';
        } elseif ($name === 'substr' && $count === 2) {
            $length = self::strlenArgument($phpcsFile, $arguments[1], true);
            $needle = $length === $normalized ? $other : null;
            $function = 'str_ends_with';
        } elseif ($name === 'strncmp' && $count === 3 && $other['clean'] === '0') {
            $length = self::strlenArgument($phpcsFile, $arguments[2], false);
            $needle = $length === self::normalize($arguments[1]['clean']) ? $arguments[1] : null;
            $function = 'str_starts_with';
        } elseif ($name === 'substr_compare' && $count === 3 && $other['clean'] === '0') {
            $length = self::strlenArgument($phpcsFile, $arguments[2], true);
            $needle = $length === self::normalize($arguments[1]['clean']) ? $arguments[1] : null;
            $function = 'str_ends_with';
        }

        // For an empty needle, the old code's -0 takes the whole string, so only a non-empty literal is certain.
        if (
            $needle === null || $function === null
            || ($function === 'str_ends_with' && !self::isNonEmptyLiteral($needle['clean']))
        ) {
            return;
        }

        $range = [$comparison['start'], $comparison['end']];
        $isPositive = $comparison['operator'] === '===';
        $this->reportModern($phpcsFile, $stackPtr, $range, $function, [$arguments[0], $needle], $isPositive);
    }

    /**
     * Report `$a[array_key_first($a)]` or `$a[array_key_last($a)]`, and fix it to `array_first($a)` or
     * `array_last($a)`, from PHP 8.5, where the element is only read. It isn't fixed as an argument of a call that may
     * take it by reference.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name The function, in lower case.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processArrayKey(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        $tokens = $phpcsFile->getTokens();
        $bracket = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        $closer = FunctionCallHelper::closer($phpcsFile, $stackPtr);
        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        if (
            (FunctionCallHelper::minimumPhpVersion() ?? 0) < 80500 || count($arguments) !== 1 || $bracket === false
            || $after === false || $tokens[$bracket]['code'] !== T_OPEN_SQUARE_BRACKET
            || ($tokens[$bracket]['bracket_closer'] ?? null) !== $after
        ) {
            return;
        }

        $array = self::normalize($arguments[0]['clean']);
        $start = $this->findArrayStart($phpcsFile, $bracket, $array);
        $isRead = $start === null ? false : VariableUseHelper::isRead($phpcsFile, $start, $after);
        if ($start === null || $isRead === false) {
            return;
        }

        $function = $name === 'array_key_first' ? 'array_first' : 'array_last';
        $call = FunctionCallHelper::replacementName($phpcsFile, $stackPtr, $function);
        if ($call === null) {
            return;
        }

        $error = 'Use %s(), not the array accessed at %s()';
        // An argument that may be taken by reference can't be a function's result.
        $code = $isRead === null ? null : "{$call}({$this->code($phpcsFile, $arguments[0])})";
        $data = [$function, $name];
        self::report(
            $phpcsFile,
            $stackPtr,
            [$start, $after],
            $code,
            $arguments,
            self::CODE_ARRAY_FIRST_LAST,
            $error,
            $data,
        );
    }

    /**
     * Report `strlen($a) === 0`, `!== 0` or `> 0`, and fix it to a comparison with `''` if the argument is certain to
     * be a string. `strlen()` takes `null` or `false` as `''`, but `null === ''` is false.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processStrlen(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        $comparison = count($arguments) === 1 ? self::findComparison($phpcsFile, $stackPtr) : null;
        if ($comparison === null || $comparison['other']['clean'] !== '0') {
            return;
        }

        $operator = $comparison['operator'];
        $operator = $comparison['isReversed'] ? strtr($operator, ['<' => '>', '>' => '<']) : $operator;
        $expected = match ($operator) {
            '===' => '===',
            '!==', '>' => '!==',
            default => null,
        };
        if ($expected === null) {
            return;
        }

        $code = "{$this->operand($phpcsFile, $arguments[0])} {$expected} ''";
        $isString = StringTypeHelper::isString($phpcsFile, $arguments[0]['start'], $arguments[0]['end']);
        $fix = $isString ? $code : null;
        $range = [$comparison['start'], $comparison['end']];
        $error = 'Use %s, not strlen()';
        self::report($phpcsFile, $stackPtr, $range, $fix, $arguments, self::CODE_STRING_LENGTH, $error, [$code]);
    }

    /**
     * Report `array_push($a, $b);` with one value, and fix it to `$a[] = $b;`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processArrayPush(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        if (
            count($arguments) !== 2
            || !FunctionCallHelper::isSimpleOperand($phpcsFile, $arguments[0]['start'], $arguments[0]['end'])
            || !FunctionCallHelper::isStatement(
                $phpcsFile,
                $stackPtr,
                FunctionCallHelper::closer($phpcsFile, $stackPtr),
            )
        ) {
            return;
        }

        // and, or, and xor bind more loosely than =.
        [$array, $value] = $arguments;
        $isLooser = static fn(array $token): bool
            => in_array($token['code'], [T_LOGICAL_AND, T_LOGICAL_OR, T_LOGICAL_XOR], true);
        $code = self::code($phpcsFile, $value);
        if (TokenHelper::findNextAtLevel($phpcsFile, $value['start'], $value['end'], $isLooser) !== null) {
            $code = "({$code})";
        }

        $code = "{$this->code($phpcsFile, $array)}[] = {$code}";
        $error = 'Use %s[] = ..., not array_push()';
        $data = [$array['clean']];
        self::reportCall($phpcsFile, $stackPtr, $code, $arguments, self::CODE_ARRAY_PUSH, $error, $data);
    }

    /**
     * Report `implode()` without a separator, and fix it by adding `''`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private static function processImplode(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        if (count($arguments) !== 1) {
            return;
        }

        $error = 'implode() must be given a separator; use \'\' for none';
        if ($phpcsFile->addFixableError($error, $stackPtr, self::CODE_IMPLODE_SEPARATOR)) {
            $phpcsFile->fixer->addContentBefore($arguments[0]['start'], "'', ");
        }
    }

    /**
     * Report `sprintf('text')` or `printf('text');` with a literal that has no `%`, and fix it to the literal, or an
     * `echo` of it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name `sprintf` or `printf`.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private static function processSprintf(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        $tokens = $phpcsFile->getTokens();
        $format = $arguments[0] ?? null;
        if (
            count($arguments) !== 1 || $format === null || $format['start'] !== $format['end']
            || $tokens[$format['start']]['code'] !== T_CONSTANT_ENCAPSED_STRING
            || str_contains($tokens[$format['start']]['content'], '%')
        ) {
            return;
        }

        if ($name === 'sprintf') {
            $error = 'sprintf() is unnecessary for a string with no placeholders';
            self::reportCall($phpcsFile, $stackPtr, $format['clean'], [], self::CODE_UNNECESSARY_SPRINTF, $error);

            return;
        }

        if (
            !FunctionCallHelper::isStatement($phpcsFile, $stackPtr, FunctionCallHelper::closer($phpcsFile, $stackPtr))
        ) {
            return;
        }

        $error = 'Use echo, not printf(), for a string with no placeholders';
        $code = "echo {$format['clean']}";
        self::reportCall($phpcsFile, $stackPtr, $code, [], self::CODE_UNNECESSARY_PRINTF, $error);
    }

    /**
     * Report `pow($a, $b)`, and fix it to `$a ** $b`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processPow(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        if (count($arguments) !== 2) {
            return;
        }

        $code = "{$this->operand($phpcsFile, $arguments[0])} ** {$this->operand($phpcsFile, $arguments[1])}";
        // ** is right-associative, so pow($a, $b) ** $c needs the parentheses.
        $code = self::wrapBeforeTighter($phpcsFile, $stackPtr, $code);
        $error = 'Use the ** operator, not pow()';
        self::reportCall($phpcsFile, $stackPtr, $code, $arguments, self::CODE_POW, $error);
    }

    /**
     * Report `call_user_func()` or `call_user_func_array()`, and fix it to a direct call.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $name The function, in lower case.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private function processCallUserFunc(File $phpcsFile, int $stackPtr, string $name, array $arguments): void
    {
        $callable = $arguments[0] ?? null;
        $rest = array_slice($arguments, 1);
        if ($callable === null || ($name === 'call_user_func_array' && count($rest) !== 1)) {
            return;
        }

        $target = self::directCallTarget($phpcsFile, $callable);
        foreach ($rest as $argument) {
            // A call that changes the callable's variable as it's made would call something else.
            if ($target !== null && preg_match('/\$\w+\s*=(?!=)/', $argument['clean']) === 1) {
                $target = null;
            }
        }

        if ($target === null) {
            return;
        }

        $list = $name === 'call_user_func_array'
            ? "...{$this->code($phpcsFile, $rest[0])}"
            : self::codeList($phpcsFile, $rest);
        $error = 'Call the function directly, not through %s()';
        $code = "{$target}({$list})";
        self::reportCall($phpcsFile, $stackPtr, $code, $rest, self::CODE_CALL_USER_FUNC, $error, [$name]);
    }

    /**
     * Work out how to call a callable directly: a function's name, `$this->method`, an array of a variable and a
     * method's name, or a variable.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, end: int, clean: string} $callable The callable argument.
     * @return ?string The code before the arguments, or null if it can't be called directly for certain.
     */
    private static function directCallTarget(File $phpcsFile, array $callable): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $start = $callable['start'];
        $end = $callable['end'];
        if ($start === $end && $tokens[$start]['code'] === T_VARIABLE) {
            return $tokens[$start]['content'];
        }

        $function = FunctionCallHelper::stringValue($phpcsFile, $start, $end);
        if ($function !== null && preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*$/', $function) === 1) {
            $function = ltrim($function, '\\');
            $isNamespaced = $phpcsFile->findPrevious(T_NAMESPACE, $start) !== false;

            return ($isNamespaced || FunctionCallHelper::isShadowed($phpcsFile, $function) ? '\\' : '') . $function;
        }

        if ($tokens[$start]['code'] !== T_OPEN_SHORT_ARRAY || ($tokens[$start]['bracket_closer'] ?? null) !== $end) {
            return null;
        }

        $pattern = '/^\[\s*(\$\w+)\s*,\s*([\'"])([A-Za-z_][A-Za-z0-9_]*)\2\s*\]$/';
        if (preg_match($pattern, $callable['clean'], $match) !== 1) {
            return null;
        }

        // A variable may hold a class's name, and the array calls a static method then too.
        return $match[1] === '$this' ? "\$this->{$match[3]}" : "[{$match[1]}, '{$match[3]}']";
    }

    /**
     * Report `t` in a literal `fopen()` mode, Windows-only text mode.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     */
    private static function processFopen(File $phpcsFile, int $stackPtr, array $arguments): void
    {
        $mode = isset($arguments[1])
            ? FunctionCallHelper::stringValue($phpcsFile, $arguments[1]['start'], $arguments[1]['end'])
            : null;
        if ($mode !== null && str_contains($mode, 't')) {
            $warning = 'Use \'%s\', not \'%s\', as the mode "t" changes the file\'s line endings on Windows';
            $data = [str_replace('t', '', $mode), $mode];
            $phpcsFile->addWarning($warning, $arguments[1]['start'], self::CODE_FOPEN_TEXT_MODE, $data);
        }
    }

    /**
     * Report a comparison that's a modern string function, and fix it. These functions need PHP 8.0, so nothing is
     * reported if `php_version` is set to an older one.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the old function's name.
     * @param array{int, int} $range The positions of the comparison's first and last tokens.
     * @param string $function The new function.
     * @param list<array{start: int, end: int, clean: string}> $arguments The new function's arguments.
     * @param bool $isPositive Whether the comparison is true when the new function is.
     */
    private function reportModern(
        File $phpcsFile,
        int $stackPtr,
        array $range,
        string $function,
        array $arguments,
        bool $isPositive,
    ): void {
        $call = FunctionCallHelper::replacementName($phpcsFile, $stackPtr, $function);
        if ($call === null || (FunctionCallHelper::minimumPhpVersion() ?? 80000) < 80000) {
            return;
        }

        $code = ($isPositive ? '' : '!') . "{$call}({$this->codeList($phpcsFile, $arguments)})";
        $error = 'Use %s, which says what\'s meant';
        self::report(
            $phpcsFile,
            $stackPtr,
            $range,
            $code,
            $arguments,
            self::CODE_MODERN_STRING_FUNCTION,
            $error,
            [$code],
        );
    }

    /**
     * Find the comparison a call is one side of, when the comparison is a whole operand, so it can be replaced.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @return array{
     *     start: int,
     *     end: int,
     *     operator: string,
     *     other: array{start: int, end: int, clean: string},
     *     isReversed: bool,
     * }|null The comparison's first and last tokens, its operator, its other side, and whether the call is on the
     *     right, or null if there's no such comparison.
     */
    private static function findComparison(File $phpcsFile, int $stackPtr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $comparisons = [T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_GREATER_THAN, T_LESS_THAN];
        $closer = FunctionCallHelper::closer($phpcsFile, $stackPtr);
        $after = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        $before = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
        if ($after !== false && in_array($tokens[$after]['code'], $comparisons, true)) {
            $other = self::operandAfter($phpcsFile, $after);
            [$operator, $start, $end, $isReversed] = [$after, $stackPtr, $other['end'] ?? $closer, false];
        } elseif ($before !== false && in_array($tokens[$before]['code'], $comparisons, true)) {
            $other = self::operandBefore($phpcsFile, $before);
            [$operator, $start, $end, $isReversed] = [$before, $other['start'] ?? $stackPtr, $closer, true];
        } else {
            return null;
        }

        if ($other === null) {
            return null;
        }

        $edge = self::previousCode($phpcsFile, $start);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $end + 1, null, true);
        $isLooserBefore = $edge === false || in_array($tokens[$edge]['code'], self::LOOSER_BEFORE, true)
            || isset(Tokens::ASSIGNMENT_TOKENS[$tokens[$edge]['code']]);
        $isBounded = $isLooserBefore && $next !== false && in_array($tokens[$next]['code'], self::LOOSER_AFTER, true);

        return $isBounded
            ? [
                'start' => $start,
                'end' => $end,
                'operator' => $tokens[$operator]['content'],
                'other' => $other,
                'isReversed' => $isReversed,
            ]
            : null;
    }

    /**
     * Find the operand after a comparison operator, up to anything that binds more loosely.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $operator The position of the operator.
     * @return array{start: int, end: int, clean: string}|null Its first and last tokens and its code, or null if
     *     there's none.
     */
    private static function operandAfter(File $phpcsFile, int $operator): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $start = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $operator + 1, null, true);
        if ($start === false) {
            return null;
        }

        $end = $start;
        for ($i = $start; isset($tokens[$i]); $i++) {
            $code = $tokens[$i]['code'];
            if (in_array($code, self::LOOSER_AFTER, true) || isset(Tokens::COMPARISON_TOKENS[$code])) {
                break;
            }

            if (!isset(Tokens::EMPTY_TOKENS[$code])) {
                $end = $tokens[$i]['parenthesis_closer'] ?? $tokens[$i]['bracket_closer'] ?? $i;
                $i = $end;
            }
        }

        $code = trim($phpcsFile->getTokensAsString($start, $end - $start + 1));

        return ['start' => $start, 'end' => $end, 'clean' => $code];
    }

    /**
     * Find the operand before a comparison operator, back to anything that binds more loosely.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $operator The position of the operator.
     * @return array{start: int, end: int, clean: string}|null Its first and last tokens and its code, or null if
     *     there's none.
     */
    private static function operandBefore(File $phpcsFile, int $operator): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $end = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $operator - 1, null, true);
        if ($end === false) {
            return null;
        }

        $start = $end;
        for ($i = $end; $i >= 0; $i--) {
            $code = $tokens[$i]['code'];
            if (
                in_array($code, self::LOOSER_BEFORE, true) || isset(Tokens::ASSIGNMENT_TOKENS[$code])
                || isset(Tokens::COMPARISON_TOKENS[$code])
            ) {
                break;
            }

            if (!isset(Tokens::EMPTY_TOKENS[$code])) {
                $start = $tokens[$i]['parenthesis_opener'] ?? $tokens[$i]['bracket_opener'] ?? $i;
                $i = $start;
            }
        }

        $code = trim($phpcsFile->getTokensAsString($start, $end - $start + 1));

        return ['start' => $start, 'end' => $end, 'clean' => $code];
    }

    /**
     * Get the argument of a `strlen()` call that's a whole argument, optionally negated, as in `-strlen($n)`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, end: int, clean: string} $argument The argument.
     * @param bool $negated Whether it must be negated.
     * @return ?string The `strlen()` argument's code, normalized, or null if the argument isn't such a call.
     */
    private static function strlenArgument(File $phpcsFile, array $argument, bool $negated): ?string
    {
        $tokens = $phpcsFile->getTokens();
        $start = $argument['start'];
        if ($negated) {
            if ($tokens[$start]['code'] !== T_MINUS) {
                return null;
            }

            $start = (int) $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $start + 1, null, true);
        }

        if (FunctionCallHelper::globalFunctionName($phpcsFile, $start) !== 'strlen') {
            return null;
        }

        $inner = FunctionCallHelper::arguments($phpcsFile, $start);
        if (
            $inner === null || count($inner) !== 1
            || FunctionCallHelper::closer($phpcsFile, $start) !== $argument['end']
        ) {
            return null;
        }

        return self::normalize($inner[0]['clean']);
    }

    /**
     * Find the start of the array before an array access's `[`, if it's the given code, and nothing comes before it
     * that's part of the same expression.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $bracket The position of the `[`.
     * @param string $array The array's code, normalized.
     * @return ?int The position of the array's first token, or null if it isn't the given array.
     */
    private function findArrayStart(File $phpcsFile, int $bracket, string $array): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $text = '';
        for ($i = $bracket - 1; $i >= 0; $i--) {
            if ($tokens[$i]['code'] === T_WHITESPACE) {
                continue;
            }

            $opener = $tokens[$i]['bracket_opener'] ?? $tokens[$i]['parenthesis_opener'] ?? null;
            $from = is_int($opener) && $opener < $i ? $opener : $i;
            $text = "{$this->normalize($phpcsFile->getTokensAsString($from, ($i - $from + 1)))}{$text}";
            $i = $from;
            if ($text === $array) {
                $previous = $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $from - 1, null, true);
                $chain = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_DOLLAR, T_NS_SEPARATOR];

                return $previous !== false && in_array($tokens[$previous]['code'], $chain, true) ? null : $from;
            }

            if (strlen($text) >= strlen($array)) {
                return null;
            }
        }

        return null;
    }

    /**
     * Check whether code is a string literal that isn't empty.
     *
     * @param string $code The code.
     * @return bool True if it is.
     */
    private static function isNonEmptyLiteral(string $code): bool
    {
        return preg_match('/^(\'(?:[^\'\\\\]|\\\\.)+\'|"[^"$\\\\]+")$/s', $code) === 1;
    }

    /**
     * Get an argument's code as an operand beside an operator or after a cast, in parentheses unless it's simple.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, end: int, clean: string} $argument The argument.
     * @return string The code.
     */
    private static function operand(File $phpcsFile, array $argument): string
    {
        $code = self::code($phpcsFile, $argument);

        return FunctionCallHelper::isSimpleOperand($phpcsFile, $argument['start'], $argument['end'])
            ? $code
            : "({$code})";
    }

    /**
     * Put a call's new code in parentheses if what follows the call binds more tightly than the code's operator, as in
     * `strval($a)[0]` or `intval($a) ** 2`.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param string $code The new code, a cast or a `**`.
     * @return string The code, in parentheses if it needs them.
     */
    private static function wrapBeforeTighter(File $phpcsFile, int $stackPtr, string $code): string
    {
        $closer = FunctionCallHelper::closer($phpcsFile, $stackPtr);
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $closer + 1, null, true);
        $tighter = [...TokenHelper::DEREFERENCE, T_POW, T_INSTANCEOF];

        return $next !== false && in_array($phpcsFile->getTokens()[$next]['code'], $tighter, true)
            ? "({$code})"
            : $code;
    }

    /**
     * Normalize code for comparing two pieces of it: without white space outside its string literals.
     *
     * @param string $code The code.
     * @return string The code without that white space.
     */
    private static function normalize(string $code): string
    {
        $pattern = '/(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")|\s+/s';

        return preg_replace_callback($pattern, static fn(array $match): string => $match[1] ?? '', $code) ?? $code;
    }

    /**
     * Find the last code before a token.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the token.
     * @return false|int The position of the code, or false if there's none.
     */
    private static function previousCode(File $phpcsFile, int $stackPtr): false|int
    {
        return $phpcsFile->findPrevious(Tokens::EMPTY_TOKENS, $stackPtr - 1, null, true);
    }

    /**
     * Get an argument's code as it's written, with any comments in it.
     *
     * @param File $phpcsFile The file being scanned.
     * @param array{start: int, end: int, clean: string} $argument The argument.
     * @return string The code.
     */
    private static function code(File $phpcsFile, array $argument): string
    {
        return $phpcsFile->getTokensAsString($argument['start'], $argument['end'] - $argument['start'] + 1);
    }

    /**
     * Get the code of a list of arguments, as each is written.
     *
     * @param File $phpcsFile The file being scanned.
     * @param list<array{start: int, end: int, clean: string}> $arguments The arguments.
     * @return string The code.
     */
    private static function codeList(File $phpcsFile, array $arguments): string
    {
        $codes = array_map(static fn(array $argument): string => self::code($phpcsFile, $argument), $arguments);

        return implode(', ', $codes);
    }

    /**
     * Report a call, and fix it by replacing it, from its name to its closing parenthesis.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name.
     * @param ?string $code The new code, or null if it isn't fixed.
     * @param list<array{start: int, end: int, clean: string}> $kept The arguments whose code is in the new code.
     * @param string $errorCode The error's code.
     * @param string $error The error message.
     * @param list<string> $data The values for the message's placeholders.
     */
    private static function reportCall(
        File $phpcsFile,
        int $stackPtr,
        ?string $code,
        array $kept,
        string $errorCode,
        string $error,
        array $data = [],
    ): void {
        $range = [$stackPtr, FunctionCallHelper::closer($phpcsFile, $stackPtr)];
        self::report($phpcsFile, $stackPtr, $range, $code, $kept, $errorCode, $error, $data);
    }

    /**
     * Report code that has a better form, and fix it by replacing it, unless that would lose a comment.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the function's name, which the error is on.
     * @param array{int, int} $range The positions of the first and last tokens to replace.
     * @param ?string $code The new code, or null if it isn't fixed.
     * @param list<array{start: int, end: int, clean: string}> $kept The arguments whose code is in the new code.
     * @param string $errorCode The error's code.
     * @param string $error The error message.
     * @param list<string> $data The values for the message's placeholders.
     */
    private static function report(
        File $phpcsFile,
        int $stackPtr,
        array $range,
        ?string $code,
        array $kept,
        string $errorCode,
        string $error,
        array $data,
    ): void {
        [$start, $end] = $range;
        $isFixable = $code !== null && !self::losesComment($phpcsFile, $start, $end, $kept);
        if (FixerHelper::addFixableErrorIf($phpcsFile, $isFixable, $error, $stackPtr, $errorCode, $data)) {
            $phpcsFile->fixer->beginChangeset();
            FixerHelper::blankBetween($phpcsFile, $start, $end + 1);
            $phpcsFile->fixer->replaceToken($start, (string) $code);
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * Check whether replacing a range of tokens would lose a comment: one that isn't inside an argument that's kept.
     *
     * @param File $phpcsFile The file being scanned.
     * @param int $start The position of the first token.
     * @param int $end The position of the last token.
     * @param list<array{start: int, end: int, clean: string}> $kept The arguments that are kept.
     * @return bool True if it would.
     */
    private static function losesComment(File $phpcsFile, int $start, int $end, array $kept): bool
    {
        for ($i = $start; $i <= $end; $i++) {
            foreach ($kept as $argument) {
                if ($i === $argument['start']) {
                    $i = $argument['end'];
                    continue 2;
                }
            }

            if (isset(Tokens::COMMENT_TOKENS[$phpcsFile->getTokens()[$i]['code']])) {
                return true;
            }
        }

        return false;
    }
}
