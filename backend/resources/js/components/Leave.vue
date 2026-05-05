<script setup>
import { computed, onMounted, ref } from 'vue'
import { fetchLeaves, submitLeave } from '../api/endpoints'
import { useApiErrors } from '../composables/useApiErrors'

const today = new Date().toISOString().slice(0, 10)
const startDate = ref('')
const endDate = ref('')
const leaves = ref([])
const submitting = ref(false)
const successMessage = ref('')
const { fieldErrors, formError, apply, reset } = useApiErrors()

const dayCount = computed(() => {
  if (!startDate.value || !endDate.value) return 0
  const s = new Date(startDate.value)
  const e = new Date(endDate.value)
  if (e < s) return 0
  return Math.round((e - s) / 86400000) + 1
})

function leaveStatus(leave) {
  const start = new Date(leave.start_date)
  const end = new Date(leave.end_date)
  const now = new Date(today)
  if (end < now) return { label: 'Past', cls: 'bg-slate-100 text-slate-600' }
  if (start > now) return { label: 'Upcoming', cls: 'bg-indigo-100 text-indigo-700' }
  return { label: 'Active', cls: 'bg-emerald-100 text-emerald-700' }
}

function leaveDays(leave) {
  const s = new Date(leave.start_date)
  const e = new Date(leave.end_date)
  return Math.round((e - s) / 86400000) + 1
}

function formatDate(value) {
  if (!value) return ''
  const d = new Date(value)
  return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })
}

async function load() {
  try {
    const { data } = await fetchLeaves()
    leaves.value = data.data
  } catch {
    leaves.value = []
  }
}

async function submit() {
  reset()
  successMessage.value = ''

  if (!startDate.value || !endDate.value) {
    formError.value = 'Both dates are required.'
    return
  }
  if (new Date(endDate.value) < new Date(startDate.value)) {
    formError.value = 'End date cannot be before start date.'
    return
  }

  submitting.value = true
  try {
    await submitLeave({ start_date: startDate.value, end_date: endDate.value })
    successMessage.value = `Leave applied for ${dayCount.value} ${dayCount.value === 1 ? 'day' : 'days'}.`
    startDate.value = ''
    endDate.value = ''
    await load()
    setTimeout(() => (successMessage.value = ''), 4000)
  } catch (e) {
    apply(e)
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="max-w-5xl mx-auto px-6 py-8 space-y-6">
    <header>
      <h1 class="text-2xl font-bold text-slate-900">Leaves</h1>
      <p class="text-sm text-slate-500 mt-1">Apply for leave and view your history.</p>
    </header>

    <div class="card">
      <div class="card-header">
        <h2 class="font-semibold text-slate-900">Apply for leave</h2>
        <p class="text-xs text-slate-500 mt-0.5">You can't apply leave on dates that already have time logs.</p>
      </div>
      <div class="card-body">
        <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
          <div class="md:col-span-4">
            <label class="label">Start date</label>
            <input type="date" v-model="startDate" class="input" />
            <p v-if="fieldErrors.start_date" class="text-xs text-rose-600 mt-1">{{ fieldErrors.start_date[0] }}</p>
          </div>

          <div class="md:col-span-4">
            <label class="label">End date</label>
            <input type="date" v-model="endDate" :min="startDate" class="input" />
            <p v-if="fieldErrors.end_date" class="text-xs text-rose-600 mt-1">{{ fieldErrors.end_date[0] }}</p>
          </div>

          <div class="md:col-span-2">
            <div class="label">Days</div>
            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-center text-lg font-semibold text-slate-900 tabular-nums">
              {{ dayCount || '—' }}
            </div>
          </div>

          <div class="md:col-span-2">
            <button class="btn-primary w-full" :disabled="submitting" type="submit">
              <svg v-if="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
              {{ submitting ? 'Applying…' : 'Apply' }}
            </button>
          </div>
        </form>

        <div v-if="formError" class="mt-4 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 flex items-start gap-2">
          <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <p class="text-sm text-rose-700">{{ formError }}</p>
        </div>

        <div v-if="successMessage" class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 flex items-start gap-2">
          <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <p class="text-sm text-emerald-700">{{ successMessage }}</p>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header flex items-center justify-between">
        <h2 class="font-semibold text-slate-900">Leave history</h2>
        <span class="text-xs text-slate-500">{{ leaves.length }} {{ leaves.length === 1 ? 'entry' : 'entries' }}</span>
      </div>
      <div class="card-body">
        <div v-if="!leaves.length" class="text-sm text-slate-500 py-8 text-center">
          No leaves applied yet.
        </div>
        <ul v-else class="space-y-2">
          <li v-for="l in leaves" :key="l.id"
              class="flex items-center justify-between px-4 py-3 rounded-lg border border-slate-200 hover:border-slate-300 transition-colors">
            <div class="flex items-center gap-4">
              <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center">
                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
              </div>
              <div>
                <div class="text-sm font-medium text-slate-900">{{ formatDate(l.start_date) }} → {{ formatDate(l.end_date) }}</div>
                <div class="text-xs text-slate-500 mt-0.5">{{ leaveDays(l) }} {{ leaveDays(l) === 1 ? 'day' : 'days' }}</div>
              </div>
            </div>
            <span class="badge" :class="leaveStatus(l).cls">{{ leaveStatus(l).label }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
