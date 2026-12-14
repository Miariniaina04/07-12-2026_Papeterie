<?php

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class Utilisateur
{
    public function __construct(private SimplePdo $db) {}

    public function findByEmailWithRole(string $email): ?array
    {
        $sql = '
            SELECT
                u.id_utilisateur,
                u.nom_complet,
                u.email,
                u.mot_de_passe,
                u.actif,
                u.id_role,
                r.code_role
            FROM utilisateur u
            INNER JOIN role_utilisateur r ON r.id_role = u.id_role
            WHERE LOWER(u.email) = LOWER(:email)
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => trim($email)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getRoleIdByCode(string $codeRole): ?int
    {
        $stmt = $this->db->prepare('SELECT id_role FROM role_utilisateur WHERE code_role = :code LIMIT 1');
        $stmt->execute(['code' => $codeRole]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    public function create(string $nomComplet, string $email, string $motDePasse, int $idRole, int $actif = 1): int
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare('
            INSERT INTO utilisateur (nom_complet, email, mot_de_passe, actif, id_role)
            VALUES (:nom_complet, :email, :mot_de_passe, :actif, :id_role)
        ');
        $stmt->execute([
            'nom_complet'  => trim($nomComplet),
            'email'        => strtolower(trim($email)),
            'mot_de_passe' => $hash,
            'actif'        => $actif,
            'id_role'      => $idRole,
        ]);

        return (int) $this->db->lastInsertId();
    }

}