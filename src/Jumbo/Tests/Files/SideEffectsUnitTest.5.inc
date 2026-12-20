<?php

use const Lib\SIZE;

$box = new class {
    public const int LIMIT = 10;
};
echo $box::LIMIT, SIZE;
