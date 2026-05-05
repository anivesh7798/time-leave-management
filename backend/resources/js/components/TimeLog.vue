<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { fetchProjects, fetchTimeLogs, submitTimeLogs } from '../api/endpoints'
import { useApiErrors } from '../composables/useApiErrors'

const today = new Date().toISOString().slice(0, 10)
const workDate = ref(today)
const projects = ref([])
const existingLogs = ref([])
const loadingExisting = ref(false)
const submitting = ref(false)
const successMessage = ref('')
const { fieldErrors, formError, apply, reset } = useApiErrors()

const blankTask = () => ({ project_id: '', task_description: '', time: '' })
const tasks = reactive([blankTask()])

const TIME_RE = /^\d{1,2}:[0-5]\d$/

function toMinutes(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)
  return h * 60 + m
}

function formatMinutes(total) {
  return `${String(Math.floor(total / 60)).padStart(2, '0')}h ${String(total % 60).padStart(2, '0')}m`
}

const newMinutes = computed(() =>
  tasks.reduce((sum, t) => sum + (TIME_RE.test(t.time) ? toMinutes(t.time) : 0), 0),
)

const existingMinutes = computed(() =>
  existingLogs.value.reduce((sum, log) => sum + log.minutes_spent, 0),
)

const grandTotal = computed(() => newMinutes.value + existingMinutes.value)
const overLimit = computed(() => grandTotal.value > 600)
const remainingMinutes = computed(() => Math.max(0, 600 - existingMinutes.value))
const progressPct = computed(() => Math.min(100, (grandTotal.value / 600) * 100))

const hasInvalidTime = computed(() =>
  tasks.some(t => t.time && !TIME_RE.test(t.time)),
)

function addRow() {
  tasks.push(blankTask())
}

function removeRow(index) {
  if (tasks.length === 1) {
    Object.assign(tasks[0], blankTask())
    return
  }
  tasks.splice(index, 1)
}

async function loadProjects() {
  const { data } = await fetchProjects()
  projects.value = data.data
}

async function loadLogs() {
  if (!workDate.value) return
  loadingExisting.value = true
  try {
    const { data } = await fetchTimeLogs(workDate.value)
    existingLogs.value = data.data
  } catch {
    existingLogs.value = []
  } finally {
    loadingExisting.value = false
  }
}

async function submit() {
  reset()
  successMessage.value = ''

  if (overLimit.value) {
    formError.value = `Total time would exceed 10 hours (${formatMinutes(grandTotal.value)} / 10h 00m).`
    return
  }
  if (hasInvalidTime.value) {
    formError.value = 'One or more time entries are not in HH:MM format.'
    return
  }

  submitting.value = true
  try {
    await submitTimeLogs({ work_date: workDate.value, tasks })
    successMessage.value = `Logged ${tasks.length} ${tasks.length === 1 ? 'task' : 'tasks'} successfully.`
    tasks.splice(0, tasks.length, blankTask())
    await loadLogs()
    setTimeout(() => (successMessage.value = ''), 4000)
  } catch (e) {
    apply(e)
  } finally {
    submitting.value = false
  }
}

watch(workDate, loadLogs)

onMounted(async () => {
  await loadProjects()
  await loadLogs()
})

function projectName(id) {
  return projects.value.find(p => p.id === id)?.name ?? '—'
}
</script>

