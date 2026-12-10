<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\UsuarioModel;
use JsonException;
use PDOException;
use stdClass;

final class UsuarioController extends Controller
{
    private const ADMIN_ROLE_ID = 1;

    public function index(): void
    {
        $user = $this->requireReader();
        if ($user === null) {
            return;
        }

        try {
            $usuarios = (new UsuarioModel(Database::getConnection()))
                ->getAllByEmpresa($user['empresa_id']);
        } catch (PDOException $exception) {
            Logger::error('No se pudo consultar la lista de usuarios: ' . $exception->getMessage());
            $this->error('No se pudo consultar la base de datos.', 503);
            return;
        }

        $this->success(['usuarios' => $usuarios], 'Usuarios obtenidos correctamente.');
    }

    public function show(string $id): void
    {
        $user = $this->requireReader();
        if ($user === null) {
            return;
        }

        $usuarioId = $this->parseId($id);
        if ($usuarioId === null) {
            return;
        }

        try {
            $usuario = (new UsuarioModel(Database::getConnection()))
                ->getById($usuarioId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $this->success(['usuario' => $usuario], 'Usuario obtenido correctamente.');
    }

    public function roles(): void
    {
        $user = $this->requireReader();
        if ($user === null) {
            return;
        }

        try {
            $roles = (new UsuarioModel(Database::getConnection()))->getRoles();
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $payload = array_map(
            fn (array $role): array => [
                'rol_id' => (int) $role['rol_id'],
                'nombre' => $role['nombre'],
                'descripcion' => $role['descripcion'],
                'asignable' => $this->isRoleAssignable($user['rol_id'], (int) $role['rol_id']),
            ],
            $roles
        );

        $this->success(['roles' => $payload], 'Roles obtenidos correctamente.');
    }

    public function store(): void
    {
        $user = $this->requireWriter();
        if ($user === null) {
            return;
        }
        if (!$this->validateCsrf()) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateUserData($input, true);
        if ($data === null) {
            return;
        }

        if (!$this->isRoleAssignable($user['rol_id'], $data['rol_id'])) {
            $this->error('No está autorizado a asignar el rol seleccionado.', 422);
            return;
        }

        try {
            $model = new UsuarioModel(Database::getConnection());

            if (!$model->roleExists($data['rol_id'])) {
                $this->error('El rol seleccionado no es válido.', 422);
                return;
            }

            if ($model->emailExists($data['correo'])) {
                $this->error('El correo ya está registrado.', 409);
                return;
            }

            $usuarioId = $model->create([
                'empresa_id' => $user['empresa_id'],
                'rol_id' => $data['rol_id'],
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'estado' => 'activo',
            ]);
            $usuario = $model->getById($usuarioId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($usuario === null) {
            Logger::error('El usuario creado no pudo volver a consultarse.');
            $this->error('No se pudo completar el registro del usuario.', 500);
            return;
        }

        $this->success(['usuario' => $usuario], 'Usuario registrado correctamente.', 201);
    }

    public function update(string $id): void
    {
        $user = $this->requireWriter();
        if ($user === null) {
            return;
        }
        if (!$this->validateCsrf()) {
            return;
        }

        $usuarioId = $this->parseId($id);
        if ($usuarioId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $data = $this->validateUserData($input, false);
        if ($data === null) {
            return;
        }

        if (!$this->isRoleAssignable($user['rol_id'], $data['rol_id'])) {
            $this->error('No está autorizado a asignar el rol seleccionado.', 422);
            return;
        }

        try {
            $model = new UsuarioModel(Database::getConnection());

            if ($model->getById($usuarioId, $user['empresa_id']) === null) {
                $this->error('No se encontró el usuario solicitado.', 404);
                return;
            }

            if (!$model->roleExists($data['rol_id'])) {
                $this->error('El rol seleccionado no es válido.', 422);
                return;
            }

            if ($model->emailExists($data['correo'], $usuarioId)) {
                $this->error('El correo ya está registrado.', 409);
                return;
            }

            $update = [
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'correo' => $data['correo'],
                'rol_id' => $data['rol_id'],
            ];
            if ($data['password'] !== null) {
                $update['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            $model->update($usuarioId, $user['empresa_id'], $update);
            $usuario = $model->getById($usuarioId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        if ($usuario === null) {
            $this->error('No se encontró el usuario solicitado.', 404);
            return;
        }

        $this->success(['usuario' => $usuario], 'Usuario actualizado correctamente.');
    }

    public function updateEstado(string $id): void
    {
        $user = $this->requireWriter();
        if ($user === null) {
            return;
        }
        if (!$this->validateCsrf()) {
            return;
        }

        $usuarioId = $this->parseId($id);
        if ($usuarioId === null) {
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $estado = $input['estado'] ?? null;
        if (!\is_string($estado) || !\in_array(strtolower(trim($estado)), ['activo', 'inactivo'], true)) {
            $this->error('El estado debe ser "activo" o "inactivo".', 422);
            return;
        }
        $estado = strtolower(trim($estado));

        if ($usuarioId === $user['usuario_id'] && $estado !== 'activo') {
            $this->error('No puede desactivar su propia cuenta.', 409);
            return;
        }

        try {
            $model = new UsuarioModel(Database::getConnection());

            if ($model->getById($usuarioId, $user['empresa_id']) === null) {
                $this->error('No se encontró el usuario solicitado.', 404);
                return;
            }

            $model->updateEstado($usuarioId, $user['empresa_id'], $estado);
            $usuario = $model->getById($usuarioId, $user['empresa_id']);
        } catch (PDOException $exception) {
            $this->databaseError($exception);
            return;
        }

        $this->success(['usuario' => $usuario], 'Estado del usuario actualizado correctamente.');
    }

    private function requireReader(): ?array
    {
        if (!AuthMiddleware::requireModuleAccess('usuarios')) {
            return null;
        }

        return AuthMiddleware::requireAuthenticated();
    }

    private function requireWriter(): ?array
    {
        if (!AuthMiddleware::requireWriteAccess('usuarios')) {
            return null;
        }

        return AuthMiddleware::requireAuthenticated();
    }

    private function validateCsrf(): bool
    {
        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return false;
        }

        return true;
    }

    private function isRoleAssignable(int $authenticatedRoleId, int $roleId): bool
    {
        return $authenticatedRoleId === self::ADMIN_ROLE_ID || $roleId !== self::ADMIN_ROLE_ID;
    }

    private function parseId(string $value): ?int
    {
        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('El identificador del usuario no es válido.', 400);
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

    private function validateUserData(array $input, bool $requirePassword): ?array
    {
        $allowedFields = ['nombres', 'apellidos', 'correo', 'rol_id', 'password'];
        if (array_diff(array_keys($input), $allowedFields) !== []) {
            $this->error('La solicitud contiene campos no permitidos.', 422);
            return null;
        }

        $nombres = $input['nombres'] ?? null;
        if (!\is_string($nombres) || trim($nombres) === '') {
            $this->error('El nombre es obligatorio.', 422);
            return null;
        }
        $nombres = trim($nombres);
        if (mb_strlen($nombres, 'UTF-8') > 100) {
            $this->error('El nombre no puede superar 100 caracteres.', 422);
            return null;
        }

        $apellidos = $input['apellidos'] ?? null;
        if ($apellidos !== null && !\is_string($apellidos)) {
            $this->error('Los apellidos deben ser texto.', 422);
            return null;
        }
        $apellidos = $apellidos === null ? null : trim($apellidos);
        if ($apellidos === '') {
            $apellidos = null;
        }
        if ($apellidos !== null && mb_strlen($apellidos, 'UTF-8') > 100) {
            $this->error('Los apellidos no pueden superar 100 caracteres.', 422);
            return null;
        }

        $correo = $input['correo'] ?? null;
        if (
            !\is_string($correo)
            || trim($correo) === ''
            || mb_strlen(trim($correo), 'UTF-8') > 100
            || filter_var(trim($correo), FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->error('El correo no tiene un formato válido.', 422);
            return null;
        }
        $correo = trim($correo);

        $rolId = filter_var($input['rol_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($rolId === false) {
            $this->error('El rol seleccionado no es válido.', 422);
            return null;
        }

        $password = $input['password'] ?? null;
        if ($password !== null && !\is_string($password)) {
            $this->error('La contraseña debe ser texto.', 422);
            return null;
        }

        if ($requirePassword && ($password === null || $password === '')) {
            $this->error('La contraseña es obligatoria.', 422);
            return null;
        }

        if ($password !== null && $password !== '') {
            $length = strlen($password);
            if ($length < 8 || $length > 4096) {
                $this->error('La contraseña debe tener entre 8 y 4096 caracteres.', 422);
                return null;
            }
        } else {
            $password = null;
        }

        return [
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'correo' => $correo,
            'rol_id' => (int) $rolId,
            'password' => $password,
        ];
    }

    private function databaseError(PDOException $exception): void
    {
        Logger::error('Error en el módulo de usuarios: ' . $exception->getMessage());
        $status = strncmp((string) $exception->getCode(), '23', 2) === 0 ? 409 : 503;
        $message = $status === 409
            ? 'La operación entra en conflicto con datos existentes.'
            : 'No se pudo completar la operación en la base de datos.';
        $this->error($message, $status);
    }
}





