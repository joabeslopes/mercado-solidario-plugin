<script setup>
import { ref, onMounted } from 'vue';
import familiesObj from '../../js/familyManager';
import entityManager from '../../js/entityManager';
import entityFamilyManager from '../../js/entityFamilyManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';
import Loading from '../../components/Loading.vue';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const familyFilter = familiesObj.getEmptyFamily();
const loadingFamilies = ref(false);

const entities = ref([]);
const loadingEntities = ref(true);

const selectedFamily = ref(null);
const familyEntities = ref([]);
const loadingRelations = ref(false);
const editingRows = ref([]);

const newEntityId = ref('');
const newStatus = ref('planned');
const newNotes = ref('');

onMounted(async () => {
  entities.value = await entityManager.getEntities();
  loadingEntities.value = false;
});

async function searchFamilies(filter) {
  loadingFamilies.value = true;
  await familiesObj.searchFamilies(filter);
  loadingFamilies.value = false;
  selectedFamily.value = null;
}

async function selectFamily(family) {
  selectedFamily.value = family;
  await loadRelations();
}

async function loadRelations() {
  if (!selectedFamily.value) return;
  loadingRelations.value = true;
  familyEntities.value = await entityFamilyManager.getFamilyEntities(selectedFamily.value.id);
  loadingRelations.value = false;
}

async function addRelation() {
  if (!newEntityId.value) return;
  const result = await entityFamilyManager.addFamilyEntity(selectedFamily.value.id, newEntityId.value, newStatus.value, newNotes.value);
  if (result) {
    await loadRelations();
    newEntityId.value = '';
    newNotes.value = '';
  }
}

const onRowEditSave = async (event) => {
    let { newData, index } = event;
    const success = await entityFamilyManager.updateFamilyEntity(selectedFamily.value.id, newData.entity_id, newData);
    if (success) {
        familyEntities.value[index] = newData;
    }
};

async function removeRelation(entityId) {
  if (confirm('Tem certeza que deseja remover esta associação?')) {
    const result = await entityFamilyManager.removeFamilyEntity(selectedFamily.value.id, entityId);
    if (result) {
      await loadRelations();
    }
  }
}

function getEntityName(entityId) {
  const entity = entities.value.find(e => Number(e.id) === Number(entityId));
  return entity ? entity.name : `Desconhecida (ID: ${entityId})`;
}

const statusOptions = [
  { value: 'planned', label: 'Planejada' },
  { value: 'active', label: 'Ativa' },
  { value: 'completed', label: 'Concluída' },
  { value: 'inactive', label: 'Inativa' }
];

function getStatusLabel(status) {
  const option = statusOptions.find(o => o.value === status);
  return option ? option.label : status;
}

</script>

<template>
  <div class="divPage">

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar Família para Associar</h2>
      <FamilyCRUD :family="familyFilter" @send="searchFamilies" action_name="Buscar" />
    </div>

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound">
      <div v-if="loadingFamilies">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyResult :families="familiesObj.families.value" showButton="building" @select="selectFamily" />
      </div>
    </div>

    <div v-else class="divSubpage blackPage borderRound">
      <Button label="Voltar para Busca" icon="pi pi-arrow-left" @click="selectedFamily = null" style="margin-bottom: 20px;" />

      <h1>Família Selecionada</h1>
      <FamilyResult :families="[selectedFamily]" />

      <hr style="margin: 20px 0; width: 100%;">

      <h2>Entidades Associadas</h2>
      <div v-if="loadingRelations">
        <Loading />
      </div>
      <div v-else class="fullWidth">
        <DataTable :value="familyEntities" editMode="row" v-model:editingRows="editingRows" @row-edit-save="onRowEditSave" dataKey="id" tableStyle="min-width: 50rem">
          <Column field="entity_id" header="Entidade">
            <template #body="slotProps">
              {{ getEntityName(slotProps.data.entity_id) }}
            </template>
          </Column>

          <Column field="status" header="Status">
            <template #body="slotProps">
              {{ getStatusLabel(slotProps.data.status) }}
            </template>
            <template #editor="{ data, field }">
              <Select v-model="data[field]" :options="statusOptions" optionLabel="label" optionValue="value" class="fullWidth" />
            </template>
          </Column>

          <Column field="notes" header="Observações">
            <template #editor="{ data, field }">
              <Textarea v-model="data[field]" rows="2" class="fullWidth" />
            </template>
          </Column>

          <Column :rowEditor="true" style="width: 10%; min-width: 8rem" bodyStyle="text-align:center"></Column>

          <Column header="Ações" style="width: 10%">
            <template #body="slotProps">
              <Button icon="pi pi-trash" severity="danger" text rounded @click="removeRelation(slotProps.data.entity_id)" title="Remover Associação" />
            </template>
          </Column>
        </DataTable>
      </div>

      <hr style="margin: 20px 0; width: 100%;">

      <h2>Adicionar Associação</h2>
      <div v-if="loadingEntities">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth" style="display: flex; flex-direction: column; gap: 10px;">
        <div class="field fullWidth">
          <label>Entidade: </label>
          <Select v-model="newEntityId" :options="entities" optionLabel="name" optionValue="id" placeholder="Selecione uma entidade" class="fullWidth" filter />
        </div>

        <div class="field fullWidth">
          <label>Status: </label>
          <Select v-model="newStatus" :options="statusOptions" optionLabel="label" optionValue="value" class="fullWidth" />
        </div>

        <div class="field fullWidth">
          <label>Observações: </label>
          <Textarea v-model="newNotes" rows="2" class="fullWidth" />
        </div>

        <Button label="Associar Entidade" @click="addRelation" :disabled="!newEntityId" class="fullWidth" />
      </div>

    </div>

  </div>
</template>

<style scoped>
  .divBox {
    width: 90%;
    margin: 10px;
    padding: .7em 2em 1em;
    border: 1px solid #c3c4c7;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    box-sizing: border-box;
  }
  hr {
    border-top: 1px solid #ccc;
  }
  .field {
    margin-bottom: 1rem;
  }
  .mt-2 {
    margin-top: 0.5rem;
  }
</style>