<template>
  <div class="max-w-5xl mx-auto px-6 py-8 space-y-6">
    <header class="flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Time Log</h1>
        <p class="text-sm text-slate-500 mt-1">Record what you worked on today.</p>
      </div>
      <div>
        <label class="label">Work date</label>
        <input type="date" v-model="workDate" :max="today" class="input w-44" />
      </div>
    </header>

    <!-- Daily summary -->
    <div class="card">
      <div class="card-body">
        <div class="flex items-center justify-between mb-3">
          <div>
            <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Daily total</div>
            <div class="flex items-baseline gap-2 mt-1">
              <div class="text-3xl font-bold tabular-nums" :class="overLimit ? 'text-rose-600' : 'text-slate-900'">
                {{ formatMinutes(grandTotal) }}
              </div>
              <div class="text-sm text-slate-500">/ 10h 00m</div>
            </div>
          </div>
          <div class="text-right">
            <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Remaining</div>
            <div class="text-lg font-semibold mt-1 tabular-nums" :class="remainingMinutes === 0 ? 'text-rose-600' : 'text-emerald-600'">
              {{ formatMinutes(remainingMinutes) }}
            </div>
          </div>
        </div>
        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
          <div class="h-full transition-all duration-300"
               :class="overLimit ? 'bg-rose-500' : progressPct > 80 ? 'bg-amber-500' : 'bg-indigo-500'"
               :style="{ width: progressPct + '%' }"></div>
        </div>
      </div>
    </div>

    <!-- New tasks form -->
    <div class="card">
      <div class="card-header flex items-center justify-between">
        <div>
          <h2 class="font-semibold text-slate-900">Add tasks</h2>
          <p class="text-xs text-slate-500 mt-0.5">Use HH:MM format. Each task ≤ 10 hours.</p>
        </div>
        <button type="button" class="btn-ghost" @click="addRow">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Add task
        </button>
      </div>

      <div class="card-body space-y-3">
        <div v-for="(task, i) in tasks" :key="i" class="grid grid-cols-12 gap-3 items-start">
          <div class="col-span-4">
            <label v-if="i === 0" class="label">Project</label>
            <select v-model.number="task.project_id" class="input">
              <option value="" disabled>Select project</option>
              <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <p v-if="fieldErrors[`tasks.${i}.project_id`]" class="text-xs text-rose-600 mt-1">
              {{ fieldErrors[`tasks.${i}.project_id`][0] }}
            </p>
          </div>

          <div class="col-span-5">
            <label v-if="i === 0" class="label">Description</label>
            <input v-model="task.task_description" class="input" placeholder="What did you work on?" maxlength="500" />
            <p v-if="fieldErrors[`tasks.${i}.task_description`]" class="text-xs text-rose-600 mt-1">
              {{ fieldErrors[`tasks.${i}.task_description`][0] }}
            </p>
          </div>

          <div class="col-span-2">
            <label v-if="i === 0" class="label">Time (HH:MM)</label>
            <input v-model="task.time" class="input tabular-nums"
                   :class="task.time && !TIME_RE.test(task.time) ? 'border-rose-300 focus:ring-rose-500' : ''"
                   placeholder="01:30" />
            <p v-if="fieldErrors[`tasks.${i}.time`]" class="text-xs text-rose-600 mt-1">
              {{ fieldErrors[`tasks.${i}.time`][0] }}
            </p>
          </div>

          <div class="col-span-1 flex" :class="i === 0 ? 'items-end pt-6' : 'items-start pt-2'">
            <button type="button" @click="removeRow(i)"
                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                    :title="tasks.length === 1 ? 'Clear' : 'Remove'">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
            </button>
          </div>
        </div>

        <div v-if="formError" class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 flex items-start gap-2">
          <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <p class="text-sm text-rose-700">{{ formError }}</p>
        </div>

        <div v-if="successMessage" class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 flex items-start gap-2">
          <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <p class="text-sm text-emerald-700">{{ successMessage }}</p>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-slate-100">
          <div class="text-sm text-slate-500">
            New entries: <span class="font-semibold text-slate-700 tabular-nums">{{ formatMinutes(newMinutes) }}</span>
          </div>
          <button type="button" class="btn-primary" :disabled="submitting || overLimit || newMinutes === 0" @click="submit">
            <svg v-if="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
            {{ submitting ? 'Saving…' : 'Submit time log' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Existing logs for the date -->
    <div class="card">
      <div class="card-header">
        <h2 class="font-semibold text-slate-900">Already logged on {{ workDate }}</h2>
      </div>
      <div class="card-body">
        <div v-if="loadingExisting" class="text-sm text-slate-500 py-6 text-center">Loading…</div>
        <div v-else-if="!existingLogs.length" class="text-sm text-slate-500 py-6 text-center">
          No tasks logged for this date yet.
        </div>
        <div v-else class="overflow-x-auto -mx-6">
          <table class="w-full">
            <thead>
              <tr class="text-xs uppercase tracking-wider text-slate-500 font-semibold">
                <th class="text-left px-6 py-2">Project</th>
                <th class="text-left px-6 py-2">Description</th>
                <th class="text-right px-6 py-2">Time</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="log in existingLogs" :key="log.id" class="hover:bg-slate-50">
                <td class="px-6 py-3">
                  <span class="badge-info">{{ log.project?.name || projectName(log.project_id) }}</span>
                </td>
                <td class="px-6 py-3 text-sm text-slate-700">{{ log.task_description }}</td>
                <td class="px-6 py-3 text-right text-sm font-medium text-slate-900 tabular-nums">
                  {{ formatMinutes(log.minutes_spent) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
