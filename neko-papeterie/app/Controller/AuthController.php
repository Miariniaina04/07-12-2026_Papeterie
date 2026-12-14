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
    $data = $this->app->request()->data->getData();

    $name = $data['nom_complet'] ?? null;
    $email = $data['email'] ?? null;
    $password = $data['password'] ?? null;

    if (!is_string($name) || !is_string($email) || !is_string($password)) {
        $this->app->render('auth/register', [
            'error' => 'Veuillez vérifier les champs saisis.',
        ]);
        return;
    }

    $name = trim($name);
    $email = strtolower(trim($email));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $this->app->render('auth/register', [
            'error' => 'Champs invalides (mot de passe : 8 caractères minimum).',
            'old_nom_complet' => $name,
            'old_email' => $email,
        ]);
        return;
    }

    if ($this->userModel->findByEmailWithRole($email) !== null) {
        $this->app->render('auth/register', [
            'error' => 'Cet email est déjà utilisé.',
            'old_nom_complet' => $name,
            'old_email' => $email,
        ]);
        return;
    }

    $roleId = $this->userModel->getRoleIdByCode('UTILISATEUR');
    if ($roleId === null) {
        $this->app->halt(500, 'Rôle UTILISATEUR introuvable.');
        return;
    }
        $userId = $this->userModel->create($name, $email, $password, $roleId, 1);

        $this->session->regenerate(true);
        $this->session->set('user_id', $userId);
        $this->session->set('code_role', 'UTILISATEUR');
        $this->session->set('success', 'Inscription réussie.');

        $this->app->redirect('/');
    }

    public function showLogin(): void
    {
        $this->app->render('auth/login', ['error' => null]);
    }

    public function login(): void
{
    $data = $this->app->request()->data->getData();

    $email = $data['email'] ?? null;
    $password = $data['password'] ?? null;

    if (!is_string($email) || !is_string($password)) {
        $this->app->render('auth/login', [
            'error' => 'Email ou mot de passe incorrect.',
        ]);
        return;
    }

    $email = strtolower(trim($email));
    $user = $this->userModel->findByEmailWithRole($email);

    if (
        $user === null
        || !is_string($user['mot_de_passe'] ?? null)
        || !password_verify($password, $user['mot_de_passe'])
        || (int) $user['actif'] !== 1
    ) {
        $this->app->render('auth/login', [
            'error' => 'Email ou mot de passe incorrect.',
            'old_email' => $email,
        ]);
        return;
    }

    $this->session->regenerate(true);
    $this->session->set('user_id', $user['id_utilisateur']);
    $this->session->set('code_role', $user['code_role']);
    $this->session->set('success', 'Connexion réussie.');

    $this->app->redirect('/');
}

    public function logout(): void
{
    $this->session->clear();
    $this->app->redirect('/login');
}

}