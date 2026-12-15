<template>
  <div class="vrms-page">
    <div class="vrms-page-header">
      <div class="vrms-title-bar">
        <h1 class="vrms-page-title">Client Records</h1>
        <p class="vrms-page-subtitle">
          Pet & livestock registries, QR booklets, clinical history, and
          residency document verification.
        </p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn
          outline
          no-caps
          color="primary"
          icon="download"
          label="Export CSV"
          @click="exportCsv"
        />
        <q-btn
          v-if="authStore.can('clients.create')"
          color="primary"
          unelevated
          no-caps
          icon="person_add"
          label="Add client"
          @click="openCreateClient"
        />
      </div>
    </div>

    <q-tabs
      v-model="activeTab"
      dense
      no-caps
      active-color="primary"
      indicator-color="primary"
      class="vrms-card q-px-md q-mb-md no-print"
      align="left"
    >
      <q-tab name="clients" :label="`Clients (${clients.length})`" />
      <q-tab name="pending-docs">
        <span>Pending Documents</span>
        <q-badge v-if="pendingDocsCount" color="warning" class="q-ml-xs">
          {{ pendingDocsCount }}
        </q-badge>
      </q-tab>
    </q-tabs>

    <SkeletonCards v-if="loading" :count="3" height="90px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadData" />

    <!-- TAB 1: Clients -->
    <template v-else-if="activeTab === 'clients'">
      <q-card class="vrms-card q-pa-md q-mb-md no-print" flat>
        <div class="row q-col-gutter-sm items-center">
          <div class="col-12 col-md-5">
            <q-input
              v-model="search"
              outlined
              dense
              clearable
              placeholder="Search client name, ID, contact, pet name, tag…"
            >
              <template #prepend><q-icon name="search" /></template>
            </q-input>
          </div>
          <div class="col-6 col-md-4">
            <q-select

              use-input
              v-model="barangayFilter"
              outlined
              dense
              emit-value
              map-options
              label="Barangay"
              :options="[
                { label: 'All 23 barangays', value: '' },
                ...BARANGAY_NAMES.map(b => ({ label: b, value: b }))
              ]"
            />
          </div>
          <div class="col-6 col-md-3">
            <q-select

              use-input
              v-model="statusFilter"
              outlined
              dense
              emit-value
              map-options
              label="Status"
              :options="[
                { label: 'All statuses', value: '' },
                { label: 'Active', value: 'active' },
                { label: 'Inactive', value: 'inactive' }
              ]"
            />
          </div>
        </div>
      </q-card>

      <DataTable
        :rows="filteredClients"
        :columns="clientColumns"
        row-key="id"
        @row-click="selectedClient = $event"
      >
        <template #body-cell-name="props">
          <q-td :props="props">
            <div class="text-weight-bold">{{ props.row.name }}</div>
            <div class="text-caption vrms-muted"
              >{{ props.row.id }} · {{ props.row.contact }}</div
            >
          </q-td>
        </template>

        <template #body-cell-animals="props">
          <q-td :props="props">
            {{ props.row.pets.length }} pets ·
            {{ props.row.livestock.length }} livestock groups
          </q-td>
        </template>

        <template #body-cell-active="props">
          <q-td :props="props">
            <StatusPill :status="props.row.active ? 'Active' : 'Inactive'" />
          </q-td>
        </template>
      </DataTable>
    </template>

    <!-- TAB 2: Pending Documents -->
    <DataTable v-else :rows="documents" :columns="docColumns" row-key="id">
      <template #body-cell-status="props">
        <q-td :props="props">
          <StatusPill :status="props.row.status" />
        </q-td>
      </template>

      <template #body-cell-actions="props">
        <q-td :props="props" class="no-print">
          <template
            v-if="
              authStore.can('clients.verifyDocs') &&
              props.row.status === 'Pending'
            "
          >
            <q-btn
              flat
              dense
              no-caps
              size="sm"
              color="positive"
              label="Approve"
              @click="handleReviewDoc(props.row, 'Approved')"
            />
            <q-btn
              flat
              dense
              no-caps
              size="sm"
              color="negative"
              label="Reject"
              @click="openRejectDoc(props.row)"
            />
          </template>
          <span v-else class="text-caption vrms-muted">
            {{ props.row.reason || 'Reviewed' }}
          </span>
        </q-td>
      </template>
    </DataTable>

    <!-- Client Detail Drawer -->
    <AppDrawer
      :model-value="Boolean(selectedClient)"
      :title="selectedClient?.name || ''"
      :subtitle="
        selectedClient
          ? `${selectedClient.id} · Brgy. ${selectedClient.barangay}`
          : ''
      "
      @update:model-value="
        v => {
          if (!v) selectedClient = null
        }
      "
    >
      <div v-if="selectedClient" class="q-gutter-md">
        <div class="row items-center justify-between">
          <StatusPill :status="selectedClient.active ? 'Active' : 'Inactive'" />
          <div class="row q-gutter-xs">
            <q-btn
              v-if="authStore.can('clients.edit')"
              outline
              dense
              no-caps
              color="primary"
              icon="edit"
              label="Edit client"
              @click="openEditClient(selectedClient)"
            />
            <q-btn
              v-if="authStore.can('clients.create')"
              unelevated
              dense
              no-caps
              color="primary"
              icon="pets"
              label="Add animal"
              @click="addAnimalOpen = true"
            />
          </div>
        </div>

        <q-list bordered separator class="rounded-borders">
          <q-item>
            <q-item-section>Contact</q-item-section>
            <q-item-section side>{{
              selectedClient.contact || '—'
            }}</q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Address</q-item-section>
            <q-item-section side>{{ selectedClient.address }}</q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Birthdate</q-item-section>
            <q-item-section side>{{
              formatDate(selectedClient.dob)
            }}</q-item-section>
          </q-item>
        </q-list>

        <!-- Pets Accordion -->
        <q-expansion-item
          default-opened
          icon="pets"
          :label="`Pets (${selectedClient.pets.length})`"
          header-class="bg-surface-alt text-weight-bold rounded-borders"
        >
          <q-list bordered separator>
            <q-item
              v-for="pet in selectedClient.pets"
              :key="pet.id"
              clickable
              @click="selectedAnimal = pet"
            >
              <q-item-section>
                <q-item-label class="text-weight-bold">
                  {{ pet.name }} · {{ pet.species }} ({{ pet.breed }})
                </q-item-label>
                <q-item-label caption>
                  {{ pet.id }} · {{ pet.sex }} · {{ calcAge(pet.dob) }}
                </q-item-label>
              </q-item-section>
              <q-item-section side>
                <StatusPill :status="pet.status" />
              </q-item-section>
            </q-item>
          </q-list>
        </q-expansion-item>

        <!-- Livestock Accordion -->
        <q-expansion-item
          icon="agriculture"
          :label="`Livestock (${selectedClient.livestock.length})`"
          header-class="bg-surface-alt text-weight-bold rounded-borders"
        >
          <q-list bordered separator>
            <q-item
              v-for="lv in selectedClient.livestock"
              :key="lv.id"
              clickable
              @click="selectedAnimal = lv"
            >
              <q-item-section>
                <q-item-label class="text-weight-bold">
                  {{ lv.species }} ({{ lv.headCount || 1 }} heads)
                </q-item-label>
                <q-item-label caption
                  >{{ lv.tag }} · {{ lv.breed }}</q-item-label
                >
              </q-item-section>
              <q-item-section side>
                <StatusPill :status="lv.status" />
              </q-item-section>
            </q-item>
            <q-item v-if="!selectedClient.livestock.length">
              <q-item-section class="text-caption vrms-muted">
                No livestock registered.
              </q-item-section>
            </q-item>
          </q-list>
        </q-expansion-item>

        <!-- Client Incident History -->
        <div>
          <div class="text-subtitle2 text-weight-bold q-mb-xs">
            Linked Incident Reports ({{ clientIncidents.length }})
          </div>
          <q-list bordered separator class="rounded-borders">
            <q-item
              v-for="inc in clientIncidents"
              :key="inc.id"
              clickable
              :to="`/incidents?id=${inc.id}`"
            >
              <q-item-section>
                <q-item-label class="text-weight-medium">
                  {{ inc.no }} · {{ inc.animal }}
                </q-item-label>
                <q-item-label caption>{{
                  inc.landmark || inc.details
                }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <StatusPill :status="inc.status" />
              </q-item-section>
            </q-item>
            <q-item v-if="!clientIncidents.length">
              <q-item-section class="text-caption vrms-muted">
                No incidents linked to this client.
              </q-item-section>
            </q-item>
          </q-list>
        </div>
      </div>
    </AppDrawer>

    <ClientFormModal
      v-model="clientModalOpen"
      :client="editingClient"
      :saving="saving"
      @submit="handleSaveClient"
    />

    <!-- Add Animal Modal -->
    <AppModal
      v-model="addAnimalOpen"
      title="Register Pet or Livestock"
      max-width="460px"
    >
      <q-form
        id="add-animal-form"
        class="q-gutter-sm"
        @submit.prevent="handleAddAnimal"
      >
        <q-btn-toggle
          v-model="animalForm.category"
          spread
          dense
          no-caps
          unelevated
          toggle-color="primary"
          :options="[
            { label: 'Pet (Dog / Cat)', value: 'pet' },
            { label: 'Livestock', value: 'livestock' }
          ]"
        />
        <q-input
          v-if="animalForm.category === 'pet'"
          v-model="animalForm.name"
          outlined
          dense
          label="Pet name"
          :rules="[v => !!v?.trim() || 'Required']"
        />
        <div class="row q-col-gutter-sm">
          <div class="col-6">
            <q-select

              use-input
              v-model="animalForm.species"
              outlined
              dense
              label="Species"
              :options="
                animalForm.category === 'pet'
                  ? ['Dog', 'Cat']
                  : LIVESTOCK_SPECIES
              "
            />
          </div>
          <div class="col-6">
            <q-input v-model="animalForm.breed" outlined dense label="Breed" />
          </div>
        </div>
        <div class="row q-col-gutter-sm">
          <div class="col-6">
            <q-select

              use-input
              v-model="animalForm.sex"
              outlined
              dense
              label="Sex"
              :options="['Male', 'Female']"
            />
          </div>
          <div class="col-6">
            <q-input
              v-if="animalForm.category === 'livestock'"
              v-model.number="animalForm.headCount"
              outlined
              dense
              type="number"
              min="1"
              label="Head count"
            />
            <q-input
              v-else
              v-model="animalForm.color"
              outlined
              dense
              label="Color / markings"
            />
          </div>
        </div>
      </q-form>
      <template #actions>
        <q-btn
          flat
          no-caps
          color="grey-7"
          label="Cancel"
          @click="addAnimalOpen = false"
        />
        <q-btn
          type="submit"
          form="add-animal-form"
          color="primary"
          unelevated
          no-caps
          :loading="saving"
          label="Save animal"
        />
      </template>
    </AppModal>

    <AnimalDetailModal
      :animal="selectedAnimal"
      :client="selectedClient"
      :can-record="authStore.can('clients.recordService')"
      :saving="saving"
      @close="selectedAnimal = null"
      @record-service="handleRecordService"
    />

    <!-- Reject Document Modal -->
    <AppModal
      v-model="rejectDocOpen"
      title="Reject Verification Document"
      max-width="440px"
    >
      <q-input
        v-model="rejectReason"
        outlined
        dense
        type="textarea"
        rows="2"
        label="Rejection reason (required)"
      />
      <template #actions>
        <q-btn
          flat
          no-caps
          color="grey-7"
          label="Cancel"
          @click="rejectDocOpen = false"
        />
        <q-btn
          color="negative"
          unelevated
          no-caps
          :disable="!rejectReason.trim()"
          label="Confirm reject"
          @click="confirmRejectDoc"
        />
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppDrawer from '@/components/shared/AppDrawer.vue'
import AppModal from '@/components/shared/AppModal.vue'
import DataTable from '@/components/shared/DataTable.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import AnimalDetailModal from '@/components/client-records/AnimalDetailModal.vue'
import ClientFormModal from '@/components/client-records/ClientFormModal.vue'
import { BARANGAY_NAMES, LIVESTOCK_SPECIES } from '@/config/constants'
import { logAction } from '@/services/audit-log/logger'
import {
  addClientAnimal,
  createClient,
  fetchClients,
  fetchPendingDocuments,
  recordAnimalService,
  reviewDocument,
  updateClient
} from '@/services/client-records/clientsService'
import { fetchIncidents } from '@/services/incidents/incidentsService'
import { useAuthStore } from '@/stores/authStore'
import { calcAge, downloadCsv, formatDate } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const activeTab = ref(String(route.query.tab || 'clients'))
const loading = ref(true)
const error = ref('')
const clients = ref([])
const documents = ref([])
const incidents = ref([])

