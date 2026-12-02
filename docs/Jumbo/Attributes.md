# Jumbo: Attributes

The attribute sniff Jumbo adds to [PERCS31's](../PERCS31/Attributes.md), which all run in Jumbo too. PER Coding Style
has no rule for it.

Back to [Jumbo](Index.md).

---

## SlevomatCodingStandard.Attributes.AttributesOrder

- **From:** [Slevomat Coding Standard](https://github.com/slevomat/coding-standard)
- **Fixable:** yes

Requires attribute blocks in alphabetical order of their first attribute's name, so a reader finds them in the same
order everywhere. The attributes inside one block, as in `#[Marker, Label]`, aren't sorted.

**Good:**

```php
#[Entity]
#[Label]
#[Marker]
final class Session {}
```

**Bad:**

```php
#[Label]
#[Marker]
#[Entity]
final class Session {}
```

**Codes:**

- `IncorrectOrder`: attribute blocks out of order.

**Settings:**

| Property              | Default | Jumbo  | Description                                                     |
| --------------------- | ------- | ------ | --------------------------------------------------------------- |
| `orderAlphabetically` | `false` | `true` | Sort the blocks alphabetically, by their first attribute's name |
| `order`               | `[]`    |        | A fixed order, as a list of names                               |

Set one of the two, not both. In `order`, a name ending in `*` matches every name that starts with the rest, and a name
not in the list goes last.

> [!TIP]
> To put `#[Override]` first and leave the rest alone, turn `orderAlphabetically` off, and set `order`:
>
> ```xml
> <rule ref="SlevomatCodingStandard.Attributes.AttributesOrder">
>     <properties>
>         <property name="orderAlphabetically" value="false"/>
>         <property name="order" type="array">
>             <element value="Override"/>
>         </property>
>     </properties>
> </rule>
> ```
