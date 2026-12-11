<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HelloController;
use App\Controller\ArticleController;
use App\Controller\CommandeController;
use App\Controller\ClientController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Routes d'authentification ajoutées
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout', [AuthController::class, 'logout']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/new', [ClientController::class, 'create']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->get('/clients/@id:[0-9]+/edit', [ClientController::class, 'edit']);
        $router->post('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->get('/clients/@id:[0-9]+/delete', [ClientController::class, 'confirmDelete']);
        $router->post('/clients/@id:[0-9]+/delete', [ClientController::class, 'destroy']);

        $router->get('/articles', [ArticleController::class, 'index']);
        $router->get('/articles/new', [ArticleController::class, 'create']);
        $router->post('/articles', [ArticleController::class, 'store']);
        $router->get('/articles/@id:[0-9]+', [ArticleController::class, 'show']);
        $router->get('/articles/@id:[0-9]+/edit', [ArticleController::class, 'edit']);
        $router->post('/articles/@id:[0-9]+', [ArticleController::class, 'update']);
        $router->get('/articles/@id:[0-9]+/delete', [ArticleController::class, 'confirmDelete']);
        $router->post('/articles/@id:[0-9]+/delete', [ArticleController::class, 'destroy']);

        $router->get('/commandes', [CommandeController::class, 'index']);
        $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'show']);
        $router->post('/commandes/@id:[0-9]+/status', [CommandeController::class, 'changeStatus']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);

$router->get('/hello', [HelloController::class, 'index']);