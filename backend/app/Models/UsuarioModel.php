<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UsuarioModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAllByEmpresa(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT u.usuario_id, u.nombres, u.apellidos, u.correo, u.rol_id,
                    r.nombre AS rol, u.estado, u.fecha_registro
             FROM usuarios u
             INNER JOIN roles r ON r.rol_id = u.rol_id
             WHERE u.empresa_id = :empresa_id
             ORDER BY u.usuario_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }

    public function getById(int $usuarioId, int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT u.usuario_id, u.nombres, u.apellidos, u.correo, u.rol_id,
                    r.nombre AS rol, u.estado, u.fecha_registro
             FROM usuarios u
             INNER JOIN roles r ON r.rol_id = u.rol_id
             WHERE u.usuario_id = :usuario_id AND u.empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute(['usuario_id' => $usuarioId, 'empresa_id' => $empresaId]);
        $usuario = $statement->fetch();

        return $usuario === false ? null : $usuario;
    }

    public function emailExists(string $correo, ?int $exceptUsuarioId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM usuarios WHERE correo = :correo';
        $parameters = ['correo' => $correo];

        if ($exceptUsuarioId !== null) {
            $sql .= ' AND usuario_id <> :usuario_id';
            $parameters['usuario_id'] = $exceptUsuarioId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetch()['total'] > 0;
    }

    public function roleExists(int $roleId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM roles WHERE rol_id = :rol_id LIMIT 1'
        );
        $statement->execute(['rol_id' => $roleId]);

        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO usuarios
                (empresa_id, rol_id, nombres, apellidos, correo, password, estado, fecha_registro)
             VALUES
                (:empresa_id, :rol_id, :nombres, :apellidos, :correo, :password, :estado, NOW())'
        );
        $statement->execute([
            'empresa_id' => $data['empresa_id'],
            'rol_id' => $data['rol_id'],
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'correo' => $data['correo'],
            'password' => $data['password'],
            'estado' => $data['estado'],
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $usuarioId, int $empresaId, array $data): void
    {
        $sets = [
            'nombres = :nombres',
            'apellidos = :apellidos',
            'correo = :correo',
            'rol_id = :rol_id',
        ];
        $parameters = [
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'correo' => $data['correo'],
            'rol_id' => $data['rol_id'],
            'usuario_id' => $usuarioId,
            'empresa_id' => $empresaId,
        ];

        if (array_key_exists('password', $data)) {
            $sets[] = 'password = :password';
            $parameters['password'] = $data['password'];
        }

        $statement = $this->connection->prepare(
            'UPDATE usuarios SET ' . implode(', ', $sets)
            . ' WHERE usuario_id = :usuario_id AND empresa_id = :empresa_id'
        );
        $statement->execute($parameters);
    }

    public function updateEstado(int $usuarioId, int $empresaId, string $estado): void
    {
        $statement = $this->connection->prepare(
            'UPDATE usuarios SET estado = :estado
             WHERE usuario_id = :usuario_id AND empresa_id = :empresa_id'
        );
        $statement->execute([
            'estado' => $estado,
            'usuario_id' => $usuarioId,
            'empresa_id' => $empresaId,
        ]);
    }

    public function getRoles(): array
    {
        $statement = $this->connection->prepare(
            'SELECT rol_id, nombre, descripcion FROM roles ORDER BY rol_id'
        );
        $statement->execute();

        return $statement->fetchAll();
    }
}
