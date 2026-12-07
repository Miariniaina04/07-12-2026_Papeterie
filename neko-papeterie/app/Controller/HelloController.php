<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

class HelloController
{
    public function __construct(private Engine $app)
    {
    }

    public function index(): void
    {
        $this->app->response()->write('Hello depuis HelloController !');
    }
}