<?php

final class Fixed
{
    /**
     * @var string
     */
    public $title = 'Untitled';

    /**
     * @var ?Formatter
     */
    private $formatter;

    /**
     * @var string|null
     */
    protected $name = null;

    /**
     * @var int
     */
    private $count = 0;
}

final class NullUntilSet
{
    /**
     * @var Formatter
     */
    private $formatter;

    /**
     * @var string
     */
    private $title = null;

    /**
     * @var mixed
     */
    private $value;
}

class User extends Model
{
    /**
     * @var string
     */
    protected $table = 'users';

    /**
     * @var string
     */
    private $key = 'id';
}

class NotFinal
{
    /**
     * @var string
     */
    public $title = 'Untitled';
}

final class UsesTrait
{
    use HasTitle;

    /**
     * @var string
     */
    public $title = 'Untitled';
}

final class Untyped
{
    public $title = 'Untitled';
}

final class Rejected
{
    /**
     * @var value-of<Status>
     */
    private $status = 'open';

    /**
     * @var ?int
     */
    private $count = null;

    /**
     * @var bool|false
     */
    private $isOpen = true;
}
