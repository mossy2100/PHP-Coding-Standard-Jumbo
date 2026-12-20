<?php

// Valid.
$files = shell_exec('ls -la');
$quoted = '`ls`';

// Invalid: one report for each command, on one line, over two, with a variable, and two on a line.
$files = `ls -la`;
$files = `ls
    -la`;
$files = `ls {$path}`;
$both = `ls` . `pwd`;
