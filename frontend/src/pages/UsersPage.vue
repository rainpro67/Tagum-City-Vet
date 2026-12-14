<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">User Management</h1>
        <p class="vrms-sub">Manage staff accounts, roles, and per-program permissions.</p>
      </div>

      <q-btn unelevated color="primary" no-caps rounded icon="person_add" label="Add user" @click="openInvite" />
    </div>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-md-6">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search name or email" @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-3">
          <q-select
            v-model="filters.role"
            dense
            outlined
            emit-value
            map-options
            :options="[
              { label: 'All roles', value: 'all' },
              { label: 'Head admin', value: 'head' },
              { label: 'Vaccination admin', value: 'vac' },
              { label: 'Livestock admin', value: 'liv' },
              { label: 'Castration admin', value: 'cas' },
              { label: 'Custom role', value: 'cus' },
            ]"
            @update:model-value="load"
          />
        </div>
        <div class="col-6 col-md-3">
          <q-select
            v-model="filters.status"
            dense
            outlined
            :options="['all', 'active', 'pending', 'disabled']"
            @update:model-value="load"
          />
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="vrms-table-wrap">
      <q-table flat :rows="users" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 10 }">
        <template #body-cell-role_label="{ row }">
          <q-td>
            <span class="vrms-pill vrms-pill--info">{{ row.role_label }}</span>
          </q-td>
        </template>
        <template #body-cell-status="{ row }">
          <q-td>
            <span
              class="vrms-pill"
              :class="row.status === 'active' ? 'vrms-pill--success' : row.status === 'pending' ? 'vrms-pill--warning' : 'vrms-pill--danger'"
            >
              {{ row.status }}
            </span>
          </q-td>
        </template>
        <template #body-cell-actions="{ row }">
          <q-td class="text-right q-gutter-xs">
            <q-btn flat dense no-caps size="sm" color="primary" label="Permissions" @click="openPerms(row)" />
            <q-btn flat dense no-caps size="sm" color="grey-8" label="Edit" @click="openEdit(row)" />
            <q-btn
              flat
              dense
              no-caps
              size="sm"
              :color="row.status === 'disabled' ? 'positive' : 'negative'"
              :label="row.status === 'disabled' ? 'Enable' : 'Disable'"
              @click="toggleStatus(row)"
            />
          </q-td>
        </template>
      </q-table>
    </div>

    <!-- Invite User Dialog -->
    <q-dialog v-model="inviteOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add / Invite User</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitInvite">
          <q-card-section class="q-gutter-y-sm">
            <q-input v-model="inviteForm.name" outlined dense label="Full name *" placeholder="e.g. Juan Dela Cruz" />
            <q-input v-model="inviteForm.email" type="email" outlined dense label="Email *" placeholder="name@tagumvet.gov.ph" />
            <q-select
              v-model="inviteForm.role"
              outlined
              dense
              emit-value
              map-options
              label="Role *"
              :options="roleOptions"
            />
            <q-input v-model="inviteForm.password" type="password" outlined dense label="Initial password (default: Admin@12345)" />
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Send invite" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Edit Details Dialog -->
    <q-dialog v-model="editOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Edit Details</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveEdit">
          <q-card-section class="q-gutter-y-sm">
            <q-input v-model="editForm.name" outlined dense label="Full name *" />
            <q-input v-model="editForm.email" type="email" outlined dense label="Email *" />
          </q-card-section>
          <q-card-actions align="between" class="q-pa-md">
            <q-btn flat no-caps color="negative" label="Remove user" @click="removeUser" />
            <div class="row q-gutter-xs">
              <q-btn flat no-caps label="Cancel" v-close-popup />
              <q-btn unelevated color="primary" no-caps type="submit" label="Save" :loading="saving" />
            </div>
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Permissions Dialog -->
    <q-dialog v-model="permsOpen">
      <q-card v-if="activeUser" class="vrms-dialog-card" style="width: min(720px, 96vw)">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">Permissions · {{ activeUser.name }}</div>
            <div class="text-caption" style="opacity: 0.85">{{ activeUser.email }}</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="q-gutter-y-md" style="max-height: 70vh; overflow-y: auto">
          <q-select
            v-model="permRole"
            outlined
            dense
            emit-value
            map-options
            label="Role preset"
            :options="roleOptions"
          />
          <q-list bordered separator class="rounded-borders">
            <q-item v-for="p in PERMISSION_PAGES" :key="p.key">
              <q-item-section>
                <q-item-label class="text-weight-bold">{{ p.label }}</q-item-label>
                <div v-if="p.scoped" class="row q-gutter-xs q-mt-xs">
                  <q-checkbox
                    v-for="prog in ['vac', 'liv', 'cas']"
                    :key="prog"
                    dense
                    :label="prog.toUpperCase()"
                    :model-value="permDraft[p.key]?.pr?.includes(prog)"
                    @update:model-value="val => togglePermArray(p.key, 'pr', prog, val)"
                  />
                </div>
                <div v-if="p.actions.length" class="row q-gutter-xs q-mt-xs">
                  <q-checkbox
                    v-for="act in p.actions"
                    :key="act"
                    dense
                    :label="act"
                    :model-value="permDraft[p.key]?.ac?.includes(act)"
                    @update:model-value="val => togglePermArray(p.key, 'ac', act, val)"
                  />
                </div>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat no-caps label="Cancel" v-close-popup />
          <q-btn unelevated color="primary" no-caps label="Save permissions" :loading="saving" @click="savePerms" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { formatDate } from '@/assets/tagumBarangays'
import { usersApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const loading = ref(false)
const saving = ref(false)
const users = ref([])

const inviteOpen = ref(false)
const editOpen = ref(false)
const permsOpen = ref(false)
const activeUser = ref(null)
const permRole = ref('cus')
const permDraft = ref({})

const filters = reactive({ q: '', role: 'all', status: 'all' })
const inviteForm = reactive({ name: '', email: '', role: 'vac', password: '' })
const editForm = reactive({ name: '', email: '' })

const roleOptions = [
  { label: 'Head admin', value: 'head' },
  { label: 'Vaccination admin', value: 'vac' },
  { label: 'Livestock admin', value: 'liv' },
  { label: 'Castration admin', value: 'cas' },
  { label: 'Custom role', value: 'cus' },
]

const PERMISSION_PAGES = [
  { key: 'dash', label: 'Dashboard', scoped: true, actions: [] },
  { key: 'map', label: 'Heat Map', scoped: false, actions: ['view', 'rep', 'print'] },
  { key: 'inc', label: 'Incidents', scoped: false, actions: ['view', 'add', 'handle', 'ban', 'del', 'print'] },
  { key: 'bk', label: 'Bookings', scoped: true, actions: ['view', 'act', 'new', 'done', 'verify', 'sched'] },
  { key: 'ev', label: 'Events', scoped: true, actions: ['view', 'reg', 'verify', 'edit', 'ctl'] },
  { key: 'st', label: 'Stocks', scoped: true, actions: ['view', 'adj', 'req', 'disp', 'exp'] },
  { key: 'rec', label: 'Client Records', scoped: true, actions: ['view', 'add', 'edit', 'del', 'appr'] },
  { key: 'rp', label: 'Reports', scoped: true, actions: ['view', 'exp', 'edit', 'del'] },
  { key: 'au', label: 'Audit Log', scoped: false, actions: ['view', 'exp'] },
  { key: 'us', label: 'User Management', scoped: false, actions: ['view', 'inv', 'role', 'off'] },
]

const columns = [
  { name: 'name', label: 'Name', field: 'name', align: 'left', sortable: true },
  { name: 'email', label: 'Email', field: 'email', align: 'left' },
  { name: 'role_label', label: 'Role', field: 'role_label', align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'last_login', label: 'Last sign-in', field: r => formatDate(r.last_login_at), align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const res = await usersApi.list(filters)
    users.value = res.data
  } finally {
    loading.value = false
  }
}

function openInvite() {
  Object.assign(inviteForm, { name: '', email: '', role: 'vac', password: '' })
  inviteOpen.value = true
}

async function submitInvite() {
  saving.value = true
  try {
    const payload = { ...inviteForm }
    if (!payload.password) delete payload.password
    await usersApi.create(payload)
    inviteOpen.value = false
    ui.toast(`Invite sent to ${inviteForm.email}`)
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not create user.', 'negative')
  } finally {
    saving.value = false
  }
}

function openEdit(user) {
  activeUser.value = user
  editForm.name = user.name
  editForm.email = user.email
  editOpen.value = true
}

async function saveEdit() {
  saving.value = true
  try {
    await usersApi.update(activeUser.value.id, editForm)
    editOpen.value = false
    ui.toast('Details updated.')
    await load()
  } finally {
    saving.value = false
  }
}

async function removeUser() {
  try {
    await usersApi.remove(activeUser.value.id)
    editOpen.value = false
    ui.toast('User removed.')
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Cannot remove user.', 'negative')
  }
}

async function toggleStatus(user) {
  const next = user.status === 'disabled' ? 'active' : 'disabled'
  await usersApi.updateStatus(user.id, next)
  ui.toast(`${user.name} marked ${next}.`)
  await load()
}

function openPerms(user) {
  activeUser.value = user
  permRole.value = user.role
  permDraft.value = JSON.parse(JSON.stringify(user.permissions || {}))
  PERMISSION_PAGES.forEach((p) => {
    if (!permDraft.value[p.key]) permDraft.value[p.key] = { pr: [], ac: [] }
  })
  permsOpen.value = true
}

function togglePermArray(pageKey, bucket, val, checked) {
  const arr = permDraft.value[pageKey][bucket]
  if (checked && !arr.includes(val)) arr.push(val)
  if (!checked) permDraft.value[pageKey][bucket] = arr.filter(x => x !== val)
}

async function savePerms() {
  saving.value = true
  try {
    await usersApi.updatePermissions(activeUser.value.id, { role: permRole.value, permissions: permDraft.value })
    permsOpen.value = false
    ui.toast(`Permissions saved for ${activeUser.value.name}.`)
    await load()
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
