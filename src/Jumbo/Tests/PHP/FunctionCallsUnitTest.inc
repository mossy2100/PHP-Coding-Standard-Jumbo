<?php

$a = intval($x);
$b = intval($x, 16);
$c = strval($x + 1);
settype($d, 'integer');
settype($e, 'null');
$f = sizeof($list);
$g = \join(',', $list);
// Language constructs are Jumbo.PHP.LanguageConstructs' to check.
$h = 1;
$h = 2;
ini_set('max_execution_time', '30');
$i = ini_set('max_execution_time', '30');
ini_set('memory_limit', '1G');
ini_alter('precision', '14');
ini_set('session.cookie_secure', '1');
if (strpos($haystack, $needle) !== false) {}
if (strpos($haystack, $needle) === 0) {}
if (false === strpos($haystack, 'a b')) {}
$j = 1 + strpos($haystack, $needle) !== false;
if (substr($h, 0, strlen($n)) === $n) {}
if (substr($h, -strlen('.php')) === '.php') {}
if (substr($h, -strlen($n)) === $n) {}
if (strncmp($h, $n, strlen($n)) !== 0) {}
if (strlen($s) === 0) {}
if (0 < strlen($s)) {}
array_push($list, $item);
array_push($list, $item, $other);
$k = implode($pieces);
$l = sprintf('text');
$m = sprintf('100%%');
printf('text');
$n = pow($p, 2);
$o = pow(-2, 2);
$q = pow($p, 2) ** 2;
call_user_func('foo', $a);
call_user_func([$obj, 'bar'], $a, $b);
call_user_func($callback, $a);
call_user_func_array($callback, $args);
call_user_func($foo, $foo = 'bar');
$r = fopen('file', 'rt');
$s2 = $obj->sizeof($list);
$t = $list[array_key_first($list)];
$u = $this->items[array_key_last($this->items)];
$v = $first[array_key_first($second)];
// A partial function application isn't rewritten, as its placeholder isn't a value.
$w = intval(?);
$x = pow(?, 2);
// After a label, a call is a statement too.
switch ($a) {
    case 1:
        array_push($list, $b);
        break;
    default:
        settype($a, 'int');
        ini_set('max_execution_time', '30');
}
again:
array_push($list, $a ? $b : $c);
// What binds more tightly than a cast needs it in parentheses.
$a = strval($number)[0];
$b = intval($size) ** 2;
$c = 2 ** intval($size);
$d = strval($x + 1)->foo;
// A variable may hold a class's name, so only $this is certain to be an object.
$date = call_user_func([$class, 'createFromFormat'], 'Y', '2026');
$date = call_user_func([$this, 'createFromFormat'], 'Y', '2026');
// A number is kept as it's written, and a string with a leading 0, which may be octal, isn't fixed.
ini_set('max_execution_time', 3_600);
ini_set('error_reporting', 0x7FFF);
ini_set('error_reporting', '-1');
ini_set('max_execution_time', '030');
// A comment in an argument is kept, and one the fix would lose stops it.
array_push($routes, [
    'path' => '/home', // The front page.
    'handler' => $home,
]);
call_user_func($callback, foo($a /* The first. */), $b);
if (strpos(foo(/* None. */), $b) === 0 /* At the start. */) {}
call_user_func($callback, $a /* The first. */);
if (strpos($a, $b) /* Not at the start. */ === 0) {}
array_push($list, $a, /* The last. */);
$a = intval(/* Base 10. */ $a);
settype($a, /* An integer. */ 'int');
ini_set('max_execution_time', /* Seconds. */ '30');
$a = $list[/* The first. */ array_key_first($list)];
$a = strlen('a') /* Empty. */ === 0;
$a = sprintf(/* Text. */ 'text');
printf('text' /* Text. */);
$a = pow($a, /* Squared. */ 2);
$a = sizeof(/* All. */ $list);
$a = implode(/* No separator. */ $pieces);
// and binds more loosely than =.
array_push($flags, $a and $b);
array_push($flags, foo($a and $b));
// Only an element that's read becomes array_first() or array_last().
unset($list[array_key_first($list)]);
$list[array_key_last($list)] = 5;
$list[array_key_last($list)]['name'] = 'x';
$list[array_key_last($list)]->name ??= 'x';
$a = isset($list[array_key_first($list)]);
$a = isset($b, $list[array_key_first($list)]->name);
$a = empty($list[array_key_first($list)]);
$list[array_key_last($list)]++;
--$list[array_key_last($list)];
$a = &$list[array_key_last($list)];
$a = [&$list[array_key_last($list)]];
foreach ($list[array_key_last($list)] as &$item) {}
foreach ($items as $list[array_key_last($list)]) {}
foreach ($items as $key => $list[array_key_last($list)]) {}
[$list[array_key_last($list)], $a] = $items;
['a' => $list[array_key_last($list)]] = $items;
list($list[array_key_last($list)]) = $items;
sort($list[array_key_last($list)]);
preg_match('/a/', 'a', matches: $list[array_key_last($list)]);
sscanf('a b', '%s %s', $a, $list[array_key_last($list)]);
$a = isset($b[$list[array_key_first($list)]]);
foreach ($list[array_key_last($list)] as $item) {}
$a = count($list[array_key_last($list)]);
$a = [$list[array_key_last($list)], 'a' => $list[array_key_last($list)]];
$list[array_key_last($list)]->add($a);
$a = $list[array_key_last($list)]['name'] ?? ($list[array_key_first($list)]);
foo($list[array_key_last($list)]);
$this->foo('a', $list[array_key_last($list)]['name']);
foo($list[array_key_last($list)] . 'a');
// strlen() is only fixed for what's certain to be a string.
$a = strlen(getenv('DEBUG')) > 0;
$a = strlen((string) $b) === 0;
$a = strlen((string) $b + 1) === 0;
$a = strlen($b . 'a') === 0;
$a = strlen($b ?? $c . 'a') === 0;
$a = strlen("a{$b}") > 0;
$a = strlen(trim($b)) !== 0;
$a = strlen(trim($b) ?: null) !== 0;
function bar(string $a, ?string $b, string $c, string $d, string $e, $f, string &$g, string ...$h)
{
    $a = strlen($a) === 0;
    $c .= 'a' . foo($c);
    return strlen($b) === 0 || strlen($c) === 0 || strlen($f) === 0 || strlen($g) === 0 || strlen($h) === 0;
}
function baz(string $a, string $b, string $c)
{
    foo($a, trim($a));
    preg_match($a, 'a', $b);
    $d = fn($c) => strlen($a) === 0 || strlen($c) === 0;
    $d = function () use ($a) {
        return strlen($a) === 0;
    };
    return strlen($a) === 0 || strlen($b) === 0 || strlen($c) === 0;
}
function qux(string $a)
{
    extract($_GET);
    return strlen($a) === 0;
}

// Left alone: a comparison with a construct's result.
$d = isset($a) === strlen($b);
$e = empty($a) === strpos($b, 'c');
