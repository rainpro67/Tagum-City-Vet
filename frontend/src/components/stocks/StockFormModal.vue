<template>
  <AppModal
    :model-value="modelValue"
    title="Add Stock"
    subtitle="Add a product in the inventory"
    max-width="700px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-form id="add-stock-form" class="sf-form" @submit.prevent="submitForm">
      <div class="sf-grid">
        <div class="sf-field">
          <label class="sf-label">Category</label>
          <q-select

            use-input
            v-model="form.category"
            outlined
            dense
            emit-value
            map-options
            hide-bottom-space
            :options="categoryOptions"
          />
        </div>
        <div class="sf-field">
          <label class="sf-label">
            Batch no. <span class="sf-hint">(for batches)</span>
          </label>
          <q-input
            v-model="form.batchNo"
            outlined
            dense
            hide-bottom-space
            placeholder="xxxx-xxxx-xxx"
            :rules="[v => !!v?.trim() || 'Required']"
          />
        </div>

        <div class="sf-field">
          <label class="sf-label">Item</label>
          <q-input
            v-model="form.name"
            outlined
            dense
            hide-bottom-space
            placeholder="e.g. Anti-rabies vaccine"
            :rules="[v => !!v?.trim() || 'Required']"
          />
        </div>
        <div class="sf-field">
          <label class="sf-label">Lot number</label>
          <q-input
            v-model="form.lotNo"
            outlined
            dense
            hide-bottom-space
            placeholder="e.g. RB-2026-0801"
          />
        </div>

        <div class="sf-field">
          <label class="sf-label">Expiry date</label>
          <q-input
            v-model="form.expiryDate"
            outlined
            dense
            hide-bottom-space
            type="date"
          />
        </div>
        <div class="sf-field">
          <label class="sf-label">Source</label>
          <q-input
            v-model="form.source"
            outlined
            dense
            hide-bottom-space
            placeholder="LGU Purchase or DA-RFO XI"
          />
        </div>

        <div class="sf-field">
          <label class="sf-label">Initial quantity</label>
          <q-input
            v-model.number="form.quantity"
            outlined
            dense
            hide-bottom-space
            type="number"
            min="1"
            placeholder="0"
          />
        </div>
        <div class="sf-field">
          <label class="sf-label">Unit</label>
          <q-select

            use-input
            v-model="form.unit"
            outlined
            dense
            hide-bottom-space
            :options="['vials', 'bottles', 'doses', 'boxes', 'packs']"
          />
        </div>

        <div class="sf-field">
          <label class="sf-label">Restock threshold</label>
          <q-input
            v-model.number="form.restockLevel"
            outlined
            dense
            hide-bottom-space
            type="number"
            min="1"
            placeholder="0"
          />
        </div>
      </div>
    </q-form>

    <template #actions>
      <q-btn
        type="submit"
        form="add-stock-form"
        unelevated
        no-caps
        class="sf-btn sf-btn--solid"
        :loading="saving"
        label="Add"
      />
      <q-btn
        unelevated
        no-caps
        class="sf-btn"
        label="Cancel"
        @click="emit('update:modelValue', false)"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { reactive, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import { STOCK_CATEGORIES } from '@/config/constants'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['update:modelValue', 'submit'])

const categoryOptions = Object.values(STOCK_CATEGORIES)
  .filter(c => c.key !== 'all')
  .map(c => ({ label: c.label, value: c.key }))

const form = reactive({
  name: '',
  category: 'vaccination',
  batchNo: '',
  lotNo: '',
  quantity: 50,
  unit: 'vials',
  restockLevel: 25,
  source: 'LGU Purchase',
  expiryDate: '2027-06-30'
})

watch(
  () => props.modelValue,
  open => {
    if (open) {
      form.name = ''
      form.batchNo = ''
      form.lotNo = ''
      form.quantity = 50
    }
  }
)

function submitForm() {
  if (!form.name.trim() || !form.batchNo.trim()) return
  emit('submit', { ...form })
}
</script>

<style scoped lang="scss">
$green: #11703f;
$ink: #0f2d1c;
$muted: #5a6b60;
$line: #dfe6e1;

.sf-form {
  font-family: Inter, system-ui, sans-serif;
  color: $ink;
}
.sf-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px 16px;
}
.sf-label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 700;
  color: $ink;
}
.sf-hint {
  font-weight: 500;
  color: $muted;
}

.sf-field :deep(.q-field__control) {
  height: 46px;
  border-radius: 12px;
  background: #fff;
  font-family: inherit;
  font-size: 14px;
}
.sf-field :deep(.q-field--outlined .q-field__control:before) {
  border-color: $line;
}
.sf-field :deep(.q-field--outlined.q-field--focused .q-field__control:after) {
  border-color: $green;
  border-width: 2px;
}
.sf-field :deep(input::placeholder) {
  color: #a3b0a8;
  opacity: 1;
}

.sf-btn {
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
}

@media (max-width: 560px) {
  .sf-grid {
    grid-template-columns: 1fr;
  }
}
</style>