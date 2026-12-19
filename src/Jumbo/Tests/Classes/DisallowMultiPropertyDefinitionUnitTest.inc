<?php

// === VALID ===

class Valid
{
    public int $a = 1;
    public array $b = [1, 2];
    public array $c = [1, 2];
    var $d;
    public $log = static function (string $level, string $text): void {
        echo $level, $text;
    };
    public int $short { get => max($this->a, 2); }
    public int $long = 1 {
        get {
            static $e = 1, $f = 2;

            return max($e, $f);
        }
    }

    public function __construct(public int $g, private int $h)
    {
        global $i, $j;
        static $k = 1, $l;
    }
}

// === INVALID ===

class Invalid
{
    public int $a, $b;
    final protected readonly ?string $c, $d;
    var $e = [1, 2], $f = array(3, 4), $g;

    // Attributes, docblocks, and a comment at the end of a comma's line are kept.
    #[Sensitive]
    private string $password = '', $token = '';
    /**
     * The size.
     */
    #[A(1, 2)] #[B]
    private int $width = 1, // In metres.
        $height = 2; // In feet.
    public $h
        , $i;
    public $log = static function ($level, $text) {
        echo $level, $text;
    }, $j;

    // A comment anywhere else has no certain place, so these aren't fixed.
    public int /* Why. */ $k, $l;
    public int $m, /** Why. */ $n;
}

trait InTrait
{
    public $a, $b;
}

foo(new class {
    public $a, $b;
});
