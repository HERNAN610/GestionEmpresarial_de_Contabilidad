<?php
declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;

final class EmpresaModel
{
    private const DATA_FIELDS = [
        'razon_social',
        'ruc',
        'direccion',
        'telefono',
        'correo',
        'fecha_registro',
        'estado',
    ];

    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(): array
    {
        $statement = $this->connection->prepare(
            'SELECT empresa_id, razon_social, ruc, direccion, telefono, correo, fecha_registro, estado
             FROM empresas
             ORDER BY empresa_id'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT empresa_id, razon_social, ruc, direccion, telefono, correo, fecha_registro, estado
             FROM empresas
             WHERE empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute(['empresa_id' => $empresaId]);
        $empresa = $statement->fetch();

        return $empresa === false ? null : $empresa;
    }

    public function create(array $data): int
    {
        $this->validateDataFields($data);

        $statement = $this->connection->prepare(
            'INSERT INTO empresas
                (razon_social, ruc, direccion, telefono, correo, fecha_registro, estado)
             VALUES
                (:razon_social, :ruc, :direccion, :telefono, :correo, :fecha_registro, :estado)'
        );
        $statement->execute($data);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $empresaId, array $data): void
    {
        $this->validateDataFields($data);

        $statement = $this->connection->prepare(
            'UPDATE empresas
             SET razon_social = :razon_social,
                 ruc = :ruc,
                 direccion = :direccion,
                 telefono = :telefono,
                 correo = :correo,
                 fecha_registro = :fecha_registro,
                 estado = :estado
             WHERE empresa_id = :empresa_id'
        );
        $statement->execute($data + ['empresa_id' => $empresaId]);
    }

    public function delete(int $empresaId): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM empresas WHERE empresa_id = :empresa_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->rowCount() > 0;
    }

    private function validateDataFields(array $data): void
    {
        if (
            array_diff(array_keys($data), self::DATA_FIELDS) !== []
            || array_diff(self::DATA_FIELDS, array_keys($data)) !== []
        ) {
            throw new InvalidArgumentException('Los datos de empresa no coinciden con las columnas permitidas.');
        }
    }
}
