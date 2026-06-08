<script setup>
import AdminSidebar from '../components/layout/AdminSidebar.vue'
import AdminTopbar from '../components/layout/AdminTopbar.vue'
import BaseToast from '../components/ui/BaseToast.vue'
</script>

<template>
  <div class="flex h-screen bg-slate-50">
    <AdminSidebar />
    <div class="flex flex-1 flex-col overflow-hidden">
      <AdminTopbar />
      <main class="flex-1 overflow-y-auto p-6">
        <router-view />
      </main>
    </div>
    <BaseToast />
  </div>
</template>
