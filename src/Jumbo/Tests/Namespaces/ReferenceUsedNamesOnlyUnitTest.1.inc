<?php

// No namespace: a global attribute written in full loses its backslash, and the attribute keeps its #[.
final class Marker implements Countable
{
    #[\Override]
    public function count(): int
    {
        return 1;
    }

    #[\Deprecated, \SensitiveParameter]
    public function other(): \Countable
    {
        return $this;
    }

    #[Attribute(\Foo::class)]
    public function arguments(): void {}
}
