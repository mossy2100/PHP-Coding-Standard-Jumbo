<?php

// === VALID ===

#[Marker]
#[Route('/home')]
#[Marker, Route('/home')]
final class A {}

// === INVALID ===

#[Marker()]
final class B {}

#[Marker( ), Label ()]
final class C {}

// A comment in the parentheses, or before them: not fixable.
#[Marker(/* Options to come. */)]
final class D {}

#[Marker /* Why. */ ()]
final class E {}

#[Marker(/* Options to come. */), Label()]
final class F {}
