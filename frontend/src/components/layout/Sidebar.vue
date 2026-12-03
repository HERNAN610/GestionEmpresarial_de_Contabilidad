<script setup>
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import { Activity, BarChart3, Boxes, Building2, CreditCard, FileBarChart, HandCoins, LayoutDashboard, Package, ShoppingBag, ShoppingCart, Truck, Users, Wallet } from 'lucide-vue-next'
import { useAuthStore } from '../../stores/authStore'

const route = useRoute()
const authStore = useAuthStore()
const collapsed = ref(false)
const links = [
  { label: 'Dashboard', to: '/', module: 'dashboard', icon: LayoutDashboard },
  { label: 'Empresas', to: '/empresas', module: 'empresas', icon: Building2 },
  { label: 'Usuarios', to: '/usuarios', module: 'usuarios', icon: Users },
  { label: 'Clientes', to: '/clientes', module: 'clientes', icon: HandCoins },
  { label: 'Proveedores', to: '/proveedores', module: 'proveedores', icon: Truck },
  { label: 'Productos', to: '/productos', module: 'productos', icon: Package },
  { label: 'Compras', to: '/compras', module: 'compras', icon: ShoppingCart },
  { label: 'Ventas', to: '/ventas', module: 'ventas', icon: ShoppingBag },
  { label: 'Movimientos', to: '/movimientos', module: 'movimientos', icon: Activity },
  { label: 'Cuentas por cobrar', to: '/cuentas-cobrar', module: 'cuentas_cobrar', icon: Wallet },
  { label: 'Cuentas por pagar', to: '/cuentas-pagar', module: 'cuentas_pagar', icon: CreditCard },
  { label: 'Informes', to: '/informes', module: 'informes', icon: FileBarChart },
  { label: 'Estadísticas', to: '/estadisticas', module: 'estadisticas', icon: BarChart3 },
]
const visibleLinks = computed(() => links.filter((item) => authStore.hasModuleAccess(item.module)))
</script>

<template>
  <aside class="sidebar" :class="{ 'sidebar--collapsed': collapsed }">
    <div class="brand"><span class="brand__mark"><Boxes :size="21" /></span><span v-if="!collapsed">ContaGestión</span></div>
    <div class="menu-caption" v-if="!collapsed">MENÚ PRINCIPAL</div>
    <nav>
      <RouterLink v-for="item in visibleLinks" :key="item.to" :to="item.to" class="nav-link" :class="{ 'nav-link--active': route.path === item.to }" :title="collapsed ? item.label : undefined">
        <component :is="item.icon" :size="18" /><span v-if="!collapsed">{{ item.label }}</span>
      </RouterLink>
    </nav>
    <button class="collapse-button" @click="collapsed = !collapsed">{{ collapsed ? 'Expandir menú' : 'Contraer menú' }}</button>
  </aside>
</template>

<style scoped>
.sidebar { position: fixed; inset: 0 auto 0 0; z-index: 5; display: flex; width: 250px; flex-direction: column; padding: 22px 14px; background: #fff; border-right: 1px solid var(--color-border); transition: width .2s; }
.sidebar--collapsed { width: 76px; }
.brand { display: flex; align-items: center; gap: 11px; padding: 0 9px 28px; color: #17233b; font-size: 1.05rem; font-weight: 750; white-space: nowrap; }
.brand__mark { display: grid; width: 37px; height: 37px; flex: 0 0 auto; place-items: center; border-radius: 11px; color: white; background: var(--color-primary); }
.menu-caption { padding: 0 11px 10px; color: #99a2b3; font-size: .68rem; font-weight: 700; letter-spacing: .08em; }
nav { display: grid; gap: 4px; overflow-y: auto; }
.nav-link { display: flex; min-height: 42px; align-items: center; gap: 12px; border-radius: 9px; padding: 0 11px; color: #657189; font-size: .88rem; white-space: nowrap; }
.nav-link:hover, .nav-link--active { color: var(--color-primary); background: var(--color-primary-soft); }
.nav-link--active { font-weight: 650; }
.collapse-button { margin-top: auto; border: 0; padding: 12px 4px 0; color: var(--color-muted); background: none; font-size: .8rem; }
@media (max-width: 760px) { .sidebar, .sidebar--collapsed { width: 66px; padding: 18px 8px; } .brand { justify-content: center; padding-inline: 0; } .brand > span:last-child, .menu-caption, .nav-link span, .collapse-button { display: none; } .nav-link { justify-content: center; padding: 0; } }
</style>
