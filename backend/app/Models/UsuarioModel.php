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

    /**
     * Lista usuarios.
     * Si se proporciona empresaId, limita los resultados a esa empresa.
     */
    public function getAll(?int $empresaId = null): array
    {
        $sql = 'SELECT
                    u.usuario_id,
                    u.empresa_id,
                    u.rol_id,
                    u.nombres,
                    u.apellidos,
                    u.correo,
                    u.estado,
                    u.fecha_registro,
                    r.nombre AS rol,
                    r.descripcion AS rol_descripcion,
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

    /**
     * Compatibilidad con la implementación anterior de Rivera.
     */
    public function getAllByEmpresa(int $empresaId): array
    {
        return $this->getAll($empresaId);
    }

    /**
     * Obtiene un usuario.
     * empresaId es opcional para permitir consultas administrativas globales.
     */
    public function getById(
        int $usuarioId,
        ?int $empresaId = null
    ): ?array {
        $sql = 'SELECT
                    u.usuario_id,
                    u.empresa_id,
                    u.rol_id,
                    u.nombres,
                    u.apellidos,
                    u.correo,
                    u.estado,
                    u.fecha_registro,
                    r.nombre AS rol,
                    r.descripcion AS rol_descripcion,
                    e.razon_social AS empresa_razon_social
                FROM usuarios u
                INNER JOIN roles r ON r.rol_id = u.rol_id
                INNER JOIN empresas e ON e.empresa_id = u.empresa_id
                WHERE u.usuario_id = :usuario_id';

        $parameters = ['usuario_id' => $usuarioId];

        if ($empresaId !== null) {
            $sql .= ' AND u.empresa_id = :empresa_id';
            $parameters['empresa_id'] = $empresaId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        $usuario = $statement->fetch();

        return $usuario === false ? null : $usuario;
    }

    public function getRoles(): array
    {
        $statement = $this->connection->prepare(
            'SELECT rol_id, nombre, descripcion
             FROM roles
             ORDER BY rol_id'
        );

        $statement->execute();

        return $statement->fetchAll();
    }

    public function roleExists(int $rolId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1
             FROM roles
             WHERE rol_id = :rol_id
             LIMIT 1'
        );

        $statement->execute(['rol_id' => $rolId]);

        return $statement->fetchColumn() !== false;
    }

    public function companyExists(int $empresaId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1
             FROM empresas
             WHERE empresa_id = :empresa_id
             LIMIT 1'
        );

        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchColumn() !== false;
    }

    public function correoExists(
        string $correo,
        ?int $exceptUsuarioId = null
    ): bool {
        $sql = 'SELECT 1
                FROM usuarios
                WHERE correo = :correo';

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

    /**
     * Alias para mantener compatibilidad con Rivera.
     */
    public function emailExists(
        string $correo,
        ?int $exceptUsuarioId = null
    ): bool {
        return $this->correoExists($correo, $exceptUsuarioId);
    }

    public function countActiveAdmins(
        ?int $exceptUsuarioId = null
    ): int {
        $sql = 'SELECT COUNT(*)
                FROM usuarios
                WHERE rol_id = :rol_id
                  AND estado = :estado';

        $parameters = [
            'rol_id' => self::ADMIN_ROLE_ID,
            'estado' => 'activo',
        ];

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
                (
                    empresa_id,
                    rol_id,
                    nombres,
                    apellidos,
                    correo,
                    password,
                    estado,
                    fecha_registro
                )
             VALUES
                (
                    :empresa_id,
                    :rol_id,
                    :nombres,
                    :apellidos,
                    :correo,
                    :password,
                    :estado,
                    NOW()
                )'
        );

        $statement->execute([
            'empresa_id' => $data['empresa_id'],
            'rol_id' => $data['rol_id'],
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'correo' => $data['correo'],
            'password' => $data['password'],
            'estado' => $data['estado'] ?? 'activo',
        ]);

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Actualiza los datos del usuario.
     * Permite limitar la operación a una empresa.
     */
    public function update(
        int $usuarioId,
        int|array $empresaId,
        ?array $data = null
    ): void {
        // Compatibilidad con update($usuarioId, $data).
        if (is_array($empresaId)) {
            $data = $empresaId;
            $empresaId = null;
        }

        if ($data === null) {
            throw new \InvalidArgumentException(
                'Los datos del usuario son obligatorios.'
            );
        }

        $assignments = [
            'rol_id = :rol_id',
            'nombres = :nombres',
            'apellidos = :apellidos',
            'correo = :correo',
        ];

        $parameters = [
            'rol_id' => $data['rol_id'],
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'correo' => $data['correo'],
            'usuario_id' => $usuarioId,
        ];

        if (array_key_exists('empresa_id', $data)) {
            $assignments[] = 'empresa_id = :empresa_id';
            $parameters['empresa_id'] = $data['empresa_id'];
        }

        if (array_key_exists('estado', $data)) {
            $assignments[] = 'estado = :estado';
            $parameters['estado'] = $data['estado'];
        }

        if (array_key_exists('password', $data)) {
            $assignments[] = 'password = :password';
            $parameters['password'] = $data['password'];
        }

        $sql = 'UPDATE usuarios
                SET ' . implode(', ', $assignments) . '
                WHERE usuario_id = :usuario_id';

        if (is_int($empresaId)) {
            $sql .= ' AND empresa_id = :empresa_filtro';
            $parameters['empresa_filtro'] = $empresaId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
    }

    /**
     * Cambio de estado con control de concurrencia.
     */
    public function updateStatus(
        int $usuarioId,
        string $currentStatus,
        string $newStatus
    ): bool {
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

    /**
     * Compatibilidad con la implementación anterior de Rivera.
     */
    public function updateEstado(
        int $usuarioId,
        int $empresaId,
        string $estado
    ): void {
        $statement = $this->connection->prepare(
            'UPDATE usuarios
             SET estado = :estado
             WHERE usuario_id = :usuario_id
               AND empresa_id = :empresa_id'
        );

        $statement->execute([
            'estado' => $estado,
            'usuario_id' => $usuarioId,
            'empresa_id' => $empresaId,
        ]);
    }
}
