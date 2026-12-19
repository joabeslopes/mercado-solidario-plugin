<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import showPopup, { showResultPopup } from '../../js/myPopup';
import Button from 'primevue/button';
const canEditFamily = mercadoSolidarioSettings.capabilities.family;

const router = useRouter();
const entities = ref([]);
const originalEntities = ref([]);
const editingRows = ref([]);
const loading = ref(false);
const actions = [
  { icon: 'building', event: 'manage', title: 'Cadastros', severity: 'success' },
  ...(canEditFamily ? [{ icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }] : [])
];
const columns = [
  {
    field: 'name',
    header: 'Nome',
    sortable: true,
    editor: 'input'
  }
];
const addButton = {
  icon: 'plus',
  title: 'Adicionar Entidade',
  severity: 'success'
};

async function loadEntities() {
  loading.value = true;
  const response = await entityManager.getEntities();
  entities.value = response.data;
  originalEntities.value = JSON.parse(JSON.stringify(entities.value));
  editingRows.value = [];
  loading.value = false;
  return response;
}

function addEntity() {
  const entity = {
    id: `new-${Date.now()}`,
    name: '',
    isNew: true
  };

  entities.value.push(entity);
  editingRows.value = [...editingRows.value, entity];
}

// Row edits only change the local list; they are sent to the API by "Salvar"
function saveEntity(event) {
  const entity = event.newData;
  const name = typeof entity.name === 'string' ? entity.name.trim() : '';

  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
    return;
  }

  const index = entities.value.findIndex(item => item.id === entity.id);
  if (index !== -1) {
    entities.value[index] = { ...entity, name };
  }
}

function cancelEntity(event) {
  if (!event.data.isNew || event.data.name) return;

  entities.value = entities.value.filter(item => item.id !== event.data.id);
}

function getChanges() {
  const created = entities.value.filter(entity => entity.isNew);
  const updated = entities.value.filter(entity => {
    if (entity.isNew) return false;

    const original = originalEntities.value.find(item => item.id === entity.id);
    return original && original.name !== entity.name;
  });

  return { created, updated };
}

function hasPendingChanges() {
  const { created, updated } = getChanges();
  return created.length > 0 || updated.length > 0 || editingRows.value.length > 0;
}

async function saveAll() {
  if (editingRows.value.length) {
    showPopup('Erro', 'Confirme ou cancele as linhas em edição antes de salvar.');
    return;
  }

  const { created, updated } = getChanges();

  if (!created.length && !updated.length) {
    showPopup('Aviso', 'Nenhuma alteração para salvar.');
    return;
  }

  if (created.some(entity => !entity.name || !entity.name.trim())) {
    showPopup('Erro', 'Informe o nome de todas as entidades.');
    return;
  }

  const errors = [];

  for (const entity of created) {
    const response = await entityManager.createEntity(entity.name.trim());
    if (!response.ok) errors.push(`${entity.name}: ${response.message}`);
  }

  for (const entity of updated) {
    const response = await entityManager.updateEntity({
      id: entity.id,
      name: entity.name
    });
    if (!response.ok) errors.push(`${entity.name}: ${response.message}`);
  }

  const reload = await loadEntities();
  if (!reload.ok) errors.push(reload.message);

  showResultPopup(errors, 'Todas as alterações foram salvas.');
}

async function deleteEntity(entity) {
  // A new entity was never sent to the API, so it is only removed from the list
  if (entity.isNew) {
    entities.value = entities.value.filter(item => item.id !== entity.id);
    editingRows.value = editingRows.value.filter(item => item.id !== entity.id);
    return;
  }

  if (!confirm(`Tem certeza que deseja deletar "${entity.name}"?`)) {
    return;
  }

  const response = await entityManager.deleteEntity(entity.id);

  if (!response.ok) {
    showPopup('Erro', response.message);
    return;
  }

  entities.value = entities.value.filter(item => item.id !== entity.id);
  originalEntities.value = originalEntities.value.filter(item => item.id !== entity.id);
  showPopup('Sucesso', 'Entidade deletada.');
}

function manageEntityPersons(entity) {
  if (entity.isNew) {
    showPopup('Erro', 'Salve a entidade antes de gerenciar os cadastros.');
    return;
  }

  if (hasPendingChanges() && !confirm('Existem alterações não salvas. Deseja descartá-las?')) {
    return;
  }

  router.push({
    name: 'manage-entity-persons',
    params: { id: entity.id },
    state: { entity }
  });
}

function handleAction({ action, item }) {
  const handlers = {
    manage: manageEntityPersons,
    delete: deleteEntity
  };

  handlers[action.event]?.(item);
}

onMounted(async () => {
  const response = await loadEntities();
  if (!response.ok) showPopup('Erro', response.message);
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <h1>Entidades</h1>

      <FamilyDataTable
        :rows="entities"
        :columns="columns"
        :actions="actions"
        :add-button="addButton"
        :loading="loading"
        v-model:editingRows="editingRows"
        table-style="min-width: 30rem"
        :editable="canEditFamily"
        @add="addEntity"
        @action="handleAction"
        @save="saveEntity"
        @cancel="cancelEntity"
      />

      <Button
        v-if="canEditFamily"
        label="Salvar"
        @click="saveAll"
        class="submitButton borderRound masterActionButton"
      />
    </div>
  </div>
</template>

<style scoped>
.masterActionButton {
  width: 20%;
  margin-top: 20px;
}
</style>
