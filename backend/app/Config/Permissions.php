<?php
declare(strict_types=1);

namespace App\Config;

final class Permissions
{
    public const MODULES = [
        'dashboard',
        'empresas',
        'usuarios',
        'clientes',
        'proveedores',
        'productos',
        'compras',
        'ventas',
        'movimientos',
        'cuentas_cobrar',
        'cuentas_pagar',
        'informes',
        'estadisticas',
    ];

    private const ADMIN_ROLE_ID = 1;
    private const AUDITOR_ROLE_ID = 7;

    private const ROLE_MODULES = [
        2 => [
            'dashboard',
            'clientes',
            'proveedores',
            'compras',
            'ventas',
            'movimientos',
            'cuentas_cobrar',
            'cuentas_pagar',
            'informes',
            'estadisticas',
        ],
        3 => ['dashboard', 'clientes', 'productos', 'ventas'],
        4 => ['dashboard', 'proveedores', 'productos', 'compras'],
        5 => ['dashboard', 'clientes', 'proveedores', 'productos'],
        6 => [
            'dashboard',
            'clientes',
            'proveedores',
            'productos',
            'compras',
            'ventas',
            'movimientos',
            'cuentas_cobrar',
            'cuentas_pagar',
            'informes',
            'estadisticas',
        ],
        7 => [
            'dashboard',
            'empresas',
            'usuarios',
            'clientes',
            'proveedores',
            'productos',
            'compras',
            'ventas',
            'movimientos',
            'cuentas_cobrar',
            'cuentas_pagar',
            'informes',
            'estadisticas',
        ],
        8 => ['dashboard', 'productos', 'compras'],
        9 => [
            'dashboard',
            'clientes',
            'proveedores',
            'productos',
            'compras',
            'ventas',
            'movimientos',
            'cuentas_cobrar',
            'cuentas_pagar',
            'informes',
            'estadisticas',
        ],
        10 => ['dashboard', 'usuarios'],
    ];

    public static function getPermissions(int $roleId): array
    {
        $permissions = array_fill_keys(self::MODULES, false);

        if ($roleId === self::ADMIN_ROLE_ID) {
            return array_fill_keys(self::MODULES, true);
        }

        foreach (self::ROLE_MODULES[$roleId] ?? [] as $module) {
            $permissions[$module] = true;
        }

        return $permissions;
    }

    public static function canAccessModule(int $roleId, string $module): bool
    {
        if (!in_array($module, self::MODULES, true)) {
            return false;
        }

        return self::getPermissions($roleId)[$module];
    }

    public static function canWriteModule(int $roleId, string $module): bool
    {
        return $roleId !== self::AUDITOR_ROLE_ID
            && self::canAccessModule($roleId, $module);
    }

    public static function canRegisterReceivablePayments(int $roleId): bool
    {
        return self::canWriteModule($roleId, 'cuentas_cobrar');
    }

    public static function canRegisterPayablePayments(int $roleId): bool
    {
        return self::canWriteModule($roleId, 'cuentas_pagar');
    }

    public static function canReadProductsForSales(int $roleId): bool
    {
        return self::canAccessModule($roleId, 'productos')
            || (
                self::canAccessModule($roleId, 'ventas')
                && self::canWriteModule($roleId, 'ventas')
            );
    }

    public static function canReadProductsForPurchases(int $roleId): bool
    {
        return self::canAccessModule($roleId, 'productos')
            || (
                self::canAccessModule($roleId, 'compras')
                && self::canWriteModule($roleId, 'compras')
            );
    }

    public static function canReadProvidersForPurchases(int $roleId): bool
    {
        return self::canAccessModule($roleId, 'proveedores')
            || (
                self::canAccessModule($roleId, 'compras')
                && self::canWriteModule($roleId, 'compras')
            );
    }

    public static function getAccessMode(int $roleId): string
    {
        if ($roleId === self::ADMIN_ROLE_ID) {
            return 'full';
        }

        if ($roleId === self::AUDITOR_ROLE_ID) {
            return 'readonly';
        }

        return array_key_exists($roleId, self::ROLE_MODULES) ? 'normal' : 'none';
    }
}
