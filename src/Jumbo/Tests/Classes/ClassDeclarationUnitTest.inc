<?php

// === VALID: an empty body on one line ===

final class EmptyException extends Exception {}

interface EmptyInterface {}

trait EmptyTrait {}

enum EmptyEnum {}

final class Implementer implements EmptyInterface, Countable {}

// === INVALID: the parent's checks still run ===

final class NotEmpty {
    public int $a = 1;
}

final class  BadSpacing extends Exception {}

final class Split extends Exception
{
}

// === VALID: a blank line after the opening brace, which is Jumbo.WhiteSpace.BlockBody's ===

final class BlankAfterBrace
{

    public int $a = 1;
}

enum BlankEnum
{


    case Hearts;
}

// The ruleset excludes these codes of the parent's, which the sniff's own checks replace.
// phpcs:disable Jumbo.Classes.ClassDeclaration.SpaceBeforeExtends, Jumbo.Classes.ClassDeclaration.SpaceBeforeImplements
// phpcs:disable Jumbo.Classes.ClassDeclaration.ExtendsLine, Jumbo.Classes.ClassDeclaration.ImplementsLine
// phpcs:disable Jumbo.Classes.ClassDeclaration.SpaceAfterName, Jumbo.Classes.ClassDeclaration.SpaceBeforeComma
// phpcs:disable Jumbo.Classes.ClassDeclaration.OpenBraceNotAlone, Jumbo.Classes.ClassDeclaration.InterfaceSameLine

// === INVALID: the space before extends and implements ===

class TwoSpaces  extends Base  implements First {}

class NoSpace/* Why. */extends Base {}

class LineBreak
    extends Base {}

class CommentAndLineBreak // Why.
    extends Base {}

// === VALID: a comment before a keyword or an interface ===

class CommentBeforeKeyword /* Why. */ extends Base {}

class CommentBeforeInterface implements
    /* For count(). */ First,
    /* For foreach. */ Second
{
    public int $a = 1;
}

// === INVALID: two interfaces on a line of a split list ===

class SharedLine implements
    First, Second, /* Why. */ Third
{
    public int $a = 1;
}

// === INVALID: something after the opening brace ===

class CodeAfterBrace
{ public int $a = 1;
}

class CommentAfterBrace
{ // Why.
    public int $a = 1;
}

// === INVALID: a space before an enum's colon, which isn't fixed with a comment there ===

enum SpaceBeforeColon : string {}

enum CommentBeforeColon /* Why. */ : string {}

// === VALID: no space before it ===

enum ValidColon: string implements First {}

// === VALID: a blank line before the closing brace, which is Jumbo.WhiteSpace.BlockBody's ===

final class BlankBeforeBrace
{
    public int $a = 1;

}

// === INVALID: the closing brace on the last member's line ===

final class BraceAfterMember
{
    public int $a = 1; }
