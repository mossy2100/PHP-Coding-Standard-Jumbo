# Jumbo: Arrays

The array sniffs Jumbo adds to [PERCS31's](../PERCS31/Arrays.md), which all run in Jumbo too. PER Coding Style has no
rule for any of these. Jumbo's changes to PERCS31's array sniffs are listed under [PERCS31](Index.md#percs31).

Back to [Jumbo](Index.md).

> [!NOTE]
> Jumbo joins an array split over lines that would fit on one, with `PERCS31.Formatting.ExpressionFormat`. So the
> examples here are on one line where they fit.

---

## Universal.Arrays.DuplicateArrayKey

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** no

Disallows a key used twice in one array. PHP keeps the last value without a warning, so the first is lost. The sniff
works out what a key really is, so `1`, `'1'`, and `true` count as the same key.

**Good:**

```php
$config = ['host' => 'localhost', 'port' => 3306];
```

**Bad:**

```php
$config = ['host' => 'localhost', 'port' => 3306, 'host' => 'db.example.com'];
```

**Codes:**

- `Found`: a key already used in the array.
- `FoundForPHPlt80` and `FoundForPHPgte80`: a key that's a duplicate in only some PHP versions, as PHP 8.0 changed how
  some keys are read. These only show when the PHP versions you support span 8.0.

---

## SlevomatCodingStandard.Arrays.ArrayAccess

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows white space before the `[` of an array access, after a variable or between two accesses.

**Good:**

```php
$first = $values[0];
$cell = $grid[0][1];
```

**Bad:**

```php
$first = $values [0];
$cell = $grid[0] [1];
```

**Codes:**

- `NoSpaceBeforeBrackets`: white space between a variable and `[`.
- `NoSpaceBetweenBrackets`: white space between `]` and the next `[`.

---

## SlevomatCodingStandard.Arrays.DisallowImplicitArrayCreation

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Disallows creating an array by assigning to an element of a variable that doesn't exist yet, as in `$items[] = 'a';`.
PHP creates the array without complaint, so a misspelt variable name goes unnoticed. A parameter, a closure's `use`
variable, and a superglobal such as `$_GET` don't need creating.

**Good:**

```php
$items = [];
$items[] = 'first';
```

**Bad:**

```php
function collect(): array
{
    $items[] = 'first';

    return $items;
}
```

**Codes:**

- `ImplicitArrayCreationUsed`: an element assigned to a variable not yet created in its scope.

---

## SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Requires every value in an array to have a key, or none of them. PERCS31 allows a mix, as PER's own example has one.

**Good:**

```php
$list = ['first', 'second'];
$map = ['first' => 1, 'second' => 2];
```

**Bad:**

```php
$values = ['first', 'key' => 'second'];
```

**Codes:**

- `DisallowedPartiallyKeyed`: an array with keys on some values but not others.

---

## Jumbo.Arrays.ElementComma

- **From:** Jumbo, new
- **Fixable:** yes, unless a comment is between the element and its comma

Requires the comma after an element of a multi-line array or destructuring list to be on the element's last line, not
at the start of the next. A heredoc's or nowdoc's closing marker counts as the element's last line, as in `EOT,`.

It replaces `Squiz.Arrays.ArrayDeclaration`'s `NoComma`, which PERCS31 excludes. That check only looks at a keyed
element, and expects the comma on the line after a heredoc's closing marker, as before PHP 7.3. So it reports `EOT,`,
and its fix puts the comma on a line of its own.

**Good:**

```php
$messages = [
    'greeting' => <<<EOT
        Hello, {$name}.
        EOT,
    'farewell' => 'Goodbye, and thank you for using the application. Please come back again soon, we miss you.',
];
```

**Bad:**

```php
$messages = [
    'greeting' => 'Hello, and welcome to the application. We hope you enjoy your stay here with us.'
    , 'farewell' => 'Goodbye, and thank you for using the application. Please come back again soon.',
];
```

**Codes:**

- `NotOnElementLine`: a comma on a later line than its element ends on.
