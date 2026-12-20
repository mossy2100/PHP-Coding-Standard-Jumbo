<?php

class ReportSender extends Sender
{
    public string $name = 'a';

    // === INVALID ===

    public function send(string $name): void
    {
        parent::send($name);
    }

    public function __construct(string $name)
    {
        parent::__construct($name);
    }
}

// === VALID: a promoted parameter, which declares a property ===

class PromotingSender extends Sender
{
    public function __construct(private readonly LoggerInterface $logger)
    {
        parent::__construct($logger);
    }
}

class PartlyPromotingSender extends Sender
{
    public function __construct(string $name, readonly LoggerInterface $logger)
    {
        parent::__construct($name, $logger);
    }
}
