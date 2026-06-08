<script setup>
import BaseToast from '../components/ui/BaseToast.vue'
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-50 p-4">
    <div class="w-full max-w-md">
      <router-view />
    </div>
    <BaseToast />
  </div>
</template>
