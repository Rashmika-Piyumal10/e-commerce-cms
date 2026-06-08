<template>
  <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <header v-if="$slots.header" class="border-b border-slate-200 px-5 py-3">
      <slot name="header" />
    </header>
    <div class="p-5"><slot /></div>
    <footer v-if="$slots.footer" class="border-t border-slate-200 px-5 py-3">
      <slot name="footer" />
    </footer>
  </div>
</template>
