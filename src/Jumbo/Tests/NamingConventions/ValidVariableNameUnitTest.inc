<?php

// === OUTSIDE A CLASS: a leading underscore isn't camelCase ===

$_globalVar = 1;

function plainFunction(int $_param): int
{
    $_local = 1;
    return $_param + $_local;
}

// === INSIDE A CLASS ===

class Example
{
    // Not reported: a property, checked by Jumbo.NamingConventions.ValidPropertyName.
    private int $_property = 1;

    private static int $_static = 1;

    // Not reported: a promoted parameter is a property too. The plain parameter is reported.
    public function __construct(public int $_promoted, int $_plain)
    {
    }

    public function method(int $_methodParam, int $camelParam): int
    {
        // Reported: a local variable.
        $_local = 1;

        // Not reported: superglobals.
        $get = $_GET['x'] ?? $_POST['x'] ?? $_SERVER['x'] ?? $_COOKIE['x'] ?? $_ENV['x'] ?? $_SESSION['x'];

        // Not reported: property access.
        $sum = $this->_property + self::$_static + static::$_static;

        // Reported: a closure parameter and local, and a foreach variable.
        $f = static function (int $_closureParam): int {
            $_closureLocal = 1;
            return $_closureParam + $_closureLocal;
        };
        foreach ([1] as $_item) {
        }

        // Not camelCase, as the rest of the name isn't either.
        $_snake_case = 1;
        $__double = 1;
        $_ = 1;

        return $_methodParam + $camelParam + $_local + $sum + $f(1) + $_item + $get;
    }
}

enum Suit
{
    public static function make(int $_value): int
    {
        return $_value;
    }
}

trait Helper
{
    public function help(): void
    {
        $_inTrait = 1;
    }
}

// === RENAMES ===

// Fixed: a snake case local, one in capitals, used in a string, a heredoc and an @var tag, and a foreach variable.
function renames(array $rows): string
{
    $user_name = 'a';
    $HTTP_CODE = 200;
    /** @var array<int, string> $row_list */
    $row_list = [];
    foreach ($rows as $each_row) {
        $row_list[] = "{$user_name} {$each_row}";
    }

    return <<<EOT
        {$HTTP_CODE} $user_name
        EOT;
}

// Not fixed: a parameter, a global, a static, at file scope, a closure's use, used in a closure, compact(), and a name
// that's taken.
function noRenames(int $max_count): int
{
    global $global_total;
    static $call_count = 0;
    $user_id = 1;
    $f = fn () => $user_id;
    $list_size = 2;
    $vars = compact('list_size');
    $page_no = 1;
    $pageNo = 2;

    return $max_count + $global_total + $call_count + $f() + count($vars) + $page_no + $pageNo;
}
$file_level = 1;
$g = function () use ($file_level) {
    $inner_value = $file_level;

    return $inner_value;
};

// Not reported: a property, where it's declared, read and read statically. A declaration is
// Jumbo.NamingConventions.ValidPropertyName's.
class Props
{
    public int $item_count = 0;

    public function read(Props $other): int
    {
        return $other->item_count + self::$total_count;
    }
}

// A name must start with a lower-case letter, so not with an acronym. An acronym is written like a word.
function acronyms(): int
{
    $HTTPCode = 1;
    $URL = 2;
    $equinox_TT = 3;

    return $HTTPCode + $URL + $equinox_TT;
}

// A property hook's parameter and local are variables. A promoted parameter is a property.
class Hooks
{
    public string $hooked {
        set(string $Hook_param) {
            $local_var = $Hook_param;
            $this->hooked = $local_var;
        }
    }

    public function __construct(private int $promoted_prop = 0, int $plain_param = 0)
    {
    }
}

// Not renamed: a function that reaches a variable by name, however the call is written.
function fullyQualified(): array
{
    $page_title = 'Home';

    return \compact('page_title');
}

function fullyQualifiedExtract(array $data): string
{
    $page_title = 'Home';
    \extract($data);

    return $page_title;
}

function fullyQualifiedDefinedVars(): array
{
    $page_title = 'Home';

    return \get_defined_vars();
}

function extracts(array $data): void
{
    $page_title = 'Home';
    extract($data);
}

function definedVars(): void
{
    $page_title = 'Home';
    run(get_defined_vars());
}

function evaluates(): void
{
    $page_title = 'Home';
    eval('echo 1;');
}

function variableVariable(string $name): void
{
    $page_title = 'Home';
    run($$name);
}

function includes(): void
{
    $page_title = 'Home';
    include 'page.php';
}

function includesOnce(): void
{
    $page_title = 'Home';
    include_once 'page.php';
}

function requires(): void
{
    $page_title = 'Home';
    require 'page.php';
}

function requiresOnce(): void
{
    $page_title = 'Home';
    require_once 'page.php';
}

function escapedInString(): string
{
    $page_title = 'Home';

    return "\$page_title is {$page_title}";
}

// A leading underscore in a string, in a class, is a warning, as it is in code.
class Counter
{
    public function describe(int $_count): string
    {
        return "Count: {$_count}";
    }
}
