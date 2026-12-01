<script setup>
import NavBar from '@/components/NavBar.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <NavBar v-if="auth.autenticado" />
  <main class="contenedor">
    <RouterView :key="$route.fullPath" />
  </main>
</template>
