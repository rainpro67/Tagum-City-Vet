<template>
  <AppModal
    :model-value="modelValue"
    title="New Booking"
    subtitle="Book a visit for a client who is already registered."
    width="620px"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <q-form class="new-booking-form" @submit.prevent="submitForm">
      <label class="field-label">Client <span>*</span></label>
      <q-select
        use-input
        v-model="clientId"
        outlined
        dense
        emit-value
        map-options
        option-label="name"
        option-value="id"
        :options="clients"
        :loading="loadingClients"
        :disable="loadingClients || Boolean(clientError)"
        placeholder="Select a client"
        :rules="[value => !!value || 'Select a client']"
        @update:model-value="resetClientSelections"
      >
        <template #no-option>
          <q-item>
            <q-item-section class="text-grey">
              {{ clientError || 'No active clients found.' }}
            </q-item-section>
          </q-item>
        </template>
      </q-select>
      <q-banner
        v-if="clientError"
        dense
        rounded
        class="bg-red-1 text-red-10 q-mb-sm"
      >
        {{ clientError }}
      </q-banner>

      <label class="field-label">Site <span>*</span></label>
      <q-select
        use-input
        v-model="site"
        outlined
        dense
        emit-value
        map-options
        :options="siteOptions"
        placeholder="Select a site"
        :disable="!selectedClient"
        :rules="[value => !!value || 'Select a site']"
      />

      <label class="field-label">Registered animals <span>*</span></label>
      <q-select
        use-input
        v-model="selectedAnimalIds"
        outlined
        dense
        multiple
        use-chips
        emit-value
        map-options
        option-label="label"
        option-value="id"
        :options="animalOptions"
        placeholder="Pick a client first"
        :disable="!selectedClient"
        :rules="[value => value.length > 0 || 'Select at least one animal']"
      >
        <template #no-option>
          <q-item>
            <q-item-section class="text-grey">
              {{
                selectedClient
                  ? 'No registered animals for this client.'
                  : 'Pick a client first'
              }}
            </q-item-section>
          </q-item>
        </template>
      </q-select>
      <p class="field-hint">Select every animal the client is bringing.</p>

      <label class="field-label">Service type <span>*</span></label>
      <q-select
        use-input
        v-model="service"
        outlined
        dense
        :options="serviceOptions"
        placeholder="Select service type"
        :rules="[value => !!value || 'Select a service']"
      />

      <label class="field-label">Date <span>*</span></label>
      <q-input
        v-model="date"
        outlined
        dense
        type="date"
        :min="todayDate()"
        :rules="[value => !!value || 'Choose a date']"
      />

      <label class="field-label">Time <span>*</span></label>
      <p v-if="!date" class="field-hint time-hint"
        >Pick a date to see the available times.</p
      >
      <div v-else-if="availableSlots.length" class="booking-slots">
        <button
          v-for="slot in availableSlots"
          :key="slot.hour"
          type="button"
          :class="['booking-slot', { 'is-selected': hour === slot.hour }]"
          @click="hour = slot.hour"
        >
          {{ formatHourRange(slot.hour) }}
        </button>
      </div>
      <p v-else class="field-hint time-hint">
        No available times for this date. Check the schedule or choose another
        date.
      </p>

      <label class="field-label notes-label">Notes</label>
      <q-input
        v-model="notes"
        outlined
        type="textarea"
        rows="3"
        placeholder="Anything the vet should know (optional)"
      />
    </q-form>

    <template #footer>
      <q-btn
        flat
        no-caps
        label="Cancel"
        @click="emit('update:modelValue', false)"
      />
      <q-btn
        unelevated
        no-caps
        color="primary"
        label="Create booking"
        :loading="saving"
        :disable="!canSubmit"
        @click="submitForm"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import { OFFICE_INFO } from '@/config/constants'
import { fetchClients } from '@/services/client-records/clientsService'
import { calcAge, formatHourRange } from '@/utils/formatters'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  bookings: { type: Array, default: () => [] },
  scheduleMap: { type: Object, default: () => ({}) }
})

const emit = defineEmits(['update:modelValue', 'submit'])

const serviceOptions = [
  'Vaccination',
  'Check-up',
  'Deworming',
  'Castration',
  'Livestock Health'
]

const clients = ref([])
const clientId = ref('')
const site = ref('')
const selectedAnimalIds = ref([])
const service = ref('')
const date = ref('')
const hour = ref(null)
const notes = ref('')
const loadingClients = ref(false)
const clientError = ref('')

