<script setup>
import { ref, defineEmits, defineProps, watch } from 'vue';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Dropdown from 'primevue/dropdown';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps(['members', 'action_name']);
const emit = defineEmits(['send', 'update:members']);

const localMembers = ref([]);
const editingRows = ref([]);
let nextId = 0;

const relationOptions = [
  'Pai',
  'Mãe',
  'Irmã(o)',
  'Filha(o)',
  'Neta(o)',
  'Prima(o)',
  'Outros'
];

function createPrincipal() {
  return {
    _tempId: `principal-${nextId++}`,
    name: '',
    birth_date: '',
    cpf: '',
    phone: '',
    relation: 'Principal'
  };
}

function ensurePrincipal() {
  if (!localMembers.value.some(member => member.relation === 'Principal')) {
    localMembers.value.unshift(createPrincipal());
    return true;
  }
  return false;
}

watch(() => props.members, (newValue) => {
  let changed = false;

  if (JSON.stringify(newValue) !== JSON.stringify(localMembers.value)) {
    localMembers.value = newValue ? [...newValue].map(m => ({
      ...m,
      _tempId: m._tempId || m.id || `temp-${nextId++}`
    })) : [];
    changed = true;
  }

  if (ensurePrincipal()) {
    changed = true;
  }

  if (changed) {
    emitUpdate();
  }
}, { deep: false, immediate: true });

function emitUpdate() {
  emit('update:members', localMembers.value);
}

function addNewRow() {
  const newRow = {
    _tempId: `temp-${nextId++}`,
    name: '',
    birth_date: '',
    cpf: '',
    phone: '',
    relation: 'Filha(o)'
  };
  localMembers.value.push(newRow);
  editingRows.value = [...editingRows.value, newRow];
  emitUpdate();
}

function removeMember(index) {
  const member = localMembers.value[index];
  if (member && member.relation === 'Principal') {
    return;
  }
  localMembers.value.splice(index, 1);
  emitUpdate();
}

const onRowEditSave = (event) => {
  let { newData, index } = event;
  
  if (!newData.name || newData.name.trim() === '') {
    return;
  }

  if (!newData.relation || newData.relation.trim() === '') {
    return;
  }

  localMembers.value[index] = newData;
  emitUpdate();
};

const onRowEditCancel = (event) => {
  let { data, index } = event;
  if (data.relation !== 'Principal' && !data.id && (!data.name || data.name.trim() === '')) {
    localMembers.value.splice(index, 1);
    emitUpdate();
  }
};

function getSyncedMembers() {
  editingRows.value.forEach(editedRow => {
    const index = localMembers.value.findIndex(m => m._tempId === editedRow._tempId);
    if (index !== -1) {
      localMembers.value[index] = { ...editedRow };
    }
  });
  return localMembers.value;
}

function resetPrincipal() {
  editingRows.value = [];
  localMembers.value = [createPrincipal()];
  emitUpdate();
}

defineExpose({
  getSyncedMembers,
  resetPrincipal
});

function saveAll() {
  getSyncedMembers();
  editingRows.value = [];

  const invalid = localMembers.value.some(m => !m.relation || m.relation.trim() === '');
  if (invalid) {
    return;
  }

  emit('send', localMembers.value);
}

function formatDateForDisplay(dateStr) {
  if (!dateStr) return null;
  if (dateStr.includes('/')) return dateStr;
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}
</script>

<template>
  <div class="divSubpage borderRound fullWidth">
    <div style="margin-bottom: 10px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;">
      <h2 style="margin: 0;">Membros da Família</h2>
    </div>

    <DataTable :value="localMembers" editMode="row" v-model:editingRows="editingRows" @row-edit-save="onRowEditSave" @row-edit-cancel="onRowEditCancel" dataKey="_tempId" tableStyle="min-width: 50rem" class="fullWidth" scrollable>
      <Column :rowEditor="true" style="width: 8%; min-width: 6rem" bodyStyle="text-align:center" headerStyle="text-align:center">
        <template #header>
          <div style="width: 100%; display: flex; justify-content: center;">
            <Button icon="pi pi-plus" severity="success" text rounded @click="addNewRow" title="Novo Membro" />
          </div>
        </template>
      </Column>

      <Column header="Ações" style="width: 8%">
        <template #body="slotProps">
          <Button 
            v-if="slotProps.data.relation !== 'Principal'"
            icon="pi pi-trash" 
            severity="danger" 
            text 
            rounded 
            @click="removeMember(slotProps.index)" 
            title="Remover Membro" 
          />
        </template>
      </Column>

      <Column field="name" header="Nome">
        <template #body="slotProps">
          {{ slotProps.data.name || '---' }}
        </template>
        <template #editor="{ data, field }">
          <InputText v-model="data[field]" class="fullWidth" placeholder="Nome completo" />
        </template>
      </Column>

      <Column field="relation" header="Relação">
        <template #body="slotProps">
          {{ slotProps.data.relation || '---' }}
        </template>
        <template #editor="{ data, field }">
          <Dropdown 
            v-if="data.relation !== 'Principal'"
            v-model="data[field]" 
            :options="relationOptions" 
            placeholder="Selecione a relação" 
            class="fullWidth" 
          />
          <span v-else>Principal</span>
        </template>
      </Column>

      <Column field="birth_date" header="Data de Nascimento">
        <template #body="slotProps">
          {{ formatDateForDisplay(slotProps.data.birth_date) || '---' }}
        </template>
        <template #editor="{ data, field }">
          <InputMask v-model="data[field]" mask="99/99/9999" placeholder="Ex: 01/12/1999" class="fullWidth" />
        </template>
      </Column>

      <Column field="cpf" header="CPF">
        <template #body="slotProps">
          {{ slotProps.data.cpf || '---' }}
        </template>
        <template #editor="{ data, field }">
          <InputMask v-model="data[field]" mask="999.999.999-99" placeholder="000.000.000-00" class="fullWidth" />
        </template>
      </Column>

      <Column field="phone" header="Telefone">
        <template #body="slotProps">
          {{ slotProps.data.phone || '---' }}
        </template>
        <template #editor="{ data, field }">
          <InputMask v-model="data[field]" mask="(99) 99999-9999" placeholder="(00) 00000-0000" class="fullWidth" />
        </template>
      </Column>

      <template #empty>
        <div style="text-align: center; padding: 20px; color: #666;">
          Nenhum membro cadastrado além do titular.
        </div>
      </template>
    </DataTable>

    <p></p>
    <Button v-if="props.action_name" :label="props.action_name" @click="saveAll" class="submitButton borderRound familyActionButton" />
  </div>
</template>

<style scoped>
  .familyActionButton {
    width: 20%;
    margin-top: 20px;
  }
</style>
