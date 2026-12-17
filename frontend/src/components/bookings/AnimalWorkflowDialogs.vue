<template>
  <!-- Animal details -->
  <q-dialog v-model="detailOpen">
    <q-card v-if="animal" class="an-card">
      <header class="an-head">
        <div class="an-avatar">{{ (animal.name || '?').charAt(0).toUpperCase() }}</div>
        <div class="an-title">
          <h3>{{ animal.name }}</h3>
          <span>{{ [animal.id, animal.species, animal.breed].filter(Boolean).join(' · ') }}</span>
        </div>
        <span class="an-pill" :class="status.toLowerCase()">{{ status === 'Pending' ? 'Pending approval' : status }}</span>
        <q-btn flat round dense icon="close" v-close-popup />
      </header>

      <div class="an-info">
        <div class="an-grid">
          <div v-for="f in fields" :key="f[0]"><label>{{ f[0] }}</label><strong>{{ f[1] || '—' }}</strong></div>
        </div>
        <div class="an-id">
          <img v-if="qr" :src="qr" :alt="`QR code for ${animal.id}`" width="120" height="120">
          <div>
            <label>UNIQUE ANIMAL ID</label>
            <strong>{{ animal.id }}</strong>
          </div>
        </div>
      </div>

      <p v-if="animal.reason" class="an-reason">Rejection reason: {{ animal.reason }}</p>

      <section v-for="group in groups" :key="group.title">
        <h4>{{ group.title }}</h4>
        <q-markup-table flat dense>
          <thead>
            <tr><th>TREATMENT</th><th>DATE GIVEN</th><th>NEXT DUE</th><th>BATCH NO.</th><th>STATUS</th></tr>
          </thead>
          <tbody>
            <tr v-if="!group.rows.length"><td colspan="5">No records yet</td></tr>
            <tr v-for="r in group.rows" :key="r.id">
              <td><b>{{ r.vaccine_or_drug || r.treatment_type }}</b><br><small v-if="r.handled_by">Given by {{ r.handled_by }}</small></td>
              <td>{{ day(r.service_date) }}</td>
              <td>{{ day(r.next_due_date) }}</td>
              <td>{{ r.batch_lot_no || '—' }}</td>
              <td>
                <span v-if="r.next_due_date" class="an-pill" :class="overdue(r) ? 'rejected' : 'approved'">
                  {{ overdue(r) ? 'Overdue' : 'Up to date' }}
                </span>
                <span v-else>—</span>
              </td>
            </tr>
          </tbody>
        </q-markup-table>
      </section>

      <footer v-if="open_ && (status === 'Pending' || status === 'Approved')" class="an-foot">
        <template v-if="status === 'Pending'">
          <q-btn unelevated no-caps color="negative" label="✕ Reject" :disable="saving" @click="ask(animal.id, 'Rejected')" />
          <q-btn unelevated no-caps color="primary" label="✓ Approve" :disable="saving" @click="ask(animal.id, 'Approved')" />
        </template>
        <q-btn
          v-else
          unelevated
          no-caps
          color="primary"
          label="✓ Mark as completed"
          :disable="saving || booking.status !== 'Approved'"
          @click="ask(animal.id, 'Completed')"
        />
      </footer>
    </q-card>
  </q-dialog>

  <!-- Confirm approve / complete, or reject one animal (amber, to differ from booking rejection) -->
  <q-dialog v-model="confirmOpen" persistent>
    <q-card v-if="animal" class="an-confirm" :class="{ 'is-reject': target === 'Rejected' }">
      <h3>{{ titles[target] }}</h3>
      <p>{{ animal.name }} · {{ animal.id }}</p>

      <template v-if="target === 'Rejected'">
        <p>Only this animal is rejected. The booking and other animals stay as they are.</p>
        <div class="an-chips">
          <q-chip
            v-for="c in chips"
            :key="c"
            clickable
            :color="chip === c ? 'warning' : 'grey-3'"
            @click="chip = c"
          >{{ c }}</q-chip>
        </div>
        <q-input
          v-if="chip === 'Other'"
          v-model="other"
          outlined
          type="textarea"
          maxlength="200"
          counter
          label="Specify the reason"
        />
      </template>

      <div class="an-actions">
        <q-btn outline no-caps color="grey-8" label="Cancel" :disable="saving" @click="confirmOpen = false" />
        <q-btn
          unelevated
          no-caps
          :color="target === 'Rejected' ? 'warning' : 'primary'"
          :label="target === 'Rejected' ? 'Reject animal' : 'Confirm'"
          :loading="saving"
          :disable="target === 'Rejected' && chip === 'Other' && !other.trim()"
          @click="submit"
        />
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import QRCode from 'qrcode'
import { bookingsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const props = defineProps({
  booking: { type: Object, default: null },
  saving: Boolean,
})
const emit = defineEmits(['change'])
const ui = useUiStore()

const detailOpen = ref(false)
const confirmOpen = ref(false)
const animalId = ref(null)
const target = ref('Approved')
const records = ref([])
const chips = ['Not fit for treatment', 'Animal not present', 'Not eligible (age)', 'Other']
const chip = ref(chips[0])
const other = ref('')
const qr = ref('')



const titles = {
  Approved: 'Approve this animal?',
  Completed: 'Mark this animal as completed?',
  Rejected: 'Reject this animal?',
}

const animal = computed(() => (props.booking?.animals || []).find((a) => a.id === animalId.value) || null)
watch(() => animal.value?.animal_code || animal.value?.id, async (code) => {
  qr.value = ''
  if (code === undefined || code === null || code === '') return
  try {
    qr.value = await QRCode.toDataURL(String(code), { width: 240, margin: 1 })
  } catch {
    qr.value = ''
  }
})
const status = computed(() => animal.value?.status || 'Pending')
const open_ = computed(() => ['Pending', 'Approved'].includes(props.booking?.status))
const fields = computed(() => [
  ['SPECIES', animal.value.species],
  ['BREED', animal.value.breed],
  ['SEX', animal.value.sex],
  ['AGE', animal.value.age],
  ['OWNER', props.booking.client?.name],
  ['STATUS', animal.value.healthStatus || 'Alive'],
])
const groups = computed(() => {
  const list = [
    { title: 'Vaccine records', rows: records.value.filter((r) => r.program === 'v') },
    { title: 'Deworming records', rows: records.value.filter((r) => /deworm/i.test(r.treatment_type || '')) },
  ]
  const castration = records.value.filter((r) => r.program === 'c')
  if (castration.length) list.push({ title: 'Castration records', rows: castration })
  return list
})

function day(value) {
  return value ? String(value).slice(0, 10) : '—'
}

function overdue(r) {
  return new Date(r.next_due_date) < new Date()
}

async function loadRecords() {
  try {
    const res = await bookingsApi.animalRecords(props.booking.id, animalId.value)
    records.value = res.data || []
  } catch (err) {
    ui.toast(err?.response?.data?.message || 'Unable to load records.', 'negative')
  }
}

function open(id) {
  animalId.value = id
  records.value = []
  detailOpen.value = true
  loadRecords()
}

function ask(id, next) {
  animalId.value = id
  target.value = next
  chip.value = chips[0]
  other.value = ''
  confirmOpen.value = true
}

function submit() {
  const reason = target.value === 'Rejected' ? (chip.value === 'Other' ? other.value.trim() : chip.value) : null
  emit('change', { animalId: animalId.value, status: target.value, reason })
}

// Called by the page after a successful save
function done() {
  confirmOpen.value = false
  if (detailOpen.value) loadRecords()
}

defineExpose({ open, ask, done })
</script>

<style scoped>
.an-card { width: 860px; max-width: 95vw; padding: 28px; border-radius: 20px; color: #14231a; }
.an-head { display: flex; align-items: center; gap: 14px; }
.an-avatar { width: 56px; height: 56px; border-radius: 12px; background: #dfeee4; color: #14723f; display: grid; place-items: center; font-size: 24px; font-weight: 800; }
.an-title { flex: 1; }
h3 { margin: 0; font-size: 22px; line-height: 1.3; font-weight: 800; }
h4 { margin: 20px 0 6px; font-size: 17px; line-height: 1.3; font-weight: 800; color: #14723f; }
label { display: block; font-size: 11px; font-weight: 700; color: #46574d; }
.an-info { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 18px; }
.an-grid { flex: 1 1 360px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.an-id { display: flex; align-items: center; gap: 16px; border: 1px solid #d9e5dd; border-radius: 14px; background: #f5f9f6; padding: 16px 20px; }
.an-id strong { font-size: 24px; color: #14723f; }
.an-pill { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eceff1; }
.an-pill.pending { background: #fdf0c4; color: #7a5200; }
.an-pill.approved, .an-pill.completed { background: #d5ebdc; color: #14723f; }
.an-pill.rejected { background: #f9dada; color: #a81e1e; }
.an-reason { margin: 14px 0 0; color: #a81e1e; }
.an-foot { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; border-top: 1px solid #d9e5dd; padding-top: 16px; }
.an-confirm { width: min(440px, 92vw); padding: 24px; border-radius: 16px; display: grid; gap: 10px; }
.an-confirm p { margin: 0; }
.an-confirm.is-reject { border-top: 6px solid #f2a600; }
.an-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 8px; }
</style>
