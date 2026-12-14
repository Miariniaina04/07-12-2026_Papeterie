<?php

namespace App\Controller;

use App\Model\Utilisateur;
use Flight;
use flight\Engine;
use flight\Session;

class AuthController
{
    private Utilisateur $userModel;
    private Engine $app;
    
    /** @var Session */
    private $session;

    public function __construct(Engine $app, Utilisateur $userModel, Session $session)
    {
        $this->app = $app;
        $this->userModel = $userModel;
        $this->session = $session;
    }

    public function showRegister(): void
    {
        $this->app->render('auth/register', ['error' => null]);
    }

    public function register(): void
    {
        $nomComplet = $_POST['nom_complet'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (trim($nomComplet) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            Flight::render('auth/register', ['error' => 'Champs invalides (mot de passe : 8 caractères minimum).']);
            return;
        }

        if ($this->userModel->findByEmailWithRole($email)) {
            Flight::render('auth/register', ['error' => 'Cet email est déjà utilisé.']);
            return;
        }

        // Rôle par défaut à l'inscription : UTILISATEUR
        $roleId = $this->userModel->getRoleIdByCode('UTILISATEUR');
        if (!$roleId) {
            Flight::response()->status(500)->write('Rôle UTILISATEUR introuvable dans role_utilisateur.');
            return;
        }

        $userId = $this->userModel->create($nomComplet, $email, $password, $roleId, 1);

        $this->session->regenerate(true);
        $this->session->set('user_id', $userId);
        $this->session->set('code_role', 'UTILISATEUR');
        $this->session->set('success', 'Inscription réussie.');

        Flight::redirect('/');
    }

    public function showLogin(): void
    {
        $this->app->render('auth/login', ['error' => null]);
    }

    public function login(): void
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $user = $this->userModel->findByEmailWithRole($email);

        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            Flight::render('auth/login', ['error' => 'Email ou mot de passe incorrect.']);
            return;
        }

        if ((int) $user['actif'] !== 1) {
            Flight::render('auth/login', ['error' => 'Ce compte est désactivé.']);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', $user['id_utilisateur']);
        $this->session->set('code_role', $user['code_role']);
        $this->session->set('success', 'Vous etes bien connecte');

        if ($this->session->get('user_id')) {
        $this->app->redirect('/');
        return;
        }
        // Flight::redirect('/');
    }

    public function logout(): void
    {
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        $this->session->clear();
        $this->app->redirect('/login');
    }

     public function showProfil($id): void
    {
        $params = ['id_utilisateur' => $id];
        $user = $this->userModel->findById($id);
        if ($client === null) {
            $this->app->halt(404, 'Profil introuvable.');
            return;
        }
        $this->app->render('auth/profil', ['user' => $user]);

    }
}