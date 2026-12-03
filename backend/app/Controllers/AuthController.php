<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Controller;
use App\Helpers\Logger;
use App\Middleware\AuthMiddleware;
use App\Middleware\SessionMiddleware;
use App\Models\AuthModel;
use JsonException;
use PDOException;
use RuntimeException;
use stdClass;

final class AuthController extends Controller
{
    public function csrf(): void
    {
        $this->success(
            ['csrf_token' => SessionMiddleware::csrfToken()],
            'Token CSRF obtenido.'
        );
    }

    public function login(): void
    {
        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        $input = $this->readJsonInput();
        if ($input === null) {
            return;
        }

        $email = $input['correo'] ?? null;
        $password = $input['password'] ?? null;
        if (
            !is_string($email)
            || trim($email) === ''
            || strlen(trim($email)) > 100
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
            || !is_string($password)
            || $password === ''
            || strlen($password) > 4096
        ) {
            $this->error('El correo o la contraseña no tienen un formato válido.', 422);
            return;
        }

        try {
            $model = new AuthModel(Database::getConnection());
            $user = $model->findForAuthentication(trim($email));
        } catch (PDOException | RuntimeException $exception) {
            Logger::error('No se pudo completar el inicio de sesión: ' . $exception->getMessage());
            $this->error('No se pudo completar el inicio de sesión.', 503);
            return;
        }

        if (
            $user === null
            || strcasecmp(trim((string) $user['estado']), 'activo') !== 0
            || !is_string($user['password_hash'])
            || !password_verify($password, $user['password_hash'])
        ) {
            $this->error('Credenciales no válidas o cuenta inactiva.', 401);
            return;
        }

        $_SESSION = [];
        if (!SessionMiddleware::regenerateId()) {
            $this->error('No se pudo iniciar la sesión.', 500);
            return;
        }

        $user['usuario_id'] = (int) $user['usuario_id'];
        $user['empresa_id'] = (int) $user['empresa_id'];
        $user['rol_id'] = (int) $user['rol_id'];
        $_SESSION['auth'] = [
            'usuario_id' => $user['usuario_id'],
            'empresa_id' => $user['empresa_id'],
            'rol_id' => $user['rol_id'],
        ];

        $userData = $this->publicUserData($user);
        $roleId = $user['rol_id'];
        $this->success(
            [
                'user' => $userData,
                'permissions' => Permissions::getPermissions($roleId),
                'access_mode' => Permissions::getAccessMode($roleId),
                'csrf_token' => SessionMiddleware::rotateCsrfToken(),
            ],
            'Inicio de sesión correcto.'
        );
    }

    public function me(): void
    {
        $user = AuthMiddleware::requireAuthenticated();
        if ($user === null) {
            return;
        }

        $roleId = $user['rol_id'];
        $this->success(
            [
                'user' => $this->publicUserData($user),
                'permissions' => Permissions::getPermissions($roleId),
                'access_mode' => Permissions::getAccessMode($roleId),
                'csrf_token' => SessionMiddleware::csrfToken(),
            ],
            'Sesión válida.'
        );
    }

    public function logout(): void
    {
        if (AuthMiddleware::requireAuthenticated() === null) {
            return;
        }

        if (!SessionMiddleware::validateCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            $this->error('La solicitud no superó la validación CSRF.', 403);
            return;
        }

        SessionMiddleware::destroy();
        $this->success([], 'Sesión cerrada correctamente.');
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

    private function publicUserData(array $user): array
    {
        return [
            'usuario_id' => (int) $user['usuario_id'],
            'nombres' => $user['nombres'],
            'apellidos' => $user['apellidos'],
            'correo' => $user['correo'],
            'rol_id' => (int) $user['rol_id'],
            'rol' => $user['rol'],
            'empresa_id' => (int) $user['empresa_id'],
        ];
    }
}
