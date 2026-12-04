<?php

// === VALID ===

const GLOBAL_LIMIT = 1;
define('DEFINED_LIMIT', 2);

class Holder
{
    public const int CLASS_LIMIT = 3;
}

enum Suit: string
{
    case Hearts = 'h';

    // PascalCase, as PER Coding Style 3.1 recommends.
    public const string DefaultColour = 'red';

    // UPPER_CASE, which PER allows: a severity 4 warning, hidden at the default severity, which these tests run at.
    public const string FALLBACK_COLOUR = 'black';

    // PascalCase with a digit, or with an acronym in capitals, which AcronymCasing warns about.
    public const string Option2 = 'o';
    public const string HTTPStatus = 's';
}

// === INVALID ===

// PSR-1 only requires class constants in UPPER_CASE, so a global constant isn't checked by default.
const globalLimit = 1;
define('definedLimit', 2);
use const Foo\BAR as lowerAlias;

class LowerHolder
{
    public const int classLimit = 3;
}

enum LowerSuit: string
{
    case Hearts = 'h';

    // Neither PascalCase nor UPPER_CASE.
    public const string defaultColour = 'red';

    // An underscore in a name with a lower-case letter.
    public const string Default_Colour = 'd';

    // No lower-case letter, so UPPER_CASE, which gets the warning.
    public const string OK = 'o';
    public const string A = 'a';
    public const string B2B = 'b';
}

// === GLOBAL CONSTANTS, WHEN CHECKED ===

// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants true
const CHECKED_LIMIT = 1;
define('CHECKED_DEFINED', 2);
const checkedLimit = 1;
define('checkedDefined', 2);
\define('checkedQualified', 3);
use const Foo\BAR as CHECKED_ALIAS;
use Foo\Bar as checkedClassAlias;
use function Foo\bar as checkedFunctionAlias;

foreach ($items as $checkedItem) {
    echo $checkedItem;
}

class CheckedTrait
{
    use SomeTrait {
        run as checkedMethod;
    }
}

use const Foo\BAR as checkedAlias;
use Foo\{const BAZ as checkedGroupAlias, Qux};
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants false

enum SeveralConstants
{
    case A;

    public const Valid = 1, not_valid = 2;
}

// A closure in a constant's value (PHP 8.5) has statements of its own, which aren't constants.
enum HoldsClosure
{
    case A;

    public const Handler = static function (int $a): int {
        $total = $a + 1;

        return $total;
    };
    public const Lookup = ['a' => 1, 'b' => [2, 3]], Other = self::A;
}

// No underscore that separates nothing: global constants, with checkGlobalConstants on.

// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants true
const STRICT_VALID = 1;
const HTTP_2 = 2;
const __DOUBLE_LEADING = 3;
const TWO__WORDS = 4;
const TRAILING_ = 5;
const _SINGLE_LEADING = 6;
define('_DEFINED_LEADING', 7);
define('DEFINED__TWO', 8);
define('DEFINED_VALID', 9);

class StrictClass
{
    public const VALID_NAME = 1;
    public const __DOUBLE = 2;
    public const TWO__WORDS = 3, TRAILING_ = 4;
    public const lower_case = 5; // The case error only.
    public const _A__B_ = 6;
    public const A__B__C = 7;
    public const TRAILING__ = 8;
    public const _ = 9;
    public const __ = 10;
    public const max__size = 11;
}

enum StrictEnum
{
    case A;

    public const PascalName = 1;
    public const UPPER_NAME = 2;
    public const UPPER__NAME = 3;
}
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants false

// Class constants are checked without it.
class DefaultClass
{
    public const TWO__WORDS = 1;
}

// A letter outside ASCII is not upper case, though strtoupper() leaves it alone, and nor is a name with no letter.
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants true
const CONST_É = 1;
const __ = 2;
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants false

// Only ASCII capitals are upper case. Every name in a list is checked. A name of only underscores and digits, or with
// a capital after a leading underscore, only gets LeadingUnderscore.
class CaseClass
{
    public const IS_CAFÉ = 1;
    public const IS_CAFé = 2;
    public const VALID = 3, lowerSecond = 4;
    public const _2A = 5;
    public const _2 = 6;
}

enum CaseEnum
{
    case A;

    public const _ = 1;
    public const _Pascal = 2;
}

// A name with a namespace: only the part after the last backslash is checked.
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants true
define('App\\MAX_SIZE', 1);
define('App\\maxSize', 2);
define('\\App\\Config\\_HIDDEN', 3);
define("App\\Config\\LIMIT", 4);
// phpcs:set PERCS31.NamingConventions.ValidConstantName checkGlobalConstants false
