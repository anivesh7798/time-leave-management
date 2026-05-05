import http from './http'

export const login = (payload) => http.post('/login', payload)
export const register = (payload) => http.post('/register', payload)
export const logout = () => http.post('/logout')
export const me = () => http.get('/me')

export const fetchProjects = () => http.get('/projects')

export const fetchTimeLogs = (date) => http.get('/time-logs', { params: { date } })
export const submitTimeLogs = (payload) => http.post('/time-logs', payload)

export const fetchLeaves = () => http.get('/leaves')
export const submitLeave = (payload) => http.post('/leaves', payload)
