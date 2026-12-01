<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { reglas, validar } from '@/services/validaciones'
import Alerta from '@/components/Alerta.vue'
import SelectorImagen from '@/components/SelectorImagen.vue'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({ nombre_de_usuario: '', password: '', confirmar: '', foto: null })
const errores = ref({})
const enviando = ref(false)
const alerta = ref({ tipo: 'error', mensaje: '' })

async function enviar() {
  const err = validar(form, {
    nombre_de_usuario: [reglas.requerido('El usuario'), reglas.usuario],
    password: [reglas.requerido('La contraseña'), reglas.password]
  })
  if (form.password !== form.confirmar) err.confirmar = 'Las contraseñas no coinciden.'
  if (errores.value.foto) err.foto = errores.value.foto
  errores.value = err
  if (Object.keys(err).length) return

  // multipart/form-data: el navegador genera el boundary automáticamente.
  const datos = new FormData()
  datos.append('nombre_de_usuario', form.nombre_de_usuario.trim())
  datos.append('password', form.password)
  if (form.foto) datos.append('foto', form.foto)

  enviando.value = true
  const r = await auth.registrar(datos)
  enviando.value = false

  if (r.success) {
    router.push({ name: 'login', query: { registrado: 1 } })
  } else {
    alerta.value = { tipo: 'error', mensaje: r.message || 'No se pudo registrar el usuario.' }
  }
}
</script>

<template>
  <section class="acceso">
    <div class="acceso__marca">
      <span class="nav__logo nav__logo--grande">A</span>
      <h1>Crea tu cuenta</h1>
      <p>Tus contactos solo serán visibles para ti.</p>
    </div>

    <form class="tarjeta acceso__form" novalidate @submit.prevent="enviar">
      <h2>Registro</h2>
      <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />

      <SelectorImagen v-model="form.foto" :nombre="form.nombre_de_usuario" etiqueta="Foto de perfil (opcional)"
        :error="errores.foto" @error="(m) => (errores = { ...errores, foto: m })" />

      <label class="campo">
        <span class="campo__etiqueta">Usuario *</span>
        <input v-model="form.nombre_de_usuario" type="text" maxlength="50" autocomplete="username" :class="{ invalido: errores.nombre_de_usuario }" />
        <span v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</span>
      </label>

      <label class="campo">
        <span class="campo__etiqueta">Contraseña *</span>
        <input v-model="form.password" type="password" autocomplete="new-password" :class="{ invalido: errores.password }" />
        <span v-if="errores.password" class="campo__error">{{ errores.password }}</span>
      </label>

      <label class="campo">
        <span class="campo__etiqueta">Confirmar contraseña *</span>
        <input v-model="form.confirmar" type="password" autocomplete="new-password" :class="{ invalido: errores.confirmar }" />
        <span v-if="errores.confirmar" class="campo__error">{{ errores.confirmar }}</span>
      </label>

      <button class="btn btn--primario btn--bloque" :disabled="enviando">
        {{ enviando ? 'Registrando…' : 'Crear cuenta' }}
      </button>
      <p class="acceso__pie">¿Ya tienes cuenta? <RouterLink to="/login">Inicia sesión</RouterLink></p>
    </form>
  </section>
</template>
