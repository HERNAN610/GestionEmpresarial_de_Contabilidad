<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Models\CuentaCobrarModel;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PDOException;
use RuntimeException;
use stdClass;

final class CuentasCobrarController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $accounts = $model->getAll($user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['cuentas' => $accounts],
            'Cuentas por cobrar obtenidas correctamente.'
        );
    }

    public function show(string $id): void
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $accountId = $this->parseId($id);
        if ($accountId === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $account = $model->getById($accountId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($account === null) {
            $this->error('No se encontró la cuenta por cobrar solicitada.', 404);
            return;
        }

        $this->success(
            ['cuenta' => $account],
            'Cuenta por cobrar obtenida correctamente.'
        );
    }

    public function categories(): void
    {
        $user = $this->requireAuthenticatedUser(true);
        if ($user === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $categories = $model->getIncomeCategories($user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(
            ['categorias' => $categories],
            'Categorías de ingreso obtenidas correctamente.'
        );
    }

    public function storePayment(string $id): void
    {
        $user = $this->requireAuthenticatedUser(true);
        if ($user === null) {
            return;
        }

        $accountId = $this->parseId($id);
        if ($accountId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validatePaymentData($input);
        if ($data === null) {
            return;
        }

        $model = $this->createModel();
        if ($model === null) {
            return;
        }

        try {
            $model->registerPayment([
                'empresa_id' => $user['empresa_id'],
                'usuario_id' => $user['usuario_id'],
                'cuenta_cobrar_id' => $accountId,
                ...$data,
            ]);
            $account = $model->getById(
                $accountId,
                $user['empresa_id']
            );
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage(), 422);
            return;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage(), 409);
            return;
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($account === null) {
            Logger::error('El pago fue registrado pero la cuenta no pudo consultarse.');
            $this->error('No se pudo completar el registro del pago.', 500);
            return;
        }

        $this->success(
            ['cuenta' => $account],
            'Pago registrado correctamente.',
            201
        );
    }

    private function requireAuthenticatedUser(bool $write = false): ?array
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return null;
        }

        $roleId = $user['rol_id'];
        if (!Permissions::canAccessModule($roleId, 'cuentas_cobrar')) {
            $this->error('No tiene permiso para acceder a este módulo.', 403);
            return null;
        }

        if (
            $write
            && !Permissions::canRegisterReceivablePayments($roleId)
        ) {
            $this->error('Su rol solo permite consultar este módulo.', 403);
            return null;
        }

        return $user;
    }

    private function createModel(): ?CuentaCobrarModel
    {
        try {
            return new CuentaCobrarModel(Database::getConnection());
        } catch (PDOException | RuntimeException $exception) {
            Logger::error(
                'No se pudo conectar con la base de datos: '
                . $exception->getMessage()
            );
            $this->error('No se pudo conectar con la base de datos.', 503);
            return null;
        }
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error(
                'El identificador de la cuenta por cobrar no es válido.',
                400
            );
            return null;
        }

        return $id;
    }

    private function readJsonInput(): ?array
    {
        $contentType = strtolower(
            trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])
        );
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
        } catch (JsonException) {
            $this->error(
                'El cuerpo de la solicitud no contiene JSON válido.',
                400
            );
            return null;
        }

        if (!$decoded instanceof stdClass) {
            $this->error('El cuerpo JSON debe ser un objeto.', 400);
            return null;
        }

        return get_object_vars($decoded);
    }

    private function validatePaymentData(array $input): ?array
    {
        $allowedFields = [
            'categoria_id',
            'fecha_pago',
            'monto',
            'metodo_pago',
            'descripcion',
        ];

        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $requiredFields = [
            'categoria_id',
            'fecha_pago',
            'monto',
            'metodo_pago',
        ];
        if (array_diff($requiredFields, array_keys($input)) !== []) {
            $this->error(
                'La solicitud no contiene todos los campos requeridos.',
                422
            );
            return null;
        }

        if (!is_int($input['categoria_id']) || $input['categoria_id'] <= 0) {
            $this->error(
                'El campo categoria_id debe ser un entero positivo.',
                422
            );
            return null;
        }

        if (
            !is_string($input['fecha_pago'])
            || !$this->isValidDate($input['fecha_pago'])
        ) {
            $this->error('La fecha de pago no es válida.', 422);
            return null;
        }

        if (
            (!is_int($input['monto']) && !is_float($input['monto']))
            || !is_finite((float) $input['monto'])
            || round((float) $input['monto'], 2) <= 0
        ) {
            $this->error('El importe del pago debe ser mayor que cero.', 422);
            return null;
        }

        if (
            !is_string($input['metodo_pago'])
            || trim($input['metodo_pago']) === ''
            || mb_strlen(trim($input['metodo_pago']), 'UTF-8') > 50
        ) {
            $this->error('El método de pago no es válido.', 422);
            return null;
        }

        $descripcion = $input['descripcion'] ?? null;
        if (
            $descripcion !== null
            && (
                !is_string($descripcion)
                || mb_strlen(trim($descripcion), 'UTF-8') > 200
            )
        ) {
            $this->error(
                'La descripción no puede superar 200 caracteres.',
                422
            );
            return null;
        }

        return [
            'categoria_id' => $input['categoria_id'],
            'fecha_pago' => $input['fecha_pago'],
            'monto' => round((float) $input['monto'], 2),
            'metodo_pago' => trim($input['metodo_pago']),
            'descripcion' => $descripcion === null
                ? null
                : trim($descripcion),
        ];
    }

    private function isValidDate(string $date): bool
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsedDate !== false
            && $parsedDate->format('Y-m-d') === $date
            && DateTimeImmutable::getLastErrors() === false;
    }

    private function databaseError(PDOException $exception): void
    {
        Logger::error(
            'Error en el módulo de cuentas por cobrar: '
            . $exception->getMessage()
        );
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0
            ? 409
            : 503;
        $message = $status === 409
            ? 'La operación entra en conflicto con datos existentes.'
            : 'No se pudo completar la operación en la base de datos.';
        $this->error($message, $status);
    }
}
