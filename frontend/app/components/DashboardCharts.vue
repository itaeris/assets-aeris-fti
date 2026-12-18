<script setup lang="ts">
import type { Chart, ChartConfiguration } from 'chart.js'
import type { Dashboard } from '~/types/inventory'
import { categoryColor, rupiah, rupiahShort } from '~/utils/format'

const props = defineProps<{ dashboard: Dashboard }>()
const colorMode = useColorMode()

const trendEl = ref<HTMLCanvasElement | null>(null)
const categoryEl = ref<HTMLCanvasElement | null>(null)
const deptEl = ref<HTMLCanvasElement | null>(null)
const statusEl = ref<HTMLCanvasElement | null>(null)
const charts: Chart[] = []
let renderToken = 0

const statusHex: Record<string, string> = {
  Tersedia: '#10b981',
  Dipakai: '#3b82f6',
  Perbaikan: '#f59e0b',
  Rusak: '#f43f5e',
  Dihapus: '#a3a3a3'
}

const trendValue = computed(() => props.dashboard.trend.reduce((sum, point) => sum + point.value, 0))
const trendUnits = computed(() => props.dashboard.trend.reduce((sum, point) => sum + point.units, 0))
const activeTotal = computed(() => props.dashboard.categories.reduce((sum, item) => sum + item.count, 0))

function destroy() {
  charts.splice(0).forEach(chart => chart.destroy())
}

function fromZero(axis: 'x' | 'y') {
  return (ctx: { type: string, datasetIndex: number, chart: Chart }) => {
    if (ctx.type !== 'data') return undefined
    const dataset = ctx.chart.data.datasets[ctx.datasetIndex] as { yAxisID?: string, xAxisID?: string }
    const axisId = axis === 'y' ? dataset?.yAxisID || 'y' : dataset?.xAxisID || 'x'
    return ctx.chart.scales[axisId]?.getPixelForValue(0)
  }
}

