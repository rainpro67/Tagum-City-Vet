<template>
  <div class="vrms-card q-pa-xl text-center">
    <q-icon name="error_outline" size="42px" color="negative" class="q-mb-sm" />
    <div class="text-subtitle1 text-weight-bold">{{ title }}</div>
    <div class="text-body2 q-mt-xs q-mb-md" style="color: var(--vrms-muted)">
      {{ message }}
    </div>
    <q-btn
      outline
      no-caps
      color="primary"
      icon="refresh"
      label="Retry"
      @click="$emit('retry')"
    />
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: 'Could not load data' },
  message: {
    type: String,
    default: 'Something went wrong while fetching records.'
  }
})

defineEmits(['retry'])
</script>
