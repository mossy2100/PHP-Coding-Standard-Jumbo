# Testing

The PHPUnit sniffs, both extra rules, as PER Coding Style has no rules for tests. Both only check a test class: one that
extends `PHPUnit\Framework\TestCase`, resolved through the file's `use` statements. A class that extends a project's
own base test class isn't checked.

Back to [Jumbo](Index.md).

---

## Jumbo.PhpUnit.RequireDedicatedAssertions

- **From:** Jumbo, new, after `PhpCollective.Testing.AssertPrimitives`, from
  [PhpCollective](https://github.com/php-collective/code-sniffer), and PHP-CS-Fixer's `php_unit_dedicate_assert`
- **Extra rule:** a dedicated assertion fails with a clearer message. PER Coding Style 3.1 doesn't cover tests.
- **Fixable:** yes, unless a comment is in the part the fix would remove

Requires PHPUnit's dedicated assertions. A dedicated assertion fails with a clearer message: "Failed asserting that
'abc' is of type int", not "Failed asserting that false is true". Both checks cover `$this->`, `self::`, and
`static::` calls:

- **`assertNull($a)`, `assertTrue($a)`, or `assertFalse($a)`,** not `assertSame()` with `null`, `true`, or `false`.
  The value must be the whole first argument, so `assertSame(null ?? $a, $b)` is left alone.
- **An assertion of its own,** not `assertTrue()` or `assertFalse()` of a check:
  - `assertIsInt($a)` or `assertIsNotInt($a)` for `is_int()`, and the same for the other `is_*()` type checks
  - `assertNull()` for `is_null()`
  - `assertNan()`, `assertFinite()`, and `assertInfinite()`
  - `assertFileExists()` for `file_exists()`, and `assertDirectoryExists()` for `is_dir()`
  - `assertIsReadable()` and `assertIsWritable()`
  - `assertArrayHasKey($k, $a)` for `array_key_exists($k, $a)`

Only exact equivalents are fixed. `is_nan()` and the like have no negative assertion, `is_resource()` differs on a
closed resource, and `is_file()` isn't `assertFileExists()`. `empty()`, which differs on an undefined variable, and
`in_array()`, which is loose where `assertContains()` is strict, aren't checked. The check must be the assertion's whole
first argument, so `assertTrue(!is_int($a))` and `assertTrue(is_int($a) && $b)` are left alone.

**Good:**

```php
use PHPUnit\Framework\TestCase;

final class CounterTest extends TestCase
{
    public function testCount(): void
    {
        $this->assertNull($this->result);
        $this->assertIsInt($this->count);
    }
}
```

**Bad:**

```php
use PHPUnit\Framework\TestCase;

final class CounterTest extends TestCase
{
    public function testCount(): void
    {
        $this->assertSame(null, $this->result);
        $this->assertTrue(is_int($this->count));
    }
}
```

**Codes:**

- `InvalidAssert`: `assertSame()` with `null`, `true`, or `false`.
- `DedicatedAssertion`: `assertTrue()` or `assertFalse()` of a check that has its own assertion.

---

## Jumbo.PhpUnit.TestClass

- **From:** Jumbo, new. The attribute fix is PHP-CS-Fixer's `php_unit_attributes`.
- **Extra rule:** catches a likely bug, as PHPUnit 12 ignores annotations. Protected hooks are a personal preference,
  matching how PHPUnit's `TestCase` declares them. PER Coding Style 3.1 doesn't cover tests.
- **Fixable:** mostly: all but an annotation with no attribute where it is, or whose value can't be read, or with a description

Checks a test class's declarations. An annotation PHPUnit ignores is a bug waiting to be found, and no inherited sniff
checks for one.

### No PHPUnit Annotations

PHPUnit 12 reads attributes only, so an annotation is silently ignored. A method marked only `@test` never runs, and
`@dataProvider` or `@depends` does nothing.

- **`@test`** is fixed to a `test` prefix on the method's name, as in `testAddsNumbers()`, and a `#[Depends]` or
  `@depends` naming the method in the class is renamed too. It's not fixed if the new name is taken.
- **Any other annotation** is fixed to its attribute, written fully qualified for
  [`Jumbo.Namespaces.ReferenceUsedNamesOnly`](Namespaces.md#jumbonamespacesreferenceusednamesonly) to import.
  `@dataProvider provideCases` becomes `#[DataProvider('provideCases')]`, `@requires PHP 8.4` becomes
  `#[RequiresPhp('>= 8.4')]`, and so on. A class name in an annotation is fully qualified, with or without its leading
  `\`, so `@covers Vendor\Calculator` becomes `#[CoversClass(\Vendor\Calculator::class)]`.
- **`@coversDefaultClass`** has no attribute, so it's removed, and a class-level `@covers ::method` names that class.
  It's kept while a `@covers ::method` or `@uses ::method` that needs it isn't fixed, as on a method.
- **One with no attribute where it is,** such as `@covers` on a method, or whose value can't be read, is reported but
  not fixed. Nor is one with a description, which the attribute has no place for.
- **`@author`,** which PHPUnit also reads as a group, is left alone, as it's a general doc tag.

### Protected Hooks

`setUp()`, `tearDown()`, `setUpBeforeClass()`, and `tearDownAfterClass()` are `protected`, not `public`, as PHPUnit's
`TestCase` declares them.

**Good:**

```php
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Calculator::class)]
final class CalculatorTest extends TestCase
{
    protected function setUp(): void
    {
        $this->calculator = new Calculator();
    }

    #[DataProvider('provideCases')]
    public function testAddsNumbers(int $a): void
    {
        $this->assertSame($a, $this->calculator->add($a, 0));
    }
}
```

**Bad:**

```php
use PHPUnit\Framework\TestCase;

/**
 * @covers \Vendor\Calculator
 */
final class CalculatorTest extends TestCase
{
    public function setUp(): void
    {
        $this->calculator = new Calculator();
    }

    /**
     * @test
     * @dataProvider provideCases
     */
    public function addsNumbers(int $a): void
    {
        $this->assertSame($a, $this->calculator->add($a, 0));
    }
}
```

**Codes:**

- `TestAnnotation`: a `@test` annotation.
- `Annotation`: any other PHPUnit annotation.
- `HookVisibility`: a `public` hook method.
