<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBuilderStore } from '../../../stores/builder'
import BuilderSidebar from '../../../components/builder/BuilderSidebar.vue'
import BuilderCanvas from '../../../components/builder/BuilderCanvas.vue'
import BuilderInspector from '../../../components/builder/BuilderInspector.vue'
import SectionPicker from '../../../components/builder/SectionPicker.vue'

const route = useRoute()
const builder = useBuilderStore()
const showPicker = ref(false)

onMounted(() => builder.load(route.params.id))
</script>

<template>
  <div class="-m-6 flex h-[calc(100vh-4rem)]">
    <BuilderSidebar @add="showPicker = true" />
    <BuilderCanvas />
    <BuilderInspector v-if="builder.selectedSection" :section="builder.selectedSection" />
    <SectionPicker :open="showPicker" @close="showPicker = false" @pick="(t) => builder.addSection(t)" />
  </div>
</template>
