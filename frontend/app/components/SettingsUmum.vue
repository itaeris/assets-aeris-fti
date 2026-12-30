<script setup lang="ts">
import { companySelectItems } from '~/utils/companyBrand'
import {
  defaultSettingsLists,
  fallbackSettings,
  settingsListGroups,
  type AppSettings,
  type SettingsListKey
} from '~/composables/useAppSettings'

const toast = useToast()
const colorMode = useColorMode()
const { user } = useAuth()
const { settings, load, save, addOption, removeOption } = useAppSettings()
const saving = ref(false)
const adding = ref(false)
const newOption = ref('')
const activeList = ref<SettingsListKey>('departments')

const form = reactive(fallbackSettings())
const reminderDays = reactive({ first: 30, second: 14, third: 7 })

const canEdit = computed(() => user.value?.role === 'admin' && !!settings.value?.can_edit)
const themeItems = [
  { label: 'Ikuti sistem', value: 'system' },
  { label: 'Terang', value: 'light' },
  { label: 'Gelap', value: 'dark' }
]
const currencyItems = [
  { label: 'Rupiah (IDR)', value: 'IDR' },
  { label: 'Dollar (USD)', value: 'USD' }
]
const paymentItems = [
  { label: 'CC', value: 'cc' },
  { label: 'VA', value: 'va' },
  { label: 'QRIS', value: 'qris' }
]

const locationItems = computed(() => form.lists.locations.map(value => ({ label: value, value })))
const departmentItems = computed(() => form.lists.departments.map(value => ({ label: value, value })))
const statusItems = computed(() => form.lists.statuses.map(value => ({ label: value, value })))
const conditionItems = computed(() => form.lists.conditions.map(value => ({ label: value, value })))
const partCategoryItems = computed(() => form.lists.part_categories.map(value => ({ label: value, value })))
const activeItems = computed(() => form.lists[activeList.value] ?? [])

function apply(value: AppSettings) {
  Object.assign(form, {
    ...value,
    lists: {
      ...fallbackSettings().lists,
      ...value.lists
    }
  })
  reminderDays.first = value.subscription_reminder_days[0] ?? 30
  reminderDays.second = value.subscription_reminder_days[1] ?? 14
  reminderDays.third = value.subscription_reminder_days[2] ?? 7
}

onMounted(async () => {
  apply(await load(true) ?? fallbackSettings())
})

function payload() {
  const days = [reminderDays.first, reminderDays.second, reminderDays.third]
    .map(value => Number(value))
    .filter(value => Number.isFinite(value) && value > 0)

  return {
    default_company: form.default_company,
    default_location: form.default_location,
    default_department: form.default_department,
    default_status: form.default_status,
    default_condition: form.default_condition,
    default_part_category: form.default_part_category,
    default_currency: form.default_currency,
    default_payment_method: form.default_payment_method,
    warranty_years: Number(form.warranty_years),
    warranty_alert_days: Number(form.warranty_alert_days),
    subscription_reminder_days: days.length ? days : [30, 14, 7],
    maintenance_days: Number(form.maintenance_days),
    maintenance_days_critical: Number(form.maintenance_days_critical),
    lists: form.lists
  }
}

async function submit() {
  if (!canEdit.value) return
  saving.value = true
  try {
    apply(await save(payload()))
    toast.add({ title: 'Pengaturan disimpan', color: 'success' })
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan pengaturan' : 'Gagal menyimpan pengaturan', color: 'error' })
  } finally {
    saving.value = false
  }
}

async function createOption() {
  const value = newOption.value.trim()
  if (!value || !canEdit.value) return
  adding.value = true
  try {
    apply(await addOption(activeList.value, value))
    newOption.value = ''
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal menambah pilihan' : 'Gagal menambah pilihan', color: 'error' })
  } finally {
    adding.value = false
  }
}

async function dropOption(value: string) {
  if (!canEdit.value) return
  try {
    apply(await removeOption(activeList.value, value))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal menghapus pilihan' : 'Gagal menghapus pilihan', color: 'error' })
  }
}

async function resetActiveList() {
  if (!canEdit.value) return
  form.lists[activeList.value] = [...defaultSettingsLists[activeList.value]]
  await submit()
}
</script>

