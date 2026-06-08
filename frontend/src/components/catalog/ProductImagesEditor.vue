<script setup>
import { ref } from 'vue'
import draggable from 'vuedraggable'
import BaseInput from '../ui/BaseInput.vue'
import BaseButton from '../ui/BaseButton.vue'
import { Trash2, AlertCircle } from 'lucide-vue-next'

const props = defineProps({ modelValue: { type: Array, default: () => [] } })
const emit = defineEmits(['update:modelValue'])

const newUrl = ref('')
const failed = ref({})

function normalizeUrl(raw) {
  if (!raw) return raw
  const url = raw.trim()

  // Google Drive — convert to the lh3 image CDN, which works for hotlinking
  // public files. /file/d/<ID>/view, /open?id=<ID>, uc?id=<ID>
  const driveId =
    url.match(/^https?:\/\/drive\.google\.com\/file\/d\/([^/]+)/)?.[1] ||
    url.match(/^https?:\/\/drive\.google\.com\/open\?id=([^&]+)/)?.[1] ||
    url.match(/^https?:\/\/drive\.google\.com\/uc\?.*id=([^&]+)/)?.[1]
  if (driveId) return `https://lh3.googleusercontent.com/d/${driveId}=w1600`

  // Dropbox share: ?dl=0 → ?raw=1
  if (/^https?:\/\/(www\.)?dropbox\.com\/.+\?dl=0/.test(url)) {
    return url.replace(/\?dl=0/, '?raw=1')
  }

  return url
}

function add() {
  if (!newUrl.value) return
  emit('update:modelValue', [...props.modelValue, { url: normalizeUrl(newUrl.value), alt_text: '' }])
  newUrl.value = ''
}
function remove(idx) {
  emit('update:modelValue', props.modelValue.filter((_, i) => i !== idx))
}
function onUpdate(list) {
  emit('update:modelValue', list)
}
function onError(idx) {
  failed.value = { ...failed.value, [idx]: true }
}
</script>

<template>
  <div>
    <div class="mb-3 flex gap-2">
      <BaseInput v-model="newUrl" placeholder="https://example.com/image.jpg or a Google Drive share link" />
      <BaseButton variant="secondary" type="button" @click="add">Add</BaseButton>
    </div>
    <p class="mb-3 text-xs text-slate-500">
      Tip: Google Drive links auto-convert. For best results use a direct image URL (ending in .jpg/.png/.webp).
    </p>
    <draggable
      :model-value="modelValue"
      item-key="url"
      class="grid grid-cols-3 gap-3"
      @update:model-value="onUpdate"
    >
      <template #item="{ element, index }">
        <div class="group relative rounded-lg border border-slate-200 p-2">
          <div class="aspect-square w-full overflow-hidden rounded bg-slate-100">
            <img
              v-if="!failed[index]"
              :src="element.url"
              :alt="element.alt_text"
              referrerpolicy="no-referrer"
              class="h-full w-full object-cover"
              @error="onError(index)"
            />
            <div v-else class="flex h-full w-full flex-col items-center justify-center p-2 text-center text-xs text-slate-500">
              <AlertCircle class="mb-1 h-5 w-5 text-rose-400" />
              <span>Couldn't load image. The host may block hotlinking — try a direct .jpg/.png URL.</span>
            </div>
          </div>
          <input v-model="element.alt_text" placeholder="Alt text" class="mt-2 w-full rounded border border-slate-200 px-2 py-1 text-xs" />
          <a :href="element.url" target="_blank" rel="noopener" class="mt-1 block truncate text-xs text-slate-400 hover:text-slate-600">{{ element.url }}</a>
          <button class="absolute right-2 top-2 rounded bg-white p-1 text-rose-500 opacity-0 shadow group-hover:opacity-100" @click="remove(index)">
            <Trash2 class="h-3.5 w-3.5" />
          </button>
        </div>
      </template>
    </draggable>
  </div>
</template>
