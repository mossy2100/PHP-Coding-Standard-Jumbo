<?php

abstract class Fixed
{
    public const A = 10;
    public const B = -1.5;
    public const C = 'text';
    public const D = [1, 2];
    public const E = false;
    protected const F = true;
    private const G = null;
    final public const H = null;
    public const I = <<<'TEXT'
        Some text.

        TEXT;
}

abstract class NotFixed
{
    public const RATIO = 1 / 3;
    public const MAX_HOURS = 24 * 1.5;
    public const PERCENT = 5 . '%';
    public const FIRST = [1, 2][0];
    public const OTHER = self::RATIO;
    public const NEGATED = -'5';
    public const EMPTY = null;
    public const ONE = 1, TWO = 'two';
}

final class FinalClass
{
    public const EMPTY = null;
}

abstract class AlreadyTyped
{
    public const int A = 10;
}

// A @var is only compared with a native type, so it stays until there's one.
final class WithVar
{
    /**
     * The status codes, by name.
     *
     * @var array<string, int>
     */
    public const CODES = ['ok' => 200];

    /** @var float */
    public const RATIO = 1 / 3;

    /** @var int */
    public const int MAX = 10;

    /**
     * The limit.
     *
     * @var int
     */
    public const int LIMIT = 10;
}
