<?php

// Only a string's first line can have the prefix.
$sql = 'SELECT name FROM users
WHERE age
BETWEEN 18 AND 65
b"c';
$sql = b'SELECT name
BY age';
