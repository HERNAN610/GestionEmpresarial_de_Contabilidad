<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class CuentaCobrarModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT cc.cuenta_cobrar_id, cc.venta_id, cc.fecha_emision,
                    cc.fecha_vencimiento, cc.estado,
                    v.numero_comprobante, v.total AS importe_original,
                    c.cliente_id, c.nombres AS cliente,
                    COALESCE(p.total_pagado, 0) AS total_pagado,
                    (v.total - COALESCE(p.total_pagado, 0)) AS saldo_pendiente
             FROM cuentas_por_cobrar cc
             INNER JOIN ventas v ON v.venta_id = cc.venta_id
             INNER JOIN clientes c ON c.cliente_id = v.cliente_id
             LEFT JOIN (
                 SELECT cuenta_cobrar_id, SUM(monto) AS total_pagado
                 FROM pagos_cobrar
                 GROUP BY cuenta_cobrar_id
             ) p ON p.cuenta_cobrar_id = cc.cuenta_cobrar_id
             WHERE v.empresa_id = :empresa_id
             ORDER BY cc.fecha_vencimiento IS NULL,
                      cc.fecha_vencimiento,
                      cc.cuenta_cobrar_id DESC'
        );
        $statement->execute(['empresa_id' => $empresaId]);
        $accounts = $statement->fetchAll();

        foreach ($accounts as &$account) {
            $account['estado_calculado'] = $this->calculateStatus($account);
        }

        return $accounts;
    }

    public function getById(int $accountId, int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT cc.cuenta_cobrar_id, cc.venta_id, cc.fecha_emision,
                    cc.fecha_vencimiento, cc.estado,
                    v.numero_comprobante, v.total AS importe_original,
                    c.cliente_id, c.nombres AS cliente,
                    c.tipo_documento, c.numero_documento,
                    COALESCE(p.total_pagado, 0) AS total_pagado,
                    (v.total - COALESCE(p.total_pagado, 0)) AS saldo_pendiente
             FROM cuentas_por_cobrar cc
             INNER JOIN ventas v ON v.venta_id = cc.venta_id
             INNER JOIN clientes c ON c.cliente_id = v.cliente_id
             LEFT JOIN (
                 SELECT cuenta_cobrar_id, SUM(monto) AS total_pagado
                 FROM pagos_cobrar
                 GROUP BY cuenta_cobrar_id
             ) p ON p.cuenta_cobrar_id = cc.cuenta_cobrar_id
             WHERE cc.cuenta_cobrar_id = :cuenta_cobrar_id
               AND v.empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'cuenta_cobrar_id' => $accountId,
            'empresa_id' => $empresaId,
        ]);
        $account = $statement->fetch();

        if ($account === false) {
            return null;
        }

        $statement = $this->connection->prepare(
            'SELECT pago_cobrar_id, fecha_pago, monto, metodo_pago
             FROM pagos_cobrar
             WHERE cuenta_cobrar_id = :cuenta_cobrar_id
             ORDER BY fecha_pago DESC, pago_cobrar_id DESC'
        );
        $statement->execute(['cuenta_cobrar_id' => $accountId]);
        $account['pagos'] = $statement->fetchAll();
        $account['estado_calculado'] = $this->calculateStatus($account);

        return $account;
    }

    public function getIncomeCategories(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT categoria_id, nombre
             FROM categorias
             WHERE empresa_id = :empresa_id
               AND tipo = "ingreso"
             ORDER BY nombre, categoria_id'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }

    public function registerPayment(array $data): int
    {
        $this->validatePaymentData($data);

        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'SELECT cc.cuenta_cobrar_id, cc.estado, cc.fecha_vencimiento,
                        v.venta_id, v.empresa_id, v.total,
                        v.numero_comprobante
                 FROM cuentas_por_cobrar cc
                 INNER JOIN ventas v ON v.venta_id = cc.venta_id
                 WHERE cc.cuenta_cobrar_id = :cuenta_cobrar_id
                   AND v.empresa_id = :empresa_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([
                'cuenta_cobrar_id' => $data['cuenta_cobrar_id'],
                'empresa_id' => $data['empresa_id'],
            ]);
            $account = $statement->fetch();

            if ($account === false) {
                throw new RuntimeException(
                    'La cuenta por cobrar no existe para la empresa indicada.'
                );
            }

            if (
                $account['estado'] === 'pagada'
                || $account['estado'] === 'cancelada'
            ) {
                throw new RuntimeException(
                    'No se pueden registrar pagos en una cuenta pagada o cancelada.'
                );
            }

            $statement = $this->connection->prepare(
                'SELECT COALESCE(SUM(monto), 0) AS total_pagado
                 FROM pagos_cobrar
                 WHERE cuenta_cobrar_id = :cuenta_cobrar_id'
            );
            $statement->execute([
                'cuenta_cobrar_id' => $data['cuenta_cobrar_id'],
            ]);
            $paymentSummary = $statement->fetch();
            $paid = round((float) $paymentSummary['total_pagado'], 2);
            $balance = round((float) $account['total'] - $paid, 2);

            if ($data['monto'] > $balance) {
                throw new RuntimeException(
                    'El importe del pago supera el saldo pendiente.'
                );
            }

            $statement = $this->connection->prepare(
                'SELECT pago_cobrar_id
                 FROM pagos_cobrar
                 WHERE cuenta_cobrar_id = :cuenta_cobrar_id
                   AND fecha_pago = :fecha_pago
                   AND monto = :monto
                   AND COALESCE(metodo_pago, "") = COALESCE(:metodo_pago, "")
                 LIMIT 1'
            );
            $statement->execute([
                'cuenta_cobrar_id' => $data['cuenta_cobrar_id'],
                'fecha_pago' => $data['fecha_pago'],
                'monto' => $data['monto'],
                'metodo_pago' => $data['metodo_pago'],
            ]);

            if ($statement->fetch() !== false) {
                throw new RuntimeException(
                    'Este pago ya fue registrado.'
                );
            }

            $statement = $this->connection->prepare(
                'SELECT categoria_id
                 FROM categorias
                 WHERE categoria_id = :categoria_id
                   AND empresa_id = :empresa_id
                   AND tipo = "ingreso"
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([
                'categoria_id' => $data['categoria_id'],
                'empresa_id' => $data['empresa_id'],
            ]);

            if ($statement->fetch() === false) {
                throw new RuntimeException(
                    'La categoría no existe o no corresponde a un ingreso '
                    . 'de la empresa indicada.'
                );
            }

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
                'tipo' => 'ingreso',
                'descripcion' => $data['descripcion'],
                'monto' => $data['monto'],
                'fecha' => $data['fecha_pago'],
                'metodo_pago' => $data['metodo_pago'],
            ]);
            $movementId = (int) $this->connection->lastInsertId();

            $statement = $this->connection->prepare(
                'INSERT INTO pagos_cobrar
                    (cuenta_cobrar_id, movimiento_id, fecha_pago, monto, metodo_pago)
                 VALUES
                    (:cuenta_cobrar_id, :movimiento_id, :fecha_pago, :monto, :metodo_pago)'
            );
            $statement->execute([
                'cuenta_cobrar_id' => $data['cuenta_cobrar_id'],
                'movimiento_id' => $movementId,
                'fecha_pago' => $data['fecha_pago'],
                'monto' => $data['monto'],
                'metodo_pago' => $data['metodo_pago'],
            ]);

            $remainingBalance = round($balance - $data['monto'], 2);
            $status = $remainingBalance <= 0 ? 'pagada' : 'parcial';

            $statement = $this->connection->prepare(
                'UPDATE cuentas_por_cobrar
                 SET estado = :estado
                 WHERE cuenta_cobrar_id = :cuenta_cobrar_id'
            );
            $statement->execute([
                'estado' => $status,
                'cuenta_cobrar_id' => $data['cuenta_cobrar_id'],
            ]);

            $this->connection->commit();

            return $movementId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    private function calculateStatus(array $account): string
    {
        $balance = round((float) $account['saldo_pendiente'], 2);
        $paid = round((float) $account['total_pagado'], 2);

        if ($balance <= 0) {
            return 'pagada';
        }

        if (
            $account['fecha_vencimiento'] !== null
            && $account['fecha_vencimiento'] < (new DateTimeImmutable('today'))->format('Y-m-d')
        ) {
            return 'vencida';
        }

        return $paid > 0 ? 'parcial' : 'pendiente';
    }

    private function validatePaymentData(array $data): void
    {
        $requiredFields = [
            'empresa_id',
            'usuario_id',
            'cuenta_cobrar_id',
            'categoria_id',
            'fecha_pago',
            'monto',
            'metodo_pago',
            'descripcion',
        ];
        $allowedFields = $requiredFields;

        if (
            array_diff(array_keys($data), $allowedFields) !== []
            || array_diff($requiredFields, array_keys($data)) !== []
        ) {
            throw new InvalidArgumentException(
                'Los datos del pago no coinciden con los campos permitidos.'
            );
        }

        foreach (
            ['empresa_id', 'usuario_id', 'cuenta_cobrar_id', 'categoria_id']
            as $field
        ) {
            if (!is_int($data[$field]) || $data[$field] <= 0) {
                throw new InvalidArgumentException(
                    "El campo {$field} debe ser un entero positivo."
                );
            }
        }

        if (
            !is_string($data['fecha_pago'])
            || !$this->isValidDate($data['fecha_pago'])
        ) {
            throw new InvalidArgumentException('La fecha de pago no es válida.');
        }

        if (
            (!is_int($data['monto']) && !is_float($data['monto']))
            || !is_finite((float) $data['monto'])
            || round((float) $data['monto'], 2) <= 0
        ) {
            throw new InvalidArgumentException(
                'El importe del pago debe ser mayor que cero.'
            );
        }

        if (
            !is_string($data['metodo_pago'])
            || trim($data['metodo_pago']) === ''
            || mb_strlen(trim($data['metodo_pago']), 'UTF-8') > 50
        ) {
            throw new InvalidArgumentException(
                'El método de pago no es válido.'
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
    }

    private function isValidDate(string $date): bool
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsedDate !== false
            && $parsedDate->format('Y-m-d') === $date
            && DateTimeImmutable::getLastErrors() === false;
    }
}
