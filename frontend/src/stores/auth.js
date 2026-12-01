import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { peticion } from '@/services/http'

const CLAVE = 'agenda_sesion'

function leerSesionGuardada() {
  try {
    return JSON.parse(localStorage.getItem(CLAVE)) || {}
  } catch {
    return {}
  }
}

/**
 * Store de autenticación (Pinia).
 * Guarda el token propietario y los datos básicos del usuario,
 * y los respalda en localStorage para no perder la sesión al recargar.
 */
export const useAuthStore = defineStore('auth', () => {
  const guardada = leerSesionGuardada()
  const token = ref(guardada.token || null)
  const usuario = ref(guardada.usuario || null)

  const autenticado = computed(() => !!token.value)

  function guardarSesion(nuevoToken, nuevoUsuario) {
    token.value = nuevoToken
    usuario.value = nuevoUsuario
    localStorage.setItem(CLAVE, JSON.stringify({ token: nuevoToken, usuario: nuevoUsuario }))
  }

  function limpiarSesion() {
    token.value = null
    usuario.value = null
    localStorage.removeItem(CLAVE)
  }

  /** Petición protegida: agrega el Bearer token y cierra sesión si el API responde 401. */
  async function api(ruta, opciones = {}) {
    const r = await peticion(ruta, { ...opciones, token: token.value })
    if (r.status === 401) {
      limpiarSesion()
      r.message = r.message || 'Tu sesión expiró. Inicia sesión nuevamente.'
      if (!location.hash.startsWith('#/login')) location.hash = '#/login?expirada=1'
    }
    return r
  }

  async function login(nombre_de_usuario, password) {
    const r = await peticion('/auth/login.php', {
      method: 'POST',
      body: { nombre_de_usuario, password }
    })
    if (r.success && r.token) {
      guardarSesion(r.token, r.usuario || { nombre_de_usuario, foto: '' })
    }
    return r
  }

  async function registrar(formData) {
    return peticion('/auth/registrar.php', { method: 'POST', body: formData })
  }

  async function cargarPerfil() {
    const r = await api('/auth/perfil.php')
    if (r.success && r.data) {
      guardarSesion(token.value, { ...usuario.value, ...r.data })
    }
    return r
  }

  async function editarPerfil(formData) {
    const r = await api('/auth/editar.php', { method: 'POST', body: formData })
    if (r.success) {
      // Algunos back-ends no devuelven el usuario: se vuelve a consultar el perfil.
      if (r.usuario) guardarSesion(token.value, { ...usuario.value, ...r.usuario })
      else await cargarPerfil()
    }
    return r
  }

  async function logout() {
    const r = token.value ? await api('/auth/logout.php', { method: 'POST', body: {} }) : { success: true }
    limpiarSesion()
    return r
  }

  return { token, usuario, autenticado, api, login, registrar, cargarPerfil, editarPerfil, logout, limpiarSesion }
})
