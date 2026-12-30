<script setup lang="ts">
import type { Subscription } from '~/types/operations'
import { formatDate, formatMoney, rupiah, subscriptionIdFromSlug, subscriptionPath } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const paymentMethods = [
  { label: 'CC', value: 'cc' },
  { label: 'VA', value: 'va' },
  { label: 'QRIS', value: 'qris' }
]

const { data: subscription, status, error } = useApiFetch<Subscription>(
  () => `${config.public.apiBase}/subscriptions/${encodeURIComponent(subscriptionIdFromSlug(String(route.params.slug)))}`,
  { lazy: true, server: false, watch: [() => route.params.slug] }
)

watch(subscription, async (value) => {
  if (!value) return
  const prettyPath = subscriptionPath(value, 'preview')
  if (decodeURIComponent(route.path) !== decodeURIComponent(prettyPath)) {
    await navigateTo(prettyPath, { replace: true })
  }
}, { immediate: true })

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

useSeoMeta({ title: () => subscription.value ? `${subscription.value.name} · Space Asset` : 'Langganan · Space Asset' })
</script>

<template>
  <div v-if="!subscription && status !== 'error'" class="space-y-4">
    <USkeleton class="h-3 w-48" />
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
        <p class="text-xs text-dimmed">Beranda / Subscription & Licenses / Preview</p>
        <div class="flex flex-wrap items-center gap-2">
          <CopyHeading :value="subscription.name" />
          <UBadge v-if="subscription.cost_mode === 'variable'" color="warning" variant="subtle">Tracker</UBadge>
        </div>
        <p class="mt-1 text-sm text-dimmed">{{ subscription.vendor }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UButton to="/subscriptions" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
        <UButton :to="subscriptionPath(subscription, 'manage')" icon="i-lucide-pencil" label="Edit" />
      </div>
    </div>

    <UCard>
      <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
        <CopyField label="Vendor" :value="subscription.vendor" />
        <CopyField label="Divisi" :value="subscription.department" />
        <CopyField label="Link web" :value="subscription.website_url" wide>
          <a v-if="subscription.website_url" :href="subscription.website_url" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">{{ subscription.website_url }}</a>
        </CopyField>
        <CopyField label="Alasan pakai service" :value="subscription.usage_reason" wide />
        <CopyField label="Siklus" :value="subscription.billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan'" />
        <CopyField label="Jenis biaya" :value="subscription.cost_mode === 'variable' ? 'Berubah tiap periode' : 'Tetap'" />
        <CopyField label="Metode" :value="methodLabel(subscription.payment_method)" />
        <CopyField :label="subscription.cost_mode === 'variable' ? 'Tagihan terakhir' : 'Biaya'" :value="formatMoney(subscription.amount, subscription.currency)">
          {{ formatMoney(subscription.amount, subscription.currency) }}
          <span v-if="subscription.currency === 'USD'" class="block text-xs font-normal text-dimmed">{{ rupiah.format(subscription.amount_idr) }}</span>
        </CopyField>
        <CopyField label="Status" :value="subscription.status" />
        <CopyField label="Mulai" :value="formatDate(subscription.started_on)" />
        <CopyField label="Jatuh tempo berikutnya" :value="formatDate(subscription.next_due_on)" />
        <CopyField v-if="subscription.notes" label="Catatan" :value="subscription.notes" wide />
      </dl>
    </UCard>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="border-b border-default px-4 py-3">
        <h2 class="text-base font-semibold">Invoice per {{ subscription.billing_cycle === 'yearly' ? 'tahun' : 'bulan' }}</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[36rem] text-left text-sm">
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
              <td class="px-4 py-3 text-right">
                <UButton
                  v-if="row.has_invoice"
                  size="xs"
                  color="neutral"
                  variant="outline"
                  icon="i-lucide-file-text"
                  :label="row.invoice_original_name || 'Lihat invoice'"
                  @click="openInvoice(row.id)"
                />
                <span v-else class="text-dimmed">Belum ada</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
