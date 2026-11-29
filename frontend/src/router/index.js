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

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', name: 'login', component: LoginView },
    {
      path: '/',
      component: MainLayout,
      children: [
        { path: '', name: 'dashboard', component: DashboardView, meta: { title: 'Dashboard' } },
        { path: 'empresas', name: 'empresas', component: EmpresasView, meta: { title: 'Empresas' } },
        { path: 'usuarios', name: 'usuarios', component: UsuariosView, meta: { title: 'Usuarios' } },
        { path: 'clientes', name: 'clientes', component: ClientesView, meta: { title: 'Clientes' } },
        { path: 'proveedores', name: 'proveedores', component: ProveedoresView, meta: { title: 'Proveedores' } },
        { path: 'productos', name: 'productos', component: ProductosView, meta: { title: 'Productos' } },
        { path: 'compras', name: 'compras', component: ComprasView, meta: { title: 'Compras' } },
        { path: 'ventas', name: 'ventas', component: VentasView, meta: { title: 'Ventas' } },
        { path: 'movimientos', name: 'movimientos', component: MovimientosView, meta: { title: 'Movimientos' } },
        { path: 'cuentas-cobrar', name: 'cuentas-cobrar', component: CuentasCobrarView, meta: { title: 'Cuentas por cobrar' } },
        { path: 'cuentas-pagar', name: 'cuentas-pagar', component: CuentasPagarView, meta: { title: 'Cuentas por pagar' } },
        { path: 'informes', name: 'informes', component: InformesView, meta: { title: 'Informes' } },
        { path: 'estadisticas', name: 'estadisticas', component: EstadisticasView, meta: { title: 'Estadísticas' } },
      ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | ContaGestión` : 'ContaGestión'
})

export default router
