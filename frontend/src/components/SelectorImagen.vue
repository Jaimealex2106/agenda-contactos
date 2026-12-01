<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import { validarImagen } from '@/services/validaciones'
import Avatar from './Avatar.vue'

// Selector de imagen con vista previa y validación (JPG, PNG, WEBP, máx. 2 MB).
const props = defineProps({
  modelValue: { type: Object, default: null }, // File seleccionado
  fotoActual: { type: String, default: '' },
  nombre: { type: String, default: '' },
  error: { type: String, default: '' },
  etiqueta: { type: String, default: 'Foto' }
})
const emit = defineEmits(['update:modelValue', 'error'])

const vista = ref('')
const input = ref(null)

function liberar() {
  if (vista.value) URL.revokeObjectURL(vista.value)
  vista.value = ''
}

function alSeleccionar(e) {
  const archivo = e.target.files[0] || null
  liberar()
  if (!archivo) {
    emit('update:modelValue', null)
    return
  }
  const r = validarImagen(archivo)
  if (r !== true) {
    emit('error', r)
    emit('update:modelValue', null)
    e.target.value = ''
    return
  }
  emit('error', '')
  vista.value = URL.createObjectURL(archivo)
  emit('update:modelValue', archivo)
}

watch(() => props.modelValue, (v) => {
  if (!v) {
    liberar()
    if (input.value) input.value.value = ''
  }
})
onBeforeUnmount(liberar)
</script>

<template>
  <div class="campo">
    <span class="campo__etiqueta">{{ etiqueta }}</span>
    <div class="selector-imagen">
      <img v-if="vista" :src="vista" alt="Vista previa" class="avatar" style="width: 88px; height: 88px" />
      <Avatar v-else :foto="fotoActual" :nombre="nombre" :tamano="88" />
      <div>
        <label class="btn btn--secundario">
          {{ modelValue || fotoActual ? 'Cambiar imagen' : 'Elegir imagen' }}
          <input ref="input" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden @change="alSeleccionar" />
        </label>
        <p class="ayuda">JPG, PNG o WEBP · máximo 2 MB</p>
      </div>
    </div>
    <p v-if="error" class="campo__error">{{ error }}</p>
  </div>
</template>
