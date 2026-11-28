# ContaGestión

Aplicación web de gestión empresarial y contabilidad construida con Vue 3, Vite y JavaScript.

## Arquitectura

- `src/components/`: componentes compartidos, layout y dashboard.
- `src/modules/`: módulos de dominio independientes, con vistas, componentes y servicios locales.
- `src/router/`: rutas de navegación del dashboard y de los doce módulos.
- `src/stores/`: estado global con Pinia para autenticación y empresa seleccionada.
- `src/services/`: almacenamiento local y utilidades de exportación.
- `src/utils/`: formato y validaciones compartidas.
- `database/`: espacios preparados para el modelo DBML y el esquema SQL.

Las operaciones de negocio y la persistencia remota quedan pendientes; los servicios por módulo indican explícitamente que aún no están implementados. El inicio de sesión actual solo sirve como maqueta y no debe utilizarse como control de seguridad en producción.

## Requisitos y ejecución

Requiere Node.js y npm. Desde la carpeta del proyecto:

```sh
npm install
npm run dev
```

Para validar el bundle de producción: `npm run build`.

Dependencias de la aplicación: Vue Router, Pinia, Chart.js, XLSX, jsPDF, jspdf-autotable y lucide-vue-next.
