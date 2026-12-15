<template>
  <q-dialog
    :model-value="modelValue"
    @update:model-value="$emit('update:modelValue', $event)"
    persistent
  >
    <q-card style="width: min(440px, 94vw); border-radius: 16px">
      <q-card-section class="text-center q-pt-lg q-pb-sm">
        <div
          class="q-mx-auto q-mb-md flex flex-center"
          :style="{
            width: '48px',
            height: '48px',
            borderRadius: '50%',
            background: danger
              ? 'var(--vrms-danger-soft)'
              : 'var(--vrms-primary-soft)',
            color: danger ? 'var(--vrms-danger)' : 'var(--vrms-primary)'
          }"
        >
          <q-icon :name="icon" size="24px" />
        </div>
        <div
          class="text-h6 text-weight-bold"
          :class="danger ? 'text-negative' : 'text-primary'"
        >
          {{ title }}
        </div>
        <p
          class="text-body2 q-mt-xs q-mb-none"
          style="color: var(--vrms-muted)"
        >
          {{ message }}
        </p>
      </q-card-section>

      <slot />

      <q-card-actions class="q-px-md q-pb-md q-gutter-sm">
        <q-btn
          outline
          no-caps
          color="grey-7"
          class="col"
          :label="cancelLabel"
          :disable="loading"
          @click="$emit('update:modelValue', false)"
        />
        <q-btn
          unelevated
          no-caps
          :color="danger ? 'negative' : 'primary'"
          class="col"
          :label="confirmLabel"
          :loading="loading"
          :disable="confirmDisabled"
          @click="$emit('confirm')"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, required: true },
  message: { type: String, default: '' },
  icon: { type: String, default: 'help_outline' },
  confirmLabel: { type: String, default: 'Confirm' },
  cancelLabel: { type: String, default: 'Cancel' },
  danger: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  confirmDisabled: { type: Boolean, default: false }
})

defineEmits(['update:modelValue', 'confirm'])
</script>
