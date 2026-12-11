<?php
declare(strict_types=1);

use App\Controllers\HealthController;
use App\Controllers\EmpresaController;
use App\Controllers\ClienteController;
use App\Controllers\ProveedorController;
use App\Controllers\ProductoController;
use App\Controllers\UsuarioController;
use App\Controllers\AuthController;
use App\Core\Router;

$router = new Router();
$healthController = new HealthController();
$empresaController = new EmpresaController();
$clienteController = new ClienteController();
$proveedorController = new ProveedorController();
$productoController = new ProductoController();
$usuarioController = new UsuarioController();
$authController = new AuthController();

$router->get('/api/health', [$healthController, 'health']);
$router->get('/api/test-db', [$healthController, 'testDatabase']);
$router->get('/api/auth/csrf', [$authController, 'csrf']);
$router->post('/api/auth/login', [$authController, 'login']);
$router->get('/api/auth/me', [$authController, 'me']);
$router->post('/api/auth/logout', [$authController, 'logout']);
$router->get('/api/clientes', [$clienteController, 'index']);
$router->post('/api/clientes', [$clienteController, 'store']);
$router->put('/api/clientes/{id}', [$clienteController, 'update']);
$router->put('/api/clientes/{id}/estado', [$clienteController, 'changeStatus']);
$router->delete('/api/clientes/{id}', [$clienteController, 'destroy']);
$router->get('/api/proveedores', [$proveedorController, 'index']);
$router->post('/api/proveedores', [$proveedorController, 'store']);
$router->put('/api/proveedores/{id}', [$proveedorController, 'update']);
$router->delete('/api/proveedores/{id}', [$proveedorController, 'destroy']);
$router->get('/api/productos', [$productoController, 'index']);
$router->post('/api/productos', [$productoController, 'store']);
$router->put('/api/productos/{id}', [$productoController, 'update']);
$router->delete('/api/productos/{id}', [$productoController, 'destroy']);
$router->get('/api/usuarios', [$usuarioController, 'index']);
$router->get('/api/usuarios/roles', [$usuarioController, 'roles']);
$router->post('/api/usuarios', [$usuarioController, 'store']);
$router->put('/api/usuarios/{id}', [$usuarioController, 'update']);
$router->put('/api/usuarios/{id}/estado', [$usuarioController, 'changeStatus']);
$router->get('/api/empresas', [$empresaController, 'index']);
$router->get('/api/empresas/{id}', [$empresaController, 'show']);
$router->post('/api/empresas', [$empresaController, 'store']);
$router->put('/api/empresas/{id}', [$empresaController, 'update']);
$router->delete('/api/empresas/{id}', [$empresaController, 'destroy']);

return $router;
