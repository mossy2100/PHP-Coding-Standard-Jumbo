<?php

function fixed()
{
    try {
        run();
    } catch (RuntimeException $e) {
        log('failed');
    }

    // A method named like a function that reads variables by name.
    $logger->compact();
}

function fixedInLoop($items)
{
    foreach ($items as $item) {
        try {
            run($item);
        } catch (RuntimeException $e) {
            log('failed');
        }

        try {
            run($item);
        } catch (LogicException $e) {
            log('failed');
        }
    }
}

function includesTemplate()
{
    try {
        run();
    } catch (RuntimeException $e) {
        include __DIR__ . '/error.php';
    }
}

function requiresTemplate()
{
    try {
        run();
    } catch (RuntimeException $e) {
        require_once __DIR__ . '/error.php';
    }
}

function compacts()
{
    try {
        run();
    } catch (RuntimeException $e) {
        log(compact('e'));
    }
}

function getsDefinedVars()
{
    try {
        run();
    } catch (RuntimeException $e) {
        log(\get_defined_vars());
    }
}

function extracts($values)
{
    try {
        run();
    } catch (RuntimeException $e) {
        extract($values);
    }
}

function variableVariable()
{
    try {
        run();
    } catch (RuntimeException $e) {
        $name = 'e';
        log($$name);
    }
}

function variableVariableExpression()
{
    try {
        run();
    } catch (RuntimeException $e) {
        log(${'e'});
    }
}

function readInLoop($items)
{
    foreach ($items as $item) {
        if (isset($e)) {
            log('the last one failed');
        }

        try {
            run($item);
        } catch (RuntimeException $e) {
            log('failed');
        }
    }
}

function readInDoWhile()
{
    do {
        try {
            run();
        } catch (RuntimeException $e) {
            log('failed');
        }
    } while (!isset($e));
}

function evaluates($code)
{
    try {
        run();
    } catch (RuntimeException $e) {
        eval($code);
    }
}

function comments()
{
    try {
        run();
    } catch (RuntimeException /* Why. */ $e) {
        stop();
    }

    try {
        run();
    } catch (
        RuntimeException
        | LogicException $e // Why.
    ) {
        stop();
    }
}
