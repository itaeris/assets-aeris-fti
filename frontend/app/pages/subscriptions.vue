<script setup lang="ts">
import type { ExchangeRate, Subscription, SubscriptionPayment } from '~/types/operations'
import { dollar, formatDate, formatMoney, rupiah } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const view = ref('monthly')
const open = ref(false)
const editing = ref<Subscription | null>(null)
const preview = ref<Subscription | null>(null)
const paying = ref<Subscription | null>(null)
const today = new Date().toISOString().slice(0, 10)
const payForm = reactive({
  paid_on: today,
  amount: 0,
  payment_method: 'cc' as 'cc' | 'va' | 'qris'
})

function blankForm() {
  return {
    name: '',
    vendor: '',
    website_url: '',
    usage_reason: '',
    department: 'IT',
    billing_cycle: 'monthly' as 'monthly' | 'yearly',
    cost_mode: 'fixed' as 'fixed' | 'variable',
    currency: 'IDR' as 'IDR' | 'USD',
    payment_method: 'cc' as 'cc' | 'va' | 'qris',
    amount: 0,
    started_on: today,
    notes: ''
  }
}

const form = reactive(blankForm())
const paymentMethods = [
  { label: 'CC', value: 'cc' },
  { label: 'VA', value: 'va' },
  { label: 'QRIS', value: 'qris' }
]

function methodLabel(method: string | null | undefined) {
  return paymentMethods.find(item => item.value === method)?.label ?? '-'
}

const { data: rate, refresh: refreshRate } = useApiFetch<ExchangeRate>(`${apiBase}/exchange-rates/usd-idr`, {
  lazy: true,
  server: false
})

let rateTimer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  rateTimer = setInterval(() => { refreshRate() }, 30000)
})
onBeforeUnmount(() => {
  if (rateTimer) clearInterval(rateTimer)
})

const convertedIdr = computed(() => {
  if (form.currency !== 'USD') return form.amount
  return Math.round((Number(form.amount) || 0) * (rate.value?.rate ?? 0))
})

const showUsd = ref(false)

function formatTotal(idr: number) {
  if (showUsd.value && rate.value?.rate) return dollar.format(idr / rate.value.rate)
  return rupiah.format(idr)
}

const tabs = [
  { label: 'Monthly Cost', value: 'monthly' },
  { label: 'Yearly Cost', value: 'yearly' },
  { label: 'Payments & Forecast', value: 'payments' },
  { label: 'Renewal Checklist', value: 'renewal' },
  { label: 'Discontinued', value: 'discontinued' },
  { label: 'Payment History', value: 'history' }
]

const { data, status } = useApiFetch<{
  monthly_cost: number
  yearly_cost: number
  exchange_rate?: ExchangeRate
  data: Subscription[] | SubscriptionPayment[]
  paid?: SubscriptionPayment[]
  forecast?: { id: number, name: string, next_due_on: string, currency: 'IDR' | 'USD', amount: number, amount_idr: number, department: string }[]
}>(`${apiBase}/subscriptions`, {
  lazy: true,
  server: false,
  query: computed(() => ({ view: view.value })),
  watch: [version, view]
})

const settledView = ref<string | null>(null)
watch(view, () => {
  settledView.value = null
})
watch([status, data], () => {
  if (status.value === 'success' && data.value) settledView.value = view.value
}, { immediate: true })

const tableLoading = computed(() => status.value !== 'error' && (status.value !== 'success' || settledView.value !== view.value))
const subscriptions = computed(() => (view.value === 'history' ? [] : (data.value?.data as Subscription[] | undefined) ?? []))
const hasTrackerRows = computed(() => subscriptions.value.some(row => row.cost_mode === 'variable' && row.status !== 'discontinued'))
const history = computed(() => (view.value === 'history' ? (data.value?.data as SubscriptionPayment[] | undefined) ?? [] : []))

function startCreate() {
  editing.value = null
  Object.assign(form, blankForm())
  open.value = true
}

function startEdit(row: Subscription) {
  editing.value = row
  Object.assign(form, {
    name: row.name,
    vendor: row.vendor,
    website_url: row.website_url ?? '',
    usage_reason: row.usage_reason ?? '',
    department: row.department,
    billing_cycle: row.billing_cycle,
    cost_mode: row.cost_mode ?? 'fixed',
    currency: row.currency,
    payment_method: row.payment_method ?? 'cc',
    amount: row.cost_mode === 'variable' ? (row.estimated_amount ?? row.amount) : row.amount,
    started_on: row.started_on.slice(0, 10),
    notes: row.notes ?? ''
  })
  open.value = true
}

