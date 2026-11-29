<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Env;
use App\Helpers\Logger;
use App\Models\EmpresaModel;
use DateTimeImmutable;
use JsonException;
use PDOException;
use stdClass;

final class EmpresaController extends Controller
{
    public function index(): void
    {
        if (!$this->requireLocalEnvironment()) {
            return;
        }

        try {
            $empresas = (new EmpresaModel(Database::getConnection()))->getAll();
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de empresas: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(
            ['empresas' => $empresas],
            'Empresas obtenidas correctamente.'
        );
    }

    public function show(string $id): void
    {
        if (!$this->requireLocalEnvironment()) {
            return;
        }

        $empresaId = $this->parseId($id);
        if ($empresaId === null) {
            return;
        }

        try {
            $empresa = (new EmpresaModel(Database::getConnection()))->getById($empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($empresa === null) {
            $this->error('No se encontró la empresa solicitada.', 404);
            return;
        }

        $this->success(['empresa' => $empresa], 'Empresa obtenida correctamente.');
    }

    public function store(): void
    {
        if (!$this->requireWriteAccess()) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateCompanyData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new EmpresaModel(Database::getConnection());
            $empresaId = $model->create($data);
            $empresa = $model->getById($empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($empresa === null) {
            Logger::error('La empresa creada no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro de la empresa.', 500);
            return;
        }

        $this->success(['empresa' => $empresa], 'Empresa registrada correctamente.', 201);
    }

    public function update(string $id): void
    {
        if (!$this->requireWriteAccess()) {
            return;
        }

        $empresaId = $this->parseId($id);
        if ($empresaId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateCompanyData($input);
        if ($data === null) {
            return;
        }

        try {
            $model = new EmpresaModel(Database::getConnection());
            if ($model->getById($empresaId) === null) {
                $this->error('No se encontró la empresa solicitada.', 404);
                return;
            }

            $model->update($empresaId, $data);
            $empresa = $model->getById($empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($empresa === null) {
            $this->error('No se encontró la empresa solicitada.', 404);
            return;
        }

        $this->success(['empresa' => $empresa], 'Empresa actualizada correctamente.');
    }

    public function destroy(string $id): void
    {
        if (!$this->requireWriteAccess(true)) {
            return;
        }

        $empresaId = $this->parseId($id);
        if ($empresaId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        if (($input['confirmacion'] ?? null) !== 'empresa:' . $empresaId) {
            $this->error('Confirma la eliminación indicando el identificador de la empresa.', 400);
            return;
        }

        try {
            $deleted = (new EmpresaModel(Database::getConnection()))->delete($empresaId);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if (!$deleted) {
            $this->error('No se encontró la empresa solicitada.', 404);
            return;
        }

        $this->success(['empresa_id' => $empresaId], 'Empresa eliminada correctamente.');
    }

    private function requireLocalEnvironment(): bool
    {
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        if (
            Env::get('APP_ENV', 'production') === 'local'
            && \in_array($remoteAddress, ['127.0.0.1', '::1'], true)
        ) {
            return true;
        }

        $this->error('El módulo de empresas solo está disponible en desarrollo local.', 403);
        return false;
    }

    private function requireWriteAccess(bool $deleting = false): bool
    {
        if (!$this->requireLocalEnvironment()) {
            return false;
        }

        if (Env::get('APP_ENABLE_TEST_WRITES', 'false') !== 'true') {
            $this->error('Las escrituras de prueba están desactivadas.', 403);
            return false;
        }

        if ($deleting && Env::get('APP_ENABLE_TEST_DELETES', 'false') !== 'true') {
            $this->error('Las eliminaciones de prueba están desactivadas.', 403);
            return false;
        }

        return true;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('El identificador de la empresa no es válido.', 400);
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

    private function validateCompanyData(array $input): ?array
    {
        $allowedFields = [
            'razon_social',
            'ruc',
            'direccion',
            'telefono',
            'correo',
            'fecha_registro',
            'estado',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $razonSocial = $input['razon_social'] ?? null;
        if (!\is_string($razonSocial) || trim($razonSocial) === '') {
            $this->error('La razón social es obligatoria.', 422);
            return null;
        }
        $razonSocial = trim($razonSocial);
        if (mb_strlen($razonSocial, 'UTF-8') > 150) {
            $this->error('La razón social no puede superar 150 caracteres.', 422);
            return null;
        }

        $ruc = $input['ruc'] ?? null;
        if (!\is_string($ruc) || preg_match('/\A[0-9]{11}\z/', trim($ruc)) !== 1) {
            $this->error('El RUC debe contener exactamente 11 dígitos.', 422);
            return null;
        }

        $data = ['razon_social' => $razonSocial, 'ruc' => trim($ruc)];
        $optionalFields = [
            'direccion' => 200,
            'telefono' => 20,
            'correo' => 100,
        ];

        foreach ($optionalFields as $field => $maxLength) {
            $value = $input[$field] ?? null;
            if ($value !== null && !\is_string($value)) {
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

        $date = $input['fecha_registro'] ?? null;
        if ($date !== null && !\is_string($date)) {
            $this->error('La fecha de registro debe ser texto con formato AAAA-MM-DD.', 422);
            return null;
        }
        if ($date === '') {
            $date = null;
        }
        if ($date !== null) {
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $parsedDate === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $parsedDate->format('Y-m-d') !== $date
            ) {
                $this->error('La fecha de registro no es válida.', 422);
                return null;
            }
        }
        $data['fecha_registro'] = $date;

        $status = $input['estado'] ?? 'activo';
        if (!\is_string($status) || trim($status) === '' || mb_strlen(trim($status), 'UTF-8') > 20) {
            $this->error('El estado es obligatorio y no puede superar 20 caracteres.', 422);
            return null;
        }
        $data['estado'] = trim($status);

        return $data;
    }

    private function databaseError(PDOException $exception): void
    {
        Logger::error('Error en el módulo de empresas: ' . $exception->getMessage());
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
        $message = $status === 409
            ? 'La operación entra en conflicto con datos existentes.'
            : 'No se pudo completar la operación en la base de datos.';
        $this->error($message, $status);
    }
}
