<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useContactosStore } from '@/stores/contactos'
import { reglas, validar, decodificar } from '@/services/validaciones'
import Alerta from '@/components/Alerta.vue'
import SelectorImagen from '@/components/SelectorImagen.vue'

// Una misma vista para crear (/contactos/nuevo) y editar (/contactos/:id/editar).
const store = useContactosStore()
const route = useRoute()
const router = useRouter()

const esEdicion = computed(() => !!route.params.id)
const form = reactive({ nombre: '', apellido: '', telefono: '', email: '', direccion: '', notas: '', foto: null })
const fotoActual = ref('')
const errores = ref({})
const alerta = ref({ tipo: 'error', mensaje: '' })
const cargando = ref(false)
const enviando = ref(false)

onMounted(async () => {
  if (!esEdicion.value) return
  // Carga de los datos previos del contacto en el formulario.
  cargando.value = true
  const r = await store.detalle(route.params.id)
  cargando.value = false
  if (r.success && r.data) {
    for (const campo of ['nombre', 'apellido', 'telefono', 'email', 'direccion', 'notas']) {
      form[campo] = decodificar(r.data[campo] ?? '')
    }
    fotoActual.value = r.data.foto || ''
  } else {
    alerta.value = { tipo: 'error', mensaje: r.message || 'No se encontró el contacto.' }
  }
})

async function guardar() {
  const err = validar(form, {
    nombre: [reglas.requerido('El nombre'), reglas.max(100, 'El nombre')],
    apellido: [reglas.max(100, 'El apellido')],
    telefono: [reglas.requerido('El teléfono'), reglas.telefono],
    email: [reglas.email, reglas.max(120, 'El correo')],
    direccion: [reglas.max(255, 'La dirección')]
  })
  if (!esEdicion.value && !form.foto) err.foto = 'La foto es obligatoria al crear un contacto.'
  if (errores.value.foto && !err.foto && !form.foto) err.foto = errores.value.foto
  errores.value = err
  if (Object.keys(err).length) {
    alerta.value = { tipo: 'error', mensaje: 'Revisa los campos marcados.' }
    return
  }

  const datos = new FormData()
  if (esEdicion.value) datos.append('id', route.params.id)
  for (const campo of ['nombre', 'apellido', 'telefono', 'email', 'direccion', 'notas']) {
    datos.append(campo, (form[campo] || '').trim())
  }
  if (form.foto) datos.append('foto', form.foto)

  enviando.value = true
  const r = esEdicion.value ? await store.actualizar(datos) : await store.crear(datos)
  enviando.value = false

  if (r.success) {
    const mensaje = r.message || (esEdicion.value ? 'Contacto actualizado correctamente.' : 'Contacto creado correctamente.')
    const id = esEdicion.value ? route.params.id : r.data?.id ?? r.id
    if (id) router.push({ name: 'contacto-detalle', params: { id }, query: { mensaje } })
    else router.push({ name: 'contactos', query: { mensaje } })
  } else {
    alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudo guardar el contacto.' }
  }
}
</script>

<template>
  <section class="angosto">
    <RouterLink :to="esEdicion ? `/contactos/${route.params.id}` : '/contactos'" class="volver">← Volver</RouterLink>
    <h1>{{ esEdicion ? 'Editar contacto' : 'Nuevo contacto' }}</h1>

    <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />
    <p v-if="cargando" class="vacio">Cargando datos…</p>

    <form v-else class="tarjeta formulario" novalidate @submit.prevent="guardar">
      <SelectorImagen v-model="form.foto" :foto-actual="fotoActual" :nombre="form.nombre"
        :etiqueta="esEdicion ? 'Foto (opcional: se conserva la actual)' : 'Foto *'"
        :error="errores.foto" @error="(m) => (errores = { ...errores, foto: m })" />

      <div class="dos-columnas">
        <label class="campo">
          <span class="campo__etiqueta">Nombre *</span>
          <input v-model="form.nombre" type="text" maxlength="100" :class="{ invalido: errores.nombre }" />
          <span v-if="errores.nombre" class="campo__error">{{ errores.nombre }}</span>
        </label>
        <label class="campo">
          <span class="campo__etiqueta">Apellido</span>
          <input v-model="form.apellido" type="text" maxlength="100" :class="{ invalido: errores.apellido }" />
          <span v-if="errores.apellido" class="campo__error">{{ errores.apellido }}</span>
        </label>
      </div>

      <div class="dos-columnas">
        <label class="campo">
          <span class="campo__etiqueta">Teléfono *</span>
          <input v-model="form.telefono" type="tel" maxlength="20" placeholder="9611234567" :class="{ invalido: errores.telefono }" />
          <span v-if="errores.telefono" class="campo__error">{{ errores.telefono }}</span>
        </label>
        <label class="campo">
          <span class="campo__etiqueta">Correo electrónico</span>
          <input v-model="form.email" type="email" maxlength="120" placeholder="nombre@correo.com" :class="{ invalido: errores.email }" />
          <span v-if="errores.email" class="campo__error">{{ errores.email }}</span>
        </label>
      </div>

      <label class="campo">
        <span class="campo__etiqueta">Dirección</span>
        <input v-model="form.direccion" type="text" maxlength="255" :class="{ invalido: errores.direccion }" />
        <span v-if="errores.direccion" class="campo__error">{{ errores.direccion }}</span>
      </label>

      <label class="campo">
        <span class="campo__etiqueta">Notas</span>
        <textarea v-model="form.notas" rows="3"></textarea>
      </label>

      <div class="formulario__acciones">
        <RouterLink :to="esEdicion ? `/contactos/${route.params.id}` : '/contactos'" class="btn btn--fantasma">Cancelar</RouterLink>
        <button class="btn btn--primario" :disabled="enviando">
          {{ enviando ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Crear contacto' }}
        </button>
      </div>
    </form>
  </section>
</template>
