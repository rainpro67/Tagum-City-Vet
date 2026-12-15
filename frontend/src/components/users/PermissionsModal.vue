<template>
  <AppModal
    :model-value="Boolean(user)"
    :title="user ? `Permissions · ${user.name}` : ''"
    :subtitle="user ? `${user.email}` : ''"
    max-width="760px"
    @update:model-value="
      v => {
        if (!v) emit('close')
      }
    "
  >
    <div v-if="user" class="q-gutter-md">
      <div class="row q-col-gutter-md">
        <div class="col-12 col-sm-6">
          <q-select

            use-input
            v-model="selectedRole"
            outlined
            dense
            emit-value
            map-options
            label="Base role template"
            :options="roleOptions"
            @update:model-value="applyRoleTemplate"
          />
        </div>
        <div class="col-12 col-sm-6">
          <div class="text-caption vrms-muted q-mb-xs">Allowed programs</div>
          <div class="row q-gutter-sm">
            <q-checkbox
              v-for="p in ['vaccination', 'livestock', 'castration']"
              :key="p"
              v-model="selectedPrograms"
              dense
              :val="p"
              :label="p.charAt(0).toUpperCase() + p.slice(1)"
            />
          </div>
        </div>
      </div>

      <div class="row items-center justify-between">
        <div class="text-subtitle2 text-weight-bold">
          Custom Permission Overrides ({{ selectedPerms.length }} enabled)
        </div>
        <q-btn
          flat
          dense
          no-caps
          color="primary"
          label="Reset to role defaults"
          @click="resetToRoleDefaults"
        />
      </div>

      <q-scroll-area
        style="height: 310px"
        class="bordered rounded-borders q-pa-sm"
      >
        <div class="row q-col-gutter-md">
          <div
            v-for="grp in permissionGroups"
            :key="grp.group"
            class="col-12 col-sm-6"
          >
            <div class="text-caption text-weight-bold text-primary q-mb-xs">
              {{ grp.group }}
            </div>
            <div class="column q-gutter-xs">
              <q-checkbox
                v-for="perm in grp.items"
                :key="perm"
                v-model="selectedPerms"
                dense
                :val="perm"
                :label="perm"
              />
            </div>
          </div>
        </div>
      </q-scroll-area>
    </div>

    <template #actions>
      <q-btn
        flat
        no-caps
        color="grey-7"
        label="Cancel"
        @click="emit('close')"
      />
      <q-btn
        color="primary"
        unelevated
        no-caps
        :loading="saving"
        label="Save permissions"
        @click="save"
      />
    </template>
  </AppModal>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AppModal from '@/components/shared/AppModal.vue'
import {
  ALL_PERMISSIONS,
  ROLE_DEFINITIONS,
  STAFF_ROLE_LIST
} from '@/auth/permissions'

const props = defineProps({
  user: { type: Object, default: null },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['close', 'save'])

const selectedRole = ref('')
const selectedPrograms = ref([])
const selectedPerms = ref([])
const useCustomOverride = ref(false)

const roleOptions = STAFF_ROLE_LIST.map(r => ({ label: r.label, value: r.id }))

const permissionGroups = computed(() => {
  const map = new Map()
  ALL_PERMISSIONS.forEach(p => {
    const prefix = p.split('.')[0].toUpperCase()
    if (!map.has(prefix)) map.set(prefix, [])
    map.get(prefix).push(p)
  })
  return [...map.entries()].map(([group, items]) => ({ group, items }))
})

watch(
  () => props.user,
  u => {
    if (!u) return
    selectedRole.value = u.role
    selectedPrograms.value = [
      ...(u.programs || ROLE_DEFINITIONS[u.role]?.programs || [])
    ]
    if (Array.isArray(u.customPermissions)) {
      selectedPerms.value = [...u.customPermissions]
      useCustomOverride.value = true
    } else {
      selectedPerms.value = [...(ROLE_DEFINITIONS[u.role]?.permissions || [])]
      useCustomOverride.value = false
    }
  },
  { immediate: true }
)

function applyRoleTemplate(roleId) {
  const def = ROLE_DEFINITIONS[roleId]
  if (!def) return
  selectedPrograms.value = [...def.programs]
  selectedPerms.value = [...def.permissions]
  useCustomOverride.value = false
}

function resetToRoleDefaults() {
  applyRoleTemplate(selectedRole.value)
}

function save() {
  const defaults = new Set(
    ROLE_DEFINITIONS[selectedRole.value]?.permissions || []
  )
  const current = new Set(selectedPerms.value)
  const isDifferent =
    defaults.size !== current.size || [...current].some(p => !defaults.has(p))

  emit('save', {
    role: selectedRole.value,
    programs: [...selectedPrograms.value],
    customPermissions: isDifferent ? [...selectedPerms.value] : null
  })
}
</script>
