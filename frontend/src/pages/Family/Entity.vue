<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import showPopup from '../../js/myPopup';

const router = useRouter();
const entities = ref([]);
const editingRows = ref([]);
const loading = ref(false);
const actions = [
  { icon: 'building', event: 'manage', title: 'Cadastros', severity: 'success' },
  { icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }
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
  entities.value = await entityManager.getEntities();
  loading.value = false;
}

async function createEntity(name) {
  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
    return null;
  }

  return entityManager.createEntity(name);
}

function addEntity() {
  const entity = {
    id: `new-${Date.now()}`,
    name: '',
    isNew: true
  };

  entities.value.push(entity);
  editingRows.value = [entity];
}

async function saveEntity(event) {
  const entity = event.newData;
  const name = typeof entity.name === 'string' ? entity.name.trim() : '';

  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
    return;
  }

  if (entity.isNew) {
    const createdEntity = await createEntity(name);
    if (!createdEntity) return;

    const index = entities.value.findIndex(item => item.id === entity.id);
    if (index !== -1) {
      entities.value[index] = createdEntity;
    }
    return;
  }

  const updatedEntity = await entityManager.updateEntity({
    id: entity.id,
    name
  });

  if (updatedEntity) {
    const index = entities.value.findIndex(item => item.id === entity.id);
    if (index === -1) return;

    entities.value[index] = updatedEntity;
  }
}

function cancelEntity(event) {
  if (!event.data.isNew) return;

  entities.value.splice(event.index, 1);
}

async function deleteEntity(entity) {
  if (!confirm(`Tem certeza que deseja deletar "${entity.name}"?`)) {
    return;
  }

  if (await entityManager.deleteEntity(entity.id)) {
    entities.value = entities.value.filter(item => item.id !== entity.id);
  }
}

function manageEntityPersons(entity) {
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

onMounted(loadEntities);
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
        editable
        @add="addEntity"
        @action="handleAction"
        @save="saveEntity"
        @cancel="cancelEntity"
      />
    </div>
  </div>
</template>
