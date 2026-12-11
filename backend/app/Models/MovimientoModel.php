<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class MovimientoModel
{
    private const PAYMENT_METHODS = [
        'Efectivo',
        'Transferencias',
        'Pagos móviles',
        'Tarjetas',
    ];

    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT m.movimiento_id, m.empresa_id, m.usuario_id,
                    m.categoria_id, m.tipo, m.descripcion, m.monto, m.fecha,
                    m.metodo_pago, c.nombre AS categoria,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    EXISTS (
                        SELECT 1 FROM pagos_cobrar pc
                        WHERE pc.movimiento_id = m.movimiento_id
                    ) OR EXISTS (
                        SELECT 1 FROM pagos_pagar pp
                        WHERE pp.movimiento_id = m.movimiento_id
                    ) AS vinculado
             FROM movimientos m
             INNER JOIN categorias c ON c.categoria_id = m.categoria_id
             INNER JOIN usuarios u ON u.usuario_id = m.usuario_id
             WHERE m.empresa_id = :empresa_id
             ORDER BY m.fecha DESC, m.movimiento_id DESC'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }

    public function getById(int $movementId, int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT m.movimiento_id, m.empresa_id, m.usuario_id,
                    m.categoria_id, m.tipo, m.descripcion, m.monto, m.fecha,
                    m.metodo_pago, c.nombre AS categoria,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    EXISTS (
                        SELECT 1 FROM pagos_cobrar pc
                        WHERE pc.movimiento_id = m.movimiento_id
                    ) OR EXISTS (
                        SELECT 1 FROM pagos_pagar pp
                        WHERE pp.movimiento_id = m.movimiento_id
                    ) AS vinculado
             FROM movimientos m
             INNER JOIN categorias c ON c.categoria_id = m.categoria_id
             INNER JOIN usuarios u ON u.usuario_id = m.usuario_id
             WHERE m.movimiento_id = :movimiento_id
               AND m.empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'movimiento_id' => $movementId,
            'empresa_id' => $empresaId,
        ]);
        $movement = $statement->fetch();

        return $movement === false ? null : $movement;
    }

    public function getCategories(int $empresaId, string $tipo): array
    {
        if (!in_array($tipo, ['ingreso', 'egreso'], true)) {
            throw new InvalidArgumentException('El tipo de categoría no es válido.');
        }

        $statement = $this->connection->prepare(
            'SELECT categoria_id, nombre
             FROM categorias
             WHERE empresa_id = :empresa_id
               AND tipo = :tipo
             ORDER BY nombre, categoria_id'
        );
        $statement->execute([
            'empresa_id' => $empresaId,
            'tipo' => $tipo,
        ]);

        return $statement->fetchAll();
    }

    public function create(array $data): int
    {
        $this->validateData($data);

        $this->connection->beginTransaction();

        try {
            $this->validateCategory(
                $data['empresa_id'],
                $data['categoria_id'],
                $data['tipo']
            );

            $statement = $this->connection->prepare(
                'INSERT INTO movimientos
                    (empresa_id, usuario_id, categoria_id, tipo, descripcion,
                     monto, fecha, metodo_pago)
                 VALUES
                    (:empresa_id, :usuario_id, :categoria_id, :tipo, :descripcion,
                     :monto, :fecha, :metodo_pago)'
            );
            $statement->execute([
                'empresa_id' => $data['empresa_id'],
                'usuario_id' => $data['usuario_id'],
                'categoria_id' => $data['categoria_id'],
                'tipo' => $data['tipo'],
                'descripcion' => $data['descripcion'],
                'monto' => $data['monto'],
                'fecha' => $data['fecha'],
                'metodo_pago' => $data['metodo_pago'],
            ]);
            $movementId = (int) $this->connection->lastInsertId();

            $this->connection->commit();

            return $movementId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function update(int $movementId, int $empresaId, array $data): void
    {
        $this->validateData($data);

        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'SELECT movimiento_id
                 FROM movimientos
                 WHERE movimiento_id = :movimiento_id
                   AND empresa_id = :empresa_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([
                'movimiento_id' => $movementId,
                'empresa_id' => $empresaId,
            ]);

            if ($statement->fetch() === false) {
                throw new RuntimeException(
                    'El movimiento no existe para la empresa indicada.'
                );
            }

            if ($this->isLinked($movementId)) {
                throw new RuntimeException(
                    'No se puede editar un movimiento vinculado a un pago.'
                );
            }

            $this->validateCategory(
                $empresaId,
                $data['categoria_id'],
                $data['tipo']
            );

            $statement = $this->connection->prepare(
                'UPDATE movimientos
                 SET categoria_id = :categoria_id,
                     tipo = :tipo,
                     descripcion = :descripcion,
                     monto = :monto,
                     fecha = :fecha,
                     metodo_pago = :metodo_pago
                 WHERE movimiento_id = :movimiento_id
                   AND empresa_id = :empresa_id'
            );
            $statement->execute([
                'categoria_id' => $data['categoria_id'],
                'tipo' => $data['tipo'],
                'descripcion' => $data['descripcion'],
                'monto' => $data['monto'],
                'fecha' => $data['fecha'],
                'metodo_pago' => $data['metodo_pago'],
                'movimiento_id' => $movementId,
                'empresa_id' => $empresaId,
            ]);

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $movementId, int $empresaId): bool
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'SELECT movimiento_id
                 FROM movimientos
                 WHERE movimiento_id = :movimiento_id
                   AND empresa_id = :empresa_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([
                'movimiento_id' => $movementId,
                'empresa_id' => $empresaId,
            ]);

            if ($statement->fetch() === false) {
                $this->connection->rollBack();
                return false;
            }

            if ($this->isLinked($movementId)) {
                throw new RuntimeException(
                    'No se puede eliminar un movimiento vinculado a un pago.'
                );
            }

            $statement = $this->connection->prepare(
                'DELETE FROM movimientos
                 WHERE movimiento_id = :movimiento_id
                   AND empresa_id = :empresa_id'
            );
            $statement->execute([
                'movimiento_id' => $movementId,
                'empresa_id' => $empresaId,
            ]);
            $deleted = $statement->rowCount() > 0;

            $this->connection->commit();

            return $deleted;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    private function validateCategory(
        int $empresaId,
        int $categoryId,
        string $tipo
    ): void {
        $statement = $this->connection->prepare(
            'SELECT categoria_id
             FROM categorias
             WHERE categoria_id = :categoria_id
               AND empresa_id = :empresa_id
               AND tipo = :tipo
             LIMIT 1'
        );
        $statement->execute([
            'categoria_id' => $categoryId,
            'empresa_id' => $empresaId,
            'tipo' => $tipo,
        ]);

        if ($statement->fetch() === false) {
            throw new RuntimeException(
                'La categoría no existe o no corresponde al tipo y empresa indicados.'
            );
        }
    }

    private function isLinked(int $movementId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT EXISTS (
                SELECT 1 FROM pagos_cobrar
                WHERE movimiento_id = :movimiento_id
             ) OR EXISTS (
                SELECT 1 FROM pagos_pagar
                WHERE movimiento_id = :movimiento_id_pagar
             ) AS vinculado'
        );
        $statement->execute([
            'movimiento_id' => $movementId,
            'movimiento_id_pagar' => $movementId,
        ]);
        $result = $statement->fetch();

        return (bool) ($result['vinculado'] ?? false);
    }

    private function validateData(array $data): void
    {
        $requiredFields = [
            'empresa_id',
            'usuario_id',
            'categoria_id',
            'tipo',
            'descripcion',
            'monto',
            'fecha',
            'metodo_pago',
        ];

        if (
            array_diff(array_keys($data), $requiredFields) !== []
            || array_diff($requiredFields, array_keys($data)) !== []
        ) {
            throw new InvalidArgumentException(
                'Los datos del movimiento no coinciden con los campos permitidos.'
            );
        }

        foreach (['empresa_id', 'usuario_id', 'categoria_id'] as $field) {
            if (!is_int($data[$field]) || $data[$field] <= 0) {
                throw new InvalidArgumentException(
                    "El campo {$field} debe ser un entero positivo."
                );
            }
        }

        if (!in_array($data['tipo'], ['ingreso', 'egreso'], true)) {
            throw new InvalidArgumentException(
                'El tipo debe ser ingreso o egreso.'
            );
        }

        if (
            $data['descripcion'] !== null
            && (
                !is_string($data['descripcion'])
                || mb_strlen(trim($data['descripcion']), 'UTF-8') > 200
            )
        ) {
            throw new InvalidArgumentException(
                'La descripción no puede superar 200 caracteres.'
            );
        }

        if (
            (!is_int($data['monto']) && !is_float($data['monto']))
            || !is_finite((float) $data['monto'])
            || round((float) $data['monto'], 2) <= 0
        ) {
            throw new InvalidArgumentException(
                'El monto debe ser mayor que cero.'
            );
        }

        if (
            !is_string($data['fecha'])
            || !$this->isValidDate($data['fecha'])
        ) {
            throw new InvalidArgumentException('La fecha no es válida.');
        }

        if (
            !is_string($data['metodo_pago'])
            || !in_array($data['metodo_pago'], self::PAYMENT_METHODS, true)
        ) {
            throw new InvalidArgumentException(
                'El método de pago no es válido.'
            );
        }
    }

    private function isValidDate(string $date): bool
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsedDate !== false
            && $parsedDate->format('Y-m-d') === $date
            && DateTimeImmutable::getLastErrors() === false;
    }
}
