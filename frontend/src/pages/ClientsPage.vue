<template>
  <q-page class="vrms-page">
    <!-- List View -->
    <template v-if="!selectedClient">
      <div class="vrms-page-header">
        <div>
          <div class="vrms-title-bar"></div>
          <h1 class="vrms-h1">Client Records</h1>
          <p class="vrms-sub">Manage owners, registered pets, livestock herds, and clinical history.</p>
        </div>

        <div class="row items-center q-gutter-sm no-print">
          <q-btn unelevated color="primary" no-caps rounded icon="add" label="Add record" @click="clientDialog = true" />
        </div>
      </div>

      <div class="vrms-card q-pa-md q-mb-md no-print">
        <q-input v-model="search" dense outlined clearable placeholder="Search clients by name, ID, contact, or barangay..." @update:model-value="loadClients">
          <template #prepend><q-icon name="search" /></template>
        </q-input>
      </div>

      <div class="vrms-table-wrap">
        <q-table flat :rows="clients" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 10 }">
          <template #body-cell-pending="{ row }">
            <q-td>
              <span v-if="row.pending_count" class="vrms-pill vrms-pill--warning">{{ row.pending_count }} pending</span>
              <span v-else class="text-grey-5">—</span>
            </q-td>
          </template>
          <template #body-cell-actions="{ row }">
            <q-td class="text-right">
              <q-btn flat dense no-caps size="sm" color="primary" label="Open profile" @click="openClient(row.id)" />
            </q-td>
          </template>
        </q-table>
      </div>
    </template>

    <!-- Client Detail Profile View -->
    <template v-else>
      <div class="vrms-page-header">
        <div>
          <q-btn flat dense no-caps icon="arrow_back" color="primary" label="Client Records" class="q-mb-xs" @click="selectedClient = null" />
          <h1 class="vrms-h1">{{ selectedClient.name }}</h1>
          <p class="vrms-sub">
            {{ selectedClient.client_code }} · {{ selectedClient.contact }} · {{ selectedClient.address }}
          </p>
        </div>

        <div class="row items-center q-gutter-sm no-print">
          <q-btn outline color="grey-8" no-caps rounded icon="edit" label="Edit client" @click="openEditClient" />
          <q-btn outline color="primary" no-caps rounded icon="medical_services" label="Add clinical record" @click="clinicalDialog = true" />
          <q-btn unelevated color="primary" no-caps rounded icon="pets" label="Add animal" @click="animalDialog = true" />
        </div>
      </div>

      <!-- Pending Approvals Banner -->
      <div v-if="pendingAnimals.length" class="vrms-card q-pa-md q-mb-md bg-amber-1">
        <div class="text-subtitle2 text-weight-bold text-amber-10 q-mb-sm">
          Pending Animal Registrations ({{ pendingAnimals.length }})
        </div>
        <div class="q-gutter-y-xs">
          <div v-for="pa in pendingAnimals" :key="pa.id" class="row items-center justify-between bg-white q-pa-sm rounded-borders">
            <div>
              <b>{{ pa.name }}</b> · {{ pa.species }} ({{ pa.breed || 'Native' }}) · {{ pa.animal_code }}
            </div>
            <div class="row q-gutter-xs">
              <q-btn dense unelevated no-caps size="sm" color="positive" label="Approve" @click="approveAnimal(pa)" />
              <q-btn dense outline no-caps size="sm" color="negative" label="Reject" @click="rejectAnimal(pa)" />
            </div>
          </div>
        </div>
      </div>

      <div class="row q-col-gutter-md">
        <!-- Animals List -->
        <div class="col-12 col-md-5">
          <div class="vrms-card q-pa-md">
            <div class="text-subtitle1 text-weight-bold text-primary q-mb-sm">
              Animals ({{ approvedAnimals.length }})
            </div>
            <q-list separator>
              <q-item v-for="a in approvedAnimals" :key="a.id" class="q-px-none">
                <q-item-section>
                  <q-item-label class="text-weight-bold">
                    {{ a.name }} · {{ a.species }}
                    <span v-if="a.is_castrated" class="vrms-pill vrms-pill--pink q-ml-xs">Spayed/Neutered</span>
                  </q-item-label>
                  <q-item-label caption>
                    {{ a.animal_code }} · {{ a.breed || 'Native' }} · {{ a.sex }} · {{ a.age_label || '—' }}
                    <span v-if="a.category === 'livestock'">· {{ a.head_count }} heads</span>
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <span class="vrms-pill vrms-pill--neutral">{{ a.category }}</span>
                </q-item-section>
              </q-item>
            </q-list>
          </div>
        </div>

        <!-- Clinical History -->
        <div class="col-12 col-md-7">
          <div class="vrms-card q-pa-md">
            <div class="text-subtitle1 text-weight-bold text-primary q-mb-sm">
              Service &amp; Clinical History ({{ selectedClient.service_records?.length || 0 }})
            </div>
            <q-markup-table flat dense separator="horizontal">
              <thead>
                <tr>
                  <th class="text-left">Date</th>
                  <th class="text-left">Animal</th>
                  <th class="text-left">Treatment</th>
                  <th class="text-left">Lot / Batch</th>
                  <th class="text-left">Handled by</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="rec in selectedClient.service_records || []" :key="rec.id">
                  <td>{{ formatDate(rec.service_date) }}</td>
                  <td>{{ rec.animal?.name || 'Livestock' }}</td>
                  <td>{{ rec.treatment_type }}</td>
                  <td>{{ rec.batch_lot_no || '—' }}</td>
                  <td>{{ rec.handled_by || '—' }}</td>
                </tr>
                <tr v-if="!selectedClient.service_records?.length">
                  <td colspan="5" class="text-center text-grey-6 q-py-md">No clinical records yet</td>
                </tr>
              </tbody>
            </q-markup-table>
          </div>
        </div>
      </div>
    </template>

    <!-- Add Client Dialog -->
    <q-dialog v-model="clientDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">{{ editingClient ? 'Edit Client Information' : 'Add Client Record' }}</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveClient">
          <q-card-section class="q-gutter-y-sm">
            <q-input v-model="clientForm.name" outlined dense label="Full name *" />
            <div class="row q-col-gutter-sm">
              <div class="col-6"><q-input v-model="clientForm.contact" outlined dense label="Contact no. *" /></div>
              <div class="col-6"><q-select v-model="clientForm.sex" outlined dense label="Gender *" :options="['M', 'F']" /></div>
              <div class="col-6"><q-input v-model="clientForm.birthday" type="date" outlined dense label="Birthday" /></div>
              <div class="col-6"><q-select v-model="clientForm.barangay" outlined dense label="Barangay *" :options="BARANGAY_NAMES" /></div>
            </div>
            <q-input v-model="clientForm.address" outlined dense label="Full address *" />
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save record" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Add Animal Dialog -->
    <q-dialog v-model="animalDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Animal</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveAnimal">
          <q-card-section class="q-gutter-y-sm">
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-select v-model="animalForm.category" outlined dense emit-value map-options label="Category *" :options="[{ label: 'Pet', value: 'pet' }, { label: 'Livestock', value: 'livestock' }]" />
              </div>
              <div class="col-6"><q-input v-model="animalForm.name" outlined dense label="Animal / Herd name *" /></div>
              <div class="col-6"><q-input v-model="animalForm.species" outlined dense label="Species *" placeholder="Dog, Cat, Swine, Goat..." /></div>
              <div class="col-6"><q-input v-model="animalForm.breed" outlined dense label="Breed" /></div>
              <div class="col-4"><q-select v-model="animalForm.sex" outlined dense label="Sex *" :options="['M', 'F']" /></div>
              <div class="col-4"><q-input v-model="animalForm.age_label" outlined dense label="Age" placeholder="1 yr" /></div>
              <div class="col-4"><q-input v-model.number="animalForm.head_count" type="number" outlined dense label="Heads" /></div>
              <div class="col-12"><q-input v-model="animalForm.color" outlined dense label="Color / markings" /></div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save animal" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Add Clinical Record Dialog -->
    <q-dialog v-model="clinicalDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Clinical Record</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveClinical">
          <q-card-section class="q-gutter-y-sm">
            <q-select
              v-model="clinicalForm.animal_id"
              outlined
              dense
              emit-value
              map-options
              label="Animal *"
              :options="(selectedClient?.animals || []).map(a => ({ label: `${a.name} (${a.species})`, value: a.id }))"
            />
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-select
                  v-model="clinicalForm.program"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Service type *"
                  :options="[
                    { label: 'Vaccination', value: 'v' },
                    { label: 'Castration', value: 'c' },
                    { label: 'Deworming & Vitamins', value: 'l' },
                  ]"
                />
              </div>
              <div class="col-6"><q-input v-model="clinicalForm.service_date" type="date" outlined dense label="Date given *" /></div>
              <div class="col-6"><q-input v-model="clinicalForm.treatment_type" outlined dense label="Treatment *" placeholder="Anti-rabies vaccination" /></div>
              <div class="col-6"><q-input v-model="clinicalForm.batch_lot_no" outlined dense label="Batch no." placeholder="RB-2026-0620" /></div>
              <div class="col-6"><q-input v-model="clinicalForm.handled_by" outlined dense label="Who gave it? *" /></div>
              <div class="col-6"><q-input v-model="clinicalForm.next_due_date" type="date" outlined dense label="Next due / follow-up" /></div>
            </div>
            <q-input v-model="clinicalForm.remarks" outlined dense label="Clinical notes" />
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save record" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import { BARANGAY_NAMES, formatDate } from '@/assets/tagumBarangays'
import { clientsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const $q = useQuasar()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const search = ref('')
const clients = ref([])
const selectedClient = ref(null)

const clientDialog = ref(false)
const editingClient = ref(false)
const animalDialog = ref(false)
const clinicalDialog = ref(false)

const clientForm = reactive({ name: '', contact: '', sex: 'M', birthday: '', barangay: 'Apokon', address: '' })
const animalForm = reactive({ category: 'pet', name: '', species: 'Dog', breed: 'Aspin', sex: 'M', age_label: '', head_count: 1, color: '' })
const clinicalForm = reactive({
  animal_id: null,
  program: 'v',
  service_date: new Date().toISOString().slice(0, 10),
  treatment_type: 'Anti-rabies vaccination',
  batch_lot_no: '',
  handled_by: 'Dr. R. Santos',
  next_due_date: '',
  remarks: 'Done',
})

const columns = [
  { name: 'client_code', label: 'Client ID', field: 'client_code', align: 'left' },
  { name: 'name', label: 'Full name', field: 'name', align: 'left', sortable: true },
  { name: 'barangay', label: 'Barangay', field: 'barangay', align: 'left', sortable: true },
  { name: 'contact', label: 'Contact', field: 'contact', align: 'left' },
  { name: 'pets', label: 'Pets', field: 'pets_count', align: 'left' },
  { name: 'livestock', label: 'Livestock heads', field: 'livestock_heads', align: 'left' },
  { name: 'pending', label: 'Pending', field: 'pending_count', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

const pendingAnimals = computed(() => (selectedClient.value?.animals || []).filter(a => a.approval_status === 'pending'))
const approvedAnimals = computed(() => (selectedClient.value?.animals || []).filter(a => a.approval_status === 'approved'))

async function loadClients() {
  loading.value = true
  try {
    const res = await clientsApi.list({ q: search.value })
    clients.value = res.data
  } finally {
    loading.value = false
  }
}

async function openClient(id) {
  const res = await clientsApi.get(id)
  selectedClient.value = res.data
  clinicalForm.animal_id = res.data.animals?.[0]?.id || null
}

function openEditClient() {
  editingClient.value = true
  Object.assign(clientForm, {
    name: selectedClient.value.name,
    contact: selectedClient.value.contact,
    sex: selectedClient.value.sex,
    birthday: selectedClient.value.birthday || '',
    barangay: selectedClient.value.barangay,
    address: selectedClient.value.address,
  })
  clientDialog.value = true
}

async function saveClient() {
  saving.value = true
  try {
    if (editingClient.value && selectedClient.value) {
      await clientsApi.update(selectedClient.value.id, clientForm)
      await openClient(selectedClient.value.id)
      ui.toast('Client details updated.')
    } else {
      await clientsApi.create(clientForm)
      ui.toast('Client added.')
    }
    editingClient.value = false
    clientDialog.value = false
    await loadClients()
  } finally {
    saving.value = false
  }
}

async function saveAnimal() {
  if (!selectedClient.value) return
  saving.value = true
  try {
    await clientsApi.addAnimal(selectedClient.value.id, animalForm)
    animalDialog.value = false
    Object.assign(animalForm, { category: 'pet', name: '', species: 'Dog', breed: 'Aspin', sex: 'M', age_label: '', head_count: 1, color: '' })
    await openClient(selectedClient.value.id)
    ui.toast('Animal added.')
  } finally {
    saving.value = false
  }
}

async function approveAnimal(animal) {
  await clientsApi.approveAnimal(animal.id)
  await openClient(selectedClient.value.id)
  ui.toast(`${animal.name} approved.`)
}

function rejectAnimal(animal) {
  $q.dialog({
    title: `Reject ${animal.name}?`,
    message: 'Reason for rejection:',
    prompt: { model: 'Incomplete photo / details', type: 'text' },
    cancel: true,
  }).onOk(async (reason) => {
    await clientsApi.rejectAnimal(animal.id, reason || 'Incomplete document')
    await openClient(selectedClient.value.id)
    ui.toast(`${animal.name} rejected.`)
  })
}

async function saveClinical() {
  if (!selectedClient.value || !clinicalForm.animal_id) return
  saving.value = true
  try {
    await clientsApi.addClinicalRecord(selectedClient.value.id, clinicalForm)
    clinicalDialog.value = false
    await openClient(selectedClient.value.id)
    ui.toast('Clinical record saved.')
  } finally {
    saving.value = false
  }
}

onMounted(loadClients)
</script>
