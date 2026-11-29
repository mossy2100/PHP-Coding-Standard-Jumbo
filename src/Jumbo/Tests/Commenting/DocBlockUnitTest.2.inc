<?php

class Text
{
    // === VALID ===

    /**
     * @inheritDoc
     */
    public function inherited(): int {}

    /**
     * Description.
     * @see Text::inherited()
     */
    public function seeAfterDescription(): void {}

    // === INVALID ===

    /**
     * @return int The value.
     */
    public function noSummary(): int {}

    /**
     * {@inheritDoc}
     */
    public function inlineInherited(): int {}

    /**
     * A summary that runs on.
     * Over two lines.
     *
     * @return int The value.
     */
    public function fullStop(): int {}

    /**
     * A summary that introduces a list:
     * - one.
     * - two.
     */
    public function listSummary(): void {}

    /**
     * Description.
     * @param int $a The value.
     */
    public function noBlankBeforeTags(int $a): void {}

    /**
     * Description.
     *
     *
     * @param int $a The value.
     */
    public function twoBlanksBeforeTags(int $a): void {}

    /**
     * @var int The number of items.
     */
    public int $count = 0;

    /**
     * @var list<int> The ids.
     */
    private array $ids = [];

    /**
     * @var array<string, int> Keyed by name.
     * @since 1.0.0
     */
    private array $map = [];

    /**
     * @var int
     */
    public int $noDescription = 0;

    /**
     * a summary in lower case.
     */
    public function lowerCase(): void {}

    /**
     * A summary with no full stop
     */
    public function noFullStop(): void {}

    /**
     * A summary with an inline {@see Text::inherited()} tag.
     */
    public function inlineTag(): void {}

    /**
     * A summary with an inline tag in backticks, `{@see Text::inherited()}`, which is code.
     */
    public function inlineTagInCode(): void {}
}
