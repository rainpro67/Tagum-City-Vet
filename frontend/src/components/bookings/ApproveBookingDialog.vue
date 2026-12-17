<template>
  <q-dialog :model-value="modelValue" persistent @update:model-value="$emit('update:modelValue', $event)">
    <q-card class="wf-card">
      <h3>{{ needsMedicine ? 'Approve with medicine' : 'Approve this booking?' }}</h3>
      <p>{{ booking?.client?.name || 'Client' }} · {{ booking?.service }}</p>

      <template v-if="needsMedicine">
        <q-select
          v-model="item"
          :options="filtered"
          option-label="name"
          option-value="id"
          label="Medicine"
          outlined
          use-input
          fill-input
          hide-selected
          input-debounce="0"
          :loading="loading"
          @filter="filterItems"
          @update:model-value="batch = null"
          behavior="menu"
        >
          <template #no-option>
            <q-item><q-item-section>No medicine with enough stock</q-item-section></q-item>
          </template>
        </q-select>

        <q-select
          v-model="batch"
          :options="item?.batches || []"
          :option-label="lotLabel"
          option-value="id"
          label="Lot number"
          outlined
          :disable="!item"
          behavior="menu"
        />
        <p class="wf-hint">{{ heads }} dose(s) needed. Stock is deducted when each animal is completed.</p>
      </template>

      <div class="wf-actions">
        <q-btn outline no-caps color="grey-8" label="Cancel" :disable="saving" @click="$emit('update:modelValue', false)" />
        <q-btn
          unelevated
          no-caps
          color="primary"
          label="Confirm"
          :loading="saving"
          :disable="needsMedicine && !batch"
          @click="confirm"
        />
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { bookingsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const props = defineProps({
  modelValue: Boolean,
  booking: { type: Object, default: null },
  saving: Boolean,
})
const emit = defineEmits(['update:modelValue', 'confirm'])
const ui = useUiStore()

const items = ref([])
const filtered = ref([])
const item = ref(null)
const batch = ref(null)
const heads = ref(1)
const loading = ref(false)

// Same rule as BookingController::needsMedicine
const needsMedicine = computed(() => /vaccin|spay|neuter|castrat/i.test(props.booking?.service || ''))

watch(() => props.modelValue, async (open) => {
  if (!open) return
  item.value = null
  batch.value = null
  items.value = []
  filtered.value = []
  if (!needsMedicine.value) return
  loading.value = true
  try {
    const res = await bookingsApi.medicines(props.booking.id)
    items.value = res.data || []
    filtered.value = items.value
    heads.value = res.heads
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to load medicines.', 'negative')
  } finally {
    loading.value = false
  }
})

function filterItems(text, update) {
  update(() => {
    const q = text.toLowerCase()
    filtered.value = items.value.filter((i) => i.name.toLowerCase().includes(q))
  })
}

function lotLabel(b) {
  const expiry = b.expiry_date ? ` · exp ${String(b.expiry_date).slice(0, 10)}` : ''
  return `${b.lot_number} · ${b.remaining_units} left${expiry}`
}

function confirm() {
  emit('confirm', needsMedicine.value ? { stock_item_id: item.value.id, stock_batch_id: batch.value.id } : {})
}
</script>

<style scoped>
.wf-card { width: min(440px, 92vw); padding: 24px; border-radius: 16px; display: grid; gap: 12px; }
h3 { margin: 0; font-size: 20px; line-height: 1.3; font-weight: 800; color: #14723f; }
p { margin: 0; color: #46574d; }
.wf-hint { font-size: 12px; }
.wf-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 8px; }
</style>
