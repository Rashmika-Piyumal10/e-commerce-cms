import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useStoreStore } from '../stores/store'

const baseURL = import.meta.env.VITE_API_URL || 'http://localhost:8000'

export function useAiStream() {
  const text = ref('')
  const isStreaming = ref(false)
  const error = ref(null)
  const usage = ref(null)
  let controller = null

  async function start(generationId) {
    text.value = ''
    error.value = null
    usage.value = null
    isStreaming.value = true
    controller = new AbortController()

    const auth = useAuthStore()
    const store = useStoreStore()

    try {
      const res = await fetch(`${baseURL}/api/admin/ai/stream/${generationId}`, {
        method: 'GET',
        headers: {
          Authorization: `Bearer ${auth.token}`,
          'X-Store-Slug': store.currentSlug,
          Accept: 'text/event-stream',
        },
        signal: controller.signal,
      })
      if (!res.ok || !res.body) throw new Error(`HTTP ${res.status}`)

      const reader = res.body.getReader()
      const decoder = new TextDecoder()
      let buffer = ''

      while (true) {
        const { value, done } = await reader.read()
        if (done) break
        buffer += decoder.decode(value, { stream: true })
        let idx
        while ((idx = buffer.indexOf('\n\n')) !== -1) {
          const block = buffer.slice(0, idx)
          buffer = buffer.slice(idx + 2)
          const dataLine = block.split('\n').find((l) => l.startsWith('data: '))
          if (!dataLine) continue
          try {
            const payload = JSON.parse(dataLine.slice(6))
            if (payload.type === 'text') text.value += payload.text
            else if (payload.type === 'usage') usage.value = payload
            else if (payload.type === 'error') error.value = payload.message
          } catch {
            // ignore
          }
        }
      }
    } catch (e) {
      if (e.name !== 'AbortError') error.value = e.message
    } finally {
      isStreaming.value = false
    }
  }

  function cancel() {
    controller?.abort()
    isStreaming.value = false
  }

  return { text, isStreaming, error, usage, start, cancel }
}
