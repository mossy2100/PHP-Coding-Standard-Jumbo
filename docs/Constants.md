# Constants

The sniffs that check how a constant is written: `::class`, the order of a class constant's modifiers, and the case of
a magic constant. A class constant's declaration, one per statement and its spacing, is checked by
[`Jumbo.Classes.ConstantDeclaration`](Classes.md#jumboclassesconstantdeclaration), and its visibility by
[`Jumbo.Classes.MemberVisibility`](Classes.md#jumboclassesmembervisibility).

Back to [Jumbo](Index.md).

---

## Universal.Constants.LowercaseClassResolutionKeyword

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **PER-CS:** [2.5 Keywords and Types](https://www.php-fig.org/per/coding-style/#25-keywords-and-types): "All PHP reserved keywords and types MUST be in lower case"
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
- **PER-CS:** [4.6 Modifier Keywords](https://www.php-fig.org/per/coding-style/#46-modifier-keywords): the inheritance modifier, `abstract` or `final`, comes before the visibility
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

---

## Universal.Constants.UppercaseMagicConstants

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Extra rule:** a personal preference, not required by PER Coding Style 3.1.
- **Fixable:** yes

Requires a magic constant in upper case, as in `__DIR__`, not `__dir__`. PHP ignores their case. PER's rule that
keywords are in lower case isn't read as covering them. See [Magic Constants](JudgementCalls.md#magic-constants).

**Good:**

```php
$config = __DIR__ . '/config.php';
```

**Bad:**

```php
$config = __dir__ . '/config.php';
```

**Codes:**

- `Lowercase` and `Mixedcase`: a magic constant not in upper case.