const selectedClient = computed(
  () => clients.value.find(client => client.id === clientId.value) || null
)
const siteOptions = computed(() => [
  { label: 'Main Branch · City Vet Office', value: 'clinic' },
  {
    label: selectedClient.value?.barangay
      ? `Home visit · ${selectedClient.value.barangay}`
      : 'Home visit · Client address',
    value: 'home'
  }
])
const animalOptions = computed(() => {
  const pets = (selectedClient.value?.pets || []).map(animal => ({
    ...animal,
    category: 'pet'
  }))
  const livestock = (selectedClient.value?.livestock || []).map(animal => ({
    ...animal,
    name: animal.name || animal.species,
    category: 'livestock'
  }))
  return [...pets, ...livestock].map(animal => ({
    ...animal,
    label: `${animal.name || animal.species} · ${animal.species || 'Animal'}${animal.breed ? ` (${animal.breed})` : ''}`
  }))
})
const selectedAnimals = computed(() =>
  animalOptions.value.filter(animal =>
    selectedAnimalIds.value.includes(animal.id)
  )
)
const availableSlots = computed(() => {
  if (!date.value) return []
  const openHours = (props.scheduleMap[date.value] || []).map(Number)
  return OFFICE_INFO.slotHours
    .filter(hour => openHours.includes(hour))
    .filter(hour => {
      const activeBookings = props.bookings.filter(
        booking =>
          booking.date === date.value &&
          Number(booking.hour) === hour &&
          !['Cancelled', 'Rejected'].includes(booking.status)
      ).length
      return activeBookings < OFFICE_INFO.slotCapacity
    })
    .map(hour => ({ hour }))
})
const canSubmit = computed(() =>
  Boolean(
    selectedClient.value &&
    site.value &&
    selectedAnimals.value.length &&
    service.value &&
    date.value &&
    hour.value !== null &&
    availableSlots.value.some(slot => slot.hour === hour.value)
  )
)

watch(
  () => props.modelValue,
  open => {
    if (!open) return
    clientId.value = ''
    site.value = ''
    selectedAnimalIds.value = []
    service.value = ''
    date.value = ''
    hour.value = null
    notes.value = ''
    loadClients()
  }
)

watch(date, () => {
  hour.value = null
})

function todayDate() {
  const date = new Date()
  const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000)
  return localDate.toISOString().slice(0, 10)
}

function resetClientSelections() {
  site.value = ''
  selectedAnimalIds.value = []
}

async function loadClients() {
  loadingClients.value = true
  clientError.value = ''
  try {
    const response = await fetchClients({ status: 'active' })
    if (!Array.isArray(response?.data)) {
      throw new Error('Registered clients returned an unexpected response.')
    }
    clients.value = response.data
  } catch (error) {
    clientError.value =
      error?.response?.data?.message ||
      error.message ||
      'Unable to load registered clients.'
  } finally {
    loadingClients.value = false
  }
}

function submitForm() {
  if (!canSubmit.value) return
  const client = selectedClient.value
  const isHomeVisit = site.value === 'home'
  const payload = {
    clientId: client.id,
    clientName: client.name,
    contact: client.contact || '',
    where: isHomeVisit ? 'Home visit' : 'Clinic',
    location: isHomeVisit
      ? client.barangay || client.address
      : 'City Vet Office · Main Clinic',
    address: client.address || `${client.barangay}, Tagum City`,
    service: service.value,
    date: date.value,
    hour: hour.value,
    notes: notes.value.trim(),
    animals: selectedAnimals.value.map(animal => ({
      id: animal.id,
      name: animal.name || animal.species,
      species: animal.species || '',
      breed: animal.breed || '',
      sex: animal.sex || '',
      age: animal.age || (animal.dob ? calcAge(animal.dob) : ''),
      headCount: Number(animal.headCount || 1),
      healthStatus: animal.status === 'Active' ? 'Alive' : animal.status || '',
      category: animal.category,
      status: 'pending'
    }))
  }
  emit('submit', payload)
}
</script>

<style scoped lang="scss">
$green: #11703f;
$green-dark: #0f4d2e;
$line: #b9d1c1;
$muted: #4a6354;

.new-booking-form {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.field-label {
  margin: 4px 3px 1px;
  color: $green-dark;
  font-size: 14px;
  font-weight: 700;
}

.field-label span {
  color: #b32020;
}

.field-hint {
  margin: -5px 2px 6px;
  color: $muted;
  font-size: 12px;
}

.notes-label {
  margin-top: 8px;
}

.booking-slots {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 10px;
}

.booking-slot {
  padding: 9px 13px;
  border: 1.5px solid $line;
  border-radius: 10px;
  background: #fff;
  color: $green-dark;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 700;
}

.booking-slot:hover,
.booking-slot.is-selected {
  border-color: $green;
  background: #e7f2e9;
  color: $green;
}

.time-hint {
  margin: 0 2px 12px;
}

.new-booking-form :deep(.q-field__control) {
  border-radius: 13px;
}
</style>
