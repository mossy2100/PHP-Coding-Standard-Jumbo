<?php // phpcs:disable Jumbo.Classes.TraitUseLayout.BlankLine

class Talker
{
    use Greeter {
        // Valid.
        sayHello as protected;
        sayBye as private myBye;
        sayHi as final;
        sayYo as final myYo;
        Greeter::wave as myWave;

        // Two spaces, and a line break, after the visibility.
        sayOne as private  myOne;
        sayTwo as protected
            myTwo;

        // After final.
        sayThree as final  myThree;

        // A comment in the way isn't fixed.
        sayFour as private /* Why. */  myFour;
    }
}

// An as elsewhere isn't a trait's.
foreach ($items as $key => $value) {
    echo $key, $value;
}

// A statement on the opening brace's line, and a closing brace on a statement's line.
class OneLineBlock
{
    use A, B { A::smallTalk insteadof B; }
}

// phpcs:enable Jumbo.Classes.TraitUseLayout.BlankLine -- Blank lines in a conflict block, which PER allows.
class BlankBlock
{
    use A, B {

        A::smallTalk insteadof B;

        B::bigTalk as talk;

    }
}

// Valid: one statement per line between the braces.
class ValidBlock
{
    use A, B {
        A::smallTalk insteadof B;
        B::bigTalk as talk;
    }
}

// Valid: a comment at the end of the last trait use's line, with the class's closing brace next.
class TrailingComment
{
    use A; // The first.
}

class TrailingBlockComment
{
    use A;
    use B; /* The second. */
}

class TrailingBlockCloserComment
{
    use A {
        A::smallTalk as talk;
    } // The block.
}

// No blank line after the last trait use when more follows, with or without a comment at the end of its line.
class NoBlankLine
{
    use A;
    public int $a = 1;
}

class NoBlankLineComment
{
    use A; // The first.
    public int $a = 1;
}

class CommentOnNextLine
{
    use A;
    // A comment of its own follows the use.
}

class SameLine
{
    use A; public int $a = 1;
}

// A blank line between two trait uses: after a statement, after a conflict block, and before a comment.
class BetweenUses
{
    use A;

    use B {
        B::smallTalk as talk;
    }

    use C;

    // The fourth.
    use D;
}

// Valid: a comment between two trait uses, with no blank line.
class CommentBetweenUses
{
    use A;
    // The second.
    use B;
}

// Valid: several traits after insteadof, with one in each use statement.
class ThreeWays
{
    use Greeter;
    use Speaker;
    use Waver {
        Waver::hello insteadof Greeter, Speaker;
    }
}

// Several traits in one statement: on a line, with comments, with a comment on a line of its own, and with a comment
// before a trait on its line, which isn't fixed.
class SeveralTraits
{
    use A, B, C;
    use Greeter, // Says hello.
        Speaker; // Says the rest.
    use Waver
        /* Why. */, Bower,
        // The last one.
        Curtsier;
    use Nodder, /* Why. */ Winker;
}

// Valid: a closure's use in a property hook isn't a trait's.
class HookClosure
{
    public array $rows {
        get {
            usort($this->data, static function (array $a, array $b) use ($key, $limit): int {
                return $a <=> $b;
            });

            return $this->data;
        }
    }
}

// The first trait use after other members, and a later one apart from it.
class Misplaced
{
    public int $a = 1;

    use A;

    public int $b = 1;

    use B;
}

// Valid: a comment before the first use, with no blank line. With one, it's removed.
class CommentFirst
{
    // Why.
    use A;
}

class CommentAndBlankLine
{
    // Why.

    use A;
}

// The conflict block's opening brace, on the next line, with no space and with two. It isn't fixed after a comment.
class OpenBrace
{
    use A
    {
        hello as hi;
    }
    use B{
        hello as hi;
    }
    use C  {
        hello as hi;
    }
    use D // Says hello.
    {
        hello as hi;
    }
    use E /* Valid. */ {
        hello as hi;
    }
}

// The spaces around as and insteadof. A line break beside a comment isn't fixed.
class OperatorSpacing
{
    use A {
        A::one  insteadof  B;
        A::two
            insteadof
            B;
        three  as  four;
        five as /* Valid. */ six;
        seven // Why.
            as eight;
    }
}