const search = ref(String(route.query.q || ''))
const barangayFilter = ref(String(route.query.barangay || ''))
const statusFilter = ref(String(route.query.status || ''))

const selectedClient = ref(null)
const selectedAnimal = ref(null)
const clientModalOpen = ref(false)
const editingClient = ref(null)
const addAnimalOpen = ref(false)
const saving = ref(false)

const rejectDocOpen = ref(false)
const rejectDocTarget = ref(null)
const rejectReason = ref('')

const animalForm = reactive({
  category: 'pet',
  name: '',
  species: 'Dog',
  breed: 'Aspin',
  sex: 'Male',
  color: 'Brown',
  headCount: 1
})

const clientColumns = [
  {
    name: 'name',
    label: 'Client',
    field: 'name',
    align: 'left',
    sortable: true
  },
  {
    name: 'barangay',
    label: 'Barangay',
    field: 'barangay',
    align: 'left',
    sortable: true
  },
  {
    name: 'animals',
    label: 'Registered Animals',
    field: 'pets',
    align: 'left'
  },
  {
    name: 'registeredAt',
    label: 'Registered',
    field: 'registeredAt',
    align: 'left',
    sortable: true
  },
  { name: 'active', label: 'Status', field: 'active', align: 'left' }
]

const docColumns = [
  { name: 'id', label: 'Doc ID', field: 'id', align: 'left' },
  {
    name: 'clientName',
    label: 'Client',
    field: 'clientName',
    align: 'left',
    sortable: true
  },
  { name: 'docType', label: 'Document Type', field: 'docType', align: 'left' },
  {
    name: 'submittedAt',
    label: 'Submitted',
    field: 'submittedAt',
    align: 'left',
    sortable: true
  },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'actions', label: 'Review', field: 'id', align: 'right' }
]

