<?php

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Profil
{
    public function __construct(private SimplePdo $db) {}

    public function findbyId(int $id): ?array {
            $sql = 'SELECT 
                u.id_utilisateur,
                u.nom_complet,
                u.email, r.code_role
            FROM utilisateur u
            INNER JOIN role_utilisateur r ON r.id_role = u.id_role
            WHERE u.id_utilisateur = ?';

            $stmt = $this->db->runQuery($sql, [$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        }

     public function updateName(int $userId, string $name): void
    {
        $this->db->runQuery(
            'UPDATE utilisateur SET nom_complet = ? WHERE id_utilisateur = ?',
            [trim($name), $userId]
        );
    }

    public function updateEmail(int $userId, string $email): void
    {
        $this->db->runQuery(
            'UPDATE utilisateur SET email = ? WHERE id_utilisateur = ?',
            [strtolower(trim($email)), $userId]
        );
    }
}

?>