<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useContactosStore } from '@/stores/contactos'
import { decodificar } from '@/services/validaciones'
import Avatar from '@/components/Avatar.vue'
import Alerta from '@/components/Alerta.vue'
import ConfirmarDialogo from '@/components/ConfirmarDialogo.vue'

const store = useContactosStore()
const route = useRoute()
const router = useRouter()

const contacto = ref(null)
const cargando = ref(true)
const alerta = ref({ tipo: 'exito', mensaje: route.query.mensaje || '' })
const confirmar = ref(false)
const eliminando = ref(false)

const nombre = computed(() =>
  contacto.value ? decodificar(`${contacto.value.nombre || ''} ${contacto.value.apellido || ''}`.trim()) : ''
)

onMounted(async () => {
  const r = await store.detalle(route.params.id)
  cargando.value = false
  if (r.success && r.data) contacto.value = r.data
  else alerta.value = { tipo: 'error', mensaje: r.message || 'No se encontró el contacto.' }
})

async function eliminar() {
  eliminando.value = true
  const r = await store.eliminar(contacto.value.id)
  eliminando.value = false
  confirmar.value = false
  if (r.success) router.push({ name: 'contactos', query: { mensaje: r.message || 'Contacto eliminado correctamente.' } })
  else alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudo eliminar el contacto.' }
}
</script>

<template>
  <section class="angosto">
    <RouterLink to="/contactos" class="volver">← Volver a contactos</RouterLink>
    <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />

    <p v-if="cargando" class="vacio">Cargando…</p>

    <article v-else-if="contacto" class="tarjeta detalle">
      <div class="detalle__cabecera">
        <Avatar :foto="contacto.foto" :nombre="nombre" :tamano="120" />
        <h1>{{ nombre }}</h1>
        <a :href="`tel:${contacto.telefono}`" class="detalle__tel">{{ contacto.telefono }}</a>
      </div>

      <dl class="detalle__datos">
        <div><dt>Correo</dt><dd>{{ decodificar(contacto.email) || '—' }}</dd></div>
        <div><dt>Dirección</dt><dd>{{ decodificar(contacto.direccion) || '—' }}</dd></div>
        <div><dt>Notas</dt><dd class="notas">{{ decodificar(contacto.notas) || '—' }}</dd></div>
      </dl>

      <div class="detalle__acciones">
        <RouterLink :to="`/contactos/${contacto.id}/editar`" class="btn btn--primario">Editar</RouterLink>
        <button class="btn btn--peligro-suave" @click="confirmar = true">Eliminar</button>
      </div>
    </article>

    <ConfirmarDialogo
      :visible="confirmar"
      titulo="Eliminar contacto"
      :mensaje="`¿Seguro que deseas eliminar a ${nombre}? Esta acción no se puede deshacer.`"
      :procesando="eliminando"
      @cancelar="confirmar = false"
      @confirmar="eliminar"
    />
  </section>
</template>