async function render() {
  const token = ++renderToken
  await nextTick()
  await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)))
  if (token !== renderToken || !trendEl.value || !categoryEl.value || !deptEl.value || !statusEl.value) return
  const { Chart, registerables } = await import('chart.js')
  if (token !== renderToken) return
  Chart.register(...registerables)
  destroy()

  const dark = colorMode.value === 'dark'
  const text = dark ? '#a3a3a3' : '#64748b'
  const grid = dark ? 'rgba(163,163,163,0.14)' : 'rgba(100,116,139,0.14)'
  const surface = dark ? '#1c1c1c' : '#ffffff'
  const tooltip = {
    backgroundColor: dark ? '#2a2a2a' : '#27272a',
    padding: 10,
    cornerRadius: 8,
    boxPadding: 4
  }
  Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif'
  Chart.defaults.color = text

  const months = props.dashboard.trend.map(point => new Date(`${point.month}-01T00:00:00`).toLocaleDateString('id-ID', { month: 'short', year: '2-digit' }))

  const make = (el: HTMLCanvasElement, config: ChartConfiguration) => {
    charts.push(new Chart(el, config))
  }

  make(trendEl.value, {
    type: 'bar',
    data: {
      labels: months,
      datasets: [
        {
          type: 'line',
          label: 'Jumlah unit',
          data: props.dashboard.trend.map(point => point.units),
          yAxisID: 'y',
          borderColor: '#3b82f6',
          backgroundColor: '#3b82f6',
          tension: 0.35,
          pointRadius: 3,
          borderWidth: 2.5,
          order: 0
        },
        {
          type: 'bar',
          label: 'Nilai pembelian',
          data: props.dashboard.trend.map(point => point.value / 1e6),
          yAxisID: 'y1',
          backgroundColor: dark ? 'rgba(139,92,246,0.4)' : 'rgba(139,92,246,0.28)',
          borderRadius: 6,
          maxBarThickness: 28,
          order: 1
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 18 } },
        tooltip: {
          ...tooltip,
          callbacks: {
            label: (ctx) => ctx.dataset.yAxisID === 'y1' ? ` Nilai: ${rupiah.format(Number(ctx.raw) * 1e6)}` : ` Jumlah: ${ctx.raw} unit`
          }
        }
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid }, title: { display: true, text: 'Unit' } },
        y1: { beginAtZero: true, position: 'right', grid: { display: false }, title: { display: true, text: 'Juta Rp' } }
      },
      animation: { duration: 700, easing: 'easeOutCubic' },
      animations: { y: { from: fromZero('y') } },
      transitions: { resize: { animation: { duration: 0 } } }
    }
  })

  make(categoryEl.value, {
    type: 'doughnut',
    data: {
      labels: props.dashboard.categories.map(item => item.name),
      datasets: [{
        data: props.dashboard.categories.map(item => item.count),
        backgroundColor: props.dashboard.categories.map(item => categoryColor[item.name] ?? '#737373'),
        borderColor: surface,
        borderWidth: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '70%',
      plugins: { legend: { display: false }, tooltip },
      animation: { animateRotate: false, animateScale: true, duration: 700, easing: 'easeOutCubic' },
      transitions: { resize: { animation: { duration: 0 } } }
    }
  } as ChartConfiguration)

  make(deptEl.value, {
    type: 'bar',
    data: {
      labels: props.dashboard.departments.map(item => item.name),
      datasets: [{
        data: props.dashboard.departments.map(item => item.count),
        backgroundColor: '#3b82f6',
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
      },
      animation: { duration: 700, easing: 'easeOutCubic' },
      animations: { y: { from: fromZero('y') } },
      transitions: { resize: { animation: { duration: 0 } } }
    }
  })

  make(statusEl.value, {
    type: 'bar',
    data: {
      labels: props.dashboard.statuses.map(item => item.name),
      datasets: [{
        data: props.dashboard.statuses.map(item => item.count),
        backgroundColor: props.dashboard.statuses.map(item => statusHex[item.name] ?? '#a3a3a3'),
        borderRadius: 6,
        maxBarThickness: 26
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } },
        y: { grid: { display: false } }
      },
      animation: { duration: 700, easing: 'easeOutCubic' },
      animations: { x: { from: fromZero('x') }, y: { duration: 0 } },
      transitions: { resize: { animation: { duration: 0 } } }
    }
  })

  requestAnimationFrame(() => {
    if (token === renderToken) charts.forEach(chart => chart.resize())
  })
}

let shown = false
let observer: ResizeObserver | undefined

onMounted(() => {
  observer = new ResizeObserver(() => {
    const height = trendEl.value?.clientHeight ?? 0
    if (height > 0 && !shown) {
      shown = true
      render()
    } else if (height === 0 && shown) {
      shown = false
      destroy()
    }
  })
  const target = trendEl.value?.parentElement
  if (target) observer.observe(target)
})
watch(() => [props.dashboard.generated_at, colorMode.value], () => {
  if (shown) render()
})
onBeforeUnmount(() => {
  observer?.disconnect()
  destroy()
})
</script>

<template>
  <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <UCard class="xl:col-span-2" :ui="{ body: 'p-4 sm:p-5' }">
      <div class="mb-4 flex items-start justify-between gap-3">
        <div>
          <h2 class="font-semibold">Tren Pembelian Aset</h2>
          <p class="text-xs text-dimmed">Jumlah unit & nilai pembelian, 12 bulan terakhir</p>
        </div>
        <div class="shrink-0 text-right text-xs text-dimmed">
          <div class="text-lg font-bold text-highlighted">{{ rupiahShort(trendValue) }}</div>
          <div>{{ trendUnits }} unit dibeli</div>
        </div>
      </div>
      <div class="relative h-60 sm:h-72 2xl:h-80">
        <canvas ref="trendEl" />
      </div>
    </UCard>

    <UCard :ui="{ body: 'p-4 sm:p-5' }">
      <h2 class="font-semibold">Distribusi per Kategori</h2>
      <p class="mb-4 text-xs text-dimmed">Aset aktif (tidak termasuk yang dihapus)</p>
      <div class="flex flex-col items-center gap-5 sm:flex-row sm:justify-center xl:flex-col">
        <div class="relative size-44 shrink-0 2xl:size-52">
          <canvas ref="categoryEl" />
          <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
            <div class="text-2xl font-bold">{{ activeTotal }}</div>
            <div class="text-xs text-dimmed">unit</div>
          </div>
        </div>
        <ul class="grid w-full grid-cols-2 gap-x-4 gap-y-1.5 text-xs sm:w-72 xl:w-full">
          <li v-for="item in dashboard.categories" :key="item.name" class="flex items-center gap-2">
            <span class="size-2.5 rounded-sm" :style="{ background: categoryColor[item.name] }" />
            <span class="truncate text-muted">{{ item.name }}</span>
            <span class="ms-auto font-semibold">{{ item.count }}</span>
          </li>
        </ul>
      </div>
    </UCard>
  </div>

  <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
    <UCard class="xl:col-span-2" :ui="{ body: 'p-4 sm:p-5' }">
      <h2 class="font-semibold">Aset per Departemen</h2>
      <p class="mb-4 text-xs text-dimmed">Jumlah aset berstatus Dipakai di tiap departemen</p>
      <div class="relative h-60 sm:h-64 2xl:h-72">
        <canvas ref="deptEl" />
      </div>
    </UCard>
    <UCard :ui="{ body: 'p-4 sm:p-5' }">
      <h2 class="font-semibold">Status Aset</h2>
      <p class="mb-4 text-xs text-dimmed">Seluruh aset, termasuk yang sudah dihapus</p>
      <div class="relative h-60 sm:h-64 2xl:h-72">
        <canvas ref="statusEl" />
      </div>
    </UCard>
  </div>
</template>
