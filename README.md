# Sistema de gestión empresarial y contabilidad

El frontend está ubicado en `frontend/` y utiliza Vue 3 con Vite.

## Desarrollo

Desde la raíz del proyecto:

```powershell
cd frontend
npm install
npm run dev
```

## Compilación y vista previa

```powershell
cd frontend
npm run build
npm run preview
```

Con la configuración actual, Vite genera los archivos de compilación en
`frontend/dist/`.

Para servir la compilación directamente desde Apache/PHP habrá que decidir cuál
será la carpeta pública final del proyecto y ajustar `build.outDir` (y, si la
aplicación se publica bajo una ruta distinta de la raíz, `base`) para que los
archivos generados y sus recursos usen esas ubicaciones. Esa salida de
producción no está configurada todavía.
