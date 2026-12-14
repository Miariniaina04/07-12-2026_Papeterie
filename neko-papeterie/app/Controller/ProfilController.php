<?php

namespace App\Controller;

use App\Model\Profil;
use flight\Engine;
use flight\Session;

class ProfilController
{
    public function __construct(
        private Engine $app,
        private Profil $profilModel,
        private Session $session
    ) {
    }

    public function show(): void
    {
        $userId = $this->getUserId();
        if ($userId === null) {
            return;
        }

        $profil = $this->profilModel->findById($userId);
        if ($profil === null) {
            $this->app->halt(404, 'Profil introuvable.');
            return;
        }

        $this->app->render('profil/show', [
            'profil' => $profil,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

public function update(): void
{
    $userId = $this->getUserId();
    if ($userId === null) {
        return;
    }

    $profil = $this->profilModel->findById($userId);
    if ($profil === null) {
        $this->app->halt(404, 'Profil introuvable.');
        return;
    }

    $query = $this->app->request()->query;
    $champ = $query['champ'] ?? 'nom';

    if (
        !is_string($champ)
        || !in_array($champ, ['nom', 'email', 'mot-de-passe'], true)
    ) {
        $this->app->halt(404, 'Champ de profil invalide.');
        return;
    }

    $this->app->render('profil/update', [
        'profil' => $profil,
        'csrfToken' => $this->csrfToken(),
        'champ' => $champ,
    ]);
}

    public function updateName(): void
    {
        $userId = $this->getUserId();
        if ($userId === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $name = $data['nom_complet'] ?? null;

        if (!is_string($name) || trim($name) === '') {
            $this->session->set('error', 'Le nom complet est obligatoire.');
            $this->app->redirect('/profil');
            return;
        }

        $this->profilModel->updateName($userId, trim($name));
        $this->session->set('success', 'Nom mis à jour.');
        $this->app->redirect('/profil');
    }

    public function updateEmail(): void
    {
        $userId = $this->getUserId();
        if ($userId === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $email = $data['email'] ?? null;

        if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $this->session->set('error', 'Adresse e-mail invalide.');
            $this->app->redirect('/profil');
            return;
        }

        $this->profilModel->updateEmail($userId, strtolower(trim($email)));
        $this->session->set('success', 'Adresse e-mail mise à jour.');
        $this->app->redirect('/profil');
    }

    private function getUserId(): ?int
    {
        $userId = $this->session->get('user_id');

        if (!is_numeric($userId) || (int) $userId < 1) {
            $this->app->redirect('/login');
            return null;
        }

        return (int) $userId;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('profil_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('profil_csrf_token', $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $data = $this->app->request()->data->getData();
        $submittedToken = $data['_csrf'] ?? null;
        $sessionToken = $this->session->get('profil_csrf_token');

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $submittedToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

public function changePassword(): void
{
    $userId = $this->getUserId();
    if ($userId === null) {
        return;
    }

    if (!$this->hasValidCsrfToken()) {
        $this->app->halt(403, 'Jeton de sécurité invalide.');
        return;
    }

    $data = $this->app->request()->data->getData();
    $currentPassword = $data['current_password'] ?? null;
    $newPassword = $data['new_password'] ?? null;
    $confirmation = $data['confirm_password'] ?? null;

    if (
        !is_string($currentPassword)
        || !is_string($newPassword)
        || !is_string($confirmation)
    ) {
        $this->session->set('error', 'Veuillez remplir tous les champs.');
        $this->app->redirect('/profil/update');
        return;
    }

    if (strlen($newPassword) < 8 || !hash_equals($newPassword, $confirmation)) {
        $this->session->set('error', 'Le nouveau mot de passe doit avoir au moins 8 caractères et les confirmations doivent correspondre.');
        $this->app->redirect('/profil/update');
        return;
    }

    $currentHash = $this->profilModel->findPasswordHashById($userId);
    if ($currentHash === null || !password_verify($currentPassword, $currentHash)) {
        $this->session->set('error', 'Le mot de passe actuel est incorrect.');
        $this->app->redirect('/profil/update');
        return;
    }

    $this->profilModel->updatePassword($userId, $newPassword);
    $this->session->set('success', 'Mot de passe modifié.');
    $this->app->redirect('/profil');
}
}