<template>
  <div class="vrms-page">
    <div class="vrms-page-header">
      <div class="vrms-title-bar">
        <h1 class="vrms-page-title">User Management</h1>
        <p class="vrms-page-subtitle">
          {{ summaryText }}
        </p>
      </div>

      <q-btn
        color="primary"
        unelevated
        no-caps
        icon="person_add"
        label="Invite user"
        @click="inviteOpen = true"
      />
    </div>

    <!-- Filters -->
    <q-card class="vrms-card q-pa-md q-mb-md" flat>
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-4">
          <q-input
            v-model="search"
            outlined
            dense
            clearable
            placeholder="Search staff name or email…"
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-3">
          <q-select

            use-input
            v-model="roleFilter"
            outlined
            dense
            emit-value
            map-options
            label="Role"
            :options="[
              { label: 'All roles', value: '' },
              ...STAFF_ROLE_LIST.map(r => ({ label: r.label, value: r.id }))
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
            label="Account status"
            :options="[
              { label: 'All statuses', value: '' },
              { label: 'Active', value: 'Active' },
              { label: 'Pending', value: 'Pending' },
              { label: 'Disabled', value: 'Disabled' }
            ]"
          />
        </div>
        <div class="col-12 col-md-2 text-right">
          <q-btn
            flat
            dense
            no-caps
            color="primary"
            label="Reset"
            @click="resetFilters"
          />
        </div>
      </div>
    </q-card>

    <SkeletonCards v-if="loading" :count="3" height="80px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadUsers" />

    <DataTable v-else :rows="filteredUsers" :columns="columns" row-key="id">
      <template #body-cell-name="props">
        <q-td :props="props">
          <div class="text-weight-bold">
            {{ props.row.name }}
            <q-badge
              v-if="props.row.id === authStore.user?.id"
              color="primary"
              class="q-ml-xs"
              label="You"
            />
          </div>
          <div class="text-caption vrms-muted">{{ props.row.email }}</div>
        </q-td>
      </template>

      <template #body-cell-role="props">
        <q-td :props="props">
          <div class="text-weight-medium">
            {{ ROLE_DEFINITIONS[props.row.role]?.label || props.row.role }}
          </div>
          <div class="text-caption vrms-muted">
            {{
              props.row.customPermissions
                ? `Custom overrides (${props.row.customPermissions.length})`
                : (props.row.programs || []).join(', ') || 'Role defaults'
            }}
          </div>
        </q-td>
      </template>

      <template #body-cell-status="props">
        <q-td :props="props">
          <StatusPill :status="props.row.status" />
        </q-td>
      </template>

      <template #body-cell-lastActiveAt="props">
        <q-td :props="props">
          {{
            props.row.lastActiveAt
              ? formatDateTime(props.row.lastActiveAt)
              : 'Not signed in yet'
          }}
        </q-td>
      </template>

      <template #body-cell-actions="props">
        <q-td :props="props">
          <q-btn
            flat
            dense
            no-caps
            size="sm"
            color="primary"
            label="Permissions"
            @click="editingUser = props.row"
          />
          <q-btn-dropdown
            flat
            dense
            no-caps
            size="sm"
            color="grey-8"
            label="Manage"
          >
            <q-list>
              <q-item
                v-if="props.row.status === 'Pending'"
                clickable
                v-close-popup
                @click="toggleStatus(props.row, 'Active')"
              >
                <q-item-section>Mark invite accepted (Demo)</q-item-section>
              </q-item>
              <q-item
                v-if="
                  props.row.status === 'Active' &&
                  props.row.id !== authStore.user?.id
                "
                clickable
                v-close-popup
                @click="toggleStatus(props.row, 'Disabled')"
              >
                <q-item-section class="text-negative"
                  >Disable account</q-item-section
                >
              </q-item>
              <q-item
                v-if="props.row.status === 'Disabled'"
                clickable
                v-close-popup
                @click="toggleStatus(props.row, 'Active')"
              >
                <q-item-section class="text-positive"
                  >Enable account</q-item-section
                >
              </q-item>
              <q-item
                v-if="
                  props.row.id !== 'USR-001' &&
                  props.row.id !== authStore.user?.id
                "
                clickable
                v-close-popup
                @click="confirmRemove(props.row)"
              >
                <q-item-section class="text-negative"
                  >Remove user</q-item-section
                >
              </q-item>
            </q-list>
          </q-btn-dropdown>
        </q-td>
      </template>
    </DataTable>

    <!-- Invite User Modal -->
    <AppModal
      v-model="inviteOpen"
      title="Invite Staff User"
      subtitle="Send an Office Portal invite with initial role & program assignments"
      max-width="480px"
    >
      <q-form
        id="invite-form"
        class="q-gutter-sm"
        @submit.prevent="handleInvite"
      >
        <q-input
          v-model="inviteForm.name"
          outlined
          dense
          label="Full name"
          :rules="[v => !!v?.trim() || 'Required']"
        />
        <q-input
          v-model="inviteForm.email"
          outlined
          dense
          type="email"
          label="Email address"
          placeholder="staff@tagumvet.gov.ph"
          :rules="[v => !!v?.trim() || 'Required']"
        />
        <q-select

          use-input
          v-model="inviteForm.role"
          outlined
          dense
          emit-value
          map-options
          label="Role"
          :options="STAFF_ROLE_LIST.map(r => ({ label: r.label, value: r.id }))"
        />
      </q-form>
      <template #actions>
        <q-btn
          flat
          no-caps
          color="grey-7"
          label="Cancel"
          @click="inviteOpen = false"
        />
        <q-btn
          type="submit"
          form="invite-form"
          color="primary"
          unelevated
          no-caps
          :loading="saving"
          label="Send invite"
        />
      </template>
    </AppModal>

    <PermissionsModal
      :user="editingUser"
      :saving="saving"
      @close="editingUser = null"
      @save="handleSavePermissions"
    />

    <ConfirmDialog
      v-model="removeOpen"
      title="Remove User"
      :message="`Remove ${removeTarget?.name || 'this user'} from Office Portal access?`"
      confirm-label="Remove user"
      danger
      @confirm="executeRemove"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import DataTable from '@/components/shared/DataTable.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import PermissionsModal from '@/components/users/PermissionsModal.vue'
