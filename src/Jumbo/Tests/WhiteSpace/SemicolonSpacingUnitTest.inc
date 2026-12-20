<?php

$a = 1;
$a = 1 ;
$a = foo()
    ;

// Not fixed: a comment before the semicolon.
foo() /* Done. */;
$a = strlen('x') // Count the bytes.
    ;

// Valid, then a comment in a for header.
for ($i = 0; $i < 2; $i++) {}
for ($i = 0 /* First. */ ; $i < 2; $i++) {}
