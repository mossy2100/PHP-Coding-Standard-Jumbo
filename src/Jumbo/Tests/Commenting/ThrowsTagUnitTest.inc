<?php

namespace App;

use App\Errors\LimitError;
use DomainException;
use Exception;
use LengthException;

// === VALID ===

/**
 * Throws what its tags say, and one more from a call.
 *
 * @throws DomainException|LengthException If it's wrong.
 * @throws \RuntimeException From a call.
 * @throws Errors\LimitError If it's over.
 */
function documented(): void
{
    if ($a) {
        throw new DomainException('Wrong.');
    } elseif ($b) {
        throw new LengthException;
    }

    throw new LimitError();
}

/**
 * Throws something whose class isn't known.
 *
 * @throws LengthException Always.
 */
function unknown(): void
{
    $a ?? throw ExceptionFactory::make('Too long.');
    $b ?? throw makeException();
    $c ?? throw new $class();
    $d ?? throw new Failure()->withCode(2);
    throw $exception;
}

/**
 * Throws nothing itself.
 */
function inner(): void
{
    $a = function (): void {
        throw new DomainException();
    };
    $b = fn() => throw new DomainException();
    $c = new class ($a) {
        public function run(): void
        {
            throw new DomainException();
        }
    };
}

/**
 * Catches what it throws.
 */
function caught(): void
{
    try {
        try {
            throw new DomainException();
        } finally {
            run();
        }
    } catch (LengthException | \LogicException $e) {
        log($e);
    }

    try {
        throw new CustomException();
    } catch (Exception) {
        // Nothing to do.
    }

    try {
        throw makeException();
    } catch (\Throwable) {
        // Nothing to do.
    }
}

/**
 * @inheritDoc
 */
function inherited(): void
{
    throw new DomainException();
}

function undocumented(): void
{
    throw new DomainException();
}

abstract class Failure extends Exception
{
    /**
     * Throws its own class.
     *
     * @throws Failure Always.
     */
    public function fail(): never
    {
        throw new self();
    }

    /**
     * Throws nothing, as it has no body.
     */
    abstract public function run(): void;
}

// === INVALID ===

/**
 * Has no tag.
 */
function noTag(): void
{
    throw new DomainException();
}

/**
 * Has a tag for one of two.
 *
 * @throws DomainException If it's wrong.
 */
function oneOfTwo(): void
{
    if ($a) {
        throw new DomainException();
    }

    throw new LengthException();
}

/**
 * Has a tag for a class whose name ends the same way.
 *
 * @throws DomainException If it's wrong.
 */
function endsTheSame(): void
{
    throw new Exception();
}

/**
 * Has no tag for something whose class isn't known.
 */
function noTagForUnknown(): void
{
    throw makeException();
}

/**
 * Throws what it caught, and something from a catch block and an anonymous class's arguments.
 */
function rethrows(): void
{
    try {
        run();
    } catch (DomainException | LengthException $e) {
        throw $e;
    } catch (LimitError $e) {
        $e = new Exception();
        throw $e;
    }

    $a = new class ($b ?? throw new \RangeException()) {};
}

/**
 * Isn't caught by these.
 */
function notCaught(): void
{
    try {
        throw new DomainException();
    } catch (LengthException) {
        throw new LimitError();
    }

    try {
        throw new LimitError();
    } catch (Exception) {
        // Nothing to do.
    }
}

/**
 * @inheritDoc
 *
 * @throws DomainException If it's wrong.
 */
function inheritedWithTag(): void
{
    throw new LengthException();
}
