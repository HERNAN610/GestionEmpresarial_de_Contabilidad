<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppInput from '../../../components/common/AppInput.vue'
import AppButton from '../../../components/common/AppButton.vue'
import { listarClientes } from '../../clientes/services/clienteService'
import { listarProductos } from '../../productos/services/productoService'
import { registrarVenta } from '../services/ventaService'

const emit = defineEmits(['saved', 'cancel'])

const clientes = ref([])
const productos = ref([])
const isLoadingCatalogs = ref(false)
const isSaving = ref(false)
const errorMessage = ref('')

const today = (() => {
  const date = new Date()
  const offset = date.getTimezoneOffset()
  return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 10)
})()

const form = reactive({
  cliente_id: '',
  fecha_venta: today,
  tipo_pago: 'contado',
  fecha_vencimiento: '',
  detalles: [],
})

const draft = reactive({
  producto_id: '',
  cantidad: 1,
})

let nextDetailKey = 1

const activeProducts = computed(() =>
  productos.value.filter(
    (product) => String(product.estado).toLowerCase() === 'activo',
  ),
)

const selectedDraftProduct = computed(() =>
  activeProducts.value.find(
    (product) => String(product.producto_id) === String(draft.producto_id),
  ),
)

const subtotal = computed(() =>
  form.detalles.reduce((total, detail) => {
    const product = findProduct(detail.producto_id)
    return total + (
      product
        ? Number(product.precio_venta) * Number(detail.cantidad || 0)
        : 0
    )
  }, 0),
)

const impuesto = computed(() => Number((subtotal.value * 0.18).toFixed(2)))
const total = computed(() => Number((subtotal.value + impuesto.value).toFixed(2)))

function formatCurrency(value) {
  return new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
  }).format(value)
}

function findProduct(productId) {
  return activeProducts.value.find(
    (product) => String(product.producto_id) === String(productId),
  )
}

function quantityForProduct(productId) {
  return form.detalles
    .filter((detail) => String(detail.producto_id) === String(productId))
    .reduce((sum, detail) => sum + Number(detail.cantidad || 0), 0)
}

function quantityError(detail) {
  const product = findProduct(detail.producto_id)
  if (!product) return ''

  const quantity = Number(detail.cantidad)
  const stock = Number(product.stock)

  if (!Number.isInteger(quantity) || quantity <= 0) {
    return 'La cantidad debe ser un entero positivo.'
  }

  if (quantityForProduct(product.producto_id) > stock) {
    return `El stock disponible es ${stock}.`
  }

  return ''
}

function addDetail() {
  const product = selectedDraftProduct.value
  const quantity = Number(draft.cantidad)

  if (!product) {
    errorMessage.value = 'Selecciona un producto.'
    return
  }

  if (!Number.isInteger(quantity) || quantity <= 0) {
    errorMessage.value = 'La cantidad debe ser un entero positivo.'
    return
  }

  if (quantity > Number(product.stock)) {
    errorMessage.value = `El stock disponible es ${product.stock}.`
    return
  }

  if (
    form.detalles.some(
      (detail) => String(detail.producto_id) === String(product.producto_id),
    )
  ) {
    errorMessage.value = 'El producto ya fue agregado a la venta.'
    return
  }

  form.detalles.push({
    key: nextDetailKey++,
    producto_id: product.producto_id,
    cantidad: quantity,
  })
  draft.producto_id = ''
  draft.cantidad = 1
  errorMessage.value = ''
}

function removeDetail(detailKey) {
  form.detalles = form.detalles.filter((detail) => detail.key !== detailKey)
}

function validate() {
  if (!form.cliente_id) return 'Selecciona un cliente.'
  if (!form.fecha_venta) return 'Selecciona la fecha de venta.'
  if (form.tipo_pago === 'credito' && !form.fecha_vencimiento) {
    return 'Ingresa la fecha de vencimiento.'
  }
  if (
    form.tipo_pago === 'credito'
    && form.fecha_vencimiento < form.fecha_venta
  ) {
    return 'La fecha de vencimiento no puede ser anterior a la fecha de venta.'
  }
  if (form.detalles.length === 0) {
    return 'Agrega al menos un producto.'
  }
  if (form.detalles.some((detail) => quantityError(detail))) {
    return 'Revisa las cantidades de los productos.'
  }

  return ''
}

async function loadCatalogs() {
  isLoadingCatalogs.value = true
  errorMessage.value = ''

  const [clientResult, productResult] = await Promise.allSettled([
    listarClientes(),
    listarProductos(),
  ])

  if (clientResult.status === 'fulfilled') {
    clientes.value = clientResult.value
  }

  if (productResult.status === 'fulfilled') {
    productos.value = productResult.value
  }

  const errors = [clientResult, productResult]
    .filter((result) => result.status === 'rejected')
    .map((result) => result.reason?.message)
    .filter(Boolean)

  if (errors.length > 0) {
    errorMessage.value = errors.join(' ')
  }

  isLoadingCatalogs.value = false
}

