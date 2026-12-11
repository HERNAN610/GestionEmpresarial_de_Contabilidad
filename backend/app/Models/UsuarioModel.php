<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UsuarioModel
{
    private const ADMIN_ROLE_ID = 1;

    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(?int $empresaId = null): array
    {
        $sql = 'SELECT u.usuario_id, u.empresa_id, u.rol_id, u.nombres, u.apellidos,
                       u.correo, u.estado, u.fecha_registro,
                       r.nombre AS rol,
                       e.razon_social AS empresa_razon_social
                FROM usuarios u
                INNER JOIN roles r ON r.rol_id = u.rol_id
                INNER JOIN empresas e ON e.empresa_id = u.empresa_id';
        $parameters = [];
        if ($empresaId !== null) {
            $sql .= ' WHERE u.empresa_id = :empresa_id';
            $parameters['empresa_id'] = $empresaId;
        }
        $sql .= ' ORDER BY u.usuario_id DESC';

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function getById(int $usuarioId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT u.usuario_id, u.empresa_id, u.rol_id, u.nombres, u.apellidos,
                    u.correo, u.estado, u.fecha_registro,
                    r.nombre AS rol,
                    e.razon_social AS empresa_razon_social
             FROM usuarios u
             INNER JOIN roles r ON r.rol_id = u.rol_id
             INNER JOIN empresas e ON e.empresa_id = u.empresa_id
             WHERE u.usuario_id = :usuario_id
             LIMIT 1'
        );
        $statement->execute(['usuario_id' => $usuarioId]);
        $usuario = $statement->fetch();

        return $usuario === false ? null : $usuario;
    }

    public function getRoles(): array
    {
        $statement = $this->connection->prepare(
            'SELECT rol_id, nombre FROM roles ORDER BY rol_id'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function roleExists(int $rolId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM roles WHERE rol_id = :rol_id LIMIT 1'
        );
        $statement->execute(['rol_id' => $rolId]);

        return $statement->fetchColumn() !== false;
    }

    public function companyExists(int $empresaId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM empresas WHERE empresa_id = :empresa_id LIMIT 1'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchColumn() !== false;
    }

    public function correoExists(string $correo, ?int $exceptUsuarioId = null): bool
    {
        $sql = 'SELECT 1 FROM usuarios WHERE correo = :correo';
        $parameters = ['correo' => $correo];
        if ($exceptUsuarioId !== null) {
            $sql .= ' AND usuario_id <> :usuario_id';
            $parameters['usuario_id'] = $exceptUsuarioId;
        }
        $sql .= ' LIMIT 1';

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public function countActiveAdmins(?int $exceptUsuarioId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM usuarios WHERE rol_id = :rol_id AND estado = :estado';
        $parameters = ['rol_id' => self::ADMIN_ROLE_ID, 'estado' => 'activo'];
        if ($exceptUsuarioId !== null) {
            $sql .= ' AND usuario_id <> :usuario_id';
            $parameters['usuario_id'] = $exceptUsuarioId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    public function create(array $data): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO usuarios
                (empresa_id, rol_id, nombres, apellidos, correo, password, estado, fecha_registro)
             VALUES
                (:empresa_id, :rol_id, :nombres, :apellidos, :correo, :password, :estado, :fecha_registro)'
        );
        $statement->execute($data);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $usuarioId, array $data): void
    {
        $assignments = [
            'empresa_id = :empresa_id',
            'rol_id = :rol_id',
            'nombres = :nombres',
            'apellidos = :apellidos',
            'correo = :correo',
            'estado = :estado',
        ];
        if (array_key_exists('password', $data)) {
            $assignments[] = 'password = :password';
        }

        $statement = $this->connection->prepare(
            'UPDATE usuarios SET ' . implode(', ', $assignments)
            . ' WHERE usuario_id = :usuario_id'
        );
        $statement->execute($data + ['usuario_id' => $usuarioId]);
    }

    public function updateStatus(int $usuarioId, string $currentStatus, string $newStatus): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE usuarios
             SET estado = :new_status
             WHERE usuario_id = :usuario_id
               AND estado = :current_status'
        );
        $statement->execute([
            'new_status' => $newStatus,
            'usuario_id' => $usuarioId,
            'current_status' => $currentStatus,
        ]);

        return $statement->rowCount() > 0;
    }
}
