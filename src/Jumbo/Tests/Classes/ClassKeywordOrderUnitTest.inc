<?php

// Valid. A comment before the keywords isn't among them.
final readonly class A {}
/* Why. */ abstract /* Why. */ readonly class B {}
class C {}

// Invalid.
readonly final class D {}
/* Why. */ readonly abstract class E {}

// Invalid, and left for a person, as the comment would move.
readonly /* Immutable. */ final class F {}
readonly final // Why.
class G {}
