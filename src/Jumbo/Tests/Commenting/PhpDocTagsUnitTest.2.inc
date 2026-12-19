<?php

class Valid
{
    /**
     * More specific types, a nullable type, a class, a variadic and $this.
     *
     * @param list<int> $a The list.
     * @param positive-int|null $b A count.
     * @param Foo $c A class, which isn't compared.
     * @param true $e Only true.
     * @param array<string, int> $f An iterable.
     * @param mixed $g Anything.
     * @param int[] ...$d The rest, which isn't compared.
     * @return $this
     */
    public function valid(array $a, ?int $b, Bar $c, bool $e, iterable $f, mixed $g, int ...$d): static {}

    /**
     * A description that continues
     * on the next line.
     *
     * @param int $a The value,
     *     described over two lines.
     * @return void
     */
    public function described(int $a): void {}

    // Not a function's docblock: the tag is misplaced, and its type isn't checked.
    /** @param string $a Misplaced. */
    public int $property = 0;
}

class Invalid
{
    /**
     * Wrong types, spacing, an unknown and a repeated name, a missing type, and an alias.
     *
     * @param string $a Wrong type.
     * @param int  $b   Spaced.
     * @param int $x Unknown.
     * @param int $b Repeated.
     * @param $c No type.
     * @returns string Wrong return, through an alias.
     */
    public function invalid(int $a, int $b, $c): int {}

    /**
     * @return this
     */
    public function thisWithoutDollar(): static {}

    /**
     * @return @self
     */
    public static function selfWithAt(): static {}

    /**
     * @return
     */
    public function nothing(): void {}

    /**
     * @param   int $a Spaces after the tag.
     * @return  int
     */
    public function spacedTag(int $a): int {}

    /**
     * @return int $count The count.
     */
    public function variableFirst(): int {}

    /**
     * @return int $count
     */
    public function variableOnly(): int {}

    /**
     * @return static   $this   Fluent.
     */
    public function variableSpaced(): static {}

    /**
     * @return int $a or $b, whichever is larger.
     */
    public function variableInSentence(): int {}

    /**
     * @return string $this->name, trimmed.
     */
    public function propertyFirst(): string {}

    /**
     * @return int The count of $items.
     */
    public function variableLater(): int {}
}

class UnknownParamTags
{
    /**
     * Tags about a parameter that name one the function doesn't have, after a callable type with its own parameter.
     *
     * @param callable(int $x): void $callback The callback.
     * @phpstan-param positive-int $vaule
     * @param-out int $vaule
     * @phpstan-param-closure-this Foo $cb
     * @param-immediately-invoked-callable $cb
     * @param-later-invoked-callable $cb
     */
    public function unknown(callable $callback, int &$value): void {}
}

/**
 * Calls the handler.
 *
 * @param callable-array $a An array that can be called.
 * @param callable-array $b The same, as an array.
 * @param callable-array $c A string can't be one.
 */
function callHandler(callable $a, array $b, string $c): void {}
