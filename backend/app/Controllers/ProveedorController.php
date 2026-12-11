<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\ProveedorModel;
use DateTimeImmutable;
use JsonException;
use PDOException;
use stdClass;

final class ProveedorController extends Controller
{
    public function index(): void
    {
        if (!AuthMiddleware::requireModuleAccess('proveedores')) {
            return;
        }

        try {
            $proveedores = (new ProveedorModel(Database::getConnection()))->getAll();
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de proveedores: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['proveedores' => $proveedores], 'Proveedores obtenidos correctamente.');
    }

    public function store(): void
    {
        if (!AuthMiddleware::requireWriteAccess('proveedores')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateSupplierData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ProveedorModel(Database::getConnection());
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $proveedorId = $model->create($data);
            $proveedor = $model->getById($proveedorId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo registrar el proveedor',
                'El registro del proveedor entra en conflicto con datos existentes.',
                'No se pudo completar el registro en la base de datos.'
            );
            return;
        }

        if ($proveedor === null) {
            Logger::error('El proveedor registrado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del proveedor.', 500);
            return;
        }

        $this->success(['proveedor' => $proveedor], 'Proveedor registrado correctamente.', 201);
    }

    public function update(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('proveedores')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $proveedorId = $this->parseId($id);
        if ($proveedorId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateSupplierData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ProveedorModel(Database::getConnection());
            if ($model->getById($proveedorId) === null) {
                $this->error('No se encontró el proveedor solicitado.', 404);
                return;
            }
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $model->update($proveedorId, $data);
            $proveedor = $model->getById($proveedorId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo actualizar el proveedor',
                'La actualización entra en conflicto con datos existentes.',
                'No se pudo completar la actualización en la base de datos.'
            );
            return;
        }

        if ($proveedor === null) {
            $this->error('No se encontró el proveedor solicitado.', 404);
            return;
        }

        $this->success(['proveedor' => $proveedor], 'Proveedor actualizado correctamente.');
    }

    public function destroy(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('proveedores')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $proveedorId = $this->parseId($id);
        if ($proveedorId === null) {
            return;
        }

        try {
            $model = new ProveedorModel(Database::getConnection());
            if ($model->getById($proveedorId) === null) {
                $this->error('No se encontró el proveedor solicitado.', 404);
                return;
            }

            if ($model->hasPurchases($proveedorId)) {
                $this->error('No se puede eliminar este proveedor porque tiene compras asociadas.', 409);
                return;
            }

            $deleted = $model->delete($proveedorId);
        } catch (PDOException $exception) {
            $this->databaseError(
                $exception,
                'No se pudo eliminar el proveedor',
                'No se puede eliminar este proveedor porque tiene compras asociadas.',
                'No se pudo completar la eliminación en la base de datos.'
            );
            return;
        }

        if (!$deleted) {
            $this->error('No se encontró el proveedor solicitado.', 404);
            return;
        }

        $this->success(['proveedor_id' => $proveedorId], 'Proveedor eliminado correctamente.');
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('El identificador del proveedor no es válido.', 400);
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

    private function validateSupplierData(array $input): ?array
    {
        $allowedFields = [
            'empresa_id',
            'ruc',
            'razon_social',
            'telefono',
            'correo',
            'direccion',
            'fecha_registro',
        ];
        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $empresaId = filter_var(
            $input['empresa_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($empresaId === false) {
            $this->error('La empresa es obligatoria y debe ser válida.', 422);
            return null;
        }

        $razonSocial = $input['razon_social'] ?? null;
        if (!is_string($razonSocial) || trim($razonSocial) === '') {
            $this->error('La razón social del proveedor es obligatoria.', 422);
            return null;
        }
        $razonSocial = trim($razonSocial);
        if (mb_strlen($razonSocial, 'UTF-8') > 150) {
            $this->error('La razón social no puede superar 150 caracteres.', 422);
            return null;
        }

        $data = [
            'empresa_id' => $empresaId,
            'razon_social' => $razonSocial,
        ];
        $optionalFields = [
            'ruc' => 11,
            'telefono' => 20,
            'correo' => 100,
            'direccion' => 200,
        ];

        foreach ($optionalFields as $field => $maxLength) {
            $value = $input[$field] ?? null;
            if ($value !== null && !is_string($value)) {
                $this->error('El campo ' . $field . ' debe ser texto.', 422);
                return null;
            }

            $value = $value === null ? null : trim($value);
            if ($value === '') {
                $value = null;
            }
            if ($value !== null && mb_strlen($value, 'UTF-8') > $maxLength) {
                $this->error('El campo ' . $field . ' supera su longitud máxima.', 422);
                return null;
            }
            if ($field === 'correo' && $value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $this->error('El correo no tiene un formato válido.', 422);
                return null;
            }

            $data[$field] = $value;
        }

        $fechaRegistro = $input['fecha_registro'] ?? null;
        if ($fechaRegistro !== null && !is_string($fechaRegistro)) {
            $this->error('La fecha de registro debe tener el formato AAAA-MM-DD.', 422);
            return null;
        }
        $fechaRegistro = $fechaRegistro === null ? null : trim($fechaRegistro);
        if ($fechaRegistro === '') {
            $fechaRegistro = null;
        }
        if ($fechaRegistro !== null) {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaRegistro);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $parsedDate === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $parsedDate->format('Y-m-d') !== $fechaRegistro
            ) {
                $this->error('La fecha de registro no es válida.', 422);
                return null;
            }
        }
        $data['fecha_registro'] = $fechaRegistro;

        return $data;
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
