<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\ClienteModel;
use JsonException;
use PDOException;
use stdClass;

final class ClienteController extends Controller
{
    public function index(): void
    {
        if (!AuthMiddleware::requireModuleAccess('clientes')) {
            return;
        }

        $estado = $_GET['estado'] ?? 'todos';
        if (!is_string($estado) || !in_array($estado, ['todos', 'activo', 'inactivo'], true)) {
            $this->error('El filtro de estado no es válido.', 422);
            return;
        }

        try {
            $clientes = (new ClienteModel(Database::getConnection()))->getAll($estado);
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de clientes: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['clientes' => $clientes], 'Clientes obtenidos correctamente.');
    }

    public function store(): void
    {
        if (!AuthMiddleware::requireWriteAccess('clientes')) {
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

        $data = $this->validateClientData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ClienteModel(Database::getConnection());
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $clienteId = $model->create($data);
            $cliente = $model->getById($clienteId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo registrar el cliente: ' . $exception->getMessage());
            $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
            $message = $status === 409
                ? 'El registro entra en conflicto con datos existentes.'
                : 'No se pudo completar el registro en la base de datos.';
            $this->error($message, $status);
            return;
        }

        if ($cliente === null) {
            Logger::error('El cliente registrado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del cliente.', 500);
            return;
        }

        $this->success(['cliente' => $cliente], 'Cliente registrado correctamente.', 201);
    }

    public function update(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('clientes')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $clienteId = $this->parseId($id);
        if ($clienteId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateClientData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new ClienteModel(Database::getConnection());
            if ($model->getById($clienteId) === null) {
                $this->error('No se encontró el cliente solicitado.', 404);
                return;
            }
            if (!$model->companyExists($data['empresa_id'])) {
                $this->error('La empresa seleccionada no existe.', 422);
                return;
            }

            $model->update($clienteId, $data);
            $cliente = $model->getById($clienteId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo actualizar el cliente: ' . $exception->getMessage());
            $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
            $message = $status === 409
                ? 'La actualización entra en conflicto con datos existentes.'
                : 'No se pudo completar la actualización en la base de datos.';
            $this->error($message, $status);
            return;
        }

        if ($cliente === null) {
            $this->error('No se encontró el cliente solicitado.', 404);
            return;
        }

        $this->success(['cliente' => $cliente], 'Cliente actualizado correctamente.');
    }

    public function changeStatus(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('clientes')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $clienteId = $this->parseId($id);
        if ($clienteId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        if (
            array_diff(array_keys($input), ['estado']) !== []
            || !isset($input['estado'])
            || !is_string($input['estado'])
            || !in_array($input['estado'], ['activo', 'inactivo'], true)
        ) {
            $this->error('El estado debe ser "activo" o "inactivo".', 422);
            return;
        }

        $nuevoEstado = $input['estado'];

        try {
            $model = new ClienteModel(Database::getConnection());
            $cliente = $model->getById($clienteId);
            if ($cliente === null) {
                $this->error('No se encontró el cliente solicitado.', 404);
                return;
            }

            $estadoActual = (string) $cliente['estado'];
            if ($estadoActual === $nuevoEstado) {
                $estadoEtiqueta = $nuevoEstado === 'activo' ? 'activo' : 'inactivo';
                $this->error('El cliente ya está ' . $estadoEtiqueta . '.', 409);
                return;
            }

            if (!$model->updateStatus($clienteId, $estadoActual, $nuevoEstado)) {
                $clienteActual = $model->getById($clienteId);
                if ($clienteActual === null) {
                    $this->error('No se encontró el cliente solicitado.', 404);
                    return;
                }

                $this->error(
                    'El estado del cliente cambió mientras se procesaba la solicitud. Actualice la lista e inténtelo de nuevo.',
                    409
                );
                return;
            }

            $cliente = $model->getById($clienteId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo cambiar el estado del cliente: ' . $exception->getMessage());
            $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
            $message = $status === 409
                ? 'El estado solicitado no es válido.'
                : 'No se pudo completar el cambio de estado en la base de datos.';
            $this->error($message, $status);
            return;
        }

        if ($cliente === null) {
            $this->error('No se encontró el cliente solicitado.', 404);
            return;
        }

        $message = $nuevoEstado === 'inactivo'
            ? 'Cliente desactivado correctamente.'
            : 'Cliente reactivado correctamente.';
        $this->success(['cliente' => $cliente], $message);
    }

    public function destroy(string $id): void
    {
        if (!AuthMiddleware::requireWriteAccess('clientes')) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $clienteId = $this->parseId($id);
        if ($clienteId === null) {
            return;
        }

        try {
            $model = new ClienteModel(Database::getConnection());
            if ($model->getById($clienteId) === null) {
                $this->error('No se encontró el cliente solicitado.', 404);
                return;
            }

            if ($model->hasSales($clienteId)) {
                $this->error('No se puede eliminar este cliente porque tiene ventas asociadas.', 409);
                return;
            }

            $deleted = $model->delete($clienteId);
        } catch (PDOException $exception) {
            Logger::error('No se pudo eliminar el cliente: ' . $exception->getMessage());
            $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
            $message = $status === 409
                ? 'No se puede eliminar este cliente porque tiene ventas asociadas.'
                : 'No se pudo completar la eliminación en la base de datos.';
            $this->error($message, $status);
            return;
        }

        if (!$deleted) {
            $this->error('No se encontró el cliente solicitado.', 404);
            return;
        }

        $this->success(['cliente_id' => $clienteId], 'Cliente eliminado correctamente.');
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('El identificador del cliente no es válido.', 400);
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

    private function validateClientData(array $input): ?array
    {
        $allowedFields = [
            'empresa_id',
            'tipo_documento',
            'numero_documento',
            'nombres',
            'telefono',
            'correo',
            'direccion',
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

        $nombres = $input['nombres'] ?? null;
        if (!is_string($nombres) || trim($nombres) === '') {
            $this->error('El nombre del cliente es obligatorio.', 422);
            return null;
        }
        $nombres = trim($nombres);
        if (mb_strlen($nombres, 'UTF-8') > 150) {
            $this->error('El nombre del cliente no puede superar 150 caracteres.', 422);
            return null;
        }

        $data = [
            'empresa_id' => $empresaId,
            'nombres' => $nombres,
        ];
        $optionalFields = [
            'tipo_documento' => 20,
            'numero_documento' => 20,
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
            if (
                $field === 'correo'
                && $value !== null
                && filter_var($value, FILTER_VALIDATE_EMAIL) === false
            ) {
                $this->error('El correo no tiene un formato válido.', 422);
                return null;
            }

            $data[$field] = $value;
        }

        return $data;
    }
}
