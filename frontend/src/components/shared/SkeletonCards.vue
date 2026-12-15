<template>
  <div>
    <div class="row q-col-gutter-md q-mb-md">
      <div v-for="n in kpiCount" :key="n" class="col-12 col-sm-6 col-md-3">
        <div class="vrms-card q-pa-md">
          <q-skeleton type="text" width="55%" />
          <q-skeleton type="text" width="35%" class="q-mt-sm" height="28px" />
        </div>
      </div>
    </div>
    <div class="vrms-card q-pa-md">
      <q-skeleton type="rect" height="36px" class="q-mb-md" />
      <q-skeleton
        v-for="r in rows"
        :key="r"
        type="text"
        class="q-mb-sm"
        height="32px"
      />
    </div>
  </div>
</template>

<script setup>
defineProps({
  kpiCount: { type: Number, default: 4 },
  rows: { type: Number, default: 6 }
})
</script>
