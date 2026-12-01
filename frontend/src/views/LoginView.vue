<script setup>
import { reactive, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { reglas, validar } from '@/services/validaciones'
import Alerta from '@/components/Alerta.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = reactive({ nombre_de_usuario: '', password: '' })
const errores = ref({})
const enviando = ref(false)
const alerta = ref({ tipo: 'info', mensaje: '' })

if (route.query.registrado) alerta.value = { tipo: 'exito', mensaje: 'Cuenta creada. Ya puedes iniciar sesión.' }
else if (route.query.expirada) alerta.value = { tipo: 'error', mensaje: 'Tu sesión expiró. Inicia sesión nuevamente.' }
else if (route.query.salida) alerta.value = { tipo: 'exito', mensaje: 'Sesión cerrada correctamente.' }

async function enviar() {
  errores.value = validar(form, {
    nombre_de_usuario: [reglas.requerido('El usuario')],
    password: [reglas.requerido('La contraseña')]
  })
  if (Object.keys(errores.value).length) return

  enviando.value = true
  const r = await auth.login(form.nombre_de_usuario.trim(), form.password)
  enviando.value = false

  if (r.success) {
    router.push(route.query.redirect || '/contactos')
  } else {
    alerta.value = { tipo: 'error', mensaje: r.message || 'Usuario o clave incorrectos.' }
  }
}
</script>

<template>
  <section class="acceso">
    <div class="acceso__marca">
      <span class="nav__logo nav__logo--grande">A</span>
      <h1>Agenda de Contactos</h1>
      <p>Guarda y organiza a las personas que importan.</p>
    </div>

    <form class="tarjeta acceso__form" novalidate @submit.prevent="enviar">
      <h2>Iniciar sesión</h2>
      <Alerta :tipo="alerta.tipo" :mensaje="alerta.mensaje" @cerrar="alerta.mensaje = ''" />

      <label class="campo">
        <span class="campo__etiqueta">Usuario</span>
        <input v-model="form.nombre_de_usuario" type="text" autocomplete="username" :class="{ invalido: errores.nombre_de_usuario }" />
        <span v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</span>
      </label>

      <label class="campo">
        <span class="campo__etiqueta">Contraseña</span>
        <input v-model="form.password" type="password" autocomplete="current-password" :class="{ invalido: errores.password }" />
        <span v-if="errores.password" class="campo__error">{{ errores.password }}</span>
      </label>

      <button class="btn btn--primario btn--bloque" :disabled="enviando">
        {{ enviando ? 'Entrando…' : 'Entrar' }}
      </button>
      <p class="acceso__pie">¿No tienes cuenta? <RouterLink to="/registro">Regístrate</RouterLink></p>
    </form>
  </section>
</template>
