import { session, setTenant } from './lib/api'

export const routes = [
  { path: '/', name: 'select', component: () => import('./views/SelectBusiness.vue') },
  { path: '/:slug/login', name: 'login', component: () => import('./views/Login.vue') },
  { path: '/:slug/reserve', name: 'reserve', component: () => import('./views/ReservationForm.vue') },
  { path: '/:slug/availability', name: 'availability', component: () => import('./views/PublicCalendar.vue') },
  {
    path: '/:slug/admin',
    component: () => import('./views/AdminLayout.vue'),
    meta: { admin: true },
    children: [
      { path: '', redirect: (to) => `/${to.params.slug}/admin/dashboard` },
      { path: 'dashboard', name: 'dashboard', component: () => import('./views/Dashboard.vue') },
      { path: 'reservations', name: 'reservations', component: () => import('./views/Reservations.vue') },
      { path: 'expenses', name: 'expenses', component: () => import('./views/Expenses.vue') },
      { path: 'fixed-expenses', name: 'fixed-expenses', component: () => import('./views/FixedExpenses.vue') },
      { path: 'rates', name: 'rates', component: () => import('./views/Rates.vue') },
      { path: 'calendar', name: 'calendar', component: () => import('./views/Calendar.vue') },
    ],
  },
]

export function guard(to) {
  if (to.params.slug) setTenant(to.params.slug)
  if (to.matched.some((r) => r.meta.admin) && !session.token) {
    return { name: 'login', params: { slug: to.params.slug } }
  }
}
