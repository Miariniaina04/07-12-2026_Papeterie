<?php

namespace App\Helpers;

use Flight;
use PDO;

class AuthGuard
{
    /**
     * Vérifie que l'utilisateur est connecté, actif, et possède l'un des rôles autorisés.
     *
     * @param string[] $allowedRoles Ex: ['ADMINISTRATEUR', 'GESTIONNAIRE']
     * @return array|null Données utilisateur si autorisé, sinon null après réponse/redirection
     */
    public static function requireRole(array $allowedRoles): ?array
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            Flight::redirect('/login');
            return null;
        }

        /** @var PDO $db */
        $db = Flight::get('db');

        $sql = '
            SELECT
                u.id_utilisateur,
                u.nom_complet,
                u.email,
                u.actif,
                u.id_role,
                r.code_role,
                r.description AS role_description
            FROM utilisateur u
            INNER JOIN role_utilisateur r ON r.id_role = u.id_role
            WHERE u.id_utilisateur = :id
            LIMIT 1
        ';

        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => (int) $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int) $user['actif'] !== 1) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            Flight::redirect('/login');
            return null;
        }

        // Met à jour le rôle en session au cas où il a changé en base
        $_SESSION['code_role'] = $user['code_role'];

        if (!in_array($user['code_role'], $allowedRoles, true)) {
            Flight::response()->status(403)->write('Accès refusé (403) : rôle insuffisant.');
            return null;
        }

        return $user;
    }
}