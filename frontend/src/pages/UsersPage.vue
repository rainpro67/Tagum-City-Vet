<template>
  <main class="users-page">
    <header class="page-heading">
      <div>
        <div class="heading-mark"></div>
        <h1>User Management</h1>
        <p>Invite people, then choose what each person can access.</p>
      </div>
      <button v-if="canInvite" type="button" class="add-user-button" @click="openInvite">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
        Add user
      </button>
    </header>

    <div v-if="!canView" class="page-error" role="alert">
      You do not have permission to view user management.
    </div>

    <template v-else>
      <div v-if="error" class="page-error" role="alert">{{ error }}</div>

      <section class="user-content">
        <div class="toolbar">
          <div class="users-summary">
            <strong>{{ userCounts.total }} users</strong>
            <span>·</span><span>{{ userCounts.active }} active</span>
            <span>·</span><span>{{ userCounts.pending }} pending</span>
            <span>·</span><span>{{ userCounts.disabled }} disabled</span>
          </div>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
            <input v-model="filters.q" type="search" placeholder="Search name or email" aria-label="Search users by name or email">
          </label>

          <div class="filter-wrap">
            <button type="button" class="filter-button" :aria-expanded="String(filterOpen)" @click="filterOpen = !filterOpen">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16l-6.2 7.2v5.1l-3.6 1.8v-6.9L4 5Z" /></svg>
              Filter
              <span v-if="activeFilterCount" class="filter-count">{{ activeFilterCount }}</span>
              <svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
            </button>
            <div v-if="filterOpen" class="filter-popover">
              <div class="filter-popover-heading">
                <strong>Filter users</strong>
                <button type="button" aria-label="Close filters" @click="filterOpen = false">×</button>
              </div>
              <label class="filter-field">
                <span>Account type</span>
                <select v-model="filters.role">
                  <option value="all">All accounts</option>
                  <option value="admin">Admins</option>
                  <option value="worker">Workers</option>
                </select>
              </label>
              <label class="filter-field">
                <span>Status</span>
                <select v-model="filters.status">
                  <option value="all">All statuses</option>
                  <option value="active">Active</option>
                  <option value="pending">Pending invite</option>
                  <option value="disabled">Disabled</option>
                </select>
              </label>
              <div class="filter-actions">
                <button type="button" class="clear-action" @click="clearFilters">Clear filters</button>
                <button type="button" class="done-button" @click="filterOpen = false">Done</button>
              </div>
            </div>
          </div>
        </div>

        <div class="table-wrap">
          <div class="table-scroll">
            <table>
              <thead>
                <tr><th>Full name</th><th>Email</th><th>Access</th><th>Status</th><th>Manage</th></tr>
              </thead>
              <tbody v-if="loading && !users.length">
                <tr><td colspan="5" class="empty-state">Loading users…</td></tr>
              </tbody>
              <tbody v-else-if="filteredUsers.length">
                <tr v-for="user in filteredUsers" :key="user.id" :class="{ 'user-row--disabled': user.status === 'disabled' }">
                  <td class="name-cell">
                    <strong>{{ user.name }}</strong>
                    <span v-if="isCurrentUser(user)" class="you-badge">You</span>
                  </td>
                  <td class="email-cell">{{ user.email }}</td>
                  <td class="access-cell">
                    <span v-if="user.status !== 'pending'" class="access-dot" :class="{ 'access-dot--disabled': user.status === 'disabled' }"></span>
                    <strong>{{ accessSummary(user).primary }}</strong>
                    <small>{{ accessSummary(user).secondary }}</small>
                  </td>
                  <td>
                    <span class="status-label" :class="statusClass(user.status)">
                      <span class="status-dot"></span>
                      {{ statusLabel(user.status) }}
                    </span>
                  </td>
                  <td class="manage-cell">
                    <q-btn
                      v-if="canManageUser(user)"
                      outline
                      dense
                      no-caps
                      label="Manage"
                      icon-right="expand_more"
                      class="manage-button"
                      @click.stop
                    >
                      <q-menu anchor="bottom right" self="top right">
                        <q-list dense class="user-actions-menu">
                          <q-item v-if="canManageRoles" clickable v-close-popup @click="openPerms(user)">
                            <q-item-section>Edit permissions</q-item-section>
                          </q-item>
                          <q-item v-if="canInvite" clickable v-close-popup @click="openEdit(user)">
                            <q-item-section>Edit details</q-item-section>
                          </q-item>
                          <q-item v-if="canDisable" clickable v-close-popup @click="toggleStatus(user)">
                            <q-item-section>{{ user.status === 'disabled' ? 'Enable account' : 'Disable account' }}</q-item-section>
                          </q-item>
                          <q-item v-if="canDisable" clickable v-close-popup @click="removeUser(user)">
                            <q-item-section class="text-negative">Remove user</q-item-section>
                          </q-item>
                        </q-list>
                      </q-menu>
                    </q-btn>
                    <span v-else class="manage-placeholder">—</span>
                  </td>
                </tr>
              </tbody>
              <tbody v-else>
                <tr><td colspan="5" class="empty-state">No users match these filters.</td></tr>
              </tbody>
            </table>
          </div>
          <footer class="table-footer">
            <span>Showing <strong>{{ filteredUsers.length }}</strong> of <strong>{{ users.length }}</strong></span>
          </footer>
        </div>
      </section>
    </template>

    <q-dialog v-model="inviteOpen">
      <q-card class="vrms-dialog-card invite-card">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">Add user</div>
            <div class="text-caption" style="opacity: 0.85">Choose what this person can access.</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form class="invite-form" @submit.prevent="submitInvite">
          <div class="invite-fields">
            <q-input v-model="inviteForm.name" outlined dense label="Full name *" :rules="[requiredRule]" />
            <q-input v-model="inviteForm.email" type="email" outlined dense label="Email *" :rules="[requiredRule]" />
          </div>
          <p class="invite-help">Choose the pages and level of access for this account.</p>
          <div class="invite-notice" role="note">
            Email invitations are not configured. This creates a pending account; open Edit details and reset its password before sharing sign-in instructions.
          </div>

          <div class="invite-permissions">
            <template v-for="page in PERMISSION_PAGES" :key="page.key">
              <div v-if="page.key === 'au'" class="invite-section-label">
                <q-icon name="settings" />
                <span>SETTINGS</span>
              </div>
              <div class="invite-permission-row">
                <div class="invite-page-label">
                  <q-icon :name="page.icon" />
                  <span>
                    <strong>{{ page.label }}</strong>
                    <small>{{ page.scoped ? 'Per program' : 'Whole system' }}</small>
                  </span>
                </div>
                <select
                  v-model="inviteAccess[page.key]"
                  :aria-label="`${page.label} access`"
                  @change="setInviteAccess(page.key, inviteAccess[page.key])"
                >
                  <option value="none">No access</option>
                  <option value="view">View only</option>
                  <option value="manage">Can edit &amp; manage</option>
                </select>
                <div v-if="page.scoped && inviteAccess[page.key] !== 'none'" class="invite-programs">
                  <q-checkbox
                    v-for="program in PROGRAM_OPTIONS"
                    :key="program.value"
                    dense
                    :label="program.label"
                    :model-value="invitePrograms[page.key].includes(program.value)"
                    @update:model-value="toggleInviteProgram(page.key, program.value, $event)"
                  />
                </div>
              </div>
            </template>
          </div>

          <footer class="invite-footer">
            <span>{{ hasInviteAccess ? 'Pending account · no email will be sent' : 'Select at least one page' }}</span>
            <div class="invite-footer-actions">
              <q-btn flat no-caps label="Cancel" v-close-popup />
              <q-btn
                unelevated
                color="primary"
                no-caps
                type="submit"
                label="Add user"
                :loading="saving"
                :disable="!hasInviteAccess"
              />
            </div>
          </footer>
        </q-form>
      </q-card>
    </q-dialog>

    <q-dialog v-model="editOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Edit user details</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveEdit">
          <q-card-section class="q-gutter-y-sm">
            <q-input v-model="editForm.name" outlined dense label="Full name *" :rules="[requiredRule]" />
            <q-input v-model="editForm.email" type="email" outlined dense label="Email *" :rules="[requiredRule]" />
          </q-card-section>
          <q-card-actions align="between" class="q-pa-md">
            <q-btn
              v-if="canDisable"
              flat
              no-caps
              color="primary"
              label="Reset password"
              @click="openPasswordResetForActiveUser"
            />
            <div class="row q-gutter-xs">
              <q-btn flat no-caps label="Cancel" v-close-popup />
              <q-btn unelevated color="primary" no-caps type="submit" label="Save" :loading="saving" />
            </div>
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <q-dialog v-model="permsOpen">
      <q-card v-if="activeUser" class="vrms-dialog-card permission-card">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">Manage access</div>
            <div class="text-caption" style="opacity: 0.85">{{ activeUser.name }} · {{ activeUser.email }}</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="permission-body">
          <q-select
          v-model="permRole"
          outlined
          dense
          emit-value
          map-options
          label="Role preset"
          :options="roleOptions"
          @update:model-value="applyRolePreset"
          />
          <q-list bordered separator class="rounded-borders permission-list">
          <q-item v-for="page in PERMISSION_PAGES" :key="page.key" class="permission-row">
            <q-item-section>
              <q-item-label class="text-weight-bold">{{ page.label }}</q-item-label>
                <div v-if="page.scoped" class="row q-gutter-xs q-mt-xs">
                  <q-checkbox
                    v-for="program in ['vac', 'liv', 'cas']"
                    :key="program"
                    dense
                    :label="program.toUpperCase()"
                    :model-value="permDraft[page.key]?.pr?.includes(program)"
                    @update:model-value="value => togglePermArray(page.key, 'pr', program, value)"
                  />
                </div>
                <div v-if="page.actions.length" class="row q-gutter-xs q-mt-xs">
                  <q-checkbox
                    v-for="action in page.actions"
                    :key="action"
                    dense
                    :label="action"
                    :model-value="permDraft[page.key]?.ac?.includes(action)"
                    @update:model-value="value => togglePermArray(page.key, 'ac', action, value)"
                  />
                </div>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat no-caps label="Cancel" v-close-popup />
          <q-btn unelevated color="primary" no-caps label="Save access" :loading="saving" @click="savePerms" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="resetOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Reset a password</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitPasswordReset">
          <q-card-section class="q-gutter-y-sm">
            <q-select
              v-model="resetUserId"
              outlined
              dense
              emit-value
              map-options
              label="User account *"
              :options="userOptions"
              :rules="[requiredRule]"
            />
            <q-input
              v-model="passwordForm.password"
              type="password"
              outlined
              dense
              label="New password *"
              autocomplete="new-password"
              :rules="[value => value.length >= 8 || 'Use at least 8 characters']"
            />
            <q-input
              v-model="passwordForm.password_confirmation"
              type="password"
              outlined
              dense
              label="Confirm new password *"
              autocomplete="new-password"
              :rules="[value => value === passwordForm.password || 'Passwords do not match']"
            />
            <p class="dialog-note">The new password is saved securely. Share it with the user through a separate trusted channel.</p>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Reset password" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

  </main>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { usersApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const loading = ref(false)
const saving = ref(false)
const users = ref([])
const error = ref('')

const inviteOpen = ref(false)
const editOpen = ref(false)
const permsOpen = ref(false)
const resetOpen = ref(false)
const activeUser = ref(null)
const resetUserId = ref(null)
const permRole = ref('cus')
const permDraft = ref({})
const filterOpen = ref(false)

const canView = computed(() => auth.can('us', 'view'))
const canInvite = computed(() => auth.can('us', 'inv'))
const canManageRoles = computed(() => auth.can('us', 'role'))
const canDisable = computed(() => auth.can('us', 'off'))
const filters = reactive({ q: '', role: 'all', status: 'all' })
const inviteForm = reactive({ name: '', email: '' })
const editForm = reactive({ name: '', email: '' })
const passwordForm = reactive({ password: '', password_confirmation: '' })
const PROGRAM_OPTIONS = [
  { label: 'VAC', value: 'vac' },
  { label: 'LIV', value: 'liv' },
  { label: 'CAS', value: 'cas' },
]

const roleOptions = [
  { label: 'Head admin', value: 'head' },
  { label: 'Vaccination admin', value: 'vac' },
  { label: 'Livestock admin', value: 'liv' },
  { label: 'Castration admin', value: 'cas' },
  { label: 'Custom role', value: 'cus' },
]

const PERMISSION_PAGES = [
  { key: 'dash', label: 'Dashboard', icon: 'grid_view', scoped: true, actions: [] },
  { key: 'map', label: 'Heat Map', icon: 'local_fire_department', scoped: false, actions: ['view', 'rep', 'print'] },
  { key: 'inc', label: 'Incidents', icon: 'warning_amber', scoped: false, actions: ['view', 'add', 'handle', 'ban', 'del', 'print'] },
  { key: 'bk', label: 'Bookings', icon: 'event_available', scoped: true, actions: ['view', 'act', 'new', 'done', 'verify', 'sched'] },
  { key: 'ev', label: 'Events', icon: 'calendar_month', scoped: true, actions: ['view', 'reg', 'verify', 'edit', 'ctl'] },
  { key: 'st', label: 'Stocks', icon: 'inventory_2', scoped: true, actions: ['view', 'adj', 'req', 'disp', 'exp'] },
  { key: 'rec', label: 'Client Records', icon: 'folder_open', scoped: true, actions: ['view', 'add', 'edit', 'del', 'appr'] },
  { key: 'rp', label: 'Reports', icon: 'description', scoped: true, actions: ['view', 'exp', 'edit', 'del'] },
  { key: 'au', label: 'Audit Log', icon: 'receipt_long', scoped: false, actions: ['view', 'exp'] },
  { key: 'us', label: 'User Management', icon: 'group', scoped: false, actions: ['view', 'inv', 'role', 'off'] },
]

const inviteAccess = reactive(Object.fromEntries(PERMISSION_PAGES.map(page => [page.key, 'none'])))
const invitePrograms = reactive(Object.fromEntries(
  PERMISSION_PAGES.filter(page => page.scoped).map(page => [page.key, []]),
))
const requiredRule = value => Boolean(value) || 'Required'

const filteredUsers = computed(() => {
  const query = filters.q.trim().toLowerCase()
  return users.value.filter((user) => {
    const matchesText = !query || `${user.name} ${user.email}`.toLowerCase().includes(query)
    const roleGroup = user.role === 'head' ? 'admin' : 'worker'
    const matchesRole = filters.role === 'all' || roleGroup === filters.role
    const matchesStatus = filters.status === 'all' || user.status === filters.status
    return matchesText && matchesRole && matchesStatus
  })
})

const userCounts = computed(() => ({
  total: users.value.length,
  active: users.value.filter(user => user.status === 'active').length,
  pending: users.value.filter(user => user.status === 'pending').length,
  disabled: users.value.filter(user => user.status === 'disabled').length,
}))

const activeFilterCount = computed(() => [
  filters.role !== 'all',
  filters.status !== 'all',
].filter(Boolean).length)
const hasInviteAccess = computed(() => PERMISSION_PAGES.some((page) => {
  const hasPageAccess = inviteAccess[page.key] !== 'none'
  return hasPageAccess && (!page.scoped || invitePrograms[page.key].length > 0)
}))

const userOptions = computed(() => users.value.map(user => ({
  label: `${user.name} · ${user.email}`,
  value: user.id,
})))

async function load() {
  if (!canView.value) return
  loading.value = true
  error.value = ''
  try {
    const response = await usersApi.list()
    users.value = response.data
  } catch (err) {
    error.value = err.response?.data?.message || 'Could not load users. Please try again.'
    ui.toast(error.value, 'negative')
  } finally {
    loading.value = false
  }
}

function statusLabel(status) {
  if (status === 'disabled') return 'Disabled'
  return status === 'pending' ? 'Pending invite' : 'Active'
}

function statusClass(status) {
  if (status === 'disabled') return 'status-pill--inactive'
  return status === 'pending' ? 'status-pill--pending' : 'status-pill--active'
}

function isCurrentUser(user) {
  return String(user.id) === String(auth.user?.id)
}

function canManageUser(user) {
  return !isCurrentUser(user) && (canInvite.value || canManageRoles.value || canDisable.value)
}

function accessSummary(user) {
  if (user.status === 'pending') {
    return { primary: 'Set after they accept', secondary: '' }
  }
  if (user.role === 'head') {
    return { primary: 'Full access', secondary: 'All programs' }
  }

  const permissions = Object.values(user.permissions || {})
  const programs = new Set()
  let canManage = false
  for (const permission of permissions) {
    if (!permission || typeof permission !== 'object') continue
    for (const program of Array.isArray(permission.pr) ? permission.pr : []) programs.add(program)
    if ((Array.isArray(permission.ac) ? permission.ac : []).some(action => !['view', 'print', 'exp'].includes(action))) {
      canManage = true
    }
  }
  const programLabels = { vac: 'Vaccination', liv: 'Livestock', cas: 'Castration' }
  const scope = [...programs].map(program => programLabels[program] || program).join(', ')

  return {
    primary: canManage ? 'Can edit & manage' : 'View access',
    secondary: scope || 'No programs assigned',
  }
}

function clearFilters() {
  filters.q = ''
  filters.role = 'all'
  filters.status = 'all'
  filterOpen.value = false
}

function openInvite() {
  Object.assign(inviteForm, { name: '', email: '' })
  PERMISSION_PAGES.forEach((page) => {
    inviteAccess[page.key] = 'none'
    if (page.scoped) invitePrograms[page.key] = []
  })
  inviteOpen.value = true
}

async function submitInvite() {
  saving.value = true
  try {
    const permissions = Object.fromEntries(PERMISSION_PAGES.map(page => [
      page.key,
      {
        pr: page.scoped && inviteAccess[page.key] !== 'none' ? [...invitePrograms[page.key]] : [],
        ac: inviteAccess[page.key] === 'manage'
          ? [...page.actions]
          : inviteAccess[page.key] === 'view' && page.actions.includes('view')
            ? ['view']
            : [],
      },
    ]))
    const payload = { ...inviteForm, role: 'cus', permissions }
    await usersApi.create(payload)
    inviteOpen.value = false
    ui.toast(`Pending account added: ${inviteForm.email}. No invitation email was sent.`)
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not add user.', 'negative')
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
  if (!activeUser.value) return
  saving.value = true
  try {
    await usersApi.update(activeUser.value.id, editForm)
    editOpen.value = false
    ui.toast('User details updated.')
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not update user details.', 'negative')
  } finally {
    saving.value = false
  }
}

async function removeUser(user = activeUser.value) {
  if (!user || !window.confirm(`Remove ${user.name}? This cannot be undone.`)) return
  saving.value = true
  try {
    await usersApi.remove(user.id)
    editOpen.value = false
    activeUser.value = null
    ui.toast('User removed.')
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not remove user.', 'negative')
  } finally {
    saving.value = false
  }
}

function openPerms(user) {
  activeUser.value = user
  permRole.value = user.role
  const permissions = user.permissions || {}
  permDraft.value = {}
  PERMISSION_PAGES.forEach((page) => {
    const entry = permissions[page.key] || {}
    permDraft.value[page.key] = {
      pr: Array.isArray(entry.pr) ? [...entry.pr] : [],
      ac: Array.isArray(entry.ac) ? [...entry.ac] : [],
    }
  })
  permsOpen.value = true
}

function emptyPermissionDraft() {
  return Object.fromEntries(PERMISSION_PAGES.map(page => [page.key, { pr: [], ac: [] }]))
}

function permissionsForRole(role) {
  const draft = emptyPermissionDraft()
  if (role === 'cus') {
    draft.map.ac = ['view']
    draft.inc.ac = ['view']
    return draft
  }
  if (role === 'head') {
    PERMISSION_PAGES.forEach((page) => {
      draft[page.key] = {
        pr: page.scoped ? PROGRAM_OPTIONS.map(program => program.value) : [],
        ac: [...page.actions],
      }
    })
    return draft
  }
  if (['vac', 'liv', 'cas'].includes(role)) {
    const scopedActions = {
      bk: ['view', 'act', 'new', 'done', 'verify'],
      ev: ['view', 'reg', 'verify', 'edit'],
      st: ['view', 'adj', 'req', 'exp'],
      rec: ['view', 'add', 'edit', 'appr'],
      rp: ['view', 'exp', 'edit'],
    }
    draft.dash.pr = [role]
    PERMISSION_PAGES.forEach((page) => {
      if (!page.scoped && ['map', 'inc'].includes(page.key)) {
        draft[page.key].ac = page.key === 'map'
          ? ['view', 'print']
          : ['view', 'add', 'handle', 'print']
      } else if (page.scoped && page.key !== 'dash') {
        draft[page.key].pr = [role]
        draft[page.key].ac = [...(scopedActions[page.key] || [])]
      }
    })
  }
  return draft
}

function applyRolePreset(role) {
  permDraft.value = permissionsForRole(role)
}

function setInviteAccess(pageKey, level) {
  const page = PERMISSION_PAGES.find(item => item.key === pageKey)
  if (page?.scoped && level !== 'none' && invitePrograms[pageKey].length === 0) {
    invitePrograms[pageKey] = PROGRAM_OPTIONS.map(program => program.value)
  }
  if (level === 'none' && page?.scoped) invitePrograms[pageKey] = []
}

function toggleInviteProgram(pageKey, program, checked) {
  const current = invitePrograms[pageKey]
  if (checked && !current.includes(program)) current.push(program)
  if (!checked) invitePrograms[pageKey] = current.filter(item => item !== program)
}

function togglePermArray(pageKey, bucket, value, checked) {
  const items = permDraft.value[pageKey][bucket]
  if (checked && !items.includes(value)) items.push(value)
  if (!checked) permDraft.value[pageKey][bucket] = items.filter(item => item !== value)
}

async function savePerms() {
  if (!activeUser.value) return
  saving.value = true
  try {
    await usersApi.updatePermissions(activeUser.value.id, {
      role: permRole.value,
      permissions: permDraft.value,
    })
    permsOpen.value = false
    ui.toast(`Access saved for ${activeUser.value.name}.`)
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not save access settings.', 'negative')
  } finally {
    saving.value = false
  }
}

async function toggleStatus(user) {
  const nextStatus = user.status === 'disabled' ? 'active' : 'disabled'
  saving.value = true
  try {
    await usersApi.updateStatus(user.id, nextStatus)
    ui.toast(`${user.name} marked ${statusLabel(nextStatus).toLowerCase()}.`)
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not update account status.', 'negative')
  } finally {
    saving.value = false
  }
}

function openResetPassword(user = null) {
  resetUserId.value = user?.id ?? null
  passwordForm.password = ''
  passwordForm.password_confirmation = ''
  resetOpen.value = true
}

function openPasswordResetForActiveUser() {
  const user = activeUser.value
  if (!user) return
  editOpen.value = false
  openResetPassword(user)
}

async function submitPasswordReset() {
  if (!resetUserId.value) return
  saving.value = true
  try {
    await usersApi.resetPassword(resetUserId.value, passwordForm)
    resetOpen.value = false
    ui.toast('Password reset. Share it with the user through a trusted channel.')
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not reset the password.', 'negative')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.users-page {
  max-width: 1480px;
  margin: 0 auto;
  padding: 22px 26px 34px;
  color: #1f2a24;
}

.page-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}

.heading-mark {
  width: 42px;
  height: 5px;
  margin: 0 0 14px;
  border-radius: 99px;
  background: #8b3cf6;
}

.page-heading h1 {
  margin: 0;
  color: #126b38;
  font: 700 34px/1.1 'Poppins', 'Inter', system-ui, sans-serif;
  letter-spacing: -0.025em;
}

.page-heading p {
  margin: 8px 0 0;
  color: #52615a;
  font-size: 15px;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 22px;
}

.metric-card,
.panel {
  background: #fff;
  border: 1px solid #e8eee9;
  border-radius: 18px;
  box-shadow: 0 8px 24px rgba(17, 74, 39, 0.06);
}

.metric-card {
  display: flex;
  min-height: 100px;
  align-items: center;
  gap: 16px;
  padding: 18px 20px;
}

.metric-icon {
  display: grid;
  width: 58px;
  height: 58px;
  flex: 0 0 58px;
  place-items: center;
  border-radius: 15px;
  background: #e0f3e7;
  color: #19824b;
}

.metric-icon svg,
.quick-button svg,
.search-box svg {
  width: 24px;
  height: 24px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.8;
}

.metric-copy {
  display: grid;
  gap: 5px;
  min-width: 0;
}

.metric-copy span {
  color: #52615a;
  font-size: 15px;
}

.metric-copy strong {
  color: #17241d;
  font-size: 25px;
  line-height: 1;
}

.content-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  align-items: start;
  gap: 18px;
}

.panel {
  overflow: hidden;
}

.panel-heading {
  display: flex;
  min-height: 62px;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 14px 20px;
  border-bottom: 1px solid #e7ece8;
}

.panel-heading h2 {
  flex: none;
  margin: 0;
  color: #17241d;
  font-size: 17px;
  font-weight: 700;
}

.table-filters {
  display: flex;
  min-width: 0;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
}

.search-box {
  display: flex;
  width: min(230px, 100%);
  align-items: center;
  gap: 7px;
  border: 1px solid #e0e8e2;
  border-radius: 9px;
  padding: 0 8px;
  color: #78847d;
}

.search-box svg {
  width: 17px;
  height: 17px;
  flex: none;
}

.search-box input {
  width: 100%;
  min-width: 80px;
  height: 34px;
  border: 0;
  outline: 0;
  background: transparent;
  color: #1f2a24;
  font: inherit;
  font-size: 11px;
}

.table-filters select {
  height: 36px;
  max-width: 110px;
  border: 1px solid #e0e8e2;
  border-radius: 9px;
  padding: 0 8px;
  background: #fff;
  color: #52615a;
  font: inherit;
  font-size: 11px;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

th {
  padding: 13px 15px;
  background: #f5f8f6;
  color: #6b7971;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  white-space: nowrap;
}

td {
  height: 58px;
  padding: 10px 15px;
  border-top: 1px solid #e9eeea;
  color: #46564c;
  font-size: 12.5px;
}

.name-cell {
  min-width: 155px;
}

.name-cell strong,
.name-cell small {
  display: block;
}

.name-cell strong {
  color: #26372d;
  font-weight: 600;
}

.name-cell small {
  margin-top: 2px;
  color: #839087;
  font-size: 10px;
}

.email-cell {
  min-width: 190px;
}

.last-active {
  min-width: 112px;
  white-space: nowrap;
}

.status-actions {
  display: flex;
  align-items: center;
  gap: 5px;
}

.status-pill {
  display: inline-flex;
  min-width: 68px;
  justify-content: center;
  border-radius: 99px;
  padding: 4px 10px;
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
}

.status-pill--active {
  background: #dcfce7;
  color: #166534;
}

.status-pill--pending {
  background: #fef3c7;
  color: #92400e;
}

.status-pill--inactive {
  background: #e7e9e8;
  color: #536159;
}

.empty-state {
  height: 100px;
  color: #758179;
  text-align: center;
}

.table-footer {
  padding: 11px 16px;
  border-top: 1px solid #e9eeea;
  color: #748078;
  font-size: 11px;
}

.quick-actions {
  display: grid;
  gap: 12px;
  padding: 16px;
}

.quick-button {
  display: flex;
  width: 100%;
  min-height: 52px;
  align-items: center;
  gap: 12px;
  border: 1px solid #dfe8e1;
  border-radius: 12px;
  padding: 10px 14px;
  background: #fff;
  color: #17241d;
  font: inherit;
  font-size: 13px;
  font-weight: 700;
  text-align: left;
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.quick-button:hover {
  border-color: #b8d7c2;
  background: #f6fbf7;
}

.quick-button svg {
  width: 20px;
  height: 20px;
  flex: none;
  color: #34443a;
}

.quick-note,
.dialog-note {
  margin: 0;
  color: #6b7971;
  font-size: 11px;
  line-height: 1.5;
}

.page-error {
  margin: 12px 18px;
  border-radius: 8px;
  padding: 9px 12px;
  background: #fff0ef;
  color: #9c2a22;
  font-size: 12px;
}

.invite-card {
  display: flex;
  width: min(700px, 96vw) !important;
  max-height: 92vh;
  flex-direction: column;
}

.invite-card > .vrms-dialog-head {
  flex: none;
}

.invite-form {
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
}

.invite-fields {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  padding: 14px 20px 4px;
}

.invite-help {
  margin: 4px 20px 10px;
  color: #64736a;
  font-size: 11px;
}

.invite-notice {
  margin: 0 20px 10px;
  border: 1px solid #f0dfb8;
  border-radius: 7px;
  padding: 8px 10px;
  background: #fffaf0;
  color: #755c25;
  font-size: 10px;
  line-height: 1.45;
}

.invite-permissions {
  min-height: 0;
  overflow-y: auto;
  margin: 0 20px;
  border: 1px solid #e4ebe6;
  border-radius: 9px;
}

.invite-section-label {
  display: flex;
  height: 31px;
  align-items: center;
  gap: 7px;
  border-top: 1px solid #e5ece7;
  padding: 0 12px;
  background: #f3f7f4;
  color: #66766b;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 0.06em;
}

.invite-permission-row {
  display: grid;
  grid-template-columns: minmax(150px, 1fr) minmax(170px, 250px);
  align-items: center;
  gap: 6px 12px;
  min-height: 54px;
  border-bottom: 1px solid #edf1ee;
  padding: 7px 12px;
}

.invite-permission-row:last-child {
  border-bottom: 0;
}

.invite-page-label {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 10px;
  color: #52635a;
}

.invite-page-label > .q-icon {
  color: #91a096;
  font-size: 17px;
}

.invite-page-label span,
.invite-page-label strong,
.invite-page-label small {
  display: block;
}

.invite-page-label strong {
  color: #34463a;
  font-size: 10px;
  font-weight: 600;
}

.invite-page-label small {
  margin-top: 2px;
  color: #89958d;
  font-size: 9px;
}

.invite-permission-row > select {
  width: 100%;
  height: 34px;
  border: 1px solid #dce5df;
  border-radius: 7px;
  padding: 0 9px;
  background: #fff;
  color: #405246;
  font: inherit;
  font-size: 10px;
}

.invite-programs {
  display: flex;
  grid-column: 2;
  flex-wrap: wrap;
  gap: 0 8px;
}

.invite-programs :deep(.q-checkbox) {
  font-size: 10px;
}

.invite-footer {
  display: flex;
  min-height: 58px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex: none;
  padding: 8px 20px 10px;
  color: #718077;
  font-size: 10px;
}

.invite-footer-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.permission-card {
  display: flex;
  width: min(624px, 96vw) !important;
  max-height: 92vh;
  flex-direction: column;
}

.permission-card > .vrms-dialog-head,
.permission-card > .q-card__actions {
  flex: none;
}

.permission-body {
  display: grid;
  min-height: 0;
  flex: 1;
  gap: 12px;
  overflow-y: auto;
}

.permission-list {
  flex: none;
}

.permission-list :deep(.q-item) {
  min-height: 69px;
  padding: 8px 14px;
}

.permission-list :deep(.q-item__label) {
  margin-bottom: 4px;
  color: #34463a;
  font-size: 12px;
}

.permission-list :deep(.q-checkbox) {
  min-height: 26px;
  color: #435449;
  font-size: 11px;
}

.permission-list :deep(.q-checkbox__inner--truthy) {
  color: #176b3e;
}

.permission-card > .q-card__actions {
  border-top: 1px solid #e8eee9;
  padding: 10px 16px;
  background: #fff;
}

@media (max-width: 700px) {
  .users-summary {
    flex-basis: 100%;
  }

  .toolbar {
    flex-wrap: wrap;
  }

  .search-box {
    width: auto;
    flex: 1;
  }

  .invite-fields {
    grid-template-columns: 1fr;
    gap: 2px;
  }

  .invite-permission-row {
    grid-template-columns: minmax(100px, 1fr) minmax(140px, 1.15fr);
  }

  .invite-programs {
    grid-column: 1 / -1;
  }

  .invite-footer {
    align-items: flex-start;
    flex-direction: column;
  }
}

.permission-body {
  max-height: 68vh;
  gap: 14px;
}

@media (max-width: 1100px) {
  .content-grid {
    grid-template-columns: minmax(0, 1fr) 260px;
  }

  .metric-card {
    gap: 11px;
    padding: 16px;
  }
}

@media (max-width: 900px) {
  .users-page {
    padding: 18px;
  }

  .content-grid {
    grid-template-columns: 1fr;
  }

  .table-filters {
    flex: 1;
  }
}

@media (max-width: 700px) {
  .metric-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .panel-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .table-filters {
    width: 100%;
    flex-wrap: wrap;
    justify-content: flex-start;
  }

  .search-box {
    flex: 1 1 180px;
  }

  .table-filters select {
    flex: 1;
    max-width: none;
  }
}

@media (max-width: 560px) {
  .users-page {
    padding: 14px;
  }

  .page-heading h1 {
    font-size: 28px;
  }

  .page-heading p {
    font-size: 13px;
  }

  .metric-card {
    min-height: 88px;
    gap: 10px;
    padding: 12px;
  }

  .metric-icon {
    width: 44px;
    height: 44px;
    flex-basis: 44px;
    border-radius: 12px;
  }

  .metric-icon svg {
    width: 20px;
    height: 20px;
  }

  .metric-copy span {
    font-size: 12px;
  }

  .metric-copy strong {
    font-size: 20px;
  }
}
</style>

<style scoped>
.users-page {
  max-width: 1480px;
  padding: 0;
  color: #26352b;
}

.page-heading {
  align-items: flex-end;
  margin-bottom: 18px;
}

.heading-mark {
  width: 31px;
  height: 4px;
  margin-bottom: 12px;
}

.page-heading h1 {
  font-size: 31px;
}

.page-heading p {
  margin-top: 7px;
  font-size: 13px;
}

.add-user-button {
  display: inline-flex;
  min-height: 36px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border: 1px solid #187044;
  border-radius: 7px;
  padding: 0 13px;
  background: #187044;
  color: #fff;
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}

.add-user-button:hover {
  background: #115c37;
}

.add-user-button svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-width: 2;
}

.users-summary {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 7px;
  margin-bottom: 0;
  color: #758179;
  font-size: 10px;
}

.users-summary strong {
  color: #405246;
  font-weight: 700;
}

.user-content {
  width: 100%;
}

.toolbar {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
}

.search-box {
  width: min(220px, 30vw);
  min-width: 0;
  height: 38px;
  flex: 0 1 220px;
  align-items: center;
  gap: 9px;
  border: 1px solid #d9e3dc;
  border-radius: 7px;
  padding: 0 11px;
  background: #fff;
}

.search-box svg {
  width: 17px;
  height: 17px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-width: 1.8;
}

.search-box input {
  width: 100%;
  min-width: 0;
  height: 100%;
  font-size: 11px;
}

.filter-wrap {
  position: relative;
}

.filter-button {
  display: inline-flex;
  width: 108px;
  flex: none;
  min-height: 38px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border: 1px solid #d6e1d9;
  border-radius: 7px;
  padding: 0 10px;
  background: #fff;
  color: #304337;
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}

.filter-button > svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.8;
}

.filter-button .chevron {
  width: 12px;
  height: 12px;
  margin-left: auto;
}

.filter-count {
  display: inline-grid;
  width: 17px;
  height: 17px;
  place-items: center;
  border-radius: 50%;
  background: #e5f1e9;
  color: #176b3e;
  font-size: 10px;
}

.filter-popover {
  position: absolute;
  z-index: 5;
  top: calc(100% + 7px);
  right: 0;
  display: grid;
  width: min(280px, calc(100vw - 36px));
  gap: 12px;
  border: 1px solid #dce5df;
  border-radius: 10px;
  padding: 14px;
  background: #fff;
  box-shadow: 0 12px 30px rgba(28, 52, 37, 0.15);
}

.filter-popover-heading,
.filter-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.filter-popover-heading {
  color: #26352b;
  font-size: 12px;
}

.filter-popover-heading button {
  border: 0;
  background: transparent;
  color: #6c7971;
  font-size: 19px;
  line-height: 1;
  cursor: pointer;
}

.filter-field {
  display: grid;
  gap: 5px;
  color: #67756c;
  font-size: 10px;
  font-weight: 600;
}

.filter-field select {
  width: 100%;
  height: 34px;
  border: 1px solid #d9e3dc;
  border-radius: 6px;
  padding: 0 8px;
  background: #fff;
  color: #26352b;
  font: inherit;
  font-size: 11px;
}

.clear-action {
  border: 0;
  padding: 0;
  background: transparent;
  color: #59695f;
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.done-button {
  min-height: 30px;
  border: 1px solid #187044;
  border-radius: 6px;
  padding: 0 11px;
  background: #187044;
  color: #fff;
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.table-wrap {
  overflow: hidden;
  border: 1px solid #dce6df;
  border-radius: 9px;
  background: #fff;
}

.table-wrap th {
  height: 38px;
  padding: 0 14px;
  background: #e4f1e8;
  color: #4a5b50;
  font-size: 9px;
  letter-spacing: 0.045em;
}

.table-wrap td {
  height: 54px;
  padding: 9px 14px;
  border-top-color: #edf1ee;
  color: #526057;
  font-size: 10px;
}

.table-wrap tbody tr:hover {
  background: #fbfdfb;
}

.name-cell {
  min-width: 160px;
  white-space: nowrap;
}

.name-cell strong {
  display: inline;
  color: #304237;
  font-size: 11px;
  font-weight: 600;
}

.you-badge {
  display: inline-flex;
  margin-left: 6px;
  border-radius: 20px;
  padding: 2px 6px;
  background: #e5f3e9;
  color: #187044;
  font-size: 9px;
  font-weight: 700;
  vertical-align: 1px;
}

.email-cell {
  min-width: 195px;
  color: #68766d;
}

.access-cell {
  position: relative;
  min-width: 185px;
  padding-left: 27px !important;
}

.access-cell strong,
.access-cell small {
  display: block;
}

.access-cell strong {
  color: #3a4b40;
  font-size: 10px;
  font-weight: 600;
}

.access-dot {
  position: absolute;
  top: 17px;
  left: 14px;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #238a4b;
}

.access-dot--disabled {
  background: #929e96;
}

.access-cell small {
  margin-top: 3px;
  color: #7a877f;
  font-size: 9px;
}

.status-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #526057;
  font-size: 10px;
  white-space: nowrap;
}

.status-dot {
  width: 7px;
  height: 7px;
  flex: none;
  border-radius: 50%;
  background: #2f9d5d;
}

.status-pill--pending .status-dot {
  background: #d5921e;
}

.status-pill--inactive .status-dot {
  background: #8a9690;
}

.manage-cell {
  min-width: 115px;
  text-align: right;
}

.manage-button {
  min-height: 30px;
  border-color: #d6e1d9;
  border-radius: 6px;
  color: #34473a;
  font-size: 10px;
}

.manage-button :deep(.q-btn__content) {
  gap: 3px;
}

.user-actions-menu {
  min-width: 210px;
}

.user-actions-menu :deep(.q-item) {
  min-height: 36px;
  padding: 7px 14px;
  color: #26352b;
  font-size: 13px;
}

.user-actions-menu :deep(.q-item:hover) {
  background: #f3f7f4;
}

.user-actions-menu :deep(.q-item .text-negative) {
  color: #d33b34 !important;
}

.manage-placeholder {
  color: #9aa59e;
  font-size: 10px;
}

.user-row--disabled {
  opacity: 0.68;
}

.table-footer {
  display: flex;
  justify-content: flex-end;
  padding: 10px 14px;
  color: #77837b;
  font-size: 10px;
}

.table-footer strong {
  color: #405246;
}

.page-error {
  margin: 10px 0;
  border-radius: 7px;
  padding: 9px 11px;
  font-size: 11px;
}

@media (max-width: 700px) {
  .page-heading {
    align-items: flex-start;
  }

  .page-heading h1 {
    font-size: 28px;
  }

  .page-heading p {
    font-size: 12px;
  }

  .table-wrap {
    overflow: visible;
  }
}
</style>
