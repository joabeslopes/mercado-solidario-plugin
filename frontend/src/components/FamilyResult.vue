<script setup>
import { defineProps, defineEmits } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';

const props = defineProps(['families', 'actions']);
const emit = defineEmits(['action']);

function handleAction(action, family) {
    emit('action', { action, family });
}

</script>

<template>
    <div class="fullWidth" style="max-width: 100%; overflow-x: auto;">
        <DataTable :value="families" dataKey="id" tableStyle="min-width: 40rem" scrollable>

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

            <Column field="name" header="Nome responsável" sortable></Column>
            <Column field="year" header="Ano" sortable></Column>
            <Column field="period" header="Período" sortable></Column>
            <Column field="cpf" header="CPF"></Column>
            <Column field="phone" header="Telefone"></Column>
            <Column field="birth_date" header="Data de nascimento"></Column>
            <Column field="addr_cep" header="CEP"></Column>
            <Column field="addr_number" header="Nº"></Column>
            <Column field="addr_compl" header="Compl."></Column>
            <Column field="notes" header="Obs." style="min-width: 20rem"></Column>
        </DataTable>
    </div>
</template>

<style scoped>
.flex {
    display: flex;
}
.gapActions {
    gap: 0.5rem;
}
</style>