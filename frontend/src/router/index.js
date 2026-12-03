import { createRouter, createWebHistory } from 'vue-router'
import MainLayout from '../components/layout/MainLayout.vue'
import DashboardView from '../views/DashboardView.vue'
import LoginView from '../views/LoginView.vue'
import NotFoundView from '../views/NotFoundView.vue'
import EmpresasView from '../modules/empresas/views/EmpresasView.vue'
import UsuariosView from '../modules/usuarios/views/UsuariosView.vue'
import ClientesView from '../modules/clientes/views/ClientesView.vue'
import ProveedoresView from '../modules/proveedores/views/ProveedoresView.vue'
import ProductosView from '../modules/productos/views/ProductosView.vue'
import ComprasView from '../modules/compras/views/ComprasView.vue'
import VentasView from '../modules/ventas/views/VentasView.vue'
import MovimientosView from '../modules/movimientos/views/MovimientosView.vue'
import CuentasCobrarView from '../modules/cuentas-cobrar/views/CuentasCobrarView.vue'
import CuentasPagarView from '../modules/cuentas-pagar/views/CuentasPagarView.vue'
import InformesView from '../modules/informes/views/InformesView.vue'
import EstadisticasView from '../modules/estadisticas/views/EstadisticasView.vue'
import AccessDeniedView from '../views/AccessDeniedView.vue'
import { useAuthStore } from '../stores/authStore'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', name: 'login', component: LoginView, meta: { title: 'Iniciar sesión' } },
    { path: '/acceso-denegado', name: 'access-denied', component: AccessDeniedView, meta: { title: 'Acceso denegado' } },
    {
      path: '/',
      component: MainLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'dashboard', component: DashboardView, meta: { title: 'Dashboard', module: 'dashboard' } },
        { path: 'empresas', name: 'empresas', component: EmpresasView, meta: { title: 'Empresas', module: 'empresas' } },
        { path: 'usuarios', name: 'usuarios', component: UsuariosView, meta: { title: 'Usuarios', module: 'usuarios' } },
        { path: 'clientes', name: 'clientes', component: ClientesView, meta: { title: 'Clientes', module: 'clientes' } },
        { path: 'proveedores', name: 'proveedores', component: ProveedoresView, meta: { title: 'Proveedores', module: 'proveedores' } },
        { path: 'productos', name: 'productos', component: ProductosView, meta: { title: 'Productos', module: 'productos' } },
        { path: 'compras', name: 'compras', component: ComprasView, meta: { title: 'Compras', module: 'compras' } },
        { path: 'ventas', name: 'ventas', component: VentasView, meta: { title: 'Ventas', module: 'ventas' } },
        { path: 'movimientos', name: 'movimientos', component: MovimientosView, meta: { title: 'Movimientos', module: 'movimientos' } },
        { path: 'cuentas-cobrar', name: 'cuentas-cobrar', component: CuentasCobrarView, meta: { title: 'Cuentas por cobrar', module: 'cuentas_cobrar' } },
        { path: 'cuentas-pagar', name: 'cuentas-pagar', component: CuentasPagarView, meta: { title: 'Cuentas por pagar', module: 'cuentas_pagar' } },
        { path: 'informes', name: 'informes', component: InformesView, meta: { title: 'Informes', module: 'informes' } },
        { path: 'estadisticas', name: 'estadisticas', component: EstadisticasView, meta: { title: 'Estadísticas', module: 'estadisticas' } },
      ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()
  await authStore.initializeAuth()

  if (to.name === 'login' && authStore.isAuthenticated) {
    const requestedPath = to.query.redirect
    if (
      typeof requestedPath === 'string'
      && requestedPath.startsWith('/')
      && !requestedPath.startsWith('//')
      && !requestedPath.startsWith('/login')
    ) {
      return requestedPath
    }
    return { name: 'dashboard' }
  }

  if (!to.meta.requiresAuth) return true

  if (!authStore.isAuthenticated) {
    return {
      name: 'login',
      query: {
        redirect: to.fullPath,
        ...(authStore.initializationError ? { authError: 'unavailable' } : {}),
      },
    }
  }

  if (
    typeof to.meta.module !== 'string'
    || !authStore.hasModuleAccess(to.meta.module)
    || (to.meta.requiresWrite === true && !authStore.canWriteModule(to.meta.module))
  ) {
    return { name: 'access-denied' }
  }

  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | ContaGestión` : 'ContaGestión'
})

export default router
