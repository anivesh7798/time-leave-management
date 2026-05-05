import { reactive } from 'vue'
import { login as apiLogin, logout as apiLogout, me, register as apiRegister } from '../api/endpoints'

export const auth = reactive({
  user: null,
  token: localStorage.getItem('token') || null,

  isAuthenticated() {
    return !!this.token
  },

  async login(email, password) {
    const { data } = await apiLogin({ email, password })
    this.setSession(data.data)
  },

  async register(payload) {
    const { data } = await apiRegister(payload)
    this.setSession(data.data)
  },

  async hydrate() {
    if (!this.token) return
    try {
      const { data } = await me()
      this.user = data.data
    } catch {
      this.clear()
    }
  },

  async logout() {
    try { await apiLogout() } catch { /* ignore */ }
    this.clear()
  },

  setSession({ user, token }) {
    this.user = user
    this.token = token
    localStorage.setItem('token', token)
  },

  clear() {
    this.user = null
    this.token = null
    localStorage.removeItem('token')
  },
})
