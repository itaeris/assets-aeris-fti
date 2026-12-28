<script setup lang="ts">
import type { AuthUser, MenuKey } from '~/utils/menus'
import { appMenus } from '~/utils/menus'

const ready = ref(false)
onMounted(() => {
  ready.value = true
})

const config = useRuntimeConfig()
const toast = useToast()
const { confirmDelete } = useConfirmDelete()
const { user } = useAuth()
const saving = ref(false)
const error = ref('')
const tab = ref('umum')
const userOpen = ref(false)
const editingUser = ref<AuthUser | null>(null)

const tabs = computed(() => [
  { label: 'Umum', value: 'umum', slot: 'umum', icon: 'i-lucide-sliders-horizontal' },
  { label: 'Profile', value: 'profile', slot: 'profile', icon: 'i-lucide-user' },
  ...(user.value?.role === 'admin' ? [{ label: 'User', value: 'user', slot: 'user', icon: 'i-lucide-users' }] : [])
])

const form = reactive({
  current_password: '',
  password: '',
  password_confirmation: ''
})

const userForm = reactive({
  name: '',
  email: '',
  password: '',
  role: 'user' as 'admin' | 'user',
  is_active: true,
  menu_permissions: [] as MenuKey[]
})

const { data: users, refresh: refreshUsers } = useApiFetch<{ menus: { key: MenuKey, label: string }[], data: AuthUser[] }>(`${config.public.apiBase}/users`, {
  lazy: true,
  server: false,
  immediate: false
})

watch([tab, user], () => {
  if (tab.value === 'user' && user.value?.role === 'admin') refreshUsers()
})

function startCreateUser() {
  editingUser.value = null
  Object.assign(userForm, { name: '', email: '', password: '', role: 'user', is_active: true, menu_permissions: [] })
  userOpen.value = true
}

function startEditUser(row: AuthUser) {
  editingUser.value = row
  Object.assign(userForm, {
    name: row.name,
    email: row.email,
    password: '',
    role: row.role,
    is_active: row.is_active,
    menu_permissions: [...row.menu_permissions]
  })
  userOpen.value = true
}

function toggleMenu(key: MenuKey, checked: boolean) {
  userForm.menu_permissions = checked
    ? [...new Set([...userForm.menu_permissions, key])]
    : userForm.menu_permissions.filter(item => item !== key)
}

