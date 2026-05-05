<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { auth } from '../stores/auth'
import { useApiErrors } from '../composables/useApiErrors'

const router = useRouter()
const email = ref('demo@example.com')
const password = ref('password')
const submitting = ref(false)
const { fieldErrors, formError, apply, reset } = useApiErrors()

async function submit() {
  reset()
  submitting.value = true
  try {
    await auth.login(email.value, password.value)
    router.push('/time-logs')
  } catch (e) {
    apply(e)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="w-full max-w-md">
    <div class="text-center mb-8">
      <div class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 items-center justify-center text-white font-bold text-xl mb-4 shadow-lg shadow-indigo-500/30">
        TL
      </div>
      <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1>
      <p class="text-sm text-slate-500 mt-1">Sign in to log your time</p>
    </div>

    <div class="card">
      <div class="card-body">
        <form @submit.prevent="submit" class="space-y-4">
          <div>
            <label class="label">Email</label>
            <input v-model="email" type="email" required class="input" placeholder="you@company.com" />
            <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
          </div>

          <div>
            <label class="label">Password</label>
            <input v-model="password" type="password" required class="input" placeholder="••••••••" />
            <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
          </div>

          <button class="btn-primary w-full py-2.5" :disabled="submitting" type="submit">
            <svg v-if="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
            {{ submitting ? 'Signing in…' : 'Sign in' }}
          </button>

          <div v-if="formError" class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2">
            <p class="text-sm text-rose-700">{{ formError }}</p>
          </div>
        </form>
      </div>
    </div>

    <p class="text-center text-xs text-slate-500 mt-6">
      Demo: <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">demo@example.com</code> / <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">password</code>
    </p>
  </div>
</template>
