<template>
  <div class="vrms-card overflow-hidden">
    <q-table
      v-bind="$attrs"
      flat
      :rows="rows"
      :columns="columns"
      :row-key="rowKey"
      :loading="loading"
      :pagination="pagination"
      @update:pagination="$emit('update:pagination', $event)"
      @row-click="(evt, row, idx) => $emit('row-click', evt, row, idx)"
    >
      <template v-for="(_, name) in $slots" #[name]="slotProps">
        <slot :name="name" v-bind="slotProps || {}" />
      </template>

      <template v-if="!$slots['no-data']" #no-data>
        <div
          class="full-width text-center q-pa-xl"
          style="color: var(--vrms-muted)"
        >
          <q-icon
            name="search_off"
            size="36px"
            color="grey-5"
            class="q-mb-sm"
          />
          <div class="text-subtitle2 text-weight-bold">{{ emptyTitle }}</div>
          <div class="text-caption q-mt-xs">{{ emptyMessage }}</div>
        </div>
      </template>
    </q-table>
  </div>
</template>

<script setup>
defineOptions({ inheritAttrs: false })

defineProps({
  rows: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  rowKey: { type: [String, Function], default: 'id' },
  loading: { type: Boolean, default: false },
  pagination: { type: Object, default: () => ({ rowsPerPage: 10 }) },
  emptyTitle: { type: String, default: 'No matching records' },
  emptyMessage: {
    type: String,
    default: 'Try adjusting your search or clearing active filters.'
  }
})

defineEmits(['update:pagination', 'row-click'])
</script>
