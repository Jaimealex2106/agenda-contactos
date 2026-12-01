import { defineStore } from 'pinia'
import { ref } from 'vue'
import { useAuthStore } from './auth'

/** Store de contactos: CRUD contra los endpoints /contactos/*.php */
export const useContactosStore = defineStore('contactos', () => {
  const lista = ref([])
  const cargando = ref(false)

  async function listar() {
    const auth = useAuthStore()
    cargando.value = true
    const r = await auth.api('/contactos/listar.php')
    cargando.value = false
    if (r.success) lista.value = Array.isArray(r.data) ? r.data : []
    return r
  }

  async function detalle(id) {
    const auth = useAuthStore()
    return auth.api(`/contactos/detalle.php?id=${encodeURIComponent(id)}`)
  }

  async function crear(formData) {
    const auth = useAuthStore()
    return auth.api('/contactos/crear.php', { method: 'POST', body: formData })
  }

  async function actualizar(formData) {
    const auth = useAuthStore()
    return auth.api('/contactos/actualizar.php', { method: 'POST', body: formData })
  }

  async function eliminar(id) {
    const auth = useAuthStore()
    const r = await auth.api('/contactos/eliminar.php', { method: 'POST', body: { id: Number(id) } })
    if (r.success) lista.value = lista.value.filter((c) => Number(c.id) !== Number(id))
    return r
  }

  function limpiar() {
    lista.value = []
  }

  return { lista, cargando, listar, detalle, crear, actualizar, eliminar, limpiar }
})
