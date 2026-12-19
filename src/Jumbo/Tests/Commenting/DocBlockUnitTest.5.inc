<?php

class Unfixed
{
    // Cron schedule, such as */5 for every five minutes.
    public string $schedule = '';

    // Loads every class in src/*/Models.
    public function loadModels(): void {}
}

// === Comments for a tool, left alone ===

class ForTools
{
    // language=SQL
    private const string QUERY = 'SELECT name FROM users';

    // #[Deprecated]
    private int $count = 0;

    // <editor-fold desc="Getters">
    public function getCount(): int {}

    // </editor-fold>
    public function afterFold(): int {}

    // noinspection PhpUnused
    private int $unused = 0;
}

// === A declaration in a function's body, whose docblock is right ===

function declaresInBody(): void
{
    /**
     * Formats a price.
     */
    function formatPrice(): void {}

    /**
     * A price.
     */
    class Price {}
}

// === A comment in a property's value, which is not before a declaration ===

class HasValues
{
    /**
     * The sizes.
     */
    private array $small = [
        // In metres.
        1,
    ], $large = [];

    /**
     * The promoted properties have a comment each.
     */
    public function __construct(
        // The width.
        private int $width,
    ) {}
}

// === One tag and an annotation ===

function annotated(string $name): string
{
    /**
     * @see loadName()
     * @phpcs:ignore Generic.PHP.DeprecatedFunctions
     */
    return $name;
}

// === Stars that are part of the text ===

class Stars
{
    /** **Cached** number of users. */
    private int $cached = 0;

    /** * The number of users. */
    private int $starred = 0;
}

// === Block comments over several lines ===

/*
Load the users.

The disabled ones are left out:
    - Anyone with no name.
*/
function unstarred(): void {}

    /* Load the users.
       The disabled ones too.
     */
    function indented(): void {}

/*
 * Load the users.
 */
function starred(): void {}