<template>
  <div class="mt-4 space-y-4">
    <UCard>
      <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h2 class="text-sm font-semibold">Tampilan</h2>
          <p class="mt-1 text-sm text-muted">Pilih tema aplikasi di perangkat ini.</p>
        </div>
        <USelect v-model="colorMode.preference" :items="themeItems" class="w-full sm:w-48" />
      </div>
    </UCard>

    <UCard>
      <div class="mb-4">
        <h2 class="text-sm font-semibold">Nilai awal form</h2>
        <p class="mt-1 text-sm text-muted">Dipakai saat menambah aset, part, atau langganan baru.</p>
      </div>

      <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
        <UFormField label="Brand">
          <USelect v-model="form.default_company" :items="companySelectItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Lokasi">
          <USelect v-model="form.default_location" :items="locationItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Divisi">
          <USelect v-model="form.default_department" :items="departmentItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Status aset">
          <USelect v-model="form.default_status" :items="statusItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Kondisi">
          <USelect v-model="form.default_condition" :items="conditionItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Kategori part">
          <USelect v-model="form.default_part_category" :items="partCategoryItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Mata uang langganan">
          <USelect v-model="form.default_currency" :items="currencyItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Metode bayar langganan">
          <USelect v-model="form.default_payment_method" :items="paymentItems" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Masa garansi default (tahun)">
          <UInput v-model.number="form.warranty_years" type="number" min="1" max="10" :disabled="!canEdit" class="w-full" />
        </UFormField>
      </form>
    </UCard>

    <UCard>
      <div class="mb-4">
        <h2 class="text-sm font-semibold">Pengingat</h2>
        <p class="mt-1 text-sm text-muted">Atur kapan garansi, maintenance, dan langganan muncul di notifikasi.</p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <UFormField label="Garansi hampir habis (hari)">
          <UInput v-model.number="form.warranty_alert_days" type="number" min="7" max="365" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Maintenance perangkat (hari)">
          <UInput v-model.number="form.maintenance_days" type="number" min="30" max="730" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Maintenance server & network (hari)">
          <UInput v-model.number="form.maintenance_days_critical" type="number" min="14" max="365" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Pengingat langganan pertama (hari)">
          <UInput v-model.number="reminderDays.first" type="number" min="1" max="365" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Pengingat stop langganan kedua (hari)">
          <UInput v-model.number="reminderDays.second" type="number" min="1" max="365" :disabled="!canEdit" class="w-full" />
        </UFormField>
        <UFormField label="Pengingat stop langganan ketiga (hari)">
          <UInput v-model.number="reminderDays.third" type="number" min="1" max="365" :disabled="!canEdit" class="w-full" />
        </UFormField>
      </div>
    </UCard>

    <UCard>
      <div class="mb-4">
        <h2 class="text-sm font-semibold">Daftar pilihan</h2>
        <p class="mt-1 text-sm text-muted">Pilihan ini dipakai bersama di semua form. Perubahan langsung tersimpan.</p>
      </div>

      <div class="flex flex-col gap-3 sm:flex-row">
        <USelect v-model="activeList" :items="settingsListGroups.map(item => ({ label: item.label, value: item.key }))" class="w-full sm:w-56" />
        <form class="flex min-w-0 flex-1 gap-2" @submit.prevent="createOption">
          <UInput v-model="newOption" :disabled="!canEdit" placeholder="Tambah pilihan baru" class="w-full" />
          <UButton type="submit" :disabled="!canEdit" :loading="adding" label="Tambah" />
        </form>
      </div>

      <div class="mt-4 flex flex-wrap gap-2">
        <UBadge
          v-for="item in activeItems"
          :key="item"
          color="neutral"
          variant="subtle"
          class="gap-1"
        >
          {{ item }}
          <button
            v-if="canEdit"
            type="button"
            class="rounded p-0.5 text-dimmed hover:text-error"
            :aria-label="`Hapus ${item}`"
            @click="dropOption(item)"
          >
            <UIcon name="i-lucide-x" class="size-3" />
          </button>
        </UBadge>
        <p v-if="!activeItems.length" class="text-sm text-dimmed">Belum ada pilihan di daftar ini.</p>
      </div>

      <div class="mt-4 flex justify-end">
        <UButton color="neutral" variant="outline" :disabled="!canEdit" label="Kembalikan daftar ini" @click="resetActiveList" />
      </div>
    </UCard>

    <div class="flex justify-end">
      <UButton :disabled="!canEdit" :loading="saving" label="Simpan pengaturan" @click="submit" />
    </div>
  </div>
</template>
