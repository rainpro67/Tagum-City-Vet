<template>
  <AppModal
    :model-value="Boolean(animal)"
    :title="animal ? `${animal.name || animal.species} · ${animal.id}` : ''"
    :subtitle="client ? `Owner: ${client.name} (${client.id})` : ''"
    :width="reviewMode ? '960px' : '640px'"
    :hide-header="reviewMode"
    @update:model-value="
      v => {
        if (!v) emit('close')
      }
    "
  >
    <div v-if="animal" class="q-gutter-md">
      <section class="animal-profile">
        <div class="animal-profile-top">
          <div class="animal-profile-identity">
            <div class="animal-profile-avatar">
              <q-icon
                :name="animal.category === 'livestock' ? 'agriculture' : 'pets'"
                size="30px"
              />
            </div>
            <div>
              <span class="animal-profile-eyebrow">
                {{ animal.category === 'livestock' ? 'Livestock' : 'Pet' }}
                profile
              </span>
              <h3>{{ animal.name || animal.species || 'Animal' }}</h3>
              <span class="animal-profile-id">{{
                animal.id || 'No tag ID'
              }}</span>
            </div>
          </div>
          <div class="animal-profile-side">
            <div v-if="reviewMode" class="animal-profile-actions">
              <StatusPill :label="reviewStatusLabel" :tone="reviewStatusTone" />
              <q-btn
                flat
                round
                dense
                icon="close"
                aria-label="Close animal details"
                @click="emit('close')"
              />
            </div>
            <div v-if="qrDataUrl" class="animal-profile-qr">
              <img
                :src="qrDataUrl"
                :alt="`QR for ${animal.id}`"
                class="vrms-qr-img"
              />
              <span>
                <strong>Unique pet ID</strong>
                {{ animal.id }}
              </span>
            </div>
          </div>
        </div>

        <div
          class="animal-profile-details"
          :class="{ 'animal-profile-details--review': reviewMode }"
        >
          <div class="animal-profile-field">
            <span>Species</span>
            <strong>{{ animal.species || '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>Breed</span>
            <strong>{{ animal.breed || '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>Sex</span>
            <strong>{{ animal.sex || '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>Color</span>
            <strong>{{ animal.color || '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>Birthday</span>
            <strong>{{ animal.dob ? formatDate(animal.dob) : '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>Age</span>
            <strong>
              {{ animal.age || (animal.dob ? calcAge(animal.dob) : '—') }}
            </strong>
          </div>
          <div v-if="reviewMode" class="animal-profile-field">
            <span>Owner</span>
            <strong>{{ client?.name || '—' }}</strong>
          </div>
          <div class="animal-profile-field">
            <span>{{ reviewMode ? 'Health status' : 'Status' }}</span>
            <strong v-if="reviewMode">{{ animal.healthStatus || '—' }}</strong>
            <StatusPill v-else :status="animal.status" />
          </div>
        </div>

        <div v-if="reviewMode && lotNo" class="animal-medicine">
          <div v-if="service"
            ><strong>Medicine:</strong> {{ medicineName }}</div
          >
          <div><strong>Lot no.:</strong> {{ lotNo }}</div>
        </div>
        <div v-if="reviewMode && animal.reason" class="text-negative q-mt-sm">
          Rejection reason: {{ animal.reason }}
        </div>
      </section>

      <div v-if="reviewMode" class="animal-review-records">
        <section
          v-for="group in reviewRecordGroups"
          :key="group.key"
          class="animal-review-record-group"
        >
          <h4>{{ group.label }} records</h4>
          <q-markup-table flat bordered dense class="animal-record-table">
            <thead>
              <tr>
                <th>{{ group.label }}</th>
                <th>Date given</th>
                <th>Next due</th>
                <th>Batch no.</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(rec, index) in group.records"
                :key="rec.id || `${group.key}-${index}`"
              >
                <td>{{ rec.name || '—' }}</td>
                <td>{{ rec.dateGiven ? formatDate(rec.dateGiven) : '—' }}</td>
                <td>{{ rec.nextDue ? formatDate(rec.nextDue) : '—' }}</td>
                <td>{{ rec.batchNo || '—' }}</td>
                <td>
                  <span
                    class="animal-record-status"
                    :class="recordStatusClass(rec)"
                  >
                    {{ recordStatus(rec) }}
                  </span>
                </td>
              </tr>
              <tr v-if="!group.records.length">
                <td colspan="5" class="text-center text-caption vrms-muted">
                  No recorded history.
                </td>
              </tr>
            </tbody>
          </q-markup-table>
        </section>
      </div>

      <template v-else>
        <q-tabs
          v-model="tab"
          dense
          no-caps
          active-color="primary"
          indicator-color="primary"
          align="left"
        >
          <q-tab
            name="vaccines"
            :label="`Vaccines (${animal.vaccines?.length || 0})`"
          />
          <q-tab
            name="dewormings"
            :label="`Deworming (${animal.dewormings?.length || 0})`"
          />
          <q-tab
            name="castrations"
            :label="`Castration (${animal.castrations?.length || 0})`"
          />
        </q-tabs>

        <q-list bordered separator class="rounded-borders">
          <q-item v-for="rec in activeRecords" :key="rec.id">
            <q-item-section>
              <q-item-label class="text-weight-bold">{{
                rec.name
              }}</q-item-label>
              <q-item-label caption>
                Given {{ formatDate(rec.dateGiven) }} · Batch
                {{ rec.batchNo }} · By {{ rec.givenBy }}
              </q-item-label>
            </q-item-section>
            <q-item-section side>
              <div class="text-caption vrms-muted">
                Next due: {{ rec.nextDue ? formatDate(rec.nextDue) : '—' }}
              </div>
            </q-item-section>
          </q-item>
          <q-item v-if="!activeRecords.length">
            <q-item-section class="text-caption vrms-muted">
              No recorded entries in this tab yet.
            </q-item-section>
          </q-item>
        </q-list>
      </template>

      <!-- Record new clinical service -->
      <q-expansion-item
        v-if="canRecord && !reviewMode"
        icon="medical_services"
        label="Log new clinical service (Vaccine / Deworming / Castration)"
        header-class="bg-surface-alt text-weight-medium rounded-borders"
      >
        <q-form class="q-pa-sm q-gutter-sm" @submit.prevent="submitService">
          <div class="row q-col-gutter-sm">
            <div class="col-12 col-sm-4">
              <q-select
                use-input
                v-model="svcForm.kind"
                outlined
                dense
                emit-value
                map-options
                label="Type"
                :options="[
                  { label: 'Vaccination', value: 'vaccine' },
                  { label: 'Deworming / Vitamins', value: 'deworming' },
                  { label: 'Castration / Spay', value: 'castration' }
                ]"
              />
            </div>
            <div class="col-12 col-sm-8">
              <q-input
                v-model="svcForm.serviceName"
                outlined
                dense
                label="Service / Medicine name"
                placeholder="Anti-rabies vaccine"
              />
            </div>
          </div>
          <div class="row q-col-gutter-sm">
            <div class="col-6 col-sm-4">
              <q-input
                v-model="svcForm.batchNo"
                outlined
                dense
                label="Batch no."
              />
            </div>
            <div class="col-6 col-sm-4">
              <q-input
                v-model="svcForm.dateGiven"
                outlined
                dense
                type="date"
                label="Date given"
              />
            </div>
            <div class="col-12 col-sm-4">
              <q-input
                v-model="svcForm.nextDue"
                outlined
                dense
                type="date"
                label="Next due"
              />
            </div>
          </div>
          <q-btn
            type="submit"
            color="primary"
            unelevated
            no-caps
            :loading="saving"
            label="Save service record"
          />
        </q-form>
      </q-expansion-item>
    </div>

    <template #footer>
      <template v-if="reviewMode">
        <div class="animal-review-footer">
          <span>{{ reviewFooterText }}</span>
          <q-space />
          <template v-if="isPending && canRespond">
            <q-btn
              unelevated
              no-caps
              color="negative"
              label="Reject"
              icon="close"
              :disable="saving"
              @click="emit('reject')"
            />
            <q-btn
              unelevated
              no-caps
              color="positive"
              label="Approve"
              icon="check"
              :disable="saving"
              @click="emit('approve')"
            />
          </template>
          <q-btn
            v-else-if="isApproved && canComplete"
            unelevated
            no-caps
            color="positive"
            label="Mark as completed"
            icon="check"
            :loading="saving"
            @click="emit('complete')"
          />
        </div>
      </template>
      <q-btn
        v-else
        flat
        no-caps
        color="grey-7"
        label="Close"
        @click="emit('close')"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import QRCode from 'qrcode'
import AppModal from '@/components/shared/AppModal.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import { calcAge, formatDate } from '@/utils/formatters'

const props = defineProps({
  animal: { type: Object, default: null },
  client: { type: Object, default: null },
  canRecord: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  reviewMode: { type: Boolean, default: false },
  canRespond: { type: Boolean, default: false },
  canComplete: { type: Boolean, default: false },
  service: { type: String, default: '' },
  medicine: { type: String, default: '' },
  lotNo: { type: String, default: '' }
})

const emit = defineEmits([
  'close',
  'record-service',
  'approve',
  'reject',
  'complete'
])

const tab = ref('vaccines')
const qrDataUrl = ref('')

const svcForm = reactive({
  kind: 'vaccine',
  serviceName: 'Anti-rabies vaccine',
  batchNo: 'RB-2026-0801',
  dateGiven: '2026-12-10',
  nextDue: '2027-12-10'
})

const activeRecords = computed(() => {
  if (!props.animal) return []
  return props.animal[tab.value] || []
})
const reviewRecordGroups = computed(() => [
  {
    key: 'vaccines',
    label: 'Vaccine',
    records: props.animal?.vaccines || []
  },
  {
    key: 'dewormings',
    label: 'Deworming',
    records: props.animal?.dewormings || []
  },
  {
    key: 'castrations',
    label: 'Castration',
    records: props.animal?.castrations || []
  }
])
const statusKey = computed(() =>
  String(props.animal?.status || 'pending')
    .trim()
    .toLowerCase()
)
const isPending = computed(() =>
  ['pending', 'pending approval'].includes(statusKey.value)
)
const isApproved = computed(() => statusKey.value === 'approved')
const reviewStatusLabel = computed(() => {
  if (isApproved.value) return 'Approved'
  if (statusKey.value === 'completed') return 'Completed'
  if (statusKey.value === 'rejected') return 'Rejected'
  return 'Pending approval'
})
const reviewStatusTone = computed(() => {
  if (isApproved.value) return 'good'
  if (isPending.value) return 'warn'
  return 'neutral'
})
const medicineName = computed(
  () =>
    props.medicine ||
    (props.service.toLowerCase() === 'vaccination'
      ? 'Anti-rabies vaccine'
      : props.service)
)
const reviewFooterText = computed(() => {
  if (isPending.value) return 'Review this animal registration'
  if (isApproved.value) {
    return 'This animal is approved. Mark it as completed after treatment.'
  }
  if (statusKey.value === 'completed') {
    return 'This animal has been treated and marked complete.'
  }
  return 'This animal registration is rejected'
})

function recordStatus(record) {
  if (record.status) return record.status
  if (!record.nextDue) return 'Completed'
  return record.nextDue >= new Date().toISOString().slice(0, 10)
    ? 'Up to date'
    : 'Overdue'
}

function recordStatusClass(record) {
  const status = recordStatus(record).toLowerCase().replace(/\s+/g, '-')
  return `animal-record-status--${status}`
}

watch(
  () => props.animal,
  async a => {
    if (!a) {
      qrDataUrl.value = ''
      return
    }
    try {
      qrDataUrl.value = await QRCode.toDataURL(
        JSON.stringify({ animalId: a.id, clientId: props.client?.id }),
        { width: 96, margin: 1 }
      )
    } catch {
      qrDataUrl.value = ''
    }
  },
  { immediate: true }
)

function submitService() {
  if (!props.animal) return
  emit('record-service', {
    animalId: props.animal.id,
    ...svcForm
  })
}
</script>

<style scoped lang="scss">
.animal-profile {
  padding: 18px;
  border: 1px solid var(--vrms-line);
  border-radius: 18px;
  background: #f7faf7;
}

.animal-profile-top,
.animal-profile-identity,
.animal-profile-side,
.animal-profile-actions {
  display: flex;
  align-items: center;
}

.animal-profile-top {
  justify-content: space-between;
  gap: 18px;
}

.animal-profile-identity {
  min-width: 0;
  gap: 14px;
}

.animal-profile-avatar {
  display: grid;
  width: 58px;
  height: 58px;
  flex: 0 0 58px;
  place-items: center;
  border-radius: 16px;
  background: #e0ece3;
  color: #11703f;
}

.animal-profile-eyebrow,
.animal-profile-field > span {
  color: var(--vrms-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.animal-profile-identity h3 {
  margin: 2px 0;
  color: #0f4d2e;
  font-size: 20px;
  font-weight: 800;
}

.animal-profile-id {
  color: var(--vrms-muted);
  font-size: 13px;
}

.animal-profile-side {
  justify-content: flex-end;
  align-items: flex-end;
  flex-direction: column;
  gap: 8px;
}

.animal-profile-actions {
  gap: 8px;
}

.animal-profile-qr {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--vrms-muted);
  font-size: 11px;
}

.animal-profile-qr > span {
  display: flex;
  flex-direction: column;
  min-width: 0;
  gap: 4px;
  max-width: 240px;
  overflow-wrap: anywhere;
  line-height: 1.3;
  text-align: left;
}

.animal-profile-qr strong {
  color: #0f4d2e;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.animal-profile-qr > img {
  flex: none;
}

.animal-profile-details {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 18px;
}

.animal-profile-details--review {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.animal-profile-field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 4px;
}

.animal-profile-field strong {
  overflow-wrap: anywhere;
  color: #0f4d2e;
  font-size: 14px;
}

.animal-review-records {
  display: grid;
  gap: 16px;
}

.animal-review-record-group {
  min-width: 0;
  overflow-x: auto;
}

.animal-review-record-group h4 {
  margin: 0 0 8px;
  color: #0f4d2e;
  font-size: 16px;
  font-weight: 800;
}

.animal-record-table {
  min-width: 640px;
  border-color: var(--vrms-line);
  border-radius: 12px;
}

.animal-record-table th {
  color: var(--vrms-muted);
  font-size: 10px;
  font-weight: 800;
  text-align: left;
  text-transform: uppercase;
}

.animal-record-table td {
  color: #0f4d2e;
  font-size: 12px;
}

.animal-record-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 99px;
  background: #eaf4ec;
  color: #1b5b32;
  font-size: 10px;
  font-weight: 700;
  white-space: nowrap;
}

.animal-record-status--overdue {
  background: #fff0f0;
  color: #8e2525;
}

.animal-record-status--due-soon {
  background: #fff8df;
  color: #7a4b00;
}

.animal-record-status--completed,
.animal-record-status--up-to-date {
  background: #eaf4ec;
  color: #1b5b32;
}

.animal-medicine {
  display: flex;
  flex-wrap: wrap;
  gap: 18px;
  margin-top: 14px;
}

.animal-review-footer {
  display: flex;
  width: 100%;
  align-items: center;
  gap: 8px;
  color: var(--vrms-muted);
}

.vrms-qr-img {
  width: 76px;
  height: 76px;
  border-radius: 8px;
  border: 1px solid var(--vrms-line);
}

@media (max-width: 560px) {
  .animal-profile {
    padding: 14px;
  }

  .animal-profile-top {
    align-items: flex-start;
  }

  .animal-profile-side {
    max-width: 150px;
  }

  .animal-profile-details,
  .animal-profile-details--review {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