async function submit() {
  errorMessage.value = validate()
  if (errorMessage.value) return

  isSaving.value = true

  try {
    const payload = {
      cliente_id: Number(form.cliente_id),
      fecha_venta: form.fecha_venta,
      tipo_pago: form.tipo_pago,
      detalles: form.detalles.map((detail) => ({
        producto_id: Number(detail.producto_id),
        cantidad: Number(detail.cantidad),
      })),
    }

    if (form.tipo_pago === 'credito') {
      payload.fecha_vencimiento = form.fecha_vencimiento
    }

    const sale = await registrarVenta(payload)
    emit('saved', sale)
  } catch (error) {
    errorMessage.value = error?.message || 'No se pudo registrar la venta.'
  } finally {
    isSaving.value = false
  }
}

onMounted(loadCatalogs)
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <section class="section">
      <h3>Datos de la venta</h3>
      <div class="form-grid">
        <div class="field field--wide">
          <label class="field__label" for="venta-cliente">Cliente</label>
          <select
            id="venta-cliente"
            v-model="form.cliente_id"
            :disabled="isLoadingCatalogs"
          >
            <option value="">Selecciona un cliente</option>
            <option
              v-for="client in clientes"
              :key="client.cliente_id"
              :value="client.cliente_id"
            >
              {{ client.nombres }}{{ client.numero_documento ? ` · ${client.numero_documento}` : '' }}
            </option>
          </select>
        </div>

        <div class="field">
          <span class="field__label">Número de comprobante</span>
          <p class="generated-code">Se generará automáticamente al guardar.</p>
        </div>
        <AppInput
          v-model="form.fecha_venta"
          label="Fecha de venta"
          type="date"
        />
        <div class="field">
          <label class="field__label" for="venta-tipo-pago">Tipo de pago</label>
          <select id="venta-tipo-pago" v-model="form.tipo_pago">
            <option value="contado">Contado</option>
            <option value="credito">Crédito</option>
          </select>
        </div>
      </div>
    </section>

    <section class="section">
      <h3>Detalle de productos</h3>
      <div class="product-selector">
        <div class="field product-selector__product">
          <label class="field__label" for="venta-producto">Producto</label>
          <select
            id="venta-producto"
            v-model="draft.producto_id"
            :disabled="isLoadingCatalogs"
          >
            <option value="">Selecciona un producto</option>
            <option
              v-for="product in activeProducts"
              :key="product.producto_id"
              :value="product.producto_id"
              :disabled="
                form.detalles.some(
                  (detail) =>
                    String(detail.producto_id) === String(product.producto_id),
                )
              "
            >
              {{ product.nombre }} · Stock: {{ product.stock }}
            </option>
          </select>
        </div>

        <div class="field product-selector__quantity">
          <label class="field__label" for="venta-cantidad">Cantidad</label>
          <input
            id="venta-cantidad"
            v-model="draft.cantidad"
            type="number"
            min="1"
            step="1"
            :max="selectedDraftProduct?.stock"
          />
        </div>

        <div class="product-selector__info">
          <span>Precio unitario</span>
          <strong>
            {{ formatCurrency(Number(selectedDraftProduct?.precio_venta || 0)) }}
          </strong>
          <span>Stock disponible</span>
          <strong>{{ selectedDraftProduct?.stock ?? '—' }}</strong>
        </div>

        <AppButton
          type="button"
          variant="secondary"
          :disabled="isLoadingCatalogs || !selectedDraftProduct"
          @click="addDetail"
        >
          Agregar producto
        </AppButton>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Producto</th>
              <th>Precio unitario</th>
              <th>Stock</th>
              <th>Cantidad</th>
              <th>Subtotal</th>
              <th><span class="sr-only">Acciones</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="detail in form.detalles" :key="detail.key">
              <td>{{ findProduct(detail.producto_id)?.nombre }}</td>
              <td>{{ formatCurrency(Number(findProduct(detail.producto_id)?.precio_venta || 0)) }}</td>
              <td>{{ findProduct(detail.producto_id)?.stock }}</td>
              <td>
                <input
                  v-model="detail.cantidad"
                  class="table-input"
                  type="number"
                  min="1"
                  step="1"
                  :max="findProduct(detail.producto_id)?.stock"
                  :aria-label="`Cantidad de ${findProduct(detail.producto_id)?.nombre}`"
                />
                <small v-if="quantityError(detail)" class="field-error">
                  {{ quantityError(detail) }}
                </small>
              </td>
              <td>
                {{
                  formatCurrency(
                    Number(findProduct(detail.producto_id)?.precio_venta || 0)
                      * Number(detail.cantidad || 0),
                  )
                }}
              </td>
              <td>
                <AppButton
                  type="button"
                  variant="ghost"
                  @click="removeDetail(detail.key)"
                >
                  Eliminar
                </AppButton>
              </td>
            </tr>
            <tr v-if="form.detalles.length === 0">
              <td colspan="6" class="empty">No hay productos agregados.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="section section--summary">
      <h3>Resumen de importes</h3>
      <div class="totals">
        <span>Subtotal <strong>{{ formatCurrency(subtotal) }}</strong></span>
        <span>Impuesto (18%) <strong>{{ formatCurrency(impuesto) }}</strong></span>
        <span class="totals__total">Total <strong>{{ formatCurrency(total) }}</strong></span>
        <small>Los importes definitivos serán calculados por el servidor.</small>
      </div>
    </section>

    <section v-if="form.tipo_pago === 'credito'" class="section">
      <h3>Condiciones de pago</h3>
      <div class="field payment-date">
        <label class="field__label" for="venta-vencimiento">Fecha de vencimiento</label>
        <input
          id="venta-vencimiento"
          v-model="form.fecha_vencimiento"
          type="date"
          :min="form.fecha_venta"
        />
      </div>
    </section>

    <p v-if="errorMessage" class="form-error" role="alert">{{ errorMessage }}</p>

    <div class="actions">
      <AppButton
        type="button"
        variant="secondary"
        :disabled="isSaving"
        @click="emit('cancel')"
      >
        Cancelar
      </AppButton>
      <AppButton
        type="submit"
        :disabled="isSaving || isLoadingCatalogs"
      >
        {{ isSaving ? 'Guardando...' : 'Guardar venta' }}
      </AppButton>
    </div>
  </form>
