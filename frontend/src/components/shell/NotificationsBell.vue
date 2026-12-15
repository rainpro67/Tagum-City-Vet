<template>
  <q-btn
    flat
    round
    dense
    icon="notifications"
    :aria-label="$t('common.notifications')"
    @click="loadAlerts"
  >
    <q-badge v-if="alerts.length" color="negative" floating rounded>
      {{ alerts.length > 99 ? '99+' : alerts.length }}
    </q-badge>

    <q-menu anchor="bottom right" self="top right" :offset="[0, 8]">
      <div style="width: 350px; max-width: 92vw">
        <div
          class="row items-center justify-between q-px-md q-py-sm bg-surface-alt"
        >
          <div class="text-subtitle2 text-weight-bold">
            {{ $t('common.notifications') }}
          </div>
          <q-btn
            flat
            dense
            round
            size="sm"
            icon="refresh"
            :loading="loading"
            @click="loadAlerts"
          />
        </div>
        <q-separator />
        <q-scroll-area style="height: 290px">
          <q-list v-if="alerts.length" separator>
            <q-item
              v-for="item in alerts"
              :key="item.id"
              clickable
              v-close-popup
              @click="openAlert(item)"
            >
              <q-item-section avatar>
                <q-icon
                  :name="iconFor(item.kind)"
                  :color="colorFor(item.severity)"
                />
              </q-item-section>
              <q-item-section>
                <q-item-label class="text-weight-medium text-body2">
                  {{ item.title }}
                </q-item-label>
                <q-item-label caption lines="2">
                  {{ item.detail }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
          <div v-else class="q-pa-lg text-center text-caption vrms-muted">
            No active alerts right now.
          </div>
        </q-scroll-area>
      </div>
    </q-menu>
  </q-btn>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()
const alerts = ref([])
const loading = ref(false)

function iconFor(kind) {
  if (kind === 'low_stock') return 'inventory_2'
  if (kind === 'expiring_lot') return 'event_busy'
  if (kind === 'new_incident') return 'warning_amber'
  return 'fact_check'
}

function colorFor(severity) {
  if (severity === 'negative') return 'negative'
  if (severity === 'warning') return 'warning'
  return 'info'
}

async function loadAlerts() {
  loading.value = true
  try {
    const { data } = await api.get('/notifications')
    alerts.value = data?.data || []
  } catch {
    alerts.value = []
  } finally {
    loading.value = false
  }
}

function openAlert(item) {
  if (item.to) router.push(item.to)
}

onMounted(loadAlerts)
</script>
