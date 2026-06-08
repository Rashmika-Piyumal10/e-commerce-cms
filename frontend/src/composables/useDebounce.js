import { ref, customRef } from 'vue'

export function useDebouncedRef(value, delay = 300) {
  let timer
  return customRef((track, trigger) => ({
    get() {
      track()
      return value
    },
    set(v) {
      clearTimeout(timer)
      timer = setTimeout(() => {
        value = v
        trigger()
      }, delay)
    },
  }))
}

export function useDebouncedFn(fn, delay = 300) {
  let timer
  return (...args) => {
    clearTimeout(timer)
    timer = setTimeout(() => fn(...args), delay)
  }
}
