<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\ProductoModel;
use JsonException;
use PDOException;
use stdClass;

final class ProductoController extends Controller
{
    public function index(): void
    {
        if (!AuthMiddleware::requireModuleAccess('productos')) {
            return;
        }

        try {
            $productos = (new ProductoModel(Database::getConnection()))->getAll();
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de productos: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['productos' => $productos], 'Productos obtenidos correctamente.');
    }

    public function store(): void
    {
        if (!AuthMiddleware::requireWriteAccess('productos')) {
            return;
        }

        if (!$this->validateCsrf()) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateProductData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ProductoModel(Database::getConnection());
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $productoId = $model->create($data);
            $producto = $model->getById($productoId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo registrar el producto',
                'El registro del producto entra en conflicto con datos existentes.',
                'No se pudo completar el registro en la base de datos.'
            );
            return;
        }

        if ($producto === null) {
            Logger::error('El producto registrado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del producto.', 500);
            return;
        }

        $this->success(['producto' => $producto], 'Producto registrado correctamente.', 201);
    }

    public function update(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('productos')) {
            return;
        }

        if (!$this->validateCsrf()) {
            return;
        }

        $productoId = $this->parseId($id);
        if ($productoId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateProductData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ProductoModel(Database::getConnection());
            if ($model->getById($productoId) === null) {
                $this->error('No se encontró el producto solicitado.', 404);
                return;
            }
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $model->update($productoId, $data);
            $producto = $model->getById($productoId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo actualizar el producto',
                'La actualización entra en conflicto con datos existentes.',
                'No se pudo completar la actualización en la base de datos.'
            );
            return;
        }

        if ($producto === null) {
            $this->error('No se encontró el producto solicitado.', 404);
            return;
        }

        $this->success(['producto' => $producto], 'Producto actualizado correctamente.');
    }

    public function destroy(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('productos')) {
            return;
        }

        if (!$this->validateCsrf()) {
            return;
        }

        $productoId = $this->parseId($id);
        if ($productoId === null) {
            return;
        }

        try {
            $model = new ProductoModel(Database::getConnection());
            if ($model->getById($productoId) === null) {
                $this->error('No se encontró el producto solicitado.', 404);
                return;
            }

            if ($model->hasPurchases($productoId) || $model->hasSales($productoId)) {
                $this->error(
                    'No se puede eliminar este producto porque tiene compras o ventas relacionadas.',
                    409
                );
                return;
            }

            $deleted = $model->delete($productoId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo eliminar el producto',
                'No se puede eliminar este producto porque tiene operaciones relacionadas.',
                'No se pudo completar la eliminación en la base de datos.'
            );
            return;
        }

        if (!$deleted) {
            $this->error('No se encontró el producto solicitado.', 404);
            return;
        }

        $this->success(['producto_id' => $productoId], 'Producto eliminado correctamente.');
    }

    private function validateCsrf(): bool
    {
        if (SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            return true;
        }

        $this->error('La solicitud no superó la validación CSRF.', 403);
        return false;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
        );

        if ($id === false) {
            $this->error('El identificador del producto no es válido.', 400);
            return null;
        }

        return $id;
    }

    private function readJsonInput(): ?array
    {
        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($contentType !== 'application/json') {
            $this->error('El cuerpo de la solicitud debe ser JSON.', 415);
            return null;
        }

        $body = file_get_contents('php://input');
        if ($body === false) {
            $this->error('No se pudo leer el cuerpo de la solicitud.', 400);
            return null;
        }

        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->error('El cuerpo de la solicitud no contiene JSON válido.', 400);
            return null;
        }

        if (!$decoded instanceof stdClass) {
            $this->error('El cuerpo JSON debe ser un objeto.', 400);
            return null;
        }

        return get_object_vars($decoded);
    }

    private function validateProductData(array $input): ?array
    {
        $allowedFields = [
            'empresa_id',
            'nombre',
            'descripcion',
            'precio_compra',
            'precio_venta',
            'stock',
            'estado',
        ];
        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $empresaId = filter_var(
            $input['empresa_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
        );
        if ($empresaId === false) {
            $this->error('La empresa es obligatoria y debe ser válida.', 422);
            return null;
        }

        $nombre = $input['nombre'] ?? null;
        if (!is_string($nombre) || trim($nombre) === '') {
            $this->error('El nombre del producto es obligatorio.', 422);
            return null;
        }
        $nombre = trim($nombre);
        if (mb_strlen($nombre, 'UTF-8') > 150) {
            $this->error('El nombre del producto no puede superar 150 caracteres.', 422);
            return null;
        }

        $descripcion = $input['descripcion'] ?? null;
        if ($descripcion !== null && !is_string($descripcion)) {
            $this->error('La descripción debe ser texto.', 422);
            return null;
        }
        $descripcion = $descripcion === null ? null : trim($descripcion);
        if ($descripcion === '') {
            $descripcion = null;
        }
        if ($descripcion !== null && strlen($descripcion) > 65535) {
            $this->error('La descripción supera el tamaño máximo permitido.', 422);
            return null;
        }

        $precioCompra = $this->parseOptionalDecimal($input['precio_compra'] ?? null, 'precio_compra');
        if ($precioCompra === false) {
            return null;
        }
        $precioVenta = $this->parseOptionalDecimal($input['precio_venta'] ?? null, 'precio_venta');
        if ($precioVenta === false) {
            return null;
        }

        $stock = $this->parseStock($input['stock'] ?? null);
        if ($stock === null) {
            return null;
        }

        $estado = $input['estado'] ?? null;
        if (!is_string($estado) || !in_array($estado, ['activo', 'inactivo'], true)) {
            $this->error('El estado debe ser "activo" o "inactivo".', 422);
            return null;
        }

        return [
            'empresa_id' => $empresaId,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio_compra' => $precioCompra,
            'precio_venta' => $precioVenta,
            'stock' => $stock,
            'estado' => $estado,
        ];
    }

    private function parseOptionalDecimal(mixed $value, string $field): string|null|false
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            $this->error('El campo ' . $field . ' debe ser un número no negativo con hasta 2 decimales.', 422);
            return false;
        }
        if (is_float($value) && !is_finite($value)) {
            $this->error('El campo ' . $field . ' no es válido.', 422);
            return false;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/\A\d+(?:\.\d{1,2})?\z/', $value) !== 1) {
            $this->error('El campo ' . $field . ' debe ser un número no negativo con hasta 2 decimales.', 422);
            return false;
        }

        $integerPart = explode('.', $value, 2)[0];
        if (strlen($integerPart) > 10) {
            $this->error('El campo ' . $field . ' excede el máximo permitido por la base de datos.', 422);
            return false;
        }

        return $value;
    }

    private function parseStock(mixed $value): ?int
    {
        if (is_int($value)) {
            $stock = $value;
        } elseif (is_string($value) && preg_match('/\A\d+\z/', trim($value)) === 1) {
            $normalized = ltrim(trim($value), '0');
            $normalized = $normalized === '' ? '0' : $normalized;
            if (
                strlen($normalized) > 10
                || (strlen($normalized) === 10 && strcmp($normalized, '2147483647') > 0)
            ) {
                $this->error('El stock debe ser un entero no negativo dentro del rango permitido.', 422);
                return null;
            }
            $stock = (int) $normalized;
        } else {
            $this->error('El stock debe ser un entero no negativo.', 422);
            return null;
        }

        if ($stock < 0 || $stock > 2147483647) {
            $this->error('El stock debe ser un entero no negativo dentro del rango permitido.', 422);
            return null;
        }

        return $stock;
    }

    private function databaseError(
        PDOException $exception,
        string $operation,
        string $conflictMessage,
        string $failureMessage
    ): void {
        Logger::error($operation . ': ' . $exception->getMessage());
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
        $this->error($status === 409 ? $conflictMessage : $failureMessage, $status);
    }
}
