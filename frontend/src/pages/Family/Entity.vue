<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import showPopup from '../../js/myPopup';

const router = useRouter();
const entities = ref([]);
const entityName = ref('');
const loading = ref(false);
const actions = [
  { icon: 'users', event: 'manage', title: 'Cadastros', severity: 'success' },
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

async function loadEntities() {
  loading.value = true;
  entities.value = await entityManager.getEntities();
  loading.value = false;
}

async function createEntity() {
  const name = entityName.value.trim();
  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
    return;
  }

  const entity = await entityManager.createEntity(name);
  if (entity) {
    entities.value.push(entity);
    entityName.value = '';
  }
}

async function saveEntity(event) {
  const entity = event.newData;
  const name = typeof entity.name === 'string' ? entity.name.trim() : '';

  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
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

      <div class="entityForm">
        <InputText v-model="entityName" placeholder="Nome da entidade" class="fullWidth" />
        <Button label="Cadastrar" icon="pi pi-plus" @click="createEntity" />
      </div>

      <FamilyDataTable
        :rows="entities"
        :columns="columns"
        :actions="actions"
        :loading="loading"
        table-style="min-width: 30rem"
        editable
        @action="handleAction"
        @save="saveEntity"
      />
    </div>
  </div>
</template>

<style scoped>
.entityForm {
  display: flex;
  gap: 10px;
  width: 100%;
  margin-bottom: 20px;
}

@media (max-width: 768px) {
  .entityForm {
    flex-direction: column;
  }
}
</style>
