<div>
    <?php
    foo();
    if ($a) {
        bar();
    }
    $b = [
        1,
    ];
    $c = $d
        + 1;

    baz();

    ?>
</div>
<?php foo(); ?>
<?php declare(ticks=1) ?>
<p><?= $x ?></p>
<p><?= $x; ?></p>
<div>
    <?php if ($a) { ?>
        <p>x</p>
    <?php } ?>
</div>
<!-- The code one level past the tags, on the first line and a later one. -->
<div>
    <?php
        foo();
        bar();
    ?>
</div>
<div>
    <?php
    foo();
        bar();
    ?>
</div>
<!-- Code on a tag's line. -->
<div>
    <?php if ($a) {
        foo();
    } ?>
</div>
<div>
    <?php foo();
    ?>
</div>
<div>
    <?php
    foo(); ?>
</div>
<!-- Markup on a tag's line, with the code level with it. -->
<p><?php
foo();
?></p>
<!-- A short echo tag over several lines, in either layout. -->
<div>
    <?= foo(
        1,
    ) ?>
</div>
<div>
    <?=
    foo()
    ?>
</div>
<!-- A closing tag not level with its opening tag. -->
<div>
    <?php
    foo();
?>
</div>
<div>
    <?php
    foo();
        ?>
</div>
<!-- An empty tag on one line: alone on its line, between markup, and with extra spaces. -->
<div>
    <?php ?>
    <p>a<?php ?>b</p>
    <?php  ?>
</div>
<!-- Valid: a chain after a name or a closure's body in braces, and a tag with two statements, not this sniff's. -->
<div>
    <?php
    $user->{$name}
        ->setName('a')
        ->setAge(1);
    $total = function () {
        return 1;
    }
        |> run(...);
    ?>
    <b><?= $item; run(); ?></b>
</div>
