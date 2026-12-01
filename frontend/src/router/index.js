import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Se usa historial con hash (#/ruta) para que GitHub Pages no devuelva 404
// al recargar una vista interna.
const routes = [
  { path: '/', redirect: '/contactos' },
  { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { invitado: true } },
  { path: '/registro', name: 'registro', component: () => import('@/views/RegistroView.vue'), meta: { invitado: true } },
  { path: '/contactos', name: 'contactos', component: () => import('@/views/ContactosView.vue'), meta: { requiereAuth: true } },
  { path: '/contactos/nuevo', name: 'contacto-nuevo', component: () => import('@/views/ContactoFormView.vue'), meta: { requiereAuth: true } },
  { path: '/contactos/:id', name: 'contacto-detalle', component: () => import('@/views/ContactoDetalleView.vue'), meta: { requiereAuth: true } },
  { path: '/contactos/:id/editar', name: 'contacto-editar', component: () => import('@/views/ContactoFormView.vue'), meta: { requiereAuth: true } },
  { path: '/perfil', name: 'perfil', component: () => import('@/views/PerfilView.vue'), meta: { requiereAuth: true } },
  { path: '/:pathMatch(.*)*', redirect: '/contactos' }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 })
})

// Protección de rutas: sin token no se puede entrar a las vistas privadas.
router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiereAuth && !auth.autenticado) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.invitado && auth.autenticado) {
    return { name: 'contactos' }
  }
})

export default router
