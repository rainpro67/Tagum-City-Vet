<template>
  <AppModal
    :model-value="Boolean(stock)"
    :title="mode === 'restock' ? 'Restock Batch' : 'Dispose Stock Batch'"
    :subtitle="stock ? `${stock.name} · Batch ${stock.batchNo}` : ''"
    max-width="520px"
    @update:model-value="
      v => {
        if (!v) emit('close')
      }
    "
  >
    <q-form
      v-if="stock"
      id="stock-action-form"
      class="sa-form"
      @submit.prevent="submitAction"
    >
      <div class="sa-balance">
        <span>Current balance</span>
        <strong>{{ stock.quantity }} {{ stock.unit }}</strong>
      </div>

      <div class="sa-field">
        <label class="sa-label">
          {{ mode === 'restock' ? 'Quantity to add' : 'Quantity to dispose' }}
        </label>
        <q-input
          v-model.number="quantity"
          outlined
          dense
          hide-bottom-space
          type="number"
          :min="1"
          :max="mode === 'dispose' ? stock.quantity : 100000"
        />
      </div>

      <template v-if="mode === 'restock'">
        <div class="sa-field">
          <label class="sa-label">Source / Delivery ref</label>
          <q-input v-model="source" outlined dense hide-bottom-space />
        </div>
        <div class="sa-field">
          <label class="sa-label">Expiry date</label>
          <q-input
            v-model="expiryDate"
            outlined
            dense
            hide-bottom-space
            type="date"
          />
        </div>
      </template>

      <div class="sa-field">
        <label class="sa-label">
          {{
            mode === 'dispose'
              ? 'Disposal reason (required)'
              : 'Notes (optional)'
          }}
        </label>
        <q-input
          v-model="reason"
          outlined
          dense
          hide-bottom-space
          type="textarea"
          rows="3"
          :rules="
            mode === 'dispose'
              ? [v => !!v?.trim() || 'Disposal reason is required']
              : []
          "
        />
      </div>
    </q-form>

    <template #actions>
      <q-btn
        type="submit"
        form="stock-action-form"
        unelevated
        no-caps
        class="sa-btn sa-btn--solid"
        :class="{ 'sa-btn--danger': mode === 'dispose' }"
        :loading="saving"
        :label="mode === 'restock' ? 'Confirm restock' : 'Confirm disposal'"
      />
      <q-btn
        unelevated
        no-caps
        class="sa-btn"
        label="Cancel"
        @click="emit('close')"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'

const props = defineProps({
  stock: { type: Object, default: null },
  mode: { type: String, default: 'restock' }, // 'restock' | 'dispose'
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['close', 'submit'])

const quantity = ref(20)
const source = ref('')
const expiryDate = ref('')
const reason = ref('')

watch(
  () => [props.stock, props.mode],
  ([s, m]) => {
    if (!s) return
    quantity.value = m === 'dispose' ? Math.max(1, s.quantity) : 50
    source.value = s.source || 'LGU Purchase'
    expiryDate.value = s.expiryDate || ''
    reason.value = ''
  },
  { immediate: true }
)

function submitAction() {
  if (props.mode === 'dispose' && !reason.value.trim()) return
  emit('submit', {
    quantity: Number(quantity.value),
    source: source.value,
    expiryDate: expiryDate.value,
    reason: reason.value.trim(),
    note: reason.value.trim()
  })
}
</script>

<style scoped lang="scss">
$green: #11703f;
$ink: #0f2d1c;
$muted: #5a6b60;
$line: #dfe6e1;

.sa-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
  font-family: Inter, system-ui, sans-serif;
  color: $ink;
}
.sa-balance {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  border: 1px solid #cfe3d6;
  border-radius: 12px;
  background: #eef7f0;
  font-size: 13px;
  color: $muted;
  strong {
    font-size: 15px;
    color: $green;
  }
}
.sa-label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 700;
  color: $ink;
}
.sa-field :deep(.q-field__control) {
  border-radius: 12px;
  background: #fff;
  font-family: inherit;
  font-size: 14px;
}
.sa-field :deep(.q-field--outlined .q-field__control:before) {
  border-color: $line;
}
.sa-field :deep(.q-field--outlined.q-field--focused .q-field__control:after) {
  border-color: $green;
  border-width: 2px;
}
.sa-field :deep(.q-field:not(.q-field--textarea) .q-field__control) {
  height: 46px;
}

.sa-btn {
  height: 44px;
  min-height: 44px;
  padding: 0 28px;
  border: 1px solid $line;
  border-radius: 12px;
  background: #fff;
  color: $ink;
  font-family: Inter, system-ui, sans-serif;
  font-size: 14px;
  font-weight: 700;
  &--solid {
    background: $green;
    border-color: $green;
    color: #fff;
  }
  &--danger {
    background: #c62828;
    border-color: #c62828;
  }
}
</style>