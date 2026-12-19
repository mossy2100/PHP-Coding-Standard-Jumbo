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

class Types
{
    /**
     * @var Closure(int): string Formats a value.
     */
    private Closure $format;

    /**
     * @var int | string The number or name.
     */
    private int|string $id;
}

// === Summaries in other scripts, and that start with a number or code ===

/**
 * 利用者を読み込みます。
 */
function inJapanese(): void {}

/**
 * يحمل المستخدمين.
 */
function inArabic(): void {}

/**
 * उपयोगकर्ताओं को लोड करता है।
 */
function inHindi(): void {}

/**
 * 3 users at most.
 */
function startsWithNumber(): void {}

/**
 * `null` stands for no user.
 */
function startsWithCode(): void {}

/**
 * загружает пользователей.
 */
function lowerCaseRussian(): void {}
