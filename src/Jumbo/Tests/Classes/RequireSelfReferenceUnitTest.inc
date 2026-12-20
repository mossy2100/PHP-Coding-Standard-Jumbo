<?php

namespace App;

use App\Route as Aliased;

// === VALID ===

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Route
{
    // An attribute class used on its own members.
    #[Route('/health', Route::class)]
    public function health(#[Route] self $a): self
    {
        return new self();
    }

    // In an anonymous class, `self` is that class, and it can't extend `self`.
    public function wrap(): object
    {
        return new class (new self()) extends Route {
            public function unwrap(): Route
            {
                return new Route();
            }
        };
    }
}

$a = new Route();

// === INVALID ===

class Router
{
    private const int LIMIT = 1;

    public function run(Router $router): ?Router
    {
        $limit = Router::LIMIT + \App\Router::LIMIT;
        $child = new class {};

        return $router instanceof Router ? new Router() : null;
    }
}
