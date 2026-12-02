# PERCS31: Constants

The sniffs that check how a constant is written: `::class`, and the order of a class constant's modifiers. A class
constant's declaration, one per statement and its spacing, is checked by
[`PERCS31.Classes.ConstantDeclaration`](Classes.md#percs31classesconstantdeclaration), and its visibility by
[`PERCS31.Classes.MemberVisibility`](Classes.md#percs31classesmembervisibility). [Jumbo](../Jumbo/Constants.md) adds
more.

Back to [PERCS31](Index.md).

---

## Universal.Constants.LowercaseClassResolutionKeyword

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP
  reserved keywords and types MUST be in lower case"
- **Fixable:** yes

Requires the `class` in `::class` in lower case.

**Good:**

```php
$name = Session::class;
```

**Bad:**

```php
$name = Session::CLASS;
```

**Codes:**

- `Uppercase` and `Mixedcase`: `::class` not in lower case.

---

## Universal.Constants.ModifierKeywordOrder

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): the
  inheritance modifier, `abstract` or `final`, comes before the visibility
- **Fixable:** yes

Requires `final` before the visibility on a class constant.

**Good:**

```php
final public const int LIMIT = 10;
```

**Bad:**

```php
public final const int LIMIT = 10;
```

**Codes:**

- `Incorrect`: a constant's modifiers out of order.

**Settings:**

| Property | Default              | Description                                                 |
| -------- | -------------------- | ----------------------------------------------------------- |
| `order`  | `'final visibility'` | The order to require, or `'visibility final'` for the other |
