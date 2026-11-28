# Distribución de tareas

Los módulos están separados en `src/modules/` para facilitar el trabajo simultáneo. Cada módulo contiene su vista, componentes y servicio propios.

## Programador 1 — Administración

- `src/modules/empresas/`: empresas.
- `src/modules/usuarios/`: usuarios y roles.
- `src/modules/clientes/`: clientes.
- `src/modules/proveedores/`: proveedores.
- `src/views/LoginView.vue`, `src/stores/authStore.js` y `src/router/index.js`: inicio de sesión y control de acceso.

## Programador 2 — Operaciones comerciales

- `src/modules/productos/`: productos e inventario.
- `src/modules/compras/`: compras y detalle de compra.
- `src/modules/ventas/`: ventas y detalle de venta.

## Programador 3 — Contabilidad e informes

- `src/modules/movimientos/`: ingresos y egresos.
- `src/modules/cuentas-cobrar/` y `src/modules/cuentas-pagar/`: saldos y pagos.
- `src/modules/informes/` y `src/modules/estadisticas/`: informes financieros e indicadores.
- `src/services/exportService.js`: exportación a Excel y PDF.

## Trabajo compartido

`src/components/common/` contiene componentes reutilizables; `src/components/layout/` y `src/components/dashboard/` mantienen el armazón y resumen visual. Coordinen cambios en `src/router/index.js` para evitar conflictos y acuerden contratos de datos entre módulos antes de integrar lógica.
