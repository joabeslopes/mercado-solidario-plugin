<script setup>
import { defineEmits, defineProps, ref } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';

const props = defineProps({
  persons: {
    type: Array,
    required: true
  },
  actions: {
    type: Array,
    default: () => []
  },
  editable: {
    type: Boolean,
    default: false
  },
  statusOptions: {
    type: Array,
    default: () => []
  }
});
const emit = defineEmits(['action', 'save']);
const editingRows = ref([]);

function handleAction(action, person) {
  emit('action', { action, person });
}

function getStatusLabel(status) {
  const option = props.statusOptions.find(item => item.value === status);
  return option ? option.label : status;
}

function onRowEditSave(event) {
  emit('save', event.newData);
}
</script>

<template>
  <div class="fullWidth entityPersonTable">
    <DataTable
      :value="persons"
      editMode="row"
      v-model:editingRows="editingRows"
      @row-edit-save="onRowEditSave"
      dataKey="_rowKey"
      tableStyle="min-width: 55rem"
      scrollable
    >
      <Column
        v-if="editable"
        :rowEditor="true"
        header="Editar"
        style="width: 8%"
        bodyStyle="text-align:center"
        headerStyle="text-align:center"
      />

      <Column header="Ações" style="width: 15%">
        <template #body="slotProps">
          <div class="flex gapActions">
            <Button
              v-for="action in actions"
              :key="action.event"
              :icon="`pi pi-${action.icon}`"
              :severity="action.severity"
              text
              rounded
              @click="handleAction(action, slotProps.data)"
              :title="action.title"
            />
          </div>
        </template>
      </Column>

      <Column field="family_year" header="Ano" sortable />
      <Column field="family_period" header="Período" sortable />
      <Column field="name" header="Nome" sortable />
      <Column field="cpf" header="CPF" />
      <Column field="phone" header="Telefone" />
      <Column field="birth_date" header="Data de nascimento" />
      <Column field="status" header="Status">
        <template #body="slotProps">
          {{ getStatusLabel(slotProps.data.status) }}
        </template>
        <template #editor="{ data, field }">
          <Select
            v-model="data[field]"
            :options="statusOptions"
            optionLabel="label"
            optionValue="value"
            class="fullWidth"
          />
        </template>
      </Column>

      <Column field="notes" header="Observações" style="min-width: 20rem">
        <template #editor="{ data, field }">
          <Textarea v-model="data[field]" rows="1" class="fullWidth" />
        </template>
      </Column>
    </DataTable>
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}

.entityPersonTable {
  max-width: 100%;
  overflow-x: auto;
}

.flex {
  display: flex;
}

.gapActions {
  gap: 0.5rem;
}
</style>
