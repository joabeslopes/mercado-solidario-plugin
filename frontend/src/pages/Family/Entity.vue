<script setup>
import { onMounted, ref } from 'vue';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import InputText from 'primevue/inputtext';
import entityManager from '../../js/entityManager';
import showPopup from '../../js/myPopup';

const entities = ref([]);
const entityName = ref('');
const editingRows = ref([]);
const loading = ref(false);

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

async function onRowEditSave(event) {
  const { newData, index } = event;
  const name = typeof newData.name === 'string' ? newData.name.trim() : '';

  if (!name) {
    showPopup('Erro', 'Informe o nome da entidade.');
    return;
  }

  const updatedEntity = await entityManager.updateEntity({
    id: newData.id,
    name
  });

  if (updatedEntity) {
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

      <DataTable
        :value="entities"
        :loading="loading"
        editMode="row"
        v-model:editingRows="editingRows"
        @row-edit-save="onRowEditSave"
        dataKey="id"
        tableStyle="min-width: 30rem"
        scrollable
        class="fullWidth"
      >
        <Column :rowEditor="true" header="Editar" style="width: 10%" />
        <Column field="name" header="Nome" sortable>
          <template #editor="{ data, field }">
            <InputText v-model="data[field]" class="fullWidth" />
          </template>
        </Column>
        <Column header="Ações" style="width: 10%">
          <template #body="slotProps">
            <Button
              icon="pi pi-trash"
              severity="danger"
              text
              rounded
              @click="deleteEntity(slotProps.data)"
              title="Deletar"
            />
          </template>
        </Column>
      </DataTable>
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
