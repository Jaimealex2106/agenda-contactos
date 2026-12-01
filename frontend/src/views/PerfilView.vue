<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { reglas, validar } from '@/services/validaciones'
import Alerta from '@/components/Alerta.vue'
import SelectorImagen from '@/components/SelectorImagen.vue'

const auth = useAuthStore()

const form = reactive({ nombre_de_usuario: auth.usuario?.nombre_de_usuario || '', password: '', confirmar: '', foto: null })
const errores = ref({})
const alerta = ref({ tipo: 'exito', mensaje: '' })
const enviando = ref(false)
const fechaRegistro = ref('')

onMounted(async () => {
  const r = await auth.cargarPerfil()
  if (r.success && r.data) {
    form.nombre_de_usuario = r.data.nombre_de_usuario
    fechaRegistro.value = r.data.fecha_registro || ''
  } else if (r.status !== 401) {
    alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudo cargar el perfil.' }
  }
})

async function guardar() {
  const esquema = { nombre_de_usuario: [reglas.requerido('El usuario'), reglas.usuario] }
  if (form.password) esquema.password = [reglas.password]
  const err = validar(form, esquema)
  if (form.password && form.password !== form.confirmar) err.confirmar = 'Las contraseñas no coinciden.'
  if (errores.value.foto && !form.foto) err.foto = errores.value.foto
  errores.value = err
  if (Object.keys(err).length) return

  const datos = new FormData()
  datos.append('nombre_de_usuario', form.nombre_de_usuario.trim())
  if (form.password) datos.append('password', form.password)
  if (form.foto) datos.append('foto', form.foto)

  enviando.value = true
  const r = await auth.editarPerfil(datos)
  enviando.value = false

  if (r.success) {
    form.password = ''
    form.confirmar = ''
    form.foto = null
    alerta.value = { tipo: 'exito', mensaje: r.message || 'Perfil actualizado correctamente.' }
  } else {
    alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudo actualizar el perfil.' }
  }
}
</script>

<template>
  <section class="angosto">
    <h1>Mi perfil</h1>
    <p v-if="fechaRegistro" class="sutil">Miembro desde {{ new Date(fechaRegistro.replace(' ', 'T')).toLocaleDateString('es-MX', { dateStyle: 'long' }) }}</p>

    <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />

    <form class="tarjeta formulario" novalidate @submit.prevent="guardar">
      <SelectorImagen v-model="form.foto" :foto-actual="auth.usuario?.foto" :nombre="form.nombre_de_usuario"
        etiqueta="Foto de perfil" :error="errores.foto" @error="(m) => (errores = { ...errores, foto: m })" />

      <label class="campo">
        <span class="campo__etiqueta">Usuario *</span>
        <input v-model="form.nombre_de_usuario" type="text" maxlength="50" :class="{ invalido: errores.nombre_de_usuario }" />
        <span v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</span>
      </label>

      <div class="dos-columnas">
        <label class="campo">
          <span class="campo__etiqueta">Nueva contraseña</span>
          <input v-model="form.password" type="password" autocomplete="new-password" placeholder="Déjala vacía para no cambiarla" :class="{ invalido: errores.password }" />
          <span v-if="errores.password" class="campo__error">{{ errores.password }}</span>
        </label>
        <label class="campo">
          <span class="campo__etiqueta">Confirmar contraseña</span>
          <input v-model="form.confirmar" type="password" autocomplete="new-password" :class="{ invalido: errores.confirmar }" />
          <span v-if="errores.confirmar" class="campo__error">{{ errores.confirmar }}</span>
        </label>
      </div>

      <div class="formulario__acciones">
        <button class="btn btn--primario" :disabled="enviando">{{ enviando ? 'Guardando…' : 'Guardar cambios' }}</button>
      </div>
    </form>
  </section>
</template>
