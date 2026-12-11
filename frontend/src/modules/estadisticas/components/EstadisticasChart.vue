<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  type: { type: String, default: 'bar' },
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  options: { type: Object, default: () => ({}) },
})

const canvas = ref(null)
let chart = null

function render() {
  if (!canvas.value) {
    return
  }
  if (chart) {
    chart.destroy()
    chart = null
  }
  chart = new Chart(canvas.value, {
    type: props.type,
    data: { labels: props.labels, datasets: props.datasets },
    options: props.options,
  })
}

watch(
  () => [props.type, props.labels, props.datasets, props.options],
  render,
  { deep: true },
)

onMounted(render)

onBeforeUnmount(() => {
  if (chart) {
    chart.destroy()
    chart = null
  }
})
</script>

<template>
  <div class="estadistica-chart"><canvas ref="canvas" /></div>
</template>

<style scoped>
.estadistica-chart { position: relative; height: 260px; }
</style>

