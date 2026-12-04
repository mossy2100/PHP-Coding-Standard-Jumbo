<?php

// Methods in camelCase: no error.
class Good
{
    public function getName(): void {}
    public function count(): int { return 0; }
    public function x(): void {}
    public function get2fa(): void {}
    // An acronym is AcronymCasing's.
    public function getHTTP(): void {}
}

// Magic methods, in any case, and the SoapClient methods: no error.
class Magic extends SoapClient
{
    public function __construct() {}
    public function __toString(): string { return ''; }
    public function __CALL(string $name, array $arguments): mixed { return null; }
    public function __doRequest(string $request, string $location, string $action, int $version, bool $oneWay = false): ?string { return null; }
}

// Methods not in camelCase.
class Bad
{
    public function get_name(): void {}
    public function GetName(): void {}
    public function getName_(): void {}
    public function _get(): void {}
    public function __get2(): void {}
    private function ___get(): void {}
    public function HTTPGet(): void {}
    public function FOO(): void {}
    public function getNäme(): void {}
    // No visibility: reported once.
    function no_visibility(): void {}
}

// Every kind of class-like is checked.
interface AnInterface
{
    public function bad_name(): void;
}

trait ATrait
{
    public function bad_name(): void {}
}

enum AnEnum
{
    public function bad_name(): void {}
}

$a = new class {
    public function bad_name(): void {}
};

// Functions aren't checked by default, nor is a function inside a method.
function get_name(): void {}

class Nested
{
    public function run(): void
    {
        function inner_name(): void {}
        $closure = function () {};
    }
}

// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkGlobalFunctions true

// Functions, with checkGlobalFunctions on.
function getName(): void {}
function count(): int { return 0; }
function get_value(): void {}
function _get(): void {}
function __get(): void {}
function __invoke(): void {}
function HTTPGet(): void {}

class NestedToo
{
    public function run(): void
    {
        function inner_too(): void {}
    }
}

// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkMethods false

// Methods, with checkMethods off: no error.
class Off
{
    public function get_name(): void {}
}

// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkMethods true
// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkGlobalFunctions false

// Aliases aren't checked by default.
use function Foo\run as Run_Now;

trait Greets
{
    public function greet(): void {}
}

class DefaultGreeter
{
    use Greets {
        greet as Say_Hello;
    }
}

// With checkFunctionAlias and checkTraitAlias on: camelCase passes, anything else doesn't, in a group use too. An
// import of a class or constant isn't this sniff's, nor is a change of visibility alone, nor a magic method's name.
// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkFunctionAlias true
// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkTraitAlias true
use function Foo\run as runNow;
use function Foo\stop as Stop_Now;
use Foo\{function alpha as alphaRun, function beta as Beta_Run};
use Foo\Bar as bar_class;
use const Foo\LIMIT as limit;

class Greeter
{
    use Greets {
        greet as sayHello;
        greet as protected Say_Hi;
        greet as protected;
        greet as __invoke;
    }
}
// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkFunctionAlias false
// phpcs:set PERCS31.NamingConventions.ValidFunctionName checkTraitAlias false
