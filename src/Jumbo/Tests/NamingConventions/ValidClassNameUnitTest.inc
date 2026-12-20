<?php

// === VALID ===

class Foo {}

class Http2 {}

class X509Certificate {}

// A single capital is an initial, and can end a name, or come before a digit or another word.
class ClassA {}

class Vector3D {}

class AClass {}

interface IAnimal {}

enum EDayOfWeek {}

interface JsonParser {}

trait Jsonable {}

enum HttpStatus {}

enum Suit: string {}

$anonymous = new class {};

// An acronym in capitals is still PascalCase. AcronymCasing warns about it.
class HTTPClient {}

class XMLParser {}

class IDs {}

interface XMLReader {}

trait JSONable {}

enum HTTPStatus {}

enum HTTPCode: int {}

// === INVALID ===

class bar {}

class Foo_Bar {}

interface lowerName {}

trait Under_Score {}

enum foo {}

enum foo_bar {}

// No lower-case letter.
class A {}

class C2 {}

class B2B {}

class H2O {}

class FOO {}

class HTTP2 {}

enum OK {}

// An import's alias isn't checked by default.
use Foo\Bar as fooBar;

// With checkImportAlias on: PascalCase and all capitals pass, anything else doesn't, in a group use too. A function or
// constant alias isn't this sniff's, and nor is a trait method's.
// phpcs:set Jumbo.NamingConventions.ValidClassName checkImportAlias true
use Foo\Bar as Baz;
use Foo\Qux as qux_alias;
use Foo\Models as M;
use Foo\{Alpha as AlphaAlias, Beta as betaAlias};
use function Foo\run as Run_Now;
use const Foo\LIMIT as limit;
use Doctrine\ORM\Mapping as ORM;
use Foo\Encoding as UTF8;
use Foo\Mapping as FOO_ORM;
use Foo\Other as _ORM;

trait Walks
{
    public function walk(): void {}
}

class Walker
{
    use Walks {
        walk as Stroll;
    }
}

foreach ($items as $item) {
}
// phpcs:set Jumbo.NamingConventions.ValidClassName checkImportAlias false
