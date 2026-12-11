<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import AppButton from '../../../components/common/AppButton.vue'
import AppDetailsModal from '../../../components/common/AppDetailsModal.vue'
import AppModal from '../../../components/common/AppModal.vue'
import AppPagination from '../../../components/common/AppPagination.vue'
import { useAuthStore } from '../../../stores/authStore'
import ProductoForm from '../components/ProductoForm.vue'
import ProductoTable from '../components/ProductoTable.vue'
import { eliminarProducto, listarProductos } from '../services/productoService'

const authStore = useAuthStore()
const productos = ref([])
const busqueda = ref('')
const filtroEmpresa = ref('')
const filtroEstado = ref('todos')
const paginaActual = ref(1)
const registrosPorPagina = ref(10)
const loading = ref(true)
const error = ref('')
const modalCrearVisible = ref(false)
const productoEnEdicion = ref(null)
const productoEnDetalles = ref(null)
const modalDetallesVisible = ref(false)
const productoEnEliminacion = ref(null)
const modalEliminarVisible = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')
const mensajeOperacion = ref('')
let solicitudListado = 0

const productosFiltrados = computed(() => {
  const termino = busqueda.value.trim().toLocaleLowerCase()
  return productos.value.filter((producto) => {
    const coincideNombre = !termino
      || String(producto.nombre ?? '').toLocaleLowerCase().includes(termino)
    const coincideEmpresa = !filtroEmpresa.value
      || String(producto.empresa_id) === filtroEmpresa.value
    const coincideEstado = filtroEstado.value === 'todos'
      || producto.estado === filtroEstado.value
    return coincideNombre && coincideEmpresa && coincideEstado
  })
})

const empresasFiltro = computed(() => {
  const disponibles = new Map()
  for (const producto of productos.value) {
    const id = String(producto.empresa_id ?? '')
    const razonSocial = String(producto.empresa_razon_social ?? '')
    if (id && razonSocial) disponibles.set(id, { empresa_id: id, razon_social: razonSocial })
  }
  return [...disponibles.values()].sort((a, b) => a.razon_social.localeCompare(b.razon_social))
})

const paginasTotales = computed(() => (
  Math.max(1, Math.ceil(productosFiltrados.value.length / registrosPorPagina.value))
))

const productosPaginados = computed(() => {
  const start = (paginaActual.value - 1) * registrosPorPagina.value
  return productosFiltrados.value.slice(start, start + registrosPorPagina.value)
})

const mensajeVacio = computed(() => (
  productos.value.length > 0
    ? 'No hay productos que coincidan con los filtros.'
    : 'Aún no hay productos registrados.'
))

function formatPrice(value) {
  if (value === null || value === undefined || value === '') return null
  const numericValue = Number(value)
  return Number.isFinite(numericValue) ? numericValue.toFixed(2) : String(value)
}

const camposDetalleProducto = computed(() => {
  const producto = productoEnDetalles.value
  if (!producto) return []
  return [
    { label: 'Identificador', value: producto.producto_id ?? producto.id },
    { label: 'Nombre', value: producto.nombre },
    { label: 'Empresa', value: producto.empresa_razon_social },
    { label: 'Descripción', value: producto.descripcion, multiline: true },
    { label: 'Precio de compra', value: formatPrice(producto.precio_compra) },
    { label: 'Precio de venta', value: formatPrice(producto.precio_venta) },
    { label: 'Stock', value: producto.stock },
    {
      label: 'Estado',
      value: producto.estado === 'activo'
        ? 'Activo'
        : producto.estado === 'inactivo'
          ? 'Inactivo'
          : null,
    },
  ]
})

watch([busqueda, filtroEmpresa, filtroEstado], () => {
  paginaActual.value = 1
})

watch(paginasTotales, (total) => {
  if (paginaActual.value > total) paginaActual.value = total
})

async function cargarProductos() {
  const solicitudActual = ++solicitudListado
  loading.value = true
  error.value = ''

  try {
    const resultado = await listarProductos()
    if (solicitudActual === solicitudListado) {
      productos.value = resultado.map((producto) => ({
        ...producto,
        id: producto.producto_id,
      }))
    }
  } catch (requestError) {
    if (solicitudActual === solicitudListado) {
      error.value = requestError?.status
        ? requestError.message
        : 'No se pudieron cargar los productos. Comprueba la conexión e inténtalo de nuevo.'
    }
  } finally {
    if (solicitudActual === solicitudListado) {
      loading.value = false
    }
  }
}

