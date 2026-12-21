<?php
// phpcs:set Jumbo.Classes.ClassDeclaration indent 2

// With the indent set to 2, the names in a split implements list are indented 2, and a split puts them there.
class DeclarationTwo implements FirstInterfaceWithANameLongEnoughToStopTheJoin,
  SecondInterfaceWithANameLongEnoughToStopTheJoin
{
}

class DeclarationThree implements FirstInterfaceWithANameLongEnoughToStopTheJoin, SecondInterfaceWithANameLongEnoughToStopTheJoin
{
}

// phpcs:set Jumbo.Classes.ClassDeclaration indent 4