</template>

<style scoped>
.form { display: grid; gap: 18px; }
.section { display: grid; gap: 14px; padding-bottom: 18px; border-bottom: 1px solid var(--color-border); }
.section:last-of-type { padding-bottom: 0; border-bottom: 0; }
.section h3 { margin: 0; font-size: 1rem; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.field { display: grid; gap: 7px; min-width: 0; }
.field--wide { grid-column: 1 / -1; }
.payment-date { max-width: 280px; }
.field__label { font-size: .88rem; font-weight: 600; }
.generated-code { margin: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: var(--color-muted); background: #f7f9fc; }
select,
input { width: 100%; min-width: 0; border: 1px solid var(--color-border); border-radius: 9px; padding: 11px 12px; color: inherit; background: #fff; outline: none; }
select:focus,
input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(36, 87, 214, .1); }
.product-selector { display: grid; grid-template-columns: minmax(180px, 2fr) 90px minmax(130px, 1fr) auto; gap: 12px; align-items: end; padding: 14px; border-radius: 10px; background: #f7f9fc; }
.product-selector__info { display: grid; grid-template-columns: auto auto; gap: 4px 10px; align-content: center; font-size: .82rem; }
.product-selector__info span { color: var(--color-muted); }
.table-wrap { width: 100%; overflow-x: auto; border: 1px solid var(--color-border); border-radius: 10px; }
table { width: 100%; min-width: 620px; border-collapse: collapse; }
th,
td { padding: 11px 12px; border-bottom: 1px solid var(--color-border); text-align: left; white-space: nowrap; }
th { color: var(--color-muted); background: #fafbfe; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
tbody tr:last-child td { border-bottom: 0; }
.table-input { width: 82px; padding: 8px; }
.field-error { display: block; max-width: 120px; margin-top: 5px; color: #b42318; font-size: .75rem; white-space: normal; }
.empty { color: var(--color-muted); text-align: center; }
.totals { display: grid; justify-items: end; gap: 7px; padding: 14px; border-radius: 10px; background: #f7f9fc; }
.totals span { display: flex; min-width: 250px; justify-content: space-between; gap: 20px; }
.totals__total { font-size: 1.05rem; }
.totals small { color: var(--color-muted); text-align: right; }
.form-error { margin: 0; color: #b42318; font-size: .82rem; }
.actions { display: flex; justify-content: flex-end; gap: 10px; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
@media (max-width: 700px) {
  .form-grid,
  .product-selector { grid-template-columns: 1fr; }
  .field--wide { grid-column: auto; }
  .product-selector__info { grid-template-columns: 1fr auto; }
  .totals span { min-width: 0; width: 100%; }
  .actions { align-items: stretch; flex-direction: column-reverse; }
}
</style>
