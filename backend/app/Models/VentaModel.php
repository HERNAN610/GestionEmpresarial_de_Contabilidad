<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class VentaModel
{
    private const TAX_RATE = 0.18;

    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $empresaId): array
    {
        $statement = $this->connection->prepare(
            'SELECT v.venta_id, v.empresa_id, v.cliente_id, v.usuario_id,
                    v.numero_comprobante, v.fecha_venta, v.subtotal, v.impuesto,
                    v.total, v.estado, c.nombres AS cliente,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    cc.cuenta_cobrar_id, cc.fecha_emision, cc.fecha_vencimiento,
                    cc.estado AS estado_cuenta_cobrar
             FROM ventas v
             INNER JOIN clientes c ON c.cliente_id = v.cliente_id
             INNER JOIN usuarios u ON u.usuario_id = v.usuario_id
             LEFT JOIN cuentas_por_cobrar cc ON cc.venta_id = v.venta_id
             WHERE v.empresa_id = :empresa_id
             ORDER BY v.fecha_venta DESC, v.venta_id DESC'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }

    public function getById(int $ventaId, int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT v.venta_id, v.empresa_id, v.cliente_id, v.usuario_id,
                    v.numero_comprobante, v.fecha_venta, v.subtotal, v.impuesto,
                    v.total, v.estado, c.nombres AS cliente,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    cc.cuenta_cobrar_id, cc.fecha_emision, cc.fecha_vencimiento,
                    cc.estado AS estado_cuenta_cobrar
             FROM ventas v
             INNER JOIN clientes c ON c.cliente_id = v.cliente_id
             INNER JOIN usuarios u ON u.usuario_id = v.usuario_id
             LEFT JOIN cuentas_por_cobrar cc ON cc.venta_id = v.venta_id
             WHERE v.venta_id = :venta_id
               AND v.empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'venta_id' => $ventaId,
            'empresa_id' => $empresaId,
        ]);
        $sale = $statement->fetch();

        if ($sale === false) {
            return null;
        }

        $statement = $this->connection->prepare(
            'SELECT dv.detalle_venta_id, dv.producto_id, dv.cantidad,
                    dv.precio_unitario, dv.subtotal, p.nombre AS producto
             FROM detalle_ventas dv
             INNER JOIN productos p ON p.producto_id = dv.producto_id
             WHERE dv.venta_id = :venta_id
             ORDER BY dv.detalle_venta_id'
        );
        $statement->execute(['venta_id' => $ventaId]);
        $sale['detalles'] = $statement->fetchAll();

        return $sale;
    }

    public function create(array $data): int
    {
        $this->validateData($data);

        $this->connection->beginTransaction();

        try {
            $this->validateClient($data['empresa_id'], $data['cliente_id']);
            $this->validateUser($data['empresa_id'], $data['usuario_id']);
            $numeroComprobante = $this->generateSaleNumber($data['empresa_id']);

            $products = $this->validateAndLockProducts(
                $data['empresa_id'],
                $data['detalles']
            );

            $subtotal = 0.0;
            $detailsToInsert = [];

            foreach ($data['detalles'] as $detail) {
                $productId = $detail['producto_id'];
                $quantity = $detail['cantidad'];
                $unitPrice = $products[$productId]['precio_venta'];
                $detailSubtotal = round($unitPrice * $quantity, 2);

                $subtotal += $detailSubtotal;
                $detailsToInsert[] = [
                    'producto_id' => $productId,
                    'cantidad' => $quantity,
                    'precio_unitario' => $unitPrice,
                    'subtotal' => $detailSubtotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $tax = round($subtotal * self::TAX_RATE, 2);
            $total = round($subtotal + $tax, 2);

            $statement = $this->connection->prepare(
                'INSERT INTO ventas
                    (empresa_id, cliente_id, usuario_id, numero_comprobante,
                     fecha_venta, subtotal, impuesto, total, estado)
                 VALUES
                    (:empresa_id, :cliente_id, :usuario_id, :numero_comprobante,
                     :fecha_venta, :subtotal, :impuesto, :total, :estado)'
            );
            $statement->execute([
                'empresa_id' => $data['empresa_id'],
                'cliente_id' => $data['cliente_id'],
                'usuario_id' => $data['usuario_id'],
                'numero_comprobante' => $numeroComprobante,
                'fecha_venta' => $data['fecha_venta'],
                'subtotal' => $subtotal,
                'impuesto' => $tax,
                'total' => $total,
                'estado' => 'registrada',
            ]);
            $saleId = (int) $this->connection->lastInsertId();

            $statement = $this->connection->prepare(
                'INSERT INTO detalle_ventas
                    (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES
                    (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)'
            );

            foreach ($detailsToInsert as $detail) {
                $statement->execute([
                    'venta_id' => $saleId,
                    'producto_id' => $detail['producto_id'],
                    'cantidad' => $detail['cantidad'],
                    'precio_unitario' => $detail['precio_unitario'],
                    'subtotal' => $detail['subtotal'],
                ]);
            }

            if ($data['tipo_pago'] === 'credito') {
                $statement = $this->connection->prepare(
                    'INSERT INTO cuentas_por_cobrar
                        (venta_id, fecha_emision, fecha_vencimiento, estado)
                     VALUES
                        (:venta_id, :fecha_emision, :fecha_vencimiento, :estado)'
                );
                $statement->execute([
                    'venta_id' => $saleId,
                    'fecha_emision' => $data['fecha_venta'],
                    'fecha_vencimiento' => $data['fecha_vencimiento'],
                    'estado' => 'pendiente',
                ]);
            }

            $this->decreaseStock($data['empresa_id'], $products);

            $this->connection->commit();

            return $saleId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    private function validateData(array $data): void
    {
        $requiredFields = [
            'empresa_id',
            'cliente_id',
            'usuario_id',
            'fecha_venta',
            'tipo_pago',
            'detalles',
        ];
        $allowedFields = array_merge($requiredFields, ['fecha_vencimiento', 'estado']);

        if (
            array_diff(array_keys($data), $allowedFields) !== []
            || array_diff($requiredFields, array_keys($data)) !== []
        ) {
            throw new InvalidArgumentException(
                'Los datos de venta no coinciden con los campos permitidos.'
            );
        }

        foreach (['empresa_id', 'cliente_id', 'usuario_id'] as $field) {
            if (!is_int($data[$field]) || $data[$field] <= 0) {
                throw new InvalidArgumentException("El campo {$field} debe ser un entero positivo.");
            }
        }

        if (!is_string($data['fecha_venta']) || !$this->isValidDate($data['fecha_venta'])) {
            throw new InvalidArgumentException('La fecha de venta no es válida.');
        }

        if (!is_string($data['tipo_pago']) || !in_array($data['tipo_pago'], ['contado', 'credito'], true)) {
            throw new InvalidArgumentException('El tipo de pago debe ser contado o credito.');
        }

        if ($data['tipo_pago'] === 'credito') {
            if (
                !isset($data['fecha_vencimiento'])
                || !is_string($data['fecha_vencimiento'])
                || !$this->isValidDate($data['fecha_vencimiento'])
            ) {
                throw new InvalidArgumentException(
                    'La fecha de vencimiento es obligatoria para ventas al crédito.'
                );
            }

            if ($data['fecha_vencimiento'] < $data['fecha_venta']) {
                throw new InvalidArgumentException(
                    'La fecha de vencimiento no puede ser anterior a la fecha de venta.'
                );
            }
        } elseif (array_key_exists('fecha_vencimiento', $data)) {
            throw new InvalidArgumentException(
                'La fecha de vencimiento solo aplica a ventas al crédito.'
            );
        }

        if (isset($data['estado']) && $data['estado'] !== 'registrada') {
            throw new InvalidArgumentException('El estado inicial de la venta debe ser registrada.');
        }

        if (!is_array($data['detalles']) || $data['detalles'] === []) {
            throw new InvalidArgumentException('La venta debe incluir al menos un detalle.');
        }

        foreach ($data['detalles'] as $detail) {
            if (
                !is_array($detail)
                || array_diff(array_keys($detail), ['producto_id', 'cantidad']) !== []
                || array_diff(['producto_id', 'cantidad'], array_keys($detail)) !== []
                || !is_int($detail['producto_id'])
                || $detail['producto_id'] <= 0
                || !is_int($detail['cantidad'])
                || $detail['cantidad'] <= 0
            ) {
                throw new InvalidArgumentException(
                    'Cada detalle debe incluir un producto_id y una cantidad enteros positivos.'
                );
            }
        }
    }

    private function validateClient(int $empresaId, int $clientId): void
    {
        $statement = $this->connection->prepare(
            'SELECT cliente_id
             FROM clientes
             WHERE cliente_id = :cliente_id
               AND empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'cliente_id' => $clientId,
            'empresa_id' => $empresaId,
        ]);

        if ($statement->fetch() === false) {
            throw new RuntimeException('El cliente no existe para la empresa indicada.');
        }
    }

    private function generateSaleNumber(int $empresaId): string
    {
        $statement = $this->connection->prepare(
            'SELECT empresa_id
             FROM empresas
             WHERE empresa_id = :empresa_id
             FOR UPDATE'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        if ($statement->fetch() === false) {
            throw new RuntimeException('La empresa indicada no existe.');
        }

        $statement = $this->connection->prepare(
            'SELECT COALESCE(
                        MAX(CAST(SUBSTRING(numero_comprobante, 4) AS UNSIGNED)),
                        0
                    ) AS ultimo_numero
             FROM ventas
             WHERE empresa_id = :empresa_id
               AND numero_comprobante REGEXP "^BV-[0-9]+$"'
        );
        $statement->execute(['empresa_id' => $empresaId]);
        $result = $statement->fetch();
        $nextNumber = ((int) ($result['ultimo_numero'] ?? 0)) + 1;

        return sprintf('BV-%04d', $nextNumber);
    }

    private function validateUser(int $empresaId, int $userId): void
    {
        $statement = $this->connection->prepare(
            'SELECT usuario_id
             FROM usuarios
             WHERE usuario_id = :usuario_id
               AND empresa_id = :empresa_id
               AND estado = "activo"
             LIMIT 1'
        );
        $statement->execute([
            'usuario_id' => $userId,
            'empresa_id' => $empresaId,
        ]);

        if ($statement->fetch() === false) {
            throw new RuntimeException('El usuario no existe o no está activo para la empresa indicada.');
        }
    }

    private function validateAndLockProducts(int $empresaId, array $details): array
    {
        $quantities = [];

        foreach ($details as $detail) {
            $productId = $detail['producto_id'];
            $quantities[$productId] = ($quantities[$productId] ?? 0) + $detail['cantidad'];
        }

        $products = [];
        $statement = $this->connection->prepare(
            'SELECT producto_id, precio_venta, stock
             FROM productos
             WHERE producto_id = :producto_id
               AND empresa_id = :empresa_id
               AND estado = "activo"
             LIMIT 1
             FOR UPDATE'
        );

        foreach ($quantities as $productId => $quantity) {
            $statement->execute([
                'producto_id' => $productId,
                'empresa_id' => $empresaId,
            ]);
            $product = $statement->fetch();

            if ($product === false) {
                throw new RuntimeException(
                    "El producto {$productId} no existe o no está activo para la empresa indicada."
                );
            }

            if ($product['precio_venta'] === null || (float) $product['precio_venta'] <= 0) {
                throw new RuntimeException(
                    "El producto {$productId} no tiene un precio de venta válido."
                );
            }

            if ((int) $product['stock'] < $quantity) {
                throw new RuntimeException(
                    "Stock insuficiente para el producto {$productId}."
                );
            }

            $products[$productId] = [
                'precio_venta' => round((float) $product['precio_venta'], 2),
                'cantidad' => $quantity,
            ];
        }

        return $products;
    }

    private function decreaseStock(int $empresaId, array $products): void
    {
        $statement = $this->connection->prepare(
            'UPDATE productos
             SET stock = stock - :cantidad
             WHERE producto_id = :producto_id
               AND empresa_id = :empresa_id
               AND estado = "activo"
               AND stock >= :stock_requerido'
        );

        foreach ($products as $productId => $product) {
            $statement->execute([
                'cantidad' => $product['cantidad'],
                'producto_id' => $productId,
                'empresa_id' => $empresaId,
                'stock_requerido' => $product['cantidad'],
            ]);

            if ($statement->rowCount() !== 1) {
                throw new RuntimeException(
                    "No fue posible descontar el stock del producto {$productId}."
                );
            }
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