const pendingDocsCount = computed(
  () => documents.value.filter(d => d.status === 'Pending').length
)

const filteredClients = computed(() => {
  const q = search.value.trim().toLowerCase()
  return clients.value.filter(c => {
    if (barangayFilter.value && c.barangay !== barangayFilter.value)
      return false
    if (statusFilter.value === 'active' && !c.active) return false
    if (statusFilter.value === 'inactive' && c.active) return false
    if (q) {
      const hay = [
        c.id,
        c.name,
        c.contact,
        c.barangay,
        ...c.pets.map(p => `${p.name} ${p.id}`),
        ...c.livestock.map(l => `${l.species} ${l.tag}`)
      ]
        .join(' ')
        .toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

const clientIncidents = computed(() => {
  if (!selectedClient.value) return []
  return incidents.value.filter(
    i =>
      i.clientId === selectedClient.value.id ||
      i.name === selectedClient.value.name
  )
})

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const [clRes, docList, incRes] = await Promise.all([
      fetchClients(),
      fetchPendingDocuments(),
      fetchIncidents()
    ])
    clients.value = clRes?.data || []
    documents.value = docList
    incidents.value = incRes?.data || []

    const queryClientId = route.query.client
    if (queryClientId && !selectedClient.value) {
      selectedClient.value =
        clients.value.find(c => c.id === queryClientId) || null
    } else if (selectedClient.value) {
      selectedClient.value =
        clients.value.find(c => c.id === selectedClient.value.id) || null
    }
  } catch (err) {
    error.value =
      err?.response?.data?.message || 'Unable to load client records.'
  } finally {
    loading.value = false
  }
}

function openCreateClient() {
  editingClient.value = null
  clientModalOpen.value = true
}

function openEditClient(client) {
  editingClient.value = client
  clientModalOpen.value = true
}

async function handleSaveClient(payload) {
  saving.value = true
  try {
    if (editingClient.value) {
      const updated = await updateClient(editingClient.value.id, payload)
      await logAction(
        'Client Records',
        'Updated client',
        `${updated.id} · ${updated.name}`,
        `Brgy. ${updated.barangay}`
      )
      selectedClient.value = updated
      toast.success('Client record updated.')
    } else {
      const created = await createClient(payload)
      await logAction(
        'Client Records',
        'Added client',
        `${created.id} · ${created.name}`,
        `Brgy. ${created.barangay}`
      )
      toast.success(`Registered client ${created.id}.`)
    }
    clientModalOpen.value = false
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not save client.')
  } finally {
    saving.value = false
  }
}

async function handleAddAnimal() {
  if (!selectedClient.value) return
  saving.value = true
  try {
    const updated = await addClientAnimal(selectedClient.value.id, {
      ...animalForm
    })
    await logAction(
      'Client Records',
      'Added animal record',
      `${selectedClient.value.id} · ${selectedClient.value.name}`,
      `${animalForm.species} (${animalForm.name || animalForm.breed})`
    )
    addAnimalOpen.value = false
    animalForm.name = ''
    selectedClient.value = updated
    toast.success('Animal registered to client.')
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not register animal.')
  } finally {
    saving.value = false
  }
}

async function handleRecordService(payload) {
  if (!selectedClient.value) return
  saving.value = true
  try {
    const updated = await recordAnimalService(selectedClient.value.id, {
      ...payload,
      givenBy: authStore.user?.name
    })
    await logAction(
      'Client Records',
      'Recorded animal service',
      `${payload.animalId} · ${payload.serviceName}`,
      `Batch ${payload.batchNo}`
    )
    selectedClient.value = updated
    const refreshed =
      updated.pets.find(p => p.id === payload.animalId) ||
      updated.livestock.find(l => l.id === payload.animalId)
    if (refreshed) selectedAnimal.value = refreshed
    toast.success('Service recorded.')
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not save service.')
  } finally {
    saving.value = false
  }
}

async function handleReviewDoc(doc, status, reason = '') {
  try {
    await reviewDocument(doc.id, { status, reason })
    await logAction(
      'Client Records',
      `${status} verification document`,
      `${doc.id} · ${doc.clientName}`,
      reason || doc.docType
    )
    toast.success(`Document ${doc.id} marked ${status}.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update document.')
  }
}

function openRejectDoc(doc) {
  rejectDocTarget.value = doc
  rejectReason.value = ''
  rejectDocOpen.value = true
}

async function confirmRejectDoc() {
  if (!rejectDocTarget.value || !rejectReason.value.trim()) return
  rejectDocOpen.value = false
  await handleReviewDoc(
    rejectDocTarget.value,
    'Rejected',
    rejectReason.value.trim()
  )
}

function exportCsv() {
  const headers = [
    'Client ID',
    'Name',
    'Gender',
    'Contact',
    'Barangay',
    'Pets',
    'Livestock',
    'Status'
  ]
  const rows = filteredClients.value.map(c => [
    c.id,
    c.name,
    c.gender,
    c.contact,
    c.barangay,
    c.pets.length,
    c.livestock.length,
    c.active ? 'Active' : 'Inactive'
  ])
  downloadCsv('vrms-clients-2026-12-10.csv', headers, rows)
  logAction(
    'Client Records',
    'Exported CSV',
    'Client directory',
    `${rows.length} clients`
  )
}

watch([activeTab, search, barangayFilter, statusFilter], ([tab, q, b, st]) => {
  router.replace({
    query: {
      ...route.query,
      tab: tab !== 'clients' ? tab : undefined,
      q: q || undefined,
      barangay: b || undefined,
      status: st || undefined
    }
  })
})

onMounted(loadData)
</script>
