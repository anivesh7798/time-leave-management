import { createRouter, createWebHistory } from 'vue-router'
import { auth } from './stores/auth'

const Login = () => import('./components/Login.vue')
const TimeLog = () => import('./components/TimeLog.vue')
const Leave = () => import('./components/Leave.vue')

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/time-logs' },
    { path: '/login', component: Login, meta: { guestOnly: true } },
    { path: '/time-logs', component: TimeLog, meta: { auth: true } },
    { path: '/leaves', component: Leave, meta: { auth: true } },
    { path: '/:pathMatch(.*)*', redirect: '/time-logs' },
  ],
})

router.beforeEach((to) => {
  if (to.meta.auth && !auth.isAuthenticated()) return '/login'
  if (to.meta.guestOnly && auth.isAuthenticated()) return '/time-logs'
})

export default router
