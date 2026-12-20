<?php

// Valid: the body on the next line, and an empty body as {} or with the braces on separate lines.
if ($first) {
    run();
}

try {
    run();
} catch (Exception $e) {} finally {}

while (next($items)) {}

do {} while (next($items));

for ($i = 0; $i < 3; $i++) {}

foreach ($items as $item) {}

if ($first) {} elseif ($second) {} else {}

switch ($first) {}

$matched = match (true) {};

if ($first) {
}

// A comment after the brace is allowed, as by the Squiz check this replaces.
while ($first) { // Why.
    run();
}

// The body on the brace's line.
if ($first) { run();
}

foreach ($items as $item) { run(); }

do { run();
} while ($first);

try { run();
} catch (Exception $e) { report($e);
} finally { stop();
}

// An empty body isn't checked here, even with a space between the braces.
if ($first) { }

// A function's body isn't checked here.
function first(): void { run();
}

// The body on the brace's line: a match, a switch, and one after a comment.
$b = match ($a) { 1 => 2,
    default => 3,
};

switch ($a) { case 1:
        run();
        break;
}

if ($a > 1) { /* Why. */ run();
}

// The space after the keyword, the `)` and the `}`, and before the `;`.
if($a) {
    run();
}else  {
    stop();
}

do{
    run();
} while ($a) ;

try
{
    run();
}
catch  (Exception $e)
{
    stop();
}

if ($a) {
    run();
} // Why.
else {
    stop();
}

// A comment before the brace.
if ($a > 1) {
    run();
} else // Why.
{
    run();
}

try // Why.
{
    run();
} finally /* Why. */ {
    stop();
}

do /* Why. */
{
    run();
} while ($a);

if ($a) // Why.
{
    run();
}

// A while with no braces after a block on its own, and with no body.
{
    run();
}
while (next($b)) run();
while (next($b));

// The alternative syntax has no space before its colon, by default.
if ($a):
    run();
elseif ($b) :
    run();
else :
    stop();
endif;

?>
<?php if ($a > 1) { ?><b>Hi</b>
<?php } ?>
