<script setup lang="ts">
import { firstAllowedPath } from '~/utils/menus'

definePageMeta({ layout: false })

const route = useRoute()
const { login, loginWithGoogleCode, googleAuthUrl } = useAuth()
const email = ref('')
const password = ref('')
const remember = ref(true)
const showPassword = ref(false)
const error = ref('')
const saving = ref(false)

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 11) return 'Selamat pagi'
  if (hour < 15) return 'Selamat siang'
  if (hour < 18) return 'Selamat sore'
  return 'Selamat malam'
})

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const user = await login(email.value, password.value, remember.value)
    await navigateTo(firstAllowedPath(user))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    error.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal masuk' : 'Gagal masuk'
  } finally {
    saving.value = false
  }
}

async function loginWithGoogle() {
  saving.value = true
  error.value = ''
  try {
    window.location.href = await googleAuthUrl()
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    error.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? data.message ?? 'Gagal masuk dengan Google' : 'Gagal masuk dengan Google'
    saving.value = false
  }
}

onMounted(async () => {
  const googleError = typeof route.query.google_error === 'string' ? route.query.google_error : ''
  const googleCode = typeof route.query.google === 'string' ? route.query.google : ''

  if (googleError) {
    error.value = googleError
    window.history.replaceState({}, '', '/login')
    return
  }

  if (!googleCode) return

  saving.value = true
  try {
    const user = await loginWithGoogleCode(googleCode, remember.value)
    await navigateTo(firstAllowedPath(user))
  } catch (err: unknown) {
    const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
    error.value = data?.errors ? Object.values(data.errors)[0]?.[0] ?? 'Gagal masuk dengan Google' : 'Gagal masuk dengan Google'
    window.history.replaceState({}, '', '/login')
  } finally {
    saving.value = false
  }
})

useSeoMeta({ title: 'Masuk · Space Asset' })
</script>

<template>
  <div class="login-shell">
    <section class="login-brand">
      <div class="login-logo">
        <span class="login-mark">
          <UIcon name="i-lucide-hard-drive" class="size-4" />
        </span>
        <span>Space Asset</span>
      </div>

      <div class="login-copy">
        <p class="login-kicker">{{ greeting }}</p>
        <h1>Inventaris aset<br>untuk<br><span>tim IT.</span></h1>
        <p class="login-lead">Kelola stok, perangkat, dan lisensi dalam satu tempat.</p>
      </div>

      <p class="login-foot">Space Asset untuk inventaris hardware.</p>
    </section>

    <section class="login-panel">
      <form class="login-form" @submit.prevent="submit">
        <h2>Selamat datang</h2>
        <p class="login-sub">Masuk untuk melanjutkan ke Space Asset.</p>

        <label class="login-field">
          <span class="sr-only">Email</span>
          <input v-model="email" type="email" autocomplete="username" placeholder="Email" required>
        </label>

        <label class="login-field login-password">
          <span class="sr-only">Password</span>
          <input v-model="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Password" required>
          <button type="button" class="login-eye" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'" @click="showPassword = !showPassword">
            <UIcon :name="showPassword ? 'i-lucide-eye-off' : 'i-lucide-eye'" class="size-4" />
          </button>
        </label>

        <label class="login-remember">
          <input v-model="remember" type="checkbox">
          <span>Ingat saya</span>
        </label>

        <p v-if="error" class="login-error">{{ error }}</p>

        <button type="submit" class="login-submit" :disabled="saving">
          {{ saving ? 'Masuk...' : 'Masuk' }}
        </button>

        <div class="login-divider"><span>atau</span></div>

        <button type="button" class="login-google" @click="loginWithGoogle">
          Masuk dengan Google
        </button>
      </form>
    </section>
  </div>
</template>

<style scoped>
.login-shell {
  display: grid;
  min-height: 100svh;
  background: #f6f3ee;
  color: #1c1917;
}

.login-brand,
.login-panel {
  display: flex;
  flex-direction: column;
  padding: 2rem 1.5rem;
}

.login-brand {
  justify-content: space-between;
  gap: 3rem;
}

.login-logo {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.95rem;
  font-weight: 650;
}

.login-mark {
  display: flex;
  width: 1.75rem;
  height: 1.75rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.45rem;
  background: #1c1917;
  color: white;
}

.login-copy {
  max-width: 28rem;
}

.login-kicker {
  margin-bottom: 0.75rem;
  font-size: 0.72rem;
  font-weight: 650;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: #78716c;
}

.login-copy h1 {
  font-size: clamp(2.4rem, 5vw, 4.4rem);
  line-height: 0.95;
  font-weight: 750;
  letter-spacing: -0.04em;
}

.login-copy h1 span {
  color: #a8a29e;
}

.login-lead {
  margin-top: 1.25rem;
  max-width: 18rem;
  color: #78716c;
  line-height: 1.5;
}

.login-foot {
  font-size: 0.8rem;
  color: #a8a29e;
}

.login-panel {
  justify-content: center;
  align-items: center;
}

.login-form {
  width: min(100%, 22rem);
}

.login-form h2 {
  font-size: 2rem;
  font-weight: 750;
  letter-spacing: -0.03em;
}

.login-sub {
  margin: 0.35rem 0 1.5rem;
  color: #a8a29e;
  font-size: 0.92rem;
}

.login-field {
  display: block;
  margin-bottom: 0.75rem;
}

.login-field input {
  width: 100%;
  height: 2.85rem;
  border: 0;
  border-radius: 999px;
  background: #e7eefc;
  padding: 0 0.9rem;
  color: #1c1917;
  outline: none;
}

.login-field input:focus {
  box-shadow: 0 0 0 2px #1c1917;
}

.login-password {
  position: relative;
}

.login-password input {
  padding-right: 2.6rem;
}

.login-eye {
  position: absolute;
  top: 50%;
  right: 0.7rem;
  display: flex;
  transform: translateY(-50%);
  color: #78716c;
}

.login-remember {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  margin: 0.2rem 0 1rem;
  font-size: 0.82rem;
  color: #a8a29e;
}

.login-error {
  margin-bottom: 0.75rem;
  font-size: 0.85rem;
  color: #b91c1c;
}

.login-submit,
.login-google {
  width: 100%;
  height: 2.9rem;
  border-radius: 999px;
  font-weight: 650;
}

.login-submit {
  background: #1c1917;
  color: white;
}

.login-submit:disabled {
  opacity: 0.7;
}

.login-divider {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin: 1rem 0;
  color: #a8a29e;
  font-size: 0.8rem;
}

.login-divider::before,
.login-divider::after {
  content: '';
  height: 1px;
  flex: 1;
  background: #e7e5e4;
}

.login-google {
  border: 1px solid #e7e5e4;
  background: white;
  color: #1c1917;
}

@media (min-width: 900px) {
  .login-shell {
    grid-template-columns: 1fr 1fr;
  }

  .login-brand {
    border-right: 1px solid #e7e5e4;
    padding: 2.25rem 3rem;
  }

  .login-panel {
    padding: 2.25rem 3rem;
  }
}
</style>
