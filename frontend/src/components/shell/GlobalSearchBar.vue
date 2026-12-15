<template>
  <div class="vrms-global-search relative-position">
    <q-input
      v-model="query"
      dense
      outlined
      clearable
      debounce="220"
      :placeholder="$t('common.globalSearchPlaceholder')"
      class="vrms-search-input"
      @update:model-value="runSearch"
      @focus="open = results.length > 0"
      @keydown.escape="closeMenu"
    >
      <template #prepend>
        <q-icon name="search" size="18px" />
      </template>
    </q-input>

    <q-menu
      v-model="open"
      no-focus
      fit
      anchor="bottom left"
      self="top left"
      :offset="[0, 6]"
    >
      <q-list style="min-width: 320px; max-width: 440px; max-height: 360px">
        <q-item v-if="loading" dense>
          <q-item-section avatar>
            <q-spinner size="18px" color="primary" />
          </q-item-section>
          <q-item-section>{{ $t('common.loading') }}</q-item-section>
        </q-item>
        <template v-else-if="results.length">
          <q-item
            v-for="item in results"
            :key="item.id"
            clickable
            v-close-popup
            @click="goTo(item)"
          >
            <q-item-section avatar>
              <q-badge color="primary" outline :label="item.group" />
            </q-item-section>
            <q-item-section>
              <q-item-label class="text-weight-medium">
                {{ item.title }}
              </q-item-label>
              <q-item-label caption>{{ item.subtitle }}</q-item-label>
            </q-item-section>
          </q-item>
        </template>
        <q-item v-else dense>
          <q-item-section class="text-caption vrms-muted">
            {{ $t('common.noData') }}
          </q-item-section>
        </q-item>
      </q-list>
    </q-menu>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()
const query = ref('')
const results = ref([])
const loading = ref(false)
const open = ref(false)

async function runSearch(val) {
  const trimmed = String(val || '').trim()
  if (!trimmed) {
    results.value = []
    open.value = false
    return
  }
  loading.value = true
  open.value = true
  try {
    const { data } = await api.get('/search', { params: { q: trimmed } })
    results.value = data?.data || []
  } catch {
    results.value = []
  } finally {
    loading.value = false
  }
}

function goTo(item) {
  open.value = false
  query.value = ''
  router.push(item.to)
}

function closeMenu() {
  open.value = false
}
</script>

<style scoped lang="scss">
.vrms-global-search {
  width: 100%;
  max-width: 360px;
}
</style>