import { ROLES, ROLE_DEFINITIONS, STAFF_ROLE_LIST } from '@/auth/permissions'
import { logAction } from '@/services/audit-log/logger'
import {
  fetchUsers,
  inviteUser,
  removeUser,
  updateUser
} from '@/services/users/usersService'
import { useAuthStore } from '@/stores/authStore'
import { formatDateTime } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const authStore = useAuthStore()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const users = ref([])
const search = ref('')
const roleFilter = ref('')
const statusFilter = ref('')

const inviteOpen = ref(false)
const editingUser = ref(null)
const removeOpen = ref(false)
const removeTarget = ref(null)
const saving = ref(false)

const inviteForm = reactive({
  name: '',
  email: '',
  role: ROLES.ENCODER
})

const columns = [
  {
    name: 'name',
    label: 'Staff Member',
    field: 'name',
    align: 'left',
    sortable: true
  },
  {
    name: 'role',
    label: 'Role & Access',
    field: 'role',
    align: 'left',
    sortable: true
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'left',
    sortable: true
  },
  {
    name: 'lastActiveAt',
    label: 'Last Active',
    field: 'lastActiveAt',
    align: 'left',
    sortable: true
  },
  { name: 'actions', label: 'Actions', field: 'id', align: 'right' }
]

const summaryText = computed(() => {
  const active = users.value.filter(u => u.status === 'Active').length
  const pending = users.value.filter(u => u.status === 'Pending').length
  const disabled = users.value.filter(u => u.status === 'Disabled').length
  return `${users.value.length} users · ${active} active · ${pending} pending · ${disabled} disabled`
})

const filteredUsers = computed(() => {
  const q = search.value.trim().toLowerCase()
  return users.value.filter(u => {
    if (roleFilter.value && u.role !== roleFilter.value) return false
    if (statusFilter.value && u.status !== statusFilter.value) return false
    if (q && !`${u.name} ${u.email}`.toLowerCase().includes(q)) return false
    return true
  })
})

function resetFilters() {
  search.value = ''
  roleFilter.value = ''
  statusFilter.value = ''
}

async function loadUsers() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetchUsers()
    users.value = res?.data || []
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load users.'
  } finally {
    loading.value = false
  }
}

async function handleInvite() {
  saving.value = true
  try {
    const created = await inviteUser({ ...inviteForm })
    await logAction(
      'Settings',
      'Invited user',
      created.name,
      `${created.email} (${created.role})`
    )
    inviteOpen.value = false
    inviteForm.name = ''
    inviteForm.email = ''
    toast.success(`Invited ${created.name}.`)
    await loadUsers()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not invite user.')
  } finally {
    saving.value = false
  }
}

async function handleSavePermissions(patch) {
  if (!editingUser.value) return
  saving.value = true
  try {
    const updated = await updateUser(editingUser.value.id, patch)
    await logAction(
      'Settings',
      'Updated user permissions',
      updated.name,
      patch.customPermissions
        ? `Role ${patch.role} + custom overrides`
        : `Role ${patch.role}`
    )
    editingUser.value = null
    toast.success(`Updated permissions for ${updated.name}.`)
    await loadUsers()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update permissions.')
  } finally {
    saving.value = false
  }
}

async function toggleStatus(u, nextStatus) {
  try {
    await updateUser(u.id, { status: nextStatus })
    await logAction('Settings', `Set user ${nextStatus}`, u.name, u.email)
    toast.success(`${u.name} marked ${nextStatus}.`)
    await loadUsers()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update user status.')
  }
}

function confirmRemove(u) {
  removeTarget.value = u
  removeOpen.value = true
}

async function executeRemove() {
  if (!removeTarget.value) return
  try {
    await removeUser(removeTarget.value.id)
    await logAction(
      'Settings',
      'Removed user',
      removeTarget.value.name,
      removeTarget.value.email
    )
    toast.success('User removed.')
    await loadUsers()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not remove user.')
  }
}

onMounted(loadUsers)
</script>
