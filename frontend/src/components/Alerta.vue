<script setup>
// Muestra los mensajes de éxito o error devueltos por el API.
defineProps({
  tipo: { type: String, default: 'error' }, // 'error' | 'exito' | 'info'
  mensaje: { type: String, default: '' }
})
defineEmits(['cerrar'])
</script>

<template>
  <div v-if="mensaje" class="alerta" :class="`alerta--${tipo}`" role="alert">
    <span>{{ mensaje }}</span>
    <button class="alerta__cerrar" aria-label="Cerrar" @click="$emit('cerrar')">×</button>
  </div>
</template>
