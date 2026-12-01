<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useContactosStore } from '@/stores/contactos'
import { decodificar } from '@/services/validaciones'
import Avatar from '@/components/Avatar.vue'
import Alerta from '@/components/Alerta.vue'
import ConfirmarDialogo from '@/components/ConfirmarDialogo.vue'

const store = useContactosStore()
const route = useRoute()

const busqueda = ref('')
const alerta = ref({ tipo: 'exito', mensaje: route.query.mensaje || '' })
const porEliminar = ref(null)
const eliminando = ref(false)

const nombreCompleto = (c) => decodificar(`${c.nombre || ''} ${c.apellido || ''}`.trim())

const filtrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return store.lista
  return store.lista.filter((c) =>
    [nombreCompleto(c), c.telefono, c.email].some((v) => (v || '').toLowerCase().includes(q))
  )
})

onMounted(async () => {
  const r = await store.listar()
  if (!r.success) alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudieron cargar los contactos.' }
})

async function confirmarEliminar() {
  eliminando.value = true
  const r = await store.eliminar(porEliminar.value.id)
  eliminando.value = false
  porEliminar.value = null
  alerta.value = r.success
    ? { tipo: 'exito', mensaje: r.message || 'Contacto eliminado correctamente.' }
    : { tipo: 'error', mensaje: r.message || 'No se pudo eliminar el contacto.' }
}
</script>

<template>
  <section>
    <div class="encabezado">
      <div>
        <h1>Mis contactos</h1>
        <p class="sutil">{{ store.lista.length }} {{ store.lista.length === 1 ? 'contacto' : 'contactos' }}</p>
      </div>
      <RouterLink to="/contactos/nuevo" class="btn btn--primario">+ Nuevo contacto</RouterLink>
    </div>

    <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />

    <input v-model="busqueda" type="search" class="buscador" placeholder="Buscar por nombre, teléfono o correo…" />

    <p v-if="store.cargando" class="vacio">Cargando contactos…</p>

    <div v-else-if="!store.lista.length" class="vacio tarjeta">
      <p><strong>Aún no tienes contactos.</strong></p>
      <p class="sutil">Agrega el primero para empezar tu agenda.</p>
      <RouterLink to="/contactos/nuevo" class="btn btn--primario">Agregar contacto</RouterLink>
    </div>

    <p v-else-if="!filtrados.length" class="vacio">No hay coincidencias para “{{ busqueda }}”.</p>

    <ul v-else class="rejilla">
      <li v-for="c in filtrados" :key="c.id" class="tarjeta contacto">
        <RouterLink :to="`/contactos/${c.id}`" class="contacto__principal">
          <Avatar :foto="c.foto" :nombre="nombreCompleto(c)" :tamano="56" />
          <div class="contacto__texto">
            <strong>{{ nombreCompleto(c) }}</strong>
            <span>{{ c.telefono }}</span>
            <span v-if="c.email" class="sutil">{{ c.email }}</span>
          </div>
        </RouterLink>
        <div class="contacto__acciones">
          <RouterLink :to="`/contactos/${c.id}/editar`" class="btn btn--pequeno btn--secundario">Editar</RouterLink>
          <button class="btn btn--pequeno btn--peligro-suave" @click="porEliminar = c">Eliminar</button>
        </div>
      </li>
    </ul>

    <ConfirmarDialogo
      :visible="!!porEliminar"
      titulo="Eliminar contacto"
      :mensaje="porEliminar ? `¿Seguro que deseas eliminar a ${nombreCompleto(porEliminar)}? Esta acción no se puede deshacer.` : ''"
      :procesando="eliminando"
      @cancelar="porEliminar = null"
      @confirmar="confirmarEliminar"
    />
  </section>
</template>
