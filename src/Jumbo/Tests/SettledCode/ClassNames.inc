<?php

declare(strict_types=1);

trait Describes
{
    public function parentName(): false|string
    {
        return get_parent_class();
    }
}

final class Person
{
    #[NotBlank]
    public string $first = '', $last = '';

    public string $given = '', // Given name.
        $family = ''; // Family name.

    public function parentName(): false|string
    {
        return get_parent_class();
    }
}

final class Route extends namespace\Base
{
    #[Route('/health')]
    public function name(): string
    {
        return Route::class . get_class($this) . get_parent_class($this);
    }
}

function outside(): string
{
    return __CLASS__;
}