async function save() {
  if (editing.value) {
    await send(`/subscriptions/${editing.value.id}`, { method: 'PUT', body: form })
    toast.add({ title: 'Langganan diperbarui', color: 'success' })
  } else {
    await send('/subscriptions', { method: 'POST', body: form })
    toast.add({ title: 'Langganan ditambahkan dan pembayaran tercatat', color: 'success' })
  }
  open.value = false
}

function originalPeriodAmount(row: Subscription) {
  const amount = Number(row.amount) || 0
  if (view.value === 'yearly') {
    return row.billing_cycle === 'monthly' ? amount * 12 : amount
  }
  return row.billing_cycle === 'yearly' ? amount / 12 : amount
}

async function decide(row: Subscription, decision: 'renew' | 'stop') {
  await send(`/subscriptions/${row.id}/decision`, { method: 'POST', body: { decision } })
}

async function discontinue(row: Subscription) {
  await send(`/subscriptions/${row.id}/discontinue`, { method: 'POST' })
}

async function reactivate(row: Subscription) {
  await send(`/subscriptions/${row.id}/reactivate`, { method: 'POST' })
}

async function remove(row: Subscription) {
  await send(`/subscriptions/${row.id}`, { method: 'DELETE' })
}

function startPay(row: Subscription) {
  paying.value = row
  payForm.paid_on = today
  payForm.amount = row.amount
  payForm.payment_method = row.payment_method ?? 'cc'
}

function renewalActions(row: Subscription) {
  return [[
    { label: 'Hentikan', icon: 'i-lucide-pause-circle', onSelect: () => { decide(row, 'stop') } },
    { label: 'Discontinue', icon: 'i-lucide-ban', color: 'error' as const, onSelect: () => { discontinue(row) } },
    { label: 'Hapus', icon: 'i-lucide-trash-2', color: 'error' as const, onSelect: () => { remove(row) } }
  ]]
}

async function savePayment() {
  if (!paying.value) return
  await send(`/subscriptions/${paying.value.id}/payments`, {
    method: 'POST',
    body: {
      paid_on: payForm.paid_on,
      amount: payForm.amount,
      currency: paying.value.currency,
      payment_method: payForm.payment_method
    }
  })
  toast.add({ title: 'Tagihan tercatat', color: 'success' })
  paying.value = null
}

useSeoMeta({ title: 'Subscription & Licenses · Space Asset' })
</script>

