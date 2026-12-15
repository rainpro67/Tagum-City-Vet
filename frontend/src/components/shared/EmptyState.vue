<template>
  <div class="vrms-card q-pa-xl text-center">
    <q-icon :name="icon" size="42px" color="grey-5" class="q-mb-sm" />
    <div class="text-subtitle1 text-weight-bold">{{ title }}</div>
    <div class="text-body2 q-mt-xs" style="color: var(--vrms-muted)">
      {{ message }}
    </div>
    <div v-if="$slots.action" class="q-mt-md">
      <slot name="action" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  icon: { type: String, default: 'inbox' },
  title: { type: String, default: 'No records found' },
  message: {
    type: String,
    default: 'Try adjusting your search or clearing the active filters.'
  }
})
</script>
