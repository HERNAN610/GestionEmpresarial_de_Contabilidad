<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class AuthModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function findForAuthentication(string $email): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT u.usuario_id, u.empresa_id, u.rol_id, u.nombres, u.apellidos,
                    u.correo, u.password AS password_hash, u.estado, r.nombre AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.rol_id = u.rol_id
             WHERE u.correo = :correo
             LIMIT 2'
        );
        $statement->execute(['correo' => $email]);
        $users = $statement->fetchAll();

        if (count($users) !== 1) {
            return null;
        }

        return $users[0];
    }

    public function findPublicUserById(int $userId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT u.usuario_id, u.empresa_id, u.rol_id, u.nombres, u.apellidos,
                    u.correo, u.estado, r.nombre AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.rol_id = u.rol_id
             WHERE u.usuario_id = :usuario_id
             LIMIT 1'
        );
        $statement->execute(['usuario_id' => $userId]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }
}
