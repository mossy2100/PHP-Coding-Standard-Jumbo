<?php

// === VALID ===

declare(ticks=1,encoding='UTF-8');
declare(ticks=1);
declare(encoding='UTF-8');

// === INVALID ===

declare(ticks=1, encoding='UTF-8');
declare (ticks=1,encoding='UTF-8');
declare( ticks=1 , encoding = 'UTF-8' );
declare(ticks = 1);
declare(encoding = 'UTF-8');

// Block declares, with several directives and a string value.
declare(ticks=1,encoding='UTF-8') {
    $a = 1;
}
declare(ticks=1,encoding='UTF-8')  {
    $a = 1;
  }
declare(encoding='UTF-8') ;

// No space before the brace, with one directive and with several, and the brace on the next line.
declare(ticks=1){
    $a = 1;
}
declare(ticks=1,encoding='UTF-8'){
    $a = 1;
}
declare(ticks=1)
{
    $a = 1;
}

// A block declare on one line. The fix for the brace keeps the `;` before it.
declare(ticks=1) {$a = 1;}

// Blank lines inside a block declare's braces are allowed, as section 2.3 allows them where nothing forbids one.
declare(ticks=1) {

    $a = 1;

    $b = 2;

}

// A block declare in the alternative syntax.
declare(ticks=1):
    $a = 1;
enddeclare;

// Directives not in lowercase.
declare(TICKS=1,Encoding='UTF-8');

// A body with no braces, and one after a comment.
declare(ticks=1) run();
declare(ticks=1) /* Each tick. */ run();

// An empty body, as {}, passes.
declare(ticks=1) {}
