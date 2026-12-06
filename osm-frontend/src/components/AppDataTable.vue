<script setup>
import { useAttrs } from 'vue'
import DataTable from 'primevue/datatable'

defineOptions({ inheritAttrs: false })
const attrs = useAttrs()
</script>

<template>
  <div class="w-full overflow-x-auto">
    <DataTable
      paginator
      scrollable
      :rows="10"
      :rowsPerPageOptions="[10, 25, 50, 100]"
      paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown"
      v-bind="attrs"
      :class="['app-data-table w-full min-w-[640px]', attrs.class]"
    >
      <template v-for="(_, name) in $slots" #[name]="slotProps">
        <slot :name="name" v-bind="slotProps || {}" />
      </template>
    </DataTable>
  </div>
</template>