<script setup>
import { computed, ref, watch } from 'vue'

// Muestra la foto (URL completa recibida del API) o las iniciales si no hay foto.
const props = defineProps({
  foto: { type: String, default: '' },
  nombre: { type: String, default: '' },
  tamano: { type: [String, Number], default: 48 }
})

const fallo = ref(false)
watch(() => props.foto, () => (fallo.value = false))

const iniciales = computed(() =>
  (props.nombre || '?')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0].toUpperCase())
    .join('')
)
const estilo = computed(() => ({
  width: `${props.tamano}px`,
  height: `${props.tamano}px`,
  fontSize: `${Math.round(props.tamano * 0.38)}px`
}))
</script>

<template>
  <img v-if="foto && !fallo" :src="foto" :alt="`Foto de ${nombre}`" class="avatar" :style="estilo" @error="fallo = true" />
  <span v-else class="avatar avatar--iniciales" :style="estilo">{{ iniciales }}</span>
</template>
