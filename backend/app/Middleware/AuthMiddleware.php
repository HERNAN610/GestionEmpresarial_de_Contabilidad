<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Config\Database;
use App\Config\Permissions;
use App\Core\Response;
use App\Helpers\Logger;
use App\Models\AuthModel;
use PDOException;
use RuntimeException;

final class AuthMiddleware
{
    public static function requireAuthenticated(): ?array
    {
        $identity = self::getSessionIdentity();
        if ($identity === null) {
            Response::error('La autenticación es requerida.', 401);
            return null;
        }

        try {
            $user = (new AuthModel(Database::getConnection()))
                ->findPublicUserById($identity['usuario_id']);
        } catch (PDOException | RuntimeException $exception) {
            Logger::error('No se pudo validar la sesión autenticada: ' . $exception->getMessage());
            Response::error('No se pudo validar la sesión.', 503);
            return null;
        }

        if ($user === null || strcasecmp(trim((string) $user['estado']), 'activo') !== 0) {
            SessionMiddleware::destroy();
            Response::error('La sesión no es válida.', 401);
            return null;
        }

        $user['usuario_id'] = (int) $user['usuario_id'];
        $user['empresa_id'] = (int) $user['empresa_id'];
        $user['rol_id'] = (int) $user['rol_id'];

        $_SESSION['auth'] = [
            'usuario_id' => $user['usuario_id'],
            'empresa_id' => $user['empresa_id'],
            'rol_id' => $user['rol_id'],
        ];

        return $user;
    }

    public static function hasModuleAccess(string $module): bool
    {
        $user = self::requireAuthenticated();
        if ($user === null) {
            return false;
        }

        return Permissions::canAccessModule($user['rol_id'], $module);
    }

    public static function requireModuleAccess(string $module): bool
    {
        $user = self::requireAuthenticated();
        if ($user === null) {
            return false;
        }

        if (!Permissions::canAccessModule($user['rol_id'], $module)) {
            Response::error('No tiene permiso para acceder a este módulo.', 403);
            return false;
        }

        return true;
    }

    public static function canWrite(string $module): bool
    {
        $user = self::requireAuthenticated();
        if ($user === null) {
            return false;
        }

        return Permissions::canWriteModule($user['rol_id'], $module);
    }

    public static function requireWriteAccess(string $module): bool
    {
        $user = self::requireAuthenticated();
        if ($user === null) {
            return false;
        }

        if (!Permissions::canAccessModule($user['rol_id'], $module)) {
            Response::error('No tiene permiso para acceder a este módulo.', 403);
            return false;
        }

        if (!Permissions::canWriteModule($user['rol_id'], $module)) {
            Response::error('Su rol solo permite consultar este módulo.', 403);
            return false;
        }

        return true;
    }

    public static function getCompanyId(): ?int
    {
        $user = self::requireAuthenticated();
        return $user === null ? null : $user['empresa_id'];
    }

    private static function getSessionIdentity(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
            return null;
        }

        $userId = filter_var(
            $_SESSION['auth']['usuario_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($userId === false) {
            return null;
        }

        return ['usuario_id' => $userId];
    }
}
