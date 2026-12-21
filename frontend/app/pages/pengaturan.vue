<script setup lang="ts">
const ready = ref(false)
onMounted(() => {
  ready.value = true
})

const config = useRuntimeConfig()
const toast = useToast()
const saving = ref(false)
const error = ref('')
const tab = ref('umum')

const tabs = [
  { label: 'Umum', value: 'umum', slot: 'umum', icon: 'i-lucide-sliders-horizontal' },
  { label: 'Profile', value: 'profile', slot: 'profile', icon: 'i-lucide-user' }
]

const form = reactive({
  current_password: '',
  password: '',
  password_confirmation: ''
})

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const result = await $fetch<{ message: string }>(`${config.public.apiBase}/password`, {
      method: 'PUT',
      body: form
    })
    toast.add({ title: result.message, color: 'success' })
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    error.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal mengubah password' : 'Gagal mengubah password'
  } finally {
    saving.value = false
  }
}

useSeoMeta({ title: 'Pengaturan · Space Asset' })
</script>

<template>
  <div v-if="!ready" class="max-w-xl space-y-4">
    <div class="space-y-2">
      <USkeleton class="h-3 w-36" />
      <USkeleton class="h-8 w-40" />
    </div>
    <USkeleton class="h-9 w-48" />
    <UCard>
      <div class="space-y-4">
        <div v-for="n in 4" :key="n" class="flex items-center justify-between gap-4">
          <USkeleton class="h-4 w-24" />
          <USkeleton class="h-4 w-40" />
        </div>
      </div>
    </UCard>
  </div>

  <div v-else class="max-w-xl space-y-4">
    <div>
      <p class="text-xs text-dimmed">Beranda / Pengaturan</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Pengaturan</h1>
    </div>

    <UTabs v-model="tab" :items="tabs" color="neutral" variant="link">
      <template #umum>
        <UCard class="mt-4">
          <dl class="space-y-3 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-dimmed">Database</dt><dd>MySQL · asetdb</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-dimmed">Cache</dt><dd>Redis · ringkasan dashboard 10 menit</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-dimmed">API</dt><dd class="font-mono text-xs">127.0.0.1:8000/api</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-dimmed">Tampilan</dt><dd>Terang / gelap dari tombol di navbar</dd></div>
          </dl>
        </UCard>
      </template>

      <template #profile>
        <UCard class="mt-4">
          <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-dimmed">Nama</dt><dd class="font-medium">Andi Pratama</dd></div>
            <div><dt class="text-xs text-dimmed">Peran</dt><dd class="font-medium">IT Asset Admin</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-dimmed">Email</dt><dd class="font-medium">andi.pratama@asetit.local</dd></div>
          </dl>

          <h2 class="mt-6 text-sm font-semibold">Change Password</h2>
          <p class="mt-1 text-xs text-muted">Password saat ini untuk akun demo: <span class="font-medium text-highlighted">password</span></p>

          <form class="mt-4 space-y-4" @submit.prevent="submit">
            <UFormField label="Password saat ini" required>
              <UInput v-model="form.current_password" type="password" autocomplete="current-password" class="w-full" />
            </UFormField>
            <UFormField label="Password baru" required>
              <UInput v-model="form.password" type="password" autocomplete="new-password" class="w-full" />
            </UFormField>
            <UFormField label="Konfirmasi password baru" required>
              <UInput v-model="form.password_confirmation" type="password" autocomplete="new-password" class="w-full" />
            </UFormField>
            <p v-if="error" class="rounded-lg bg-error/10 px-3 py-2 text-sm text-error">{{ error }}</p>
            <div class="flex justify-end">
              <UButton type="submit" :loading="saving" label="Simpan password" />
            </div>
          </form>
        </UCard>
      </template>
    </UTabs>
  </div>
</template>
