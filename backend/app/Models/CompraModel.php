<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class CompraModel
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
            'SELECT c.compra_id, c.empresa_id, c.proveedor_id, c.usuario_id,
                    c.numero_comprobante, c.fecha_compra, c.subtotal, c.impuesto,
                    c.total, c.estado, p.razon_social AS proveedor,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    cp.cuenta_pagar_id, cp.fecha_emision, cp.fecha_vencimiento,
                    cp.estado AS estado_cuenta_pagar
             FROM compras c
             INNER JOIN proveedores p ON p.proveedor_id = c.proveedor_id
             INNER JOIN usuarios u ON u.usuario_id = c.usuario_id
             LEFT JOIN cuentas_por_pagar cp ON cp.compra_id = c.compra_id
             WHERE c.empresa_id = :empresa_id
             ORDER BY c.fecha_compra DESC, c.compra_id DESC'
        );
        $statement->execute(['empresa_id' => $empresaId]);

        return $statement->fetchAll();
    }

    public function getById(int $compraId, int $empresaId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT c.compra_id, c.empresa_id, c.proveedor_id, c.usuario_id,
                    c.numero_comprobante, c.fecha_compra, c.subtotal, c.impuesto,
                    c.total, c.estado, p.razon_social AS proveedor,
                    CONCAT(u.nombres, " ", COALESCE(u.apellidos, "")) AS usuario,
                    cp.cuenta_pagar_id, cp.fecha_emision, cp.fecha_vencimiento,
                    cp.estado AS estado_cuenta_pagar
             FROM compras c
             INNER JOIN proveedores p ON p.proveedor_id = c.proveedor_id
             INNER JOIN usuarios u ON u.usuario_id = c.usuario_id
             LEFT JOIN cuentas_por_pagar cp ON cp.compra_id = c.compra_id
             WHERE c.compra_id = :compra_id
               AND c.empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'compra_id' => $compraId,
            'empresa_id' => $empresaId,
        ]);
        $purchase = $statement->fetch();

        if ($purchase === false) {
            return null;
        }

        $statement = $this->connection->prepare(
            'SELECT dc.detalle_compra_id, dc.producto_id, dc.cantidad,
                    dc.precio_unitario, dc.subtotal, p.nombre AS producto
             FROM detalle_compras dc
             INNER JOIN productos p ON p.producto_id = dc.producto_id
             WHERE dc.compra_id = :compra_id
             ORDER BY dc.detalle_compra_id'
        );
        $statement->execute(['compra_id' => $compraId]);
        $purchase['detalles'] = $statement->fetchAll();

        return $purchase;
    }

    public function create(array $data): int
    {
        $this->validateData($data);

        $this->connection->beginTransaction();

        try {
            $this->validateSupplier($data['empresa_id'], $data['proveedor_id']);
            $this->validateUser($data['empresa_id'], $data['usuario_id']);
            $numeroComprobante = $this->generatePurchaseNumber($data['empresa_id']);
            $products = $this->validateAndLockProducts(
                $data['empresa_id'],
                $data['detalles']
            );

            $subtotal = 0.0;
            $detailsToInsert = [];

            foreach ($data['detalles'] as $detail) {
                $productId = $detail['producto_id'];
                $quantity = $detail['cantidad'];
                $unitPrice = $products[$productId]['precio_compra'];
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
                'INSERT INTO compras
                    (empresa_id, proveedor_id, usuario_id, numero_comprobante,
                     fecha_compra, subtotal, impuesto, total, estado)
                 VALUES
                    (:empresa_id, :proveedor_id, :usuario_id, :numero_comprobante,
                     :fecha_compra, :subtotal, :impuesto, :total, :estado)'
            );
            $statement->execute([
                'empresa_id' => $data['empresa_id'],
                'proveedor_id' => $data['proveedor_id'],
                'usuario_id' => $data['usuario_id'],
                'numero_comprobante' => $numeroComprobante,
                'fecha_compra' => $data['fecha_compra'],
                'subtotal' => $subtotal,
                'impuesto' => $tax,
                'total' => $total,
                'estado' => 'registrada',
            ]);
            $purchaseId = (int) $this->connection->lastInsertId();

            $statement = $this->connection->prepare(
                'INSERT INTO detalle_compras
                    (compra_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES
                    (:compra_id, :producto_id, :cantidad, :precio_unitario, :subtotal)'
            );

            foreach ($detailsToInsert as $detail) {
                $statement->execute([
                    'compra_id' => $purchaseId,
                    'producto_id' => $detail['producto_id'],
                    'cantidad' => $detail['cantidad'],
                    'precio_unitario' => $detail['precio_unitario'],
                    'subtotal' => $detail['subtotal'],
                ]);
            }

            if ($data['tipo_pago'] === 'credito') {
                $statement = $this->connection->prepare(
                    'INSERT INTO cuentas_por_pagar
                        (compra_id, fecha_emision, fecha_vencimiento, estado)
                     VALUES
                        (:compra_id, :fecha_emision, :fecha_vencimiento, :estado)'
                );
                $statement->execute([
                    'compra_id' => $purchaseId,
                    'fecha_emision' => $data['fecha_compra'],
                    'fecha_vencimiento' => $data['fecha_vencimiento'],
                    'estado' => 'pendiente',
                ]);
            }

            $this->increaseStock($data['empresa_id'], $products);

            $this->connection->commit();

            return $purchaseId;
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
            'proveedor_id',
            'usuario_id',
            'fecha_compra',
            'tipo_pago',
            'detalles',
        ];
        $allowedFields = array_merge($requiredFields, ['fecha_vencimiento', 'estado']);

        if (
            array_diff(array_keys($data), $allowedFields) !== []
            || array_diff($requiredFields, array_keys($data)) !== []
        ) {
            throw new InvalidArgumentException(
                'Los datos de compra no coinciden con los campos permitidos.'
            );
        }

        foreach (['empresa_id', 'proveedor_id', 'usuario_id'] as $field) {
            if (!is_int($data[$field]) || $data[$field] <= 0) {
                throw new InvalidArgumentException(
                    "El campo {$field} debe ser un entero positivo."
                );
            }
        }

        if (
            !is_string($data['fecha_compra'])
            || !$this->isValidDate($data['fecha_compra'])
        ) {
            throw new InvalidArgumentException('La fecha de compra no es válida.');
        }

        if (
            !is_string($data['tipo_pago'])
            || !in_array($data['tipo_pago'], ['contado', 'credito'], true)
        ) {
            throw new InvalidArgumentException(
                'El tipo de pago debe ser contado o credito.'
            );
        }

        if ($data['tipo_pago'] === 'credito') {
            if (
                !isset($data['fecha_vencimiento'])
                || !is_string($data['fecha_vencimiento'])
                || !$this->isValidDate($data['fecha_vencimiento'])
            ) {
                throw new InvalidArgumentException(
                    'La fecha de vencimiento es obligatoria para compras al crédito.'
                );
            }

            if ($data['fecha_vencimiento'] < $data['fecha_compra']) {
                throw new InvalidArgumentException(
                    'La fecha de vencimiento no puede ser anterior a la fecha de compra.'
                );
            }
        } elseif (array_key_exists('fecha_vencimiento', $data)) {
            throw new InvalidArgumentException(
                'La fecha de vencimiento solo aplica a compras al crédito.'
            );
        }

        if (isset($data['estado']) && $data['estado'] !== 'registrada') {
            throw new InvalidArgumentException(
                'El estado inicial de la compra debe ser registrada.'
            );
        }

        if (!is_array($data['detalles']) || $data['detalles'] === []) {
            throw new InvalidArgumentException(
                'La compra debe incluir al menos un detalle.'
            );
        }

        $productIds = [];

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

            if (isset($productIds[$detail['producto_id']])) {
                throw new InvalidArgumentException(
                    'No se puede agregar el mismo producto más de una vez.'
                );
            }

            $productIds[$detail['producto_id']] = true;
        }
    }

    private function validateSupplier(int $empresaId, int $supplierId): void
    {
        $statement = $this->connection->prepare(
            'SELECT proveedor_id
             FROM proveedores
             WHERE proveedor_id = :proveedor_id
               AND empresa_id = :empresa_id
             LIMIT 1'
        );
        $statement->execute([
            'proveedor_id' => $supplierId,
            'empresa_id' => $empresaId,
        ]);

        if ($statement->fetch() === false) {
            throw new RuntimeException(
                'El proveedor no existe para la empresa indicada.'
            );
        }
    }

    private function generatePurchaseNumber(int $empresaId): string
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
             FROM compras
             WHERE empresa_id = :empresa_id
               AND numero_comprobante REGEXP "^FC-[0-9]+$"'
        );
        $statement->execute(['empresa_id' => $empresaId]);
        $result = $statement->fetch();
        $nextNumber = ((int) ($result['ultimo_numero'] ?? 0)) + 1;

        return sprintf('FC-%04d', $nextNumber);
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
            throw new RuntimeException(
                'El usuario no existe o no está activo para la empresa indicada.'
            );
        }
    }

    private function validateAndLockProducts(int $empresaId, array $details): array
    {
        $quantities = [];

        foreach ($details as $detail) {
            $productId = $detail['producto_id'];
            $quantities[$productId] =
                ($quantities[$productId] ?? 0) + $detail['cantidad'];
        }

        $products = [];
        $statement = $this->connection->prepare(
            'SELECT producto_id, precio_compra, stock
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
                    "El producto {$productId} no existe o no está activo "
                    . 'para la empresa indicada.'
                );
            }

            if (
                $product['precio_compra'] === null
                || (float) $product['precio_compra'] <= 0
            ) {
                throw new RuntimeException(
                    "El producto {$productId} no tiene un precio de compra válido."
                );
            }

            $products[$productId] = [
                'precio_compra' => round((float) $product['precio_compra'], 2),
                'cantidad' => $quantity,
            ];
        }

        return $products;
    }

    private function increaseStock(int $empresaId, array $products): void
    {
        $statement = $this->connection->prepare(
            'UPDATE productos
             SET stock = stock + :cantidad
             WHERE producto_id = :producto_id
               AND empresa_id = :empresa_id
               AND estado = "activo"'
        );

        foreach ($products as $productId => $product) {
            $statement->execute([
                'cantidad' => $product['cantidad'],
                'producto_id' => $productId,
                'empresa_id' => $empresaId,
            ]);

            if ($statement->rowCount() !== 1) {
                throw new RuntimeException(
                    "No fue posible actualizar el stock del producto {$productId}."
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