function limpiarFiltros() {
  busqueda.value = ''
  filtroEmpresa.value = ''
  filtroEstado.value = 'todos'
  paginaActual.value = 1
}

async function actualizarListadoTrasCrear() {
  modalCrearVisible.value = false
  limpiarFiltros()
  mensajeOperacion.value = 'Producto registrado correctamente.'
  await cargarProductos()
}

async function actualizarListadoTrasEditar() {
  productoEnEdicion.value = null
  mensajeOperacion.value = 'Producto actualizado correctamente.'
  await cargarProductos()
}

function solicitarEdicion(producto) {
  mensajeOperacion.value = ''
  productoEnEdicion.value = producto
}

function mostrarDetalles(producto) {
  productoEnDetalles.value = producto
  modalDetallesVisible.value = true
}

function solicitarEliminacion(producto) {
  productoEnEliminacion.value = producto
  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  modalEliminarVisible.value = true
}

function cambiarModalEliminacion(visible) {
  if (eliminando.value && !visible) return

  modalEliminarVisible.value = visible
  if (!visible) {
    productoEnEliminacion.value = null
    errorEliminacion.value = ''
  }
}

async function confirmarEliminacion() {
  if (eliminando.value || !productoEnEliminacion.value) return

  errorEliminacion.value = ''
  mensajeOperacion.value = ''
  if (!authStore.csrfToken) {
    errorEliminacion.value = 'La sesión no tiene un token de seguridad válido. Vuelva a iniciar sesión.'
    return
  }

  eliminando.value = true
  try {
    await eliminarProducto(
      productoEnEliminacion.value.producto_id ?? productoEnEliminacion.value.id,
      authStore.csrfToken,
    )
    mensajeOperacion.value = 'Producto eliminado correctamente.'
    modalEliminarVisible.value = false
    productoEnEliminacion.value = null
    await cargarProductos()
  } catch (requestError) {
    errorEliminacion.value = requestError?.status
      ? requestError.message
      : 'No se pudo eliminar el producto. Comprueba la conexión e inténtalo de nuevo.'
  } finally {
    eliminando.value = false
  }
}

onMounted(cargarProductos)
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-heading">Productos</h1>
        <p class="muted">Catálogo de productos y niveles de inventario.</p>
      </div>
      <AppButton v-if="authStore.canWriteModule('productos')" @click="modalCrearVisible = true">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 5v14M5 12h14" />
        </svg>
        Agregar producto
      </AppButton>
    </div>
    <div class="surface-card module-panel">
      <ProductoForm
        v-if="authStore.canWriteModule('productos')"
        v-model:create-open="modalCrearVisible"
        :producto="productoEnEdicion"
        @created="actualizarListadoTrasCrear"
        @updated="actualizarListadoTrasEditar"
        @cancel="productoEnEdicion = null"
      />
      <div class="filter-toolbar">
        <label class="filter-field filter-field--search">
          <span>Buscar por nombre</span>
          <input v-model="busqueda" type="search" placeholder="Ingrese el nombre del producto" />
        </label>
        <label class="filter-field">
          <span>Empresa</span>
          <select v-model="filtroEmpresa" :disabled="empresasFiltro.length === 0">
            <option value="">Todas las empresas</option>
            <option v-for="empresa in empresasFiltro" :key="empresa.empresa_id" :value="empresa.empresa_id">
              {{ empresa.razon_social }}
            </option>
          </select>
        </label>
        <label class="filter-field">
          <span>Estado</span>
          <select v-model="filtroEstado">
            <option value="todos">Todos</option>
            <option value="activo">Activos</option>
            <option value="inactivo">Inactivos</option>
          </select>
        </label>
        <AppButton variant="secondary" @click="limpiarFiltros">Limpiar filtros</AppButton>
      </div>
      <p class="results-count" aria-live="polite">
        {{ productosFiltrados.length }} {{ productosFiltrados.length === 1 ? 'producto encontrado' : 'productos encontrados' }}
      </p>
      <ProductoTable
        :rows="productosPaginados"
        :loading="loading"
        :error="error"
        :empty-message="mensajeVacio"
        :can-write="authStore.canWriteModule('productos')"
        :can-delete="authStore.canWriteModule('productos')"
        @details="mostrarDetalles"
        @edit="solicitarEdicion"
        @delete="solicitarEliminacion"
        @retry="cargarProductos"
      />
      <AppPagination
        v-model:current-page="paginaActual"
        v-model:page-size="registrosPorPagina"
        :total-items="productosFiltrados.length"
      />
      <p v-if="mensajeOperacion" class="operation-message" role="status">
        {{ mensajeOperacion }}
      </p>
    </div>

    <AppDetailsModal
      v-model="modalDetallesVisible"
      title="Detalles del producto"
      :fields="camposDetalleProducto"
    />

    <AppModal
      :model-value="modalEliminarVisible"
      title="Eliminar producto"
      @update:model-value="cambiarModalEliminacion"
    >
      <div class="delete-confirmation">
        <div class="warning-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 3.5 2.8 19.2a1.5 1.5 0 0 0 1.3 2.3h15.8a1.5 1.5 0 0 0 1.3-2.3L12 3.5Z" />
            <path d="M12 9v5m0 3h.01" />
          </svg>
        </div>
        <div class="delete-copy">
          <p>¿Estás seguro de que deseas eliminar este producto?</p>
          <p class="product-name">{{ productoEnEliminacion?.nombre }}</p>
          <p class="integrity-note">
            Si tiene compras o ventas relacionadas, el sistema conservará el producto y sus movimientos.
          </p>
        </div>
      </div>
      <p v-if="errorEliminacion" class="delete-error" role="alert">
        {{ errorEliminacion }}
      </p>
      <div class="delete-actions">
        <button
          class="cancel-button"
          type="button"
          :disabled="eliminando"
          @click="cambiarModalEliminacion(false)"
        >
          Cancelar
        </button>
        <button
          class="confirm-delete-button"
          type="button"
          :disabled="eliminando"
          @click="confirmarEliminacion"
        >
          {{ eliminando ? 'Eliminando…' : 'Eliminar producto' }}
        </button>
      </div>
    </AppModal>
  </section>
