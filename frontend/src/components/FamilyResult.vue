<script setup>
import { defineProps, defineEmits } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import familiesObj from '../js/familyManager';

const props = defineProps(['families', 'showButton', 'buttonTitle']);
const emit = defineEmits(['select', 'edited']);

const addedButtonIcon = `pi pi-${props.showButton}`;

const deleteFamily = async (id) => {
    if (confirm('Tem certeza que deseja deletar esta família?')) {
        await familiesObj.deleteFamily(id);
    }
};

</script>

<template>
    <div class="fullWidth" style="max-width: 100%; overflow-x: auto;">
        <DataTable :value="families" dataKey="id" tableStyle="min-width: 40rem" scrollable>

            <Column header="Ações" style="width: 15%">
                <template #body="slotProps">
                    <div class="flex gapActions">
                        <Button
                            v-if="showButton"
                            :icon="addedButtonIcon"
                            severity="success"
                            text
                            rounded
                            @click="showButton === 'pencil' ? emit('edited', slotProps.data) : emit('select', slotProps.data)"
                            :title="buttonTitle || (showButton === 'pencil' ? 'Gerenciar Família' : 'Associar')"
                        />
                        <Button icon="pi pi-trash" severity="danger" text rounded @click="deleteFamily(slotProps.data.id)" title="Deletar" />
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