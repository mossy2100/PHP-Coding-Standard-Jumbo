# Jumbo: Constants

The constant sniff Jumbo adds to [PERCS31's](../PERCS31/Constants.md), which all run in Jumbo too. PER Coding Style
has no rule for it.

Back to [Jumbo](Index.md).

---

## Universal.Constants.UppercaseMagicConstants

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** yes

Requires a magic constant in upper case, as in `__DIR__`, not `__dir__`. PHP ignores their case. PER's rule that
keywords are in lower case isn't read as covering them, so PERCS31 doesn't check their case. See
[Magic Constants](../PERCS31/PER-CS_3.1_Judgement_Calls.md#magic-constants).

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
