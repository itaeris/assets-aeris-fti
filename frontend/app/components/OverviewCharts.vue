<script setup lang="ts">
import type { Chart, ChartConfiguration } from 'chart.js'
import type { Overview } from '~/types/operations'

const props = defineProps<{ overview: Overview }>()
const colorMode = useColorMode()
const laptopEl = ref<HTMLCanvasElement | null>(null)
const partEl = ref<HTMLCanvasElement | null>(null)
const charts: Chart[] = []
let renderToken = 0

function destroy() {
  charts.splice(0).forEach(chart => chart.destroy())
}

async function render() {
  const token = ++renderToken
  await nextTick()
  if (token !== renderToken || !laptopEl.value || !partEl.value) return
  const { Chart, registerables } = await import('chart.js')
  if (token !== renderToken) return
  Chart.register(...registerables)
  destroy()

  const dark = colorMode.value === 'dark'
  const text = dark ? '#a3a3a3' : '#64748b'
  const grid = dark ? 'rgba(163,163,163,0.14)' : 'rgba(100,116,139,0.14)'
  const tooltip = {
    backgroundColor: dark ? '#2a2a2a' : '#27272a',
    padding: 10,
    cornerRadius: 8,
    boxPadding: 4
  }
  Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif'
  Chart.defaults.color = text

  const make = (el: HTMLCanvasElement, config: ChartConfiguration) => {
    charts.push(new Chart(el, config))
  }

  make(laptopEl.value, {
    type: 'doughnut',
    data: {
      labels: ['Dipakai karyawan', 'Stok inventaris'],
      datasets: [{
        data: [props.overview.kpis.in_use, props.overview.kpis.stock],
        backgroundColor: ['#3b82f6', '#10b981'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' }, tooltip }
    }
  })

  make(partEl.value, {
    type: 'bar',
    data: {
      labels: props.overview.parts_by_category.map(item => item.name),
      datasets: [{
        label: 'Qty',
        data: props.overview.parts_by_category.map(item => item.quantity),
        backgroundColor: '#f59e0b',
        borderRadius: 6,
        maxBarThickness: 44
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } }
      }
    }
  })
}

onMounted(() => render())
watch(() => [props.overview, colorMode.value], () => render(), { deep: true })
onBeforeUnmount(() => destroy())
</script>

<template>
  <div class="grid gap-4 lg:grid-cols-2">
    <UCard>
      <h2 class="font-semibold">Inventaris hardware</h2>
      <p class="mb-4 text-xs text-dimmed">Perangkat yang dipakai dibanding yang masih di stok</p>
      <div class="relative mx-auto h-56 max-w-sm">
        <canvas ref="laptopEl" />
      </div>
    </UCard>

    <UCard>
      <h2 class="font-semibold">Part stock</h2>
      <p class="mb-4 text-xs text-dimmed">Jumlah part tersedia per kategori</p>
      <div v-if="!overview.parts_by_category.length" class="flex h-56 items-center justify-center text-sm text-dimmed">
        Belum ada part di stok.
      </div>
      <div v-else class="relative h-56">
        <canvas ref="partEl" />
      </div>
    </UCard>
  </div>
</template>
