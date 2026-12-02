# Jumbo: Files

The file sniffs Jumbo adds to [PERCS31's](../PERCS31/Files.md), which all run in Jumbo too. PER Coding Style has no
rule for any of these. Jumbo's changes to PERCS31's file sniffs are listed under [PERCS31](Index.md#percs31).

To change the line length, which several Jumbo sniffs use, see
[Changing the Line Length](../../README.md#changing-the-line-length).

Back to [Jumbo](Index.md).

---

## Generic.Files.ExecutableFile

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows a PHP file with its executable permission set. A class or template file is never run on its own, so the
permission is usually left over from a copy or a checkout.

**Codes:**

- `Executable`: a file with its executable permission set.

> [!TIP]
> A script that's meant to be run, as in `bin/`, can be excluded in your `phpcs.xml`:
>
> ```xml
> <rule ref="Generic.Files.ExecutableFile">
>     <exclude-pattern>bin/*</exclude-pattern>
> </rule>
> ```

---

## Generic.VersionControl.GitMergeConflict

- **From:** PHP_CodeSniffer, Generic standard
- **Fixable:** no

Disallows a merge conflict marker left in a file. In code, a marker is a parse error, but in a comment, heredoc,
nowdoc, or inline HTML, PHP accepts it, so it could go unnoticed.

**Bad:**

```php
/*
<<<<<<< HEAD
The old summary.
=======
The new summary.
>>>>>>> main
 */
```

**Codes:**

- `OpenerFound`: a `<<<<<<<` marker.
- `DelimiterFound`: a `=======` marker.
- `CloserFound`: a `>>>>>>>` marker.

---

## Zend.Files.ClosingTag

- **From:** PHP_CodeSniffer, Zend standard
- **Fixable:** yes

Disallows a `?>` at the end of any file, including one that mixes PHP and HTML. PERCS31's
[`PSR2.Files.ClosingTag`](../PERCS31/Files.md#psr2filesclosingtag) only checks a file with only PHP, and Jumbo uses
this sniff in its place. A file that ends in HTML has no `?>` at its end, so it passes.

**Good:**

```php
<html>
<?php echo $title; ?>
</html>
<?php echo $footer;
```

**Bad:**

```php
<html>
<?php echo $title; ?>
</html>
<?php echo $footer; ?>
```

**Codes:**

- `NotAllowed`: a `?>` at the end of a file.

---

## Universal.Files.SeparateFunctionsFromOO

- **From:** [PHPCSExtra](https://github.com/PHPCSStandards/PHPCSExtra), Universal standard
- **Fixable:** no

Disallows functions declared in the same file as a class, interface, trait, or enum. A class's file is loaded by the
autoloader, but only when the class is first used, so a function beside it may not exist when it's called. A file of
functions can be loaded by Composer's `files` autoloading instead.

**Good:**

```php
// Thing.php
final class Thing {}

// functions.php
function helper(): void {}
```

**Bad:**

```php
// Thing.php
function helper(): void {}

final class Thing {}
```

**Codes:**

- `Mixed`: a file with both functions and an OO structure.
