<?php

namespace App;

// Valid: a name relative to the namespace can't be imported as it's written.
class Report extends namespace\Base
{
    public function run(): void
    {
        namespace\go(namespace\LIMIT);
    }

    public function stop(): \Vendor\Result
    {
        return namespace\halt(new \Vendor\Result());
    }
}
