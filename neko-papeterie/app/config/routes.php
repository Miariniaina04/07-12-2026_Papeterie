<?php

/**
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ArticleController;
use App\Controller\AuthController;
use App\Controller\CommandeController;
use App\Controller\ClientController;
use App\Controller\DashboardController;
use App\Controller\HelloController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\ProfilController;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app, $session, $db) {
    $router->get('/', [HomeController::class, 'index']);

    // Routes publiques
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('auth/profil',[AuthController::class,'showProfil']);

    if (DatabaseFactory::isEnabled($config)) {
        // Consultation : tout utilisateur connecté
        $router->group('', function (Router $router) {
            $router->get('/dashboard', [DashboardController::class, 'index']);
            $router->get('/posts', [PostController::class, 'index']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

            $router->get('/clients', [ClientController::class, 'index']);
            $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);

            $router->get('/articles', [ArticleController::class, 'index']);
            $router->get('/articles/@id:[0-9]+', [ArticleController::class, 'show']);

            $router->get('/profil', [ProfilController::class, 'show']);
            $router->get('/profil/update', [ProfilController::class, 'update']);
            $router->post('/profil/nom', [ProfilController::class, 'updateName']);
            $router->post('/profil/email', [ProfilController::class, 'updateEmail']);
            $router->post('/profil/mot-de-passe', [ProfilController::class, 'changePassword']);
        }, [new RoleMiddleware(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], $app, $session, $db)]);

        // Création, modification et suppression : gestionnaire ou administrateur
        $router->group('', function (Router $router) {
            $router->get('/clients/archived', [ClientController::class, 'archived']);
            $router->get('/clients/@id:[0-9]+/purge', [ClientController::class, 'confirmPurge']);
            $router->post('/clients/@id:[0-9]+/purge', [ClientController::class, 'purge']);
            $router->post('/clients/@id:[0-9]+/restore', [ClientController::class, 'restore']);

            $router->get('/articles/archived', [ArticleController::class, 'archived']);
            $router->get('/articles/@id:[0-9]+/purge', [ArticleController::class, 'confirmPurge']);
            $router->post('/articles/@id:[0-9]+/purge', [ArticleController::class, 'purge']);
            $router->post('/articles/@id:[0-9]+/restore', [ArticleController::class, 'restore']);
        }, [new RoleMiddleware(['ADMINISTRATEUR'], $app, $session, $db)]);

        // Création, modification et archivage : gestionnaire ou administrateur
        $router->group('', function (Router $router) {
            $router->get('/clients/new', [ClientController::class, 'create']);
            $router->post('/clients', [ClientController::class, 'store']);
            $router->get('/clients/@id:[0-9]+/edit', [ClientController::class, 'edit']);
            $router->post('/clients/@id:[0-9]+', [ClientController::class, 'update']);
            $router->get('/clients/@id:[0-9]+/delete', [ClientController::class, 'confirmDelete']);
            $router->post('/clients/@id:[0-9]+/delete', [ClientController::class, 'destroy']);

            $router->get('/articles/new', [ArticleController::class, 'create']);
            $router->post('/articles', [ArticleController::class, 'store']);
            $router->get('/articles/@id:[0-9]+/edit', [ArticleController::class, 'edit']);
            $router->post('/articles/@id:[0-9]+', [ArticleController::class, 'update']);
            $router->get('/articles/@id:[0-9]+/delete', [ArticleController::class, 'confirmDelete']);
            $router->post('/articles/@id:[0-9]+/delete', [ArticleController::class, 'destroy']);
        }, [new RoleMiddleware(['GESTIONNAIRE', 'ADMINISTRATEUR'], $app, $session, $db)]);

        $router->get('/commandes', [CommandeController::class, 'index']);
        $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'show']);
        $router->post('/commandes/@id:[0-9]+/status', [CommandeController::class, 'changeStatus']);

        // À protéger aussi si l'API n'est pas publique
        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        }, [new RoleMiddleware(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], $app, $session, $db)]);
    }
}, [SecurityHeadersMiddleware::class]);

$router->get('/hello', [HelloController::class, 'index']);