<?php

// phpcs:set Jumbo.Attributes.AttributesOrder orderAlphabetically false
// phpcs:set Jumbo.Attributes.AttributesOrder order[] Override,App\Route*,App\Table\

#[\Override]
#[App\RouteName]
#[App\Table\Column]
#[Other]
#[Another]
function a(): void {}

#[Other]
#[App\Table\Column]
#[App\RouteName]
#[Override]
function b(): void {}
