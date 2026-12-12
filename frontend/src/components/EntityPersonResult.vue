<script setup>
import { defineEmits, defineProps } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';

const props = defineProps(['persons', 'actions']);
const emit = defineEmits(['action']);

function handleAction(action, person) {
  emit('action', { action, person });
}
</script>

<template>
  <div class="fullWidth entityPersonTable">
    <DataTable
      :value="persons"
      dataKey="_rowKey"
      tableStyle="min-width: 55rem"
      scrollable
    >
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

      <Column field="family_id" header="Família" sortable />
      <Column field="family_year" header="Ano" sortable />
      <Column field="family_period" header="Período" sortable />
      <Column field="name" header="Nome" sortable />
      <Column field="cpf" header="CPF" />
      <Column field="phone" header="Telefone" />
      <Column field="birth_date" header="Data de nascimento" />
      <Column field="status" header="Status" />
      <Column field="notes" header="Observações" style="min-width: 20rem" />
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
