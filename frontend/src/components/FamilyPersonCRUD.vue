<script setup>
import { ref, defineEmits, defineProps, watch } from 'vue';
import Button from 'primevue/button';
import FamilyDataTable from './FamilyDataTable.vue';

const props = defineProps(['members', 'action_name']);
const emit = defineEmits(['send', 'update:members']);

const localMembers = ref([]);
const editingRows = ref([]);
let nextId = 0;

const relationOptions = [
  { value: 'Pai', label: 'Pai' },
  { value: 'Mãe', label: 'Mãe' },
  { value: 'Irmã(o)', label: 'Irmã(o)' },
  { value: 'Filha(o)', label: 'Filha(o)' },
  { value: 'Neta(o)', label: 'Neta(o)' },
  { value: 'Prima(o)', label: 'Prima(o)' },
  { value: 'Outros', label: 'Outros' }
];
const columns = [
  {
    field: 'name',
    header: 'Nome',
    format: value => value || '---',
    editor: 'input',
    placeholder: 'Nome completo'
  },
  {
    field: 'relation',
    header: 'Relação',
    format: value => value || '---',
    editor: 'select',
    options: relationOptions,
    optionLabel: 'label',
    optionValue: 'value',
    placeholder: 'Selecione a relação',
    editorCondition: data => data.relation !== 'Titular',
    editorFallback: 'text'
  },
  {
    field: 'birth_date',
    header: 'Data de Nascimento',
    format: formatDateForDisplay,
    editor: 'input-mask',
    mask: '99/99/9999',
    placeholder: 'Ex: 01/12/1999'
  },
  {
    field: 'cpf',
    header: 'CPF',
    format: value => value || '---',
    editor: 'input-mask',
    mask: '999.999.999-99',
    placeholder: '000.000.000-00'
  },
  {
    field: 'phone',
    header: 'Telefone',
    format: value => value || '---',
    editor: 'input-mask',
    mask: '(99) 99999-9999',
    placeholder: '(00) 00000-0000'
  }
];
const actions = [
  {
    icon: 'trash',
    event: 'remove',
    title: 'Remover Membro',
    severity: 'danger',
    visible: member => member.relation !== 'Titular'
  }
];
const addButton = {
  icon: 'plus',
  title: 'Novo Membro',
  severity: 'success'
};

function createTitular() {
  return {
    _tempId: `titular-${nextId++}`,
    name: '',
    birth_date: '',
    cpf: '',
    phone: '',
    relation: 'Titular'
  };
}

function ensureTitular() {
  if (!localMembers.value.some(member => member.relation === 'Titular')) {
    localMembers.value.unshift(createTitular());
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

  if (ensureTitular()) {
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
  if (member && member.relation === 'Titular') {
    return;
  }
  localMembers.value.splice(index, 1);
  emitUpdate();
}

function handleAction({ action, index }) {
  if (action.event === 'remove') {
    removeMember(index);
  }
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
  if (data.relation !== 'Titular' && !data.id && (!data.name || data.name.trim() === '')) {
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

function resetTitular() {
  editingRows.value = [];
  localMembers.value = [createTitular()];
  emitUpdate();
}

defineExpose({
  getSyncedMembers,
  resetTitular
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

    <FamilyDataTable
      :rows="localMembers"
      :columns="columns"
      :actions="actions"
      :add-button="addButton"
      v-model:editingRows="editingRows"
      data-key="_tempId"
      table-style="min-width: 50rem"
      editor-style="width: 8%; min-width: 6rem"
      actions-style="width: 8%"
      editable
      @add="addNewRow"
      @action="handleAction"
      @save="onRowEditSave"
      @cancel="onRowEditCancel"
    >
      <template #empty>
        <div style="text-align: center; padding: 20px; color: #666;">
          Nenhum membro cadastrado além do titular.
        </div>
      </template>
    </FamilyDataTable>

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
