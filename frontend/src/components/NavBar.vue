<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useContactosStore } from '@/stores/contactos'
import Avatar from './Avatar.vue'

const auth = useAuthStore()
const contactos = useContactosStore()
const router = useRouter()
const abierto = ref(false)
const saliendo = ref(false)

async function cerrarSesion() {
  saliendo.value = true
  await auth.logout()
  contactos.limpiar()
  saliendo.value = false
  router.push({ name: 'login', query: { salida: 1 } })
}
</script>

<template>
  <header class="nav">
    <div class="nav__interior">
      <RouterLink to="/contactos" class="nav__marca">
        <span class="nav__logo">A</span> Agenda
      </RouterLink>

      <button class="nav__menu" aria-label="Abrir menú" @click="abierto = !abierto">☰</button>

      <nav class="nav__links" :class="{ 'nav__links--abierto': abierto }" @click="abierto = false">
        <RouterLink to="/contactos">Contactos</RouterLink>
        <RouterLink to="/contactos/nuevo">Nuevo contacto</RouterLink>
        <RouterLink to="/perfil" class="nav__perfil">
          <Avatar :foto="auth.usuario?.foto" :nombre="auth.usuario?.nombre_de_usuario" tamano="28" />
          {{ auth.usuario?.nombre_de_usuario }}
        </RouterLink>
        <button class="btn btn--fantasma" :disabled="saliendo" @click="cerrarSesion">
          {{ saliendo ? 'Saliendo…' : 'Cerrar sesión' }}
        </button>
      </nav>
    </div>
  </header>
</template>