<template>
  <div class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Subscription & Licenses</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Subscription & Licenses</h1>
        <p class="mt-1 text-sm text-muted">Kelola biaya, perpanjangan, dan riwayat pembayaran software.</p>
        <p class="mt-1 h-4 text-xs text-dimmed">
          <template v-if="rate?.rate">
            Kurs realtime 1 USD = {{ rupiah.format(rate.rate) }}
            <span v-if="rate.updated_at"> · {{ new Date(rate.updated_at).toLocaleString('id-ID') }}</span>
          </template>
        </p>
      </div>
      <UButton icon="i-lucide-plus" label="Tambah langganan" @click="startCreate" />
    </div>

    <div class="grid grid-cols-2 gap-3">
      <UCard>
        <div class="flex items-start justify-between gap-2">
          <p class="text-xs text-dimmed">Monthly Cost</p>
          <UButton
            icon="i-lucide-arrow-left-right"
            color="neutral"
            :variant="showUsd ? 'soft' : 'ghost'"
            size="xs"
            :disabled="!rate?.rate"
            :aria-label="showUsd ? 'Tampilkan rupiah' : 'Konversi ke dollar'"
            @click="showUsd = !showUsd"
          />
        </div>
        <USkeleton v-if="!data" class="mt-2 h-8 w-36" />
        <p v-else class="mt-1 text-2xl font-bold">{{ formatTotal(data.monthly_cost) }}</p>
      </UCard>
      <UCard>
        <div class="flex items-start justify-between gap-2">
          <p class="text-xs text-dimmed">Yearly Cost</p>
          <UButton
            icon="i-lucide-arrow-left-right"
            color="neutral"
            :variant="showUsd ? 'soft' : 'ghost'"
            size="xs"
            :disabled="!rate?.rate"
            :aria-label="showUsd ? 'Tampilkan rupiah' : 'Konversi ke dollar'"
            @click="showUsd = !showUsd"
          />
        </div>
        <USkeleton v-if="!data" class="mt-2 h-8 w-40" />
        <p v-else class="mt-1 text-2xl font-bold">{{ formatTotal(data.yearly_cost) }}</p>
      </UCard>
    </div>

    <UTabs v-model="view" :items="tabs" color="neutral" variant="link" />

    <UCard v-if="tableLoading" :ui="{ body: 'p-0 sm:p-0' }">
      <div class="divide-y divide-default">
        <div v-for="n in 6" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <div class="min-w-0 flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-44 max-w-full" />
            <USkeleton class="h-3 w-28" />
          </div>
          <USkeleton class="hidden h-3 w-16 sm:block" />
          <USkeleton class="hidden h-3 w-24 md:block" />
          <USkeleton class="hidden h-3 w-20 lg:block" />
          <USkeleton class="h-5 w-14 rounded-full" />
        </div>
      </div>
    </UCard>

    <UCard v-else-if="view === 'payments'" :ui="{ body: 'p-0 sm:p-0' }">
      <div class="border-b border-default px-4 py-3 font-semibold">Pembayaran tahun ini</div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <tbody>
            <tr v-if="!data?.paid?.length"><td class="px-4 py-8 text-center text-dimmed">Belum ada pembayaran.</td></tr>
            <tr v-for="row in data?.paid" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">{{ row.subscription?.name }}</td>
              <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
              <td class="px-4 py-3 text-right">{{ formatMoney(row.amount, row.currency || row.subscription?.currency) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="border-y border-default px-4 py-3 font-semibold">Perkiraan tagihan sampai akhir tahun</div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <tbody>
            <tr v-if="!data?.forecast?.length"><td class="px-4 py-8 text-center text-dimmed">Tidak ada tagihan tersisa tahun ini.</td></tr>
            <tr v-for="row in data?.forecast" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">{{ row.name }} · {{ row.department }}</td>
              <td class="px-4 py-3">{{ formatDate(row.next_due_on) }}</td>
              <td class="px-4 py-3 text-right">
                <div>{{ formatMoney(row.amount, row.currency) }}</div>
                <div v-if="row.currency === 'USD'" class="text-xs text-dimmed">{{ rupiah.format(row.amount_idr) }}</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UCard v-else-if="view === 'history'" :ui="{ body: 'p-0 sm:p-0' }">
      <table class="w-full text-left text-sm">
        <tbody>
          <tr v-if="!history.length"><td class="px-4 py-12 text-center text-dimmed">Belum ada riwayat pembayaran.</td></tr>
          <tr v-for="row in history" :key="row.id" class="border-b border-default last:border-0">
            <td class="px-4 py-3">{{ row.subscription?.name }}</td>
            <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
            <td class="px-4 py-3 text-right">{{ formatMoney(row.amount, row.currency || row.subscription?.currency) }}</td>
          </tr>
        </tbody>
      </table>
    </UCard>

    <UCard v-else :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Langganan</th>
              <th class="px-4 py-3.5 font-semibold">Divisi</th>
              <th class="px-4 py-3.5 font-semibold">{{ view === 'yearly' ? 'Biaya tahunan' : 'Biaya bulanan' }}</th>
              <th class="px-4 py-3.5 font-semibold">Mulai</th>
              <th class="px-4 py-3.5 font-semibold">Metode</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
              <th class="px-4 py-3.5 font-semibold">Link web</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!subscriptions.length">
              <td colspan="8" class="px-4 py-12 text-center text-dimmed">Tidak ada data pada tampilan ini.</td>
            </tr>
            <tr
              v-for="row in subscriptions"
              :key="row.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="preview = row"
            >
              <td class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                  <div class="font-medium">{{ row.name }}</div>
                  <UBadge v-if="row.cost_mode === 'variable'" color="warning" variant="subtle">Tracker</UBadge>
                </div>
                <div class="text-xs text-dimmed">{{ row.vendor }}</div>
              </td>
              <td class="px-4 py-3">{{ row.department }}</td>
              <td class="px-4 py-3">
                <div>{{ formatMoney(originalPeriodAmount(row), row.currency) }}</div>
                <div v-if="row.cost_mode === 'variable'" class="text-xs text-dimmed">Tagihan terakhir</div>
                <div v-if="row.currency === 'USD'" class="text-xs text-dimmed">{{ rupiah.format(view === 'yearly' ? row.yearly_cost : row.monthly_cost) }}</div>
              </td>
              <td class="px-4 py-3">{{ formatDate(row.started_on) }}</td>
              <td class="px-4 py-3">{{ methodLabel(row.payment_method) }}</td>
              <td class="px-4 py-3">{{ row.status }}</td>
              <td class="px-4 py-3" @click.stop>
                <a
                  v-if="row.website_url"
                  :href="row.website_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-primary hover:underline"
                >{{ row.website_url }}</a>
                <span v-else class="text-dimmed">-</span>
              </td>
              <td class="px-4 py-3 whitespace-nowrap" @click.stop>
                <div class="flex items-center justify-end gap-1">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" @click="preview = row" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" @click="startEdit(row)" />
                  <span v-if="hasTrackerRows" class="inline-flex size-7 items-center justify-center">
                    <UButton v-if="row.cost_mode === 'variable' && row.status !== 'discontinued'" icon="i-lucide-receipt" color="neutral" variant="ghost" size="sm" aria-label="Catat tagihan" @click="startPay(row)" />
                  </span>
                  <UButton v-if="view === 'renewal'" size="sm" label="Perpanjang" @click="decide(row, 'renew')" />
                  <UButton v-else-if="view === 'discontinued'" size="sm" label="Aktifkan lagi" @click="reactivate(row)" />
                  <UDropdownMenu v-if="view === 'renewal'" :items="renewalActions(row)" :content="{ align: 'end' }">
                    <UButton icon="i-lucide-ellipsis" color="neutral" variant="ghost" size="sm" aria-label="Aksi lainnya" />
                  </UDropdownMenu>
                  <UButton v-else icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" aria-label="Hapus" @click="remove(row)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>

    <UModal :open="!!preview" :title="preview?.name" @update:open="value => { if (!value) preview = null }">
      <template #body>
        <dl v-if="preview" class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
          <div><dt class="text-xs text-dimmed">Vendor</dt><dd class="font-medium">{{ preview.vendor }}</dd></div>
          <div><dt class="text-xs text-dimmed">Divisi</dt><dd class="font-medium">{{ preview.department }}</dd></div>
          <div class="sm:col-span-2">
            <dt class="text-xs text-dimmed">Link web</dt>
            <dd class="font-medium">
              <a v-if="preview.website_url" :href="preview.website_url" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">{{ preview.website_url }}</a>
              <span v-else>-</span>
            </dd>
          </div>
          <div class="sm:col-span-2"><dt class="text-xs text-dimmed">Alasan pakai service</dt><dd class="font-medium">{{ preview.usage_reason || '-' }}</dd></div>
          <div><dt class="text-xs text-dimmed">Siklus</dt><dd class="font-medium">{{ preview.billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan' }}</dd></div>
          <div><dt class="text-xs text-dimmed">Jenis biaya</dt><dd class="font-medium">{{ preview.cost_mode === 'variable' ? 'Berubah tiap periode' : 'Tetap' }}</dd></div>
          <div><dt class="text-xs text-dimmed">Metode</dt><dd class="font-medium">{{ methodLabel(preview.payment_method) }}</dd></div>
          <div>
            <dt class="text-xs text-dimmed">{{ preview.cost_mode === 'variable' ? 'Tagihan terakhir' : 'Biaya' }}</dt>
            <dd class="font-medium">
              {{ formatMoney(preview.amount, preview.currency) }}
              <span v-if="preview.currency === 'USD'" class="block text-xs font-normal text-dimmed">{{ rupiah.format(preview.amount_idr) }}</span>
            </dd>
          </div>
          <div><dt class="text-xs text-dimmed">Status</dt><dd class="font-medium">{{ preview.status }}</dd></div>
          <div><dt class="text-xs text-dimmed">Mulai</dt><dd class="font-medium">{{ formatDate(preview.started_on) }}</dd></div>
          <div v-if="preview.notes" class="sm:col-span-2"><dt class="text-xs text-dimmed">Catatan</dt><dd class="font-medium">{{ preview.notes }}</dd></div>
        </dl>
      </template>
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton color="neutral" variant="outline" label="Tutup" @click="preview = null" />
          <UButton icon="i-lucide-pencil" label="Edit" @click="preview && startEdit(preview); preview = null" />
        </div>
      </template>
    </UModal>

    <UModal v-model:open="open" :title="editing ? 'Edit langganan' : 'Tambah langganan'">
      <template #body>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
          <UFormField label="Nama" required class="sm:col-span-2"><UInput v-model="form.name" class="w-full" /></UFormField>
          <UFormField label="Vendor" required><UInput v-model="form.vendor" class="w-full" /></UFormField>
          <UFormField label="Divisi"><USelect v-model="form.department" :items="departments" class="w-full" /></UFormField>
          <UFormField label="Link web" required class="sm:col-span-2">
            <UInput v-model="form.website_url" placeholder="https://" required class="w-full" />
          </UFormField>
          <UFormField label="Alasan pakai service" required class="sm:col-span-2">
            <UInput v-model="form.usage_reason" required class="w-full" />
          </UFormField>
          <UFormField label="Siklus"><USelect v-model="form.billing_cycle" :items="[{ label: 'Bulanan', value: 'monthly' }, { label: 'Tahunan', value: 'yearly' }]" class="w-full" /></UFormField>
          <UFormField label="Jenis biaya">
            <USelect v-model="form.cost_mode" :items="[{ label: 'Tetap', value: 'fixed' }, { label: 'Berubah tiap periode', value: 'variable' }]" class="w-full" />
          </UFormField>
          <UFormField label="Mata uang">
            <USelect v-model="form.currency" :items="[{ label: 'Rupiah (IDR)', value: 'IDR' }, { label: 'Dollar (USD)', value: 'USD' }]" class="w-full" />
          </UFormField>
          <UFormField label="Metode pembayaran" class="sm:col-span-2">
            <USelect v-model="form.payment_method" :items="paymentMethods" class="w-full" />
          </UFormField>
          <UFormField :label="form.cost_mode === 'variable' ? (form.currency === 'USD' ? 'Estimasi (USD)' : 'Estimasi (IDR)') : (form.currency === 'USD' ? 'Biaya (USD)' : 'Biaya (IDR)')">
            <UInput v-model.number="form.amount" type="number" min="0" :step="form.currency === 'USD' ? '0.01' : '1'" class="w-full" />
          </UFormField>
          <p v-if="form.cost_mode === 'variable'" class="text-xs text-dimmed sm:col-span-2">Untuk SaaS seperti Vercel atau Supabase. Catat tagihan aktual setiap periode, biayanya boleh lebih atau kurang.</p>
          <p v-if="form.currency === 'USD'" class="text-xs text-dimmed sm:col-span-2">
            <template v-if="rate?.rate">
              Setara {{ rupiah.format(convertedIdr) }} · 1 USD = {{ rupiah.format(rate.rate) }}
            </template>
            <template v-else>Kurs dolar ke rupiah sedang dimuat.</template>
          </p>
          <UFormField label="Mulai"><AppDatePicker v-model="form.started_on" /></UFormField>
          <UFormField label="Catatan" class="sm:col-span-2"><UInput v-model="form.notes" class="w-full" /></UFormField>
          <div class="flex justify-end gap-2 sm:col-span-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="open = false" />
            <UButton type="submit" :label="editing ? 'Simpan perubahan' : 'Simpan'" />
          </div>
        </form>
      </template>
    </UModal>

    <UModal :open="!!paying" title="Catat tagihan" @update:open="value => { if (!value) paying = null }">
      <template #body>
        <form class="grid gap-4" @submit.prevent="savePayment">
          <UFormField label="Tanggal bayar"><AppDatePicker v-model="payForm.paid_on" /></UFormField>
          <UFormField :label="paying?.currency === 'USD' ? 'Jumlah aktual (USD)' : 'Jumlah aktual (IDR)'" required>
            <UInput v-model.number="payForm.amount" type="number" min="0" :step="paying?.currency === 'USD' ? '0.01' : '1'" class="w-full" />
          </UFormField>
          <UFormField label="Metode pembayaran">
            <USelect v-model="payForm.payment_method" :items="paymentMethods" class="w-full" />
          </UFormField>
          <div class="flex justify-end gap-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="paying = null" />
            <UButton type="submit" label="Simpan tagihan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
