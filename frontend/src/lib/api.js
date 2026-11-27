import { reactive } from 'vue'

// Session = which business is selected + the admin token for that business.
export const session = reactive({
  slug: localStorage.getItem('tenant') || '',
  token: localStorage.getItem('token') || '',
})

export function setTenant(slug) {
  if (session.slug !== slug) clearToken()
  session.slug = slug
  localStorage.setItem('tenant', slug)
}

export function setToken(token) {
  session.token = token
  localStorage.setItem('token', token)
}

export function clearToken() {
  session.token = ''
  localStorage.removeItem('token')
}

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

/** Fetch wrapper. Adds X-Tenant and the bearer token; throws ApiError with Laravel's messages. */
export async function api(path, { method = 'GET', body, query, tenant = session.slug } = {}) {
  const qs = query ? '?' + new URLSearchParams(Object.entries(query).filter(([, v]) => v !== '' && v != null)) : ''
  const headers = { Accept: 'application/json' }
  if (body) headers['Content-Type'] = 'application/json'
  if (tenant) headers['X-Tenant'] = tenant
  if (session.token) headers.Authorization = `Bearer ${session.token}`

  const res = await fetch(`/api${path}${qs}`, { method, headers, body: body ? JSON.stringify(body) : undefined })
  if (res.status === 204) return null

  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    if (res.status === 401) clearToken()
    throw new ApiError(data.message || 'Something went wrong.', res.status, data.errors || {})
  }
  return data
}

export const peso = (n) =>
  new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(n) || 0)
