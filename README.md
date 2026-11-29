# Sistema de gestión empresarial y contabilidad

El frontend está ubicado en `frontend/` y utiliza Vue 3 con Vite.

## Estructura inicial

El backend PHP nativo se encuentra en `backend/`. El flujo de la API es:
Vue → proxy HTTP de Vite → Apache de Laragon → Router → Controller → Model →
PDO → MySQL. Las consultas SQL se mantienen en los Models.

- `backend/app/Config/`: conexión PDO.
- `backend/app/Core/`: Router, Controller y respuestas JSON.
- `backend/app/Controllers/`: controladores HTTP.
- `backend/app/Models/`: acceso a datos.
- `backend/app/Middleware/`: inicio seguro de sesiones PHP.
- `backend/app/Helpers/`: carga de variables de entorno y registro de errores.
- `backend/routes/api.php`: rutas disponibles.
- `backend/public/index.php`: punto de entrada y autoload nativo.
- `backend/storage/logs/`: logs privados, excluidos de Git.

## Configuración local

```powershell
Copy-Item backend\.env.example backend\.env
```

Edita `backend\.env` con el host, puerto, usuario y contraseña de MySQL.
`DB_NAME` debe ser `sistemacontable`. No subas ese archivo al repositorio.
El cargador nativo también acepta variables de entorno del servidor, que tienen
prioridad sobre los valores del archivo.

Para habilitar el módulo de empresas, establece `APP_ENV=local`. El archivo de
ejemplo usa `APP_ENV=production` y mantiene las escrituras desactivadas por
defecto. La lectura del módulo solo se permite desde el entorno local y
solicitudes loopback. Las altas y ediciones requieren además
`APP_ENABLE_TEST_WRITES=true`; las eliminaciones requieren también
`APP_ENABLE_TEST_DELETES=true` y confirmación explícita. No habilites estas
opciones en producción. La configuración local que utilicé para probar mantiene
ambas opciones de escritura en `false`.

En Laragon, inicia Apache y MySQL. El host virtual detectado para este proyecto
es `http://GestionEmpresarial_de_Contabilidad.test`. Apache debe tener activo
`mod_rewrite` y permitir archivos `.htaccess`. El `.htaccess` de `backend/`
restringe el acceso a los archivos internos y envía las rutas públicas al
front controller.

## Desarrollo del frontend

Desde la raíz:

```powershell
cd frontend
npm install
npm run dev
```

Vite reenvía `/api` al host virtual de Laragon; no necesita un servidor PHP en
un puerto fijo. Si Laragon usa otro host, crea `frontend\.env.local` (ignorado
por Git) y define `VITE_API_PROXY_TARGET=http://tu-host-laragon.test`.
`VITE_API_BASE_URL` permite cambiar el prefijo HTTP usado por el servicio
centralizado `frontend/src/services/api.js`; las cookies se envían con
`credentials: 'include'`.

## Comprobación de la API

- `GET http://GestionEmpresarial_de_Contabilidad.test/backend/public/api/health`
  confirma que PHP y el Router responden.
- `GET http://GestionEmpresarial_de_Contabilidad.test/backend/public/api/test-db`
  ejecuta `SELECT DATABASE()` desde un Model y devuelve el nombre de la base
  activa. Si MySQL no está disponible, responde con HTTP 503 y un mensaje sin
  credenciales ni detalles internos.
- Desde Vue, `api.get('/health')` y `api.get('/test-db')` usan el proxy de Vite.
- El módulo EMPRESAS usa `GET /api/empresas` y
  `GET /api/empresas/{id}` para consultar; también registra
  `POST /api/empresas`, `PUT /api/empresas/{id}` y
  `DELETE /api/empresas/{id}`. Las rutas de empresas solo se exponen en modo
  local; las escrituras están protegidas por las opciones anteriores.

Las respuestas tienen el formato `{ "success": true, "message": "...",
"data": { ... } }`. Las respuestas de error usan el mismo formato y códigos
HTTP apropiados.

## Base de datos

[`database/sistema-contable.sql`](database/sistema-contable.sql) solo contiene
comentarios, por lo que todavía no define tablas ni permite inicializar
`sistemacontable`. Hay un volcado distinto en `Db_sistemaContable.sql`; no se
importó ni modificó automáticamente. En ese volcado, las claves foráneas de
`compras`, `ventas` y `movimientos` apuntan a cuentas/pagos desde el lado
inverso al que sugieren las columnas de las tablas relacionadas. Revisar esas
relaciones antes de usar ese volcado; no se corrigieron en esta tarea. La tabla
`empresas` de ese volcado tiene `empresa_id` (INT autoincremental), `razon_social`
(VARCHAR(150)), `ruc` (VARCHAR(11), único), `direccion` (VARCHAR(200)),
`telefono` (VARCHAR(20)), `correo` (VARCHAR(100)), `fecha_registro` (DATE) y
`estado` (VARCHAR(20)). El Model consulta únicamente esas columnas. El borrado
puede ser rechazado por las referencias existentes desde empresas, usuarios,
clientes, productos, proveedores, categorías y movimientos.

## Compilación y vista previa

```powershell
cd frontend
npm run build
npm run preview
```

Vite genera los archivos en `frontend/dist/`. La publicación de esa compilación
en Apache y su URL pública todavía requieren configuración manual; el proxy
descrito arriba corresponde al servidor de desarrollo de Vite.
