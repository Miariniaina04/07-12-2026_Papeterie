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
        $this->renderRegister(['nom_complet' => '', 'email' => ''], []);
    }

    public function register(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $name = $this->stringValue($data['nom_complet'] ?? null);
        $email = $this->stringValue($data['email'] ?? null);
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $values = ['nom_complet' => $name, 'email' => $email];
        $errors = $this->validateRegistration($name, $email, $password);

        if ($errors !== []) {
            $this->renderRegister($values, $errors);
            return;
        }

        if ($this->userModel->findByEmailWithRole($email) !== null) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            $this->renderRegister($values, $errors);
            return;
        }

        $roleId = $this->userModel->getRoleIdByCode('UTILISATEUR');
        if ($roleId === null) {
            $this->app->halt(500, 'Rôle UTILISATEUR introuvable dans role_utilisateur.');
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
        $this->renderLogin('', []);
    }

    public function login(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $email = $this->stringValue($data['email'] ?? null);
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'L’adresse e-mail est obligatoire.';
        } else {
            $emailLength = $this->stringLength($email);
            if (
                $emailLength === null
                || $emailLength > 254
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            ) {
                $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
            }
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
            || (int) $user['actif'] !== 1
            || !password_verify($password, (string) $user['mot_de_passe'])
        ) {
            $this->renderLogin($email, [
                'password' => 'Identifiants incorrects ou compte désactivé.',
            ]);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', $user['id_utilisateur']);
        $this->session->set('code_role', $user['code_role']);
        $this->session->set('success', 'Vous etes bien connecte');
        $this->app->redirect('/');
    }

    public function logout(): void
    {
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            $sessionName = session_name();
            if ($sessionName !== false) {
                setcookie(
                    $sessionName,
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
        }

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
            'errors' => $errors,
            'values' => $values,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderLogin(string $email, array $errors): void
    {
        $this->app->render('auth/login', [
            'errors' => $errors,
            'email' => $email,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validateRegistration(string $name, string $email, string $password): array
    {
        $errors = [];
        $nameLength = $this->stringLength($name);
        if ($name === '') {
            $errors['nom_complet'] = 'Le nom complet est obligatoire.';
        } elseif ($nameLength === null || $nameLength > 150) {
            $errors['nom_complet'] = 'Le nom complet ne doit pas dépasser 150 caractères.';
        }

        $emailLength = $this->stringLength($email);
        if ($email === '') {
            $errors['email'] = 'L’adresse e-mail est obligatoire.';
        } elseif (
            $emailLength === null
            || $emailLength > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        }

        $passwordLength = $this->stringLength($password);
        if ($passwordLength === null || $passwordLength < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Le mot de passe ne doit pas dépasser 72 octets.';
        }

        return $errors;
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

    /**
     * @param mixed $value
     */
    private function stringValue($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function stringLength(string $value): ?int
    {
        $codePoints = preg_match_all('/./us', $value);
        $surrogatePairs = preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);

        return $codePoints === false || $surrogatePairs === false
            ? null
            : $codePoints + $surrogatePairs;
    }
}