</template>

<style scoped>
.page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 20px; }
.page-header :deep(svg) { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-width: 2; }
.module-panel { display: grid; gap: 24px; padding: 22px; }
.filter-toolbar { display: grid; grid-template-columns: minmax(220px, 2fr) repeat(2, minmax(160px, 1fr)) auto; align-items: end; gap: 12px; }
.filter-field { display: grid; min-width: 0; gap: 7px; color: var(--color-text); font-size: .84rem; font-weight: 600; }
.filter-field input, .filter-field select { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 10px 12px; color: inherit; background: #fff; font: inherit; }
.filter-field input:focus, .filter-field select:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.filter-field select:disabled { cursor: not-allowed; opacity: .65; }
.results-count { margin: -10px 0 0; color: var(--color-muted); font-size: .88rem; }
.operation-message { margin: 0; color: #067647; font-size: .9rem; }
.delete-confirmation { display: grid; grid-template-columns: 44px 1fr; align-items: start; gap: 14px; }
.warning-icon { display: grid; width: 44px; height: 44px; place-items: center; border-radius: 50%; color: #b54708; background: #fffaeb; }
.warning-icon svg { width: 24px; height: 24px; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.delete-copy p { margin: 0; line-height: 1.5; }
.delete-copy .product-name { margin-top: 8px; color: var(--color-text); font-weight: 700; overflow-wrap: anywhere; }
.integrity-note { margin-top: 10px !important; color: var(--color-muted); font-size: .88rem; }
.delete-error { margin: 16px 0 0; color: #b42318; font-size: .9rem; }
.delete-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 24px; }
.cancel-button, .confirm-delete-button { padding: 10px 15px; border: 0; border-radius: 9px; font: inherit; font-weight: 600; cursor: pointer; }
.cancel-button { color: var(--color-text); background: #eef1f6; }
.confirm-delete-button { color: #fff; background: #b42318; }
.confirm-delete-button:hover:not(:disabled) { background: #912018; }
.cancel-button:disabled, .confirm-delete-button:disabled { cursor: not-allowed; opacity: .55; }
@media (max-width: 560px) {
  .module-panel { padding: 16px; }
  .delete-actions { flex-direction: column-reverse; }
  .cancel-button, .confirm-delete-button { width: 100%; }
}
@media (max-width: 900px) {
  .filter-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filter-field--search { grid-column: 1 / -1; }
}
@media (max-width: 520px) {
  .filter-toolbar { grid-template-columns: 1fr; }
  .filter-field--search { grid-column: auto; }
  .filter-toolbar :deep(button) { width: 100%; }
}
</style>
