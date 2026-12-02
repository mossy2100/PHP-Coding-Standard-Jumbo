# Jumbo: Functions and Methods

The function sniffs Jumbo adds to [PERCS31's](../PERCS31/Functions.md), which all run in Jumbo too. PER Coding Style
has no rule for any of these. Jumbo's changes to PERCS31's function sniffs, such as one space around a default value's
`=`, are listed under [PERCS31](Index.md#percs31).

Back to [Jumbo](Index.md).

---

## Universal.FunctionDeclarations.NoLongClosures

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** no

A warning for a closure over 10 lines of code, and an error over 20. Blank lines and comments aren't counted. A longer
closure is clearer as a named function or method, which can be tested and reused.

**Codes:**

- `ExceedsRecommended`: a warning for a closure over `recommendedLines`.
- `ExceedsMaximum`: an error for a closure over `maxLines`.

**Settings:**

| Property             | Default | Jumbo | Description                           |
| -------------------- | ------- | ----- | ------------------------------------- |
| `recommendedLines`   | `5`     | `10`  | The most lines before a warning       |
| `maxLines`           | `8`     | `20`  | The most lines before an error        |
| `ignoreCommentLines` | `true`  |       | Don't count lines with only a comment |
| `ignoreEmptyLines`   | `true`  |       | Don't count blank lines               |

---

## Modernize.FunctionCalls.Dirname

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Modernize standard
- **Fixable:** yes, unless a comment is in the way

Requires `__DIR__` in place of `dirname(__FILE__)`, and `dirname()`'s `levels` argument in place of nested calls.

**Good:**

```php
$dir = __DIR__;
$root = dirname(__DIR__, 2);
```

**Bad:**

```php
$dir = dirname(__FILE__);
$root = dirname(dirname(__DIR__));
```

**Codes:**

- `FileConstant`: `dirname(__FILE__)`.
- `Nested`: a `dirname()` call inside another.

---

## SlevomatCodingStandard.Functions.FunctionLength

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no

Limits a function or method to 100 lines of code, not counting comments and blank lines. A longer one is usually doing
several jobs.

**Codes:**

- `FunctionLength`: a function over the limit.

**Settings:**

| Property            | Default | Jumbo | Description                                |
| ------------------- | ------- | ----- | ------------------------------------------ |
| `maxLinesLength`    | `20`    | `100` | The most lines of code a function may have |
| `includeComments`   | `false` |       | Count lines with only a comment            |
| `includeWhitespace` | `false` |       | Count blank lines                          |

> [!TIP]
> Like the class limit, 100 is a ceiling, not a target. Lower it if your functions stay short.

---

## SlevomatCodingStandard.Functions.StaticClosure

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires `static` on a closure or arrow function that doesn't use `$this`. A closure that isn't static keeps the object
it was made in alive, and can see it.

**Good:**

```php
$names = array_map(static fn(User $user) => $user->name, $users);
```

**Bad:**

```php
$names = array_map(fn(User $user) => $user->name, $users);
```

**Codes:**

- `ClosureNotStatic`: a closure that doesn't use `$this`, and isn't static.

---

## SlevomatCodingStandard.Functions.StrictCall

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** no, as turning on strict comparison can change the result

Requires the strict argument, set to `true`, in a call to `in_array()`, `array_search()`, `array_keys()`, or
`base64_decode()`. Without it, `in_array('1e1', ['10'])` is `true`.

**Good:**

```php
$found = in_array($value, $values, true);
```

**Bad:**

```php
$found = in_array($value, $values);
$found = in_array($value, $values, false);
```

**Codes:**

- `StrictParameterMissing`: no strict argument.
- `NonStrictComparison`: the strict argument set to `false`.

---

## SlevomatCodingStandard.Functions.UselessParameterDefaultValue

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Disallows a default value on a parameter before a required one. PHP ignores the default, as the parameter can't be left
out, and warns. The fix removes it.

**Good:**

```php
function greet(?string $name, string $greeting): string {}
```

**Bad:**

```php
function greet(?string $name = null, string $greeting): string {}
```

**Codes:**

- `UselessParameterDefaultValue`: a default value that PHP can never use.

---

## Jumbo.Functions.RequireArrowFunction

- **From:** Jumbo, a subclass of `SlevomatCodingStandard.Functions.RequireArrowFunction`, from
  [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes, unless a comment is in a part the fix would remove

Requires an arrow function in place of a closure whose body is only a `return`, but only where that doesn't change what
the code does. The Slevomat sniff converts any such closure, which can change its meaning or break it:

- An operator after the closure joins the arrow function's body, so `function () { return 1; } ?? null` becomes
  `fn() => 1 ?? null`, which returns `1 ?? null`.
- An arrow function captures every outer variable it uses, so `function () { return $x; }`, which doesn't see an outer
  `$x`, would start returning it.
- A bare `return;` becomes `fn() =>`, which PHP rejects.
- A closure in a constant expression, such as a constant's value, becomes an arrow function, which PHP rejects there.

So the subclass only converts a closure when its `return` has an expression, nothing after the closure continues the
expression it's in, and every variable in the expression is a parameter, a `use` variable, `$this`, or a superglobal.
A closure nested in the expression counts only its `use` list, and a variable variable or a nested arrow function is
never treated as safe. A closure that captures a variable by reference is left alone, as by the parent, and so is one
in a constant expression: a constant's value, a property's or parameter's default, an attribute's argument, or a static
variable's value.

**Good:**

```php
$double = static fn($x) => $x * 2;

// An outer variable, which an arrow function would capture.
$read = static function () {
    return $outer;
};
```

**Bad:**

```php
$double = static function ($x) {
    return $x * 2;
};
```

**Codes:**

- `RequiredArrowFunction`: a closure that could be an arrow function.

---

## Jumbo.Functions.RequireSingleLineSignature

- **From:** Jumbo, new
- **Fixable:** yes

Requires a function's, closure's, or arrow function's signature split over lines to be joined, if it fits on one, with
what comes after it on the line. That includes a closure's `use` list, and a compound type in a parameter or return
type. PER allows the split, so this is an extra rule. A method's signature is checked by
[`Jumbo.Classes.RequireSingleLineMethodSignature`](Classes.md#jumboclassesrequiresinglelinemethodsignature).

**Good:**

```php
function total(int $price, int $quantity): int
{
    return $price * $quantity;
}
```

**Bad:**

```php
function total(
    int $price,
    int $quantity,
): int {
    return $price * $quantity;
}
```

**Codes:**

- `ShouldBeSingleLine`: a split signature that fits on one line.

**Settings:**

| Property        | Default | Jumbo | Description                                  |
| --------------- | ------- | ----- | -------------------------------------------- |
| `maxLineLength` | `120`   | `120` | The longest line a joined signature may make |
