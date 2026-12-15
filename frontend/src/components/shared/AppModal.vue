<template>
  <q-dialog
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
    :persistent="persistent"
    :maximized="$q.screen.lt.sm"
  >
    <q-card
      class="column no-wrap"
      :style="{
        width: $q.screen.lt.sm ? '100vw' : width,
        maxWidth: '96vw',
        maxHeight: '92vh',
        borderRadius: $q.screen.lt.sm ? '0' : '18px'
      }"
    >
      <q-card-section
        v-if="!hideHeader"
        class="row items-start justify-between q-pb-sm"
        style="border-bottom: 1px solid var(--vrms-line)"
      >
        <div class="col q-pr-md">
          <div class="text-h6 text-weight-bold text-primary">{{ title }}</div>
          <div
            v-if="subtitle"
            class="text-caption"
            style="color: var(--vrms-muted)"
          >
            {{ subtitle }}
          </div>
        </div>
        <q-btn
          flat
          round
          dense
          icon="close"
          aria-label="Close dialog"
          @click="$emit('update:modelValue', false)"
        />
      </q-card-section>

      <q-card-section class="col scroll q-pa-md">
        <slot />
      </q-card-section>

      <q-card-actions
        v-if="$slots.footer"
        align="right"
        class="q-pa-md q-gutter-sm"
        style="
          border-top: 1px solid var(--vrms-line);
          background: var(--vrms-surface-alt);
        "
      >
        <slot name="footer" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  width: { type: String, default: '680px' },
  hideHeader: { type: Boolean, default: false },
  persistent: { type: Boolean, default: false }
})

defineEmits(['update:modelValue'])
</script>
