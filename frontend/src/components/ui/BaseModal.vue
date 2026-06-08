<script setup>
defineProps({ open: Boolean, title: String })
defineEmits(['close'])
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="$emit('close')">
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl">
          <header v-if="title" class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <h3 class="font-semibold text-slate-900">{{ title }}</h3>
            <button class="text-slate-400 hover:text-slate-600" @click="$emit('close')">&times;</button>
          </header>
          <div class="p-5"><slot /></div>
          <footer v-if="$slots.footer" class="border-t border-slate-200 px-5 py-3">
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: opacity 0.2s; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
