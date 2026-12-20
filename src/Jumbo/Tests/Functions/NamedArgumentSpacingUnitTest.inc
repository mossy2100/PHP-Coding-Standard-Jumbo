<?php

$a = find(id: 5);

// Fixed.
$a = find(id : 5);
$a = find(id:5, name  :  'a');

// Not fixed: a comment before the colon. The space after it is.
$a = find(id /* Why. */ : 5);
$a = find(id /* Why. */:5);
$a = find(
    id // Why.
    : 5,
);
