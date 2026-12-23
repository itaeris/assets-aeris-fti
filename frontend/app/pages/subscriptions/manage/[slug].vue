<script setup lang="ts">
import type { ExchangeRate, Subscription } from '~/types/operations'
import { formatDate, formatMoney, rupiah, subscriptionIdFromSlug, subscriptionPath } from '~/utils/format'
import { departments } from '~/composables/useOperations'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { bump } = useInventory()
const today = new Date().toISOString().slice(0, 10)
const saving = ref(false)
const paying = ref(false)
const formError = ref('')
const invoiceBusy = ref<number | null>(null)
const paymentMethods = [
  { label: 'CC', value: 'cc' },
  { label: 'VA', value: 'va' },
  { label: 'QRIS', value: 'qris' }
]

const { data: subscription, status, error, refresh } = useApiFetch<Subscription>(
  () => `${config.public.apiBase}/subscriptions/${encodeURIComponent(subscriptionIdFromSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

const { data: rate } = useApiFetch<ExchangeRate>(`${config.public.apiBase}/exchange-rates/usd-idr`, {
  lazy: true,
  server: false
})

const form = reactive({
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
})

const payForm = reactive({
  paid_on: today,
  amount: 0,
  payment_method: 'cc' as 'cc' | 'va' | 'qris',
  invoice: null as File | null
})

watch(subscription, async (value) => {
  if (!value) return
  const prettyPath = subscriptionPath(value, 'manage')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
    return
  }

  Object.assign(form, {
    name: value.name,
    vendor: value.vendor,
    website_url: value.website_url ?? '',
    usage_reason: value.usage_reason ?? '',
    department: value.department,
    billing_cycle: value.billing_cycle,
    cost_mode: value.cost_mode ?? 'fixed',
    currency: value.currency,
    payment_method: value.payment_method ?? 'cc',
    amount: value.cost_mode === 'variable' ? (value.estimated_amount ?? value.amount) : value.amount,
    started_on: value.started_on.slice(0, 10),
    notes: value.notes ?? ''
  })
  payForm.amount = value.amount
  payForm.payment_method = value.payment_method ?? 'cc'
}, { immediate: true })

const convertedIdr = computed(() => {
  if (form.currency !== 'USD') return form.amount
  return Math.round((Number(form.amount) || 0) * (rate.value?.rate ?? 0))
})

function methodLabel(method: string | null | undefined) {
  return paymentMethods.find(item => item.value === method)?.label ?? '-'
}

function periodLabel(row: { period_start?: string | null, paid_on: string }, cycle: string) {
  const source = row.period_start || row.paid_on
  if (!source) return '-'
  const date = new Date(`${source}T00:00:00`)
  if (cycle === 'yearly') return String(date.getFullYear())
  return date.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' })
}

async function save() {
  if (!subscription.value) return
  saving.value = true
  formError.value = ''
  try {
    await apiFetch(`${config.public.apiBase}/subscriptions/${subscription.value.id}`, {
      method: 'PUT',
      body: form
    })
    bump()
    toast.add({ title: 'Langganan diperbarui', color: 'success' })
    await navigateTo(subscriptionPath({ ...subscription.value, name: form.name }, 'preview'))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    formError.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan' : 'Gagal menyimpan langganan'
  } finally {
    saving.value = false
  }
}

async function savePayment() {
  if (!subscription.value) return
  paying.value = true
  try {
    const body = new FormData()
    body.append('paid_on', payForm.paid_on)
    body.append('amount', String(payForm.amount))
    body.append('currency', subscription.value.currency)
    body.append('payment_method', payForm.payment_method)
    if (payForm.invoice) body.append('invoice', payForm.invoice)
    await apiFetch(`${config.public.apiBase}/subscriptions/${subscription.value.id}/payments`, {
      method: 'POST',
      body
    })
    payForm.invoice = null
    bump()
    toast.add({ title: 'Tagihan tercatat', color: 'success' })
    await refresh()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal mencatat tagihan' : 'Gagal mencatat tagihan', color: 'error' })
  } finally {
    paying.value = false
  }
}

async function attachInvoice(paymentId: number, event: Event) {
  if (!subscription.value) return
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return

  invoiceBusy.value = paymentId
  try {
    const body = new FormData()
    body.append('invoice', file)
    await apiFetch(`${config.public.apiBase}/subscriptions/${subscription.value.id}/payments/${paymentId}/invoice`, {
      method: 'POST',
      body
    })
    toast.add({ title: 'Invoice disimpan', color: 'success' })
    await refresh()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal menyimpan invoice' : 'Gagal menyimpan invoice', color: 'error' })
  } finally {
    invoiceBusy.value = null
  }
}

async function openInvoice(paymentId: number) {
  if (!subscription.value) return
  try {
    const blob = await apiFetch<Blob>(`${config.public.apiBase}/subscriptions/${subscription.value.id}/payments/${paymentId}/invoice`, {
      responseType: 'blob'
    })
    window.open(URL.createObjectURL(blob), '_blank', 'noopener,noreferrer')
  } catch {
    toast.add({ title: 'Invoice tidak bisa dibuka', color: 'error' })
  }
}

async function removeInvoice(paymentId: number) {
  if (!subscription.value) return
  invoiceBusy.value = paymentId
  try {
    await apiFetch(`${config.public.apiBase}/subscriptions/${subscription.value.id}/payments/${paymentId}/invoice`, {
      method: 'DELETE'
    })
    toast.add({ title: 'Invoice dihapus', color: 'success' })
    await refresh()
  } catch {
    toast.add({ title: 'Gagal menghapus invoice', color: 'error' })
  } finally {
    invoiceBusy.value = null
  }
}

function onPayInvoice(event: Event) {
  const input = event.target as HTMLInputElement
  payForm.invoice = input.files?.[0] ?? null
}

useSeoMeta({ title: () => subscription.value ? `Edit ${subscription.value.name} · Space Asset` : 'Edit langganan · Space Asset' })
</script>

<template>
  <div v-if="!subscription && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-40" />
    <USkeleton class="h-8 w-72" />
    <UCard>
      <div class="grid gap-4 sm:grid-cols-2">
        <USkeleton v-for="n in 8" :key="n" class="h-10 w-full" />
      </div>
    </UCard>
  </div>

  <UAlert v-else-if="error || !subscription" color="error" title="Langganan tidak ditemukan" description="Data langganan ini tidak ada atau sudah dihapus." />

  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Subscription & Licenses / Edit</p>
        <div class="flex flex-wrap items-center gap-2">
          <CopyHeading :value="subscription.name" />
          <UBadge v-if="subscription.cost_mode === 'variable'" color="warning" variant="subtle">Tracker</UBadge>
        </div>
        <p class="mt-1 text-sm text-dimmed">{{ subscription.vendor }}</p>
      </div>
      <UButton :to="subscriptionPath(subscription, 'preview')" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
    </div>

    <UCard>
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
        <p v-if="form.currency === 'USD'" class="text-xs text-dimmed sm:col-span-2">
          <template v-if="rate?.rate">
            Setara {{ rupiah.format(convertedIdr) }} · 1 USD = {{ rupiah.format(rate.rate) }}
          </template>
          <template v-else>Kurs dolar ke rupiah sedang dimuat.</template>
        </p>
        <UFormField label="Mulai"><AppDatePicker v-model="form.started_on" /></UFormField>
        <UFormField label="Catatan" class="sm:col-span-2"><UInput v-model="form.notes" class="w-full" /></UFormField>
        <p v-if="formError" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error sm:col-span-2">{{ formError }}</p>
        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton :to="subscriptionPath(subscription, 'preview')" color="neutral" variant="outline" label="Batal" />
          <UButton type="submit" :loading="saving" label="Simpan" />
        </div>
      </form>
    </UCard>

    <UCard>
      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="savePayment">
        <div class="sm:col-span-2">
          <h2 class="text-base font-semibold">Catat tagihan {{ subscription.billing_cycle === 'yearly' ? 'tahunan' : 'bulanan' }}</h2>
          <p class="mt-1 text-sm text-muted">Invoice disimpan di folder lokal sesuai periode langganan.</p>
        </div>
        <UFormField label="Tanggal bayar"><AppDatePicker v-model="payForm.paid_on" /></UFormField>
        <UFormField :label="subscription.currency === 'USD' ? 'Jumlah aktual (USD)' : 'Jumlah aktual (IDR)'" required>
          <UInput v-model.number="payForm.amount" type="number" min="0" :step="subscription.currency === 'USD' ? '0.01' : '1'" class="w-full" />
        </UFormField>
        <UFormField label="Metode pembayaran">
          <USelect v-model="payForm.payment_method" :items="paymentMethods" class="w-full" />
        </UFormField>
        <UFormField label="Invoice">
          <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" class="block w-full text-sm" @change="onPayInvoice">
        </UFormField>
        <div class="flex justify-end sm:col-span-2">
          <UButton type="submit" :loading="paying" label="Simpan tagihan" />
        </div>
      </form>
    </UCard>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="border-b border-default px-4 py-3">
        <h2 class="text-base font-semibold">Invoice per {{ subscription.billing_cycle === 'yearly' ? 'tahun' : 'bulan' }}</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3 font-semibold">Periode</th>
              <th class="px-4 py-3 font-semibold">Tanggal bayar</th>
              <th class="px-4 py-3 font-semibold">Metode</th>
              <th class="px-4 py-3 text-right font-semibold">Jumlah</th>
              <th class="px-4 py-3 text-right font-semibold">Invoice</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!subscription.payments?.length">
              <td colspan="5" class="px-4 py-8 text-center text-dimmed">Belum ada pembayaran.</td>
            </tr>
            <tr v-for="row in subscription.payments" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">{{ periodLabel(row, subscription.billing_cycle) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
              <td class="px-4 py-3">{{ methodLabel(row.payment_method) }}</td>
              <td class="px-4 py-3 text-right">{{ formatMoney(row.amount, row.currency || subscription.currency) }}</td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap items-center justify-end gap-1">
                  <UButton
                    v-if="row.has_invoice"
                    size="xs"
                    color="neutral"
                    variant="ghost"
                    icon="i-lucide-file-text"
                    :label="row.invoice_original_name || 'Lihat'"
                    @click="openInvoice(row.id)"
                  />
                  <label class="inline-flex">
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" class="hidden" :disabled="invoiceBusy === row.id" @change="attachInvoice(row.id, $event)">
                    <UButton as="span" size="xs" color="neutral" variant="outline" :loading="invoiceBusy === row.id" :label="row.has_invoice ? 'Ganti' : 'Attach'" />
                  </label>
                  <UButton
                    v-if="row.has_invoice"
                    size="xs"
                    color="error"
                    variant="ghost"
                    icon="i-lucide-trash-2"
                    aria-label="Hapus invoice"
                    :disabled="invoiceBusy === row.id"
                    @click="removeInvoice(row.id)"
                  />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
