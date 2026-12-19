<?php

// === VALID ===

class Promoted
{
    public function __construct(private int $number) {}
}

class NotOnlyAssigned
{
    private int $number;

    private array $rows;

    private string $hooked {
        get => 'a';
    }

    /**
     * The name, in full.
     */
    private string $name;

    #[Sensitive]
    private string $token;

    public function __construct(int $number, array $rows, string $hooked, string $name, string $token)
    {
        $this->number = $number * 2;
        if ($rows !== []) {
            $this->rows = $rows;
        }

        $this->hooked = $hooked;
        $this->name = $name;
        $this->token = $token;
    }
}

// A property of an anonymous class in the class isn't the class's own.
class Outer
{
    public function __construct(int $number)
    {
        $this->inner = new class ($number) {
            private int $number;
        };
        $this->number = $number;
    }
}

// === INVALID ===

class Invoice
{
    private int $number;

    /** @var ?string */
    protected readonly ?string $name;

    /** @var list<int> */
    private array $rows;

    private bool $isPaid;

    /**
     * @param list<int> $rows The rows.
     */
    public function __construct(
        int $number,
        #[Sensitive] ?string $name,
        array $rows,
        bool $isPaid = false,
    ) {
        $this->number = $number;
        $this->name
            = $name;

        $this->rows = $rows;
        $this->isPaid = $isPaid;
        $this->check();
    }
}

// A property's default value isn't given to the parameter.
final class Mailer
{
    private ?LoggerInterface $logger = null;

    private string $from;

    public function __construct(?LoggerInterface $logger, string $from)
    {
        $this->logger = $logger;
        $this->from = $from;
    }
}

// === INVALID, WITH NO FIX ===

// A comment with the property, or with the assignment.
class Comments
{
    private int $number; // Sequential, never reused.

    // The name.
    private string $name;

    private /* Rows. */ array $rows;

    private bool $isPaid;

    private bool $isSent;

    public function __construct(int $number, string $name, array $rows, bool $isPaid, bool $isSent)
    {
        $this->number = $number;
        $this->name = $name;
        $this->rows = $rows;
        $this->isPaid = $isPaid; // In full.
        // To the customer.
        $this->isSent = $isSent;
    }
}

class Others
{
    /** @var list<string> */
    private array $rows;

    private int $a;

    private int $b;

    private int $c;

    public function __construct(array $rows, int $a, int $b, int $c)
    {
        $this->rows = $rows;
        $this->a = $a; $this->b = $b;
        if ($a === 0) {
            return;
        }

        $this->c = $c;
    }
}
