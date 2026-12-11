
<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\EmpresaController;
use App\Controllers\ClienteController;
use App\Controllers\ProveedorController;
use App\Controllers\ProductoController;
use App\Controllers\UsuarioController;
use App\Controllers\AuthController;

use App\Controllers\VentasController;
use App\Controllers\ClientesController;
use App\Controllers\ProductosController;
use App\Controllers\ComprasController;
use App\Controllers\ProveedoresController;
use App\Controllers\CuentasCobrarController;
use App\Controllers\CuentasPagarController;
use App\Controllers\MovimientosController;

use App\Controllers\InformeController;
use App\Controllers\EstadisticaController;
use App\Controllers\DashboardController;

use App\Core\Router;

$router = new Router();

/*
|--------------------------------------------------------------------------
| Instancias de controladores
|--------------------------------------------------------------------------
*/

$healthController = new HealthController();
$empresaController = new EmpresaController();
$clienteController = new ClienteController();
$proveedorController = new ProveedorController();
$productoController = new ProductoController();
$usuarioController = new UsuarioController();
$authController = new AuthController();

$ventasController = new VentasController();
$clientesController = new ClientesController();
$productosController = new ProductosController();
$comprasController = new ComprasController();
$proveedoresController = new ProveedoresController();
$cuentasCobrarController = new CuentasCobrarController();
$cuentasPagarController = new CuentasPagarController();
$movimientosController = new MovimientosController();

$informeController = new InformeController();
$estadisticaController = new EstadisticaController();
$dashboardController = new DashboardController();

/*
|--------------------------------------------------------------------------
| Salud y autenticación
|--------------------------------------------------------------------------
*/

$router->get('/api/health', [$healthController, 'health']);
$router->get('/api/test-db', [$healthController, 'testDatabase']);

$router->get('/api/auth/csrf', [$authController, 'csrf']);
$router->post('/api/auth/login', [$authController, 'login']);
$router->get('/api/auth/me', [$authController, 'me']);
$router->post('/api/auth/logout', [$authController, 'logout']);

/*
|--------------------------------------------------------------------------
| Clientes
|--------------------------------------------------------------------------
*/

$router->get('/api/clientes', [$clienteController, 'index']);
$router->post('/api/clientes', [$clienteController, 'store']);
$router->put('/api/clientes/{id}', [$clienteController, 'update']);
$router->put('/api/clientes/{id}/estado', [$clienteController, 'changeStatus']);
$router->delete('/api/clientes/{id}', [$clienteController, 'destroy']);

/*
|--------------------------------------------------------------------------
| Proveedores
|--------------------------------------------------------------------------
*/

$router->get('/api/proveedores', [$proveedorController, 'index']);
$router->post('/api/proveedores', [$proveedorController, 'store']);
$router->put('/api/proveedores/{id}', [$proveedorController, 'update']);
$router->delete('/api/proveedores/{id}', [$proveedorController, 'destroy']);

/*
|--------------------------------------------------------------------------
| Productos
|--------------------------------------------------------------------------
*/

$router->get('/api/productos', [$productoController, 'index']);
$router->post('/api/productos', [$productoController, 'store']);
$router->put('/api/productos/{id}', [$productoController, 'update']);
$router->delete('/api/productos/{id}', [$productoController, 'destroy']);

/*
|--------------------------------------------------------------------------
| Usuarios
|--------------------------------------------------------------------------
*/

$router->get('/api/usuarios/roles', [$usuarioController, 'roles']);
$router->get('/api/usuarios', [$usuarioController, 'index']);
$router->get('/api/usuarios/{id}', [$usuarioController, 'show']);
$router->post('/api/usuarios', [$usuarioController, 'store']);
$router->put('/api/usuarios/{id}/estado', [$usuarioController, 'changeStatus']);
$router->put('/api/usuarios/{id}', [$usuarioController, 'update']);

/*
|--------------------------------------------------------------------------
| Empresas
|--------------------------------------------------------------------------
*/

$router->get('/api/empresas', [$empresaController, 'index']);
$router->get('/api/empresas/{id}', [$empresaController, 'show']);
$router->post('/api/empresas', [$empresaController, 'store']);
$router->put('/api/empresas/{id}', [$empresaController, 'update']);
$router->delete('/api/empresas/{id}', [$empresaController, 'destroy']);

/*
|--------------------------------------------------------------------------
| Ventas
|--------------------------------------------------------------------------
*/

$router->get('/api/ventas', [$ventasController, 'index']);
$router->get('/api/ventas/{id}', [$ventasController, 'show']);
$router->post('/api/ventas', [$ventasController, 'store']);

/*
|--------------------------------------------------------------------------
| Compras
|--------------------------------------------------------------------------
*/

$router->get('/api/compras', [$comprasController, 'index']);
$router->get('/api/compras/{id}', [$comprasController, 'show']);
$router->post('/api/compras', [$comprasController, 'store']);

/*
|--------------------------------------------------------------------------
| Cuentas por cobrar
|--------------------------------------------------------------------------
*/

$router->get('/api/cuentas-cobrar', [$cuentasCobrarController, 'index']);
$router->get('/api/cuentas-cobrar/categorias', [$cuentasCobrarController, 'categories']);
$router->get('/api/cuentas-cobrar/{id}', [$cuentasCobrarController, 'show']);
$router->post('/api/cuentas-cobrar/{id}/pagos', [$cuentasCobrarController, 'storePayment']);

/*
|--------------------------------------------------------------------------
| Cuentas por pagar
|--------------------------------------------------------------------------
*/

$router->get('/api/cuentas-pagar', [$cuentasPagarController, 'index']);
$router->get('/api/cuentas-pagar/categorias', [$cuentasPagarController, 'categories']);
$router->get('/api/cuentas-pagar/{id}', [$cuentasPagarController, 'show']);
$router->post('/api/cuentas-pagar/{id}/pagos', [$cuentasPagarController, 'storePayment']);

/*
|--------------------------------------------------------------------------
| Movimientos
|--------------------------------------------------------------------------
*/

$router->get('/api/movimientos', [$movimientosController, 'index']);
$router->get('/api/movimientos/categorias/{tipo}', [$movimientosController, 'categories']);
$router->get('/api/movimientos/{id}', [$movimientosController, 'show']);
$router->post('/api/movimientos', [$movimientosController, 'store']);
$router->put('/api/movimientos/{id}', [$movimientosController, 'update']);
$router->delete('/api/movimientos/{id}', [$movimientosController, 'destroy']);

/*
|--------------------------------------------------------------------------
| Informes
|--------------------------------------------------------------------------
*/

$router->get('/api/informes/catalogos', [$informeController, 'catalogos']);
$router->get('/api/informes/ventas/{id}', [$informeController, 'detalleVenta']);
$router->get('/api/informes/compras/{id}', [$informeController, 'detalleCompra']);
$router->get('/api/informes/{tipo}', [$informeController, 'index']);

/*
|--------------------------------------------------------------------------
| Estadísticas
|--------------------------------------------------------------------------
*/

$router->get('/api/estadisticas', [$estadisticaController, 'index']);

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

$router->get('/api/dashboard', [$dashboardController, 'index']);

return $router;