async function saveUser() {
  const body = {
    ...userForm,
    is_active: userForm.is_active === true || userForm.is_active === 'true',
    password: userForm.password || undefined,
    menu_permissions: userForm.role === 'admin' ? appMenus.map(menu => menu.key) : userForm.menu_permissions
  }
  try {
    if (editingUser.value) {
      await apiFetch(`${config.public.apiBase}/users/${editingUser.value.id}`, { method: 'PUT', body })
      toast.add({ title: 'User diperbarui', color: 'success' })
    } else {
      await apiFetch(`${config.public.apiBase}/users`, { method: 'POST', body })
      toast.add({ title: 'User ditambahkan', color: 'success' })
    }
    userOpen.value = false
    await refreshUsers()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    toast.add({ title: data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal menyimpan user' : 'Gagal menyimpan user', color: 'error' })
  }
}

async function removeUser(row: AuthUser) {
  const ok = await confirmDelete({
    title: 'Hapus user?',
    description: `${row.name} tidak akan bisa masuk lagi.`
  })
  if (!ok) return
  try {
    await apiFetch(`${config.public.apiBase}/users/${row.id}`, { method: 'DELETE' })
    toast.add({ title: 'User dihapus', color: 'success' })
    await refreshUsers()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string } }).data
    toast.add({ title: data?.message || 'Gagal menghapus user', color: 'error' })
  }
}

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const result = await apiFetch<{ message: string }>(`${config.public.apiBase}/password`, {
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
  <div v-if="!ready" class="w-full space-y-4">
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

  <div v-else class="w-full space-y-4">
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
            <div><dt class="text-xs text-dimmed">Nama</dt><dd class="font-medium">{{ user?.name }}</dd></div>
            <div><dt class="text-xs text-dimmed">Peran</dt><dd class="font-medium">{{ user?.role === 'admin' ? 'Admin' : 'User' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-dimmed">Email</dt><dd class="font-medium">{{ user?.email }}</dd></div>
          </dl>

          <h2 class="mt-6 text-sm font-semibold">Change Password</h2>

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

      <template #user>
        <div class="mt-4 space-y-3">
          <div class="flex justify-end">
            <UButton icon="i-lucide-plus" label="Tambah user" @click="startCreateUser" />
          </div>
          <UCard :ui="{ body: 'p-0 sm:p-0' }">
            <table class="w-full text-left text-sm">
              <thead class="border-b border-default">
                <tr>
                  <th class="px-4 py-3 font-semibold">Nama</th>
                  <th class="px-4 py-3 font-semibold">Email</th>
                  <th class="px-4 py-3 font-semibold">Peran</th>
                  <th class="px-4 py-3 font-semibold">Menu</th>
                  <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!users?.data.length">
                  <td colspan="5" class="px-4 py-8 text-center text-dimmed">Belum ada user.</td>
                </tr>
                <tr v-for="row in users?.data" :key="row.id" class="border-b border-default last:border-0">
                  <td class="px-4 py-3">
                    <div class="font-medium">{{ row.name }}</div>
                    <div class="text-xs text-dimmed">{{ row.is_active ? 'Aktif' : 'Nonaktif' }}</div>
                  </td>
                  <td class="px-4 py-3">{{ row.email }}</td>
                  <td class="px-4 py-3">{{ row.role === 'admin' ? 'Admin' : 'User' }}</td>
                  <td class="px-4 py-3 text-muted">{{ row.role === 'admin' ? 'Semua menu' : `${row.menu_permissions.length} menu` }}</td>
                  <td class="px-4 py-3 text-right">
                    <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit user" @click="startEditUser(row)" />
                    <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" aria-label="Hapus user" @click="removeUser(row)" />
                  </td>
                </tr>
              </tbody>
            </table>
          </UCard>
        </div>
      </template>
    </UTabs>

    <UModal v-model:open="userOpen" :title="editingUser ? 'Edit user' : 'Tambah user'">
      <template #body>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="saveUser">
          <UFormField label="User Lark" class="sm:col-span-2">
            <LarkUserSelect v-model="userForm.name" placeholder="Pilih nama dari Lark" @select="user => { userForm.name = user.name; userForm.email = user.email }" />
          </UFormField>
          <UFormField label="Nama" required class="sm:col-span-2"><UInput v-model="userForm.name" class="w-full" /></UFormField>
          <UFormField label="Email" required><UInput v-model="userForm.email" type="email" class="w-full" /></UFormField>
          <UFormField :label="editingUser ? 'Password baru' : 'Password'" :required="!editingUser">
            <UInput v-model="userForm.password" type="password" class="w-full" :placeholder="editingUser ? 'Kosongkan jika tidak diganti' : ''" />
          </UFormField>
          <UFormField label="Peran">
            <USelect v-model="userForm.role" :items="[{ label: 'Admin', value: 'admin' }, { label: 'User', value: 'user' }]" class="w-full" />
          </UFormField>
          <UFormField label="Status">
            <USelect v-model="userForm.is_active" :items="[{ label: 'Aktif', value: true }, { label: 'Nonaktif', value: false }]" class="w-full" />
          </UFormField>
          <div class="sm:col-span-2">
            <p class="mb-2 text-sm font-medium">Permission menu</p>
            <div class="grid gap-2 sm:grid-cols-2">
              <UCheckbox
                v-for="menu in appMenus"
                :key="menu.key"
                :model-value="userForm.role === 'admin' || userForm.menu_permissions.includes(menu.key)"
                :disabled="userForm.role === 'admin'"
                :label="menu.label"
                @update:model-value="value => toggleMenu(menu.key, value === true)"
              />
            </div>
          </div>
          <div class="flex justify-end gap-2 sm:col-span-2">
            <UButton color="neutral" variant="outline" label="Batal" @click="userOpen = false" />
            <UButton type="submit" label="Simpan" />
          </div>
        </form>
      </template>
    </UModal>
  </div>
</template>
