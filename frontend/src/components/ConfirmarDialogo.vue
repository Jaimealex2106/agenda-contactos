<script setup>
// Diálogo de confirmación previo a la eliminación.
defineProps({
  visible: Boolean,
  titulo: { type: String, default: '¿Estás seguro?' },
  mensaje: { type: String, default: '' },
  textoConfirmar: { type: String, default: 'Eliminar' },
  procesando: Boolean
})
defineEmits(['confirmar', 'cancelar'])
</script>

<template>
  <Teleport to="body">
    <div v-if="visible" class="modal" @click.self="$emit('cancelar')">
      <div class="modal__caja" role="dialog" aria-modal="true">
        <h3>{{ titulo }}</h3>
        <p>{{ mensaje }}</p>
        <div class="modal__acciones">
          <button class="btn btn--fantasma" :disabled="procesando" @click="$emit('cancelar')">Cancelar</button>
          <button class="btn btn--peligro" :disabled="procesando" @click="$emit('confirmar')">
            {{ procesando ? 'Eliminando…' : textoConfirmar }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
