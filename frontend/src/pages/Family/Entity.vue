<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import InputText from 'primevue/inputtext';
import entityManager from '../../js/entityManager';
import showPopup from '../../js/myPopup';

const router = useRouter();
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

function editEntity(entity) {
  editingRows.value = [entity];
}

function cancelEditing() {
  editingRows.value = [];
}

async function saveEntity(entity, index) {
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
    entities.value[index] = updatedEntity;
    editingRows.value = [];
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
        dataKey="id"
        tableStyle="min-width: 30rem"
        scrollable
        class="fullWidth"
      >
        <Column header="Ações" style="width: 15%">
          <template #body="slotProps">
            <div class="flex gapActions">
              <template v-if="editingRows.some(row => row.id === slotProps.data.id)">
                <Button
                  icon="pi pi-check"
                  severity="success"
                  text
                  rounded
                  @click="saveEntity(slotProps.data, slotProps.index)"
                  title="Salvar"
                />
                <Button
                  icon="pi pi-times"
                  severity="secondary"
                  text
                  rounded
                  @click="cancelEditing"
                  title="Cancelar"
                />
              </template>
              <Button
                v-else
                icon="pi pi-pencil"
                severity="secondary"
                text
                rounded
                @click="editEntity(slotProps.data)"
                title="Editar"
              />
              <Button
                icon="pi pi-users"
                severity="success"
                text
                rounded
                @click="manageEntityPersons(slotProps.data)"
                title="Cadastros"
              />
              <Button
                icon="pi pi-trash"
                severity="danger"
                text
                rounded
                @click="deleteEntity(slotProps.data)"
                title="Deletar"
              />
            </div>
          </template>
        </Column>
        <Column field="name" header="Nome" sortable>
          <template #editor="{ data, field }">
            <InputText v-model="data[field]" class="fullWidth" />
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

.flex {
  display: flex;
}

.gapActions {
  gap: 0.5rem;
}

@media (max-width: 768px) {
  .entityForm {
    flex-direction: column;
  }
}
</style>
