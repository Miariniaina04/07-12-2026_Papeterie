<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\Engine;
use flight\Session;

final class AuthController
{
    private Utilisateur $userModel;
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Utilisateur $userModel, Session $session)
    {
        $this->app = $app;
        $this->userModel = $userModel;
        $this->session = $session;
    }

    public function showRegister(): void
    {
        $this->renderRegister(
            ['nom_complet' => '', 'email' => ''],
            []
        );
    }

    public function register(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $data = $this->app->request()->data->getData();

        $name = is_string($data['nom_complet'] ?? null)
            ? trim($data['nom_complet'])
            : '';
        $email = is_string($data['email'] ?? null)
            ? trim($data['email'])
            : '';
        $password = is_string($data['password'] ?? null)
            ? $data['password']
            : '';

        $errors = [];

        if ($name === '') {
            $errors['nom_complet'] = 'Le nom complet est obligatoire.';
        } elseif (mb_strlen($name, 'UTF-8') > 150) {
            $errors['nom_complet'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif (mb_strlen($email, 'UTF-8') > 254) {
            $errors['email'] = 'L’adresse e-mail est trop longue.';
        }

        if (mb_strlen($password, 'UTF-8') < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Le mot de passe ne doit pas dépasser 72 octets.';
        }

        if ($errors !== []) {
            $this->renderRegister(
                ['nom_complet' => $name, 'email' => $email],
                $errors
            );
            return;
        }

        if ($this->userModel->findByEmailWithRole($email) !== null) {
            $errors['email'] = 'Cet e-mail est déjà utilisé.';
            $this->renderRegister(
                ['nom_complet' => $name, 'email' => $email],
                $errors
            );
            return;
        }

        $roleId = $this->userModel->getRoleIdByCode('UTILISATEUR');
        if ($roleId === null) {
            $this->app->halt(500, 'Rôle UTILISATEUR introuvable.');
            return;
        }

        $userId = $this->userModel->create(
            $name,
            strtolower($email),
            $password,
            $roleId
        );

        $this->session->regenerate(true);
        $this->session->set('user_id', $userId);
        $this->session->set('code_role', 'UTILISATEUR');
        $this->session->set('success', 'Inscription réussie.');

        $this->app->redirect('/');
    }

    public function showLogin(): void
    {
        $this->renderLogin('', []);
    }

    public function login(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $data = $this->app->request()->data->getData();

        $email = is_string($data['email'] ?? null)
            ? trim($data['email'])
            : '';
        $password = is_string($data['password'] ?? null)
            ? $data['password']
            : '';

        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }

        if ($errors !== []) {
            $this->renderLogin($email, $errors);
            return;
        }

        $user = $this->userModel->findByEmailWithRole($email);

        if (
            $user === null
            || !is_string($user['mot_de_passe'] ?? null)
            || !password_verify($password, $user['mot_de_passe'])
            || (int) $user['actif'] !== 1
        ) {
            $this->renderLogin($email, [
                'password' => 'Email ou mot de passe incorrect.',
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

    /**
     * @param array{nom_complet: string, email: string} $values
     * @param array<string, string> $errors
     */
    private function renderRegister(array $values, array $errors): void
    {
        $this->app->render('auth/register', [
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderLogin(string $email, array $errors): void
    {
        $this->app->render('auth/login', [
            'email' => $email,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('auth_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('auth_csrf_token', $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $data = $this->app->request()->data->getData();
        $submittedToken = $data['_csrf'] ?? null;
        $sessionToken = $this->session->get('auth_csrf_token');

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $submittedToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }
}