<?php

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class RoleMiddleware
{
    private array $allowedRoles;

    public function __construct(
        array $allowedRoles,
        private Engine $app,
        private Session $session,
        private SimplePdo $db
    ) {
        $this->allowedRoles = $allowedRoles;
    }

    public function before(array $params): bool
    {
        $userId = $this->session->get('user_id');

        if (!$userId) {
            $this->app->redirect('/login');
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT u.actif, r.code_role
             FROM utilisateur u
             INNER JOIN role_utilisateur r ON r.id_role = u.id_role
             WHERE u.id_utilisateur = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => (int) $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int) $user['actif'] !== 1) {
            $this->session->clear();
            $this->app->redirect('/login');
            return false;
        }

        if (!in_array($user['code_role'], $this->allowedRoles, true)) {
            $this->app->response()
                ->status(403)
                ->write('Accès refusé : rôle insuffisant.');

            return false;
        }

        $this->session->set('code_role', $user['code_role']);
        return true;
    }
}