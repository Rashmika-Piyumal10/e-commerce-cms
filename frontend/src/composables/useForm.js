import { reactive, ref } from 'vue'

export function useForm(initial = {}) {
  const state = reactive({ ...initial })
  const errors = ref({})
  const isSubmitting = ref(false)

  function reset() {
    for (const k of Object.keys(state)) delete state[k]
    Object.assign(state, initial)
    errors.value = {}
  }

  async function submit(handler) {
    isSubmitting.value = true
    errors.value = {}
    try {
      return await handler(state)
    } catch (e) {
      if (e?.response?.status === 422) {
        errors.value = e.response.data?.errors || {}
      }
      throw e
    } finally {
      isSubmitting.value = false
    }
  }

  return { state, errors, isSubmitting, submit, reset }
}
