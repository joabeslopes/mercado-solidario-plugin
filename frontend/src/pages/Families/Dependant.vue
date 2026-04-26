<script setup>
import { ref } from 'vue';
import familiesObj from '../../js/familyManager';
import familyDependantManager from '../../js/familyDependantManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';
import Loading from '../../components/Loading.vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const familyFilter = familiesObj.getEmptyFamily();
const loadingFamilies = ref(false);

const selectedFamily = ref(null);
const dependants = ref([]);
const loadingDependants = ref(false);
const editingRows = ref([]);

const newName = ref('');
const newBirthDate = ref(null);
const newRelation = ref('');

async function searchFamilies(filter) {
  loadingFamilies.value = true;
  await familiesObj.searchFamilies(filter);
  loadingFamilies.value = false;
  selectedFamily.value = null;
}

async function selectFamily(family) {
  selectedFamily.value = family;
  await loadDependants();
}

async function loadDependants() {
  if (!selectedFamily.value) return;
  loadingDependants.value = true;
  const dependantsList = await familyDependantManager.getDependants(selectedFamily.value.id);

  if (dependantsList){
    dependants.value = dependantsList.map( 
      (person) => { person.birth_date = formatDateForDisplay(person.birth_date);
                    return person;
                  }
    );
  };
  loadingDependants.value = false;
}

// format string DD/MM/YYYY to YYYY-MM-DD
function formatDateForApi(dateStr) {
  if (!dateStr) return null;
  const d = dateStr.replace(/\D/g, '');
  if (d.length < 8) return null;
  const day = d.substring(0, 2);
  const month = d.substring(2, 4);
  const year = d.substring(4, 8);
  return `${year}-${month}-${day}`;
}

// format string YYYY-MM-DD to DD/MM/YYYY
function formatDateForDisplay(dateStr) {
  if (!dateStr) return null;
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  const day = parts[2];
  const month = parts[1];
  const year = parts[0];
  return `${day}/${month}/${year}`;
}

async function addDependant() {
  if (!newName.value || !newBirthDate.value) return;
  const formattedDate = formatDateForApi(newBirthDate.value);
  const result = await familyDependantManager.addDependant(selectedFamily.value.id, newName.value, formattedDate, newRelation.value);
  if (result) {
    await loadDependants();
    newName.value = '';
    newBirthDate.value = null;
  }
}

const onRowEditSave = async (event) => {
    let { newData, index } = event;
    const formattedDate = formatDateForApi(newData.birth_date);
    const dataToUpdate = {
        name: newData.name,
        birth_date: formattedDate,
        relation: newData.relation
    };
    const success = await familyDependantManager.updateDependant(selectedFamily.value.id, newData.id, dataToUpdate);
    if (success) {
        dependants.value[index] = { ...newData, birth_date: formattedDate };
    }
};

async function removeDependant(dependantId) {
  if (confirm('Tem certeza que deseja remover este dependente?')) {
    const result = await familyDependantManager.removeDependant(selectedFamily.value.id, dependantId);
    if (result) {
      await loadDependants();
    }
  }
}

</script>

<template>
  <div class="divPage">

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar Família para Gerenciar Dependentes</h2>
      <FamilyCRUD :family="familyFilter" @send="searchFamilies" action_name="Buscar" />
    </div>

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound">
      <div v-if="loadingFamilies">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyResult :families="familiesObj.families.value" showButton="users" @select="selectFamily" />
      </div>
    </div>

    <div v-else class="divSubpage blackPage borderRound">
      <Button label="Voltar para Busca" icon="pi pi-arrow-left" @click="selectedFamily = null" style="margin-bottom: 20px;" />

      <h1>Família Selecionada</h1>
      <FamilyResult :families="[selectedFamily]" />

      <hr style="margin: 20px 0; width: 100%;">

      <h2>Dependentes</h2>
      <div v-if="loadingDependants">
        <Loading />
      </div>
      <div v-else class="fullWidth">
        <DataTable :value="dependants" editMode="row" v-model:editingRows="editingRows" @row-edit-save="onRowEditSave" dataKey="id" tableStyle="min-width: 50rem">

          <Column :rowEditor="true" bodyStyle="text-align:center"></Column>
          <Column header="Ações" style="width: 10%">
            <template #body="slotProps">
              <Button icon="pi pi-trash" severity="danger" text rounded @click="removeDependant(slotProps.data.id)" title="Remover Dependente" />
            </template>
          </Column>

          <Column field="name" header="Nome">
            <template #editor="{ data, field }">
              <InputText v-model="data[field]" class="fullWidth" />
            </template>
          </Column>

          <Column field="birth_date" header="Data de Nascimento">
            <template #body="slotProps">
              {{ formatDateForDisplay(slotProps.data.birth_date) }}
            </template>
            <template #editor="{ data, field }">
                <InputMask v-model="data[field]" mask="99/99/9999" class="fullWidth" />
            </template>
          </Column>

          <Column field="relation" header="Relação">
            <template #editor="{ data, field }">
              <InputText v-model="data[field]" class="fullWidth" placeholder="Ex: filho, marido, etc." />
            </template>
          </Column>
        </DataTable>
      </div>

      <hr style="margin: 20px 0; width: 100%;">

      <h2>Adicionar Dependente</h2>
      <div class="miniSubPage fullWidth" style="display: flex; flex-direction: column; gap: 10px;">
        <div class="field fullWidth">
          <label>Nome do Dependente: </label>
          <InputText v-model="newName" class="fullWidth" />
        </div>

        <div class="field fullWidth">
          <label>Data de Nascimento: </label>
          <InputMask v-model="newBirthDate" mask="99/99/9999" class="fullWidth" placeholder="Ex: 01/12/1999" />
        </div>

        <div class="field fullWidth">
          <label>Relação: </label>
          <InputText v-model="newRelation" class="fullWidth" placeholder="Ex: filho, marido, etc."/>
        </div>

        <Button label="Adicionar Dependente" @click="addDependant" :disabled="!newName || !newBirthDate" class="fullWidth" />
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
    display: flex;
    flex-direction: column;
    gap: 5px;
  }
  .mt-2 {
    margin-top: 0.5rem;
  }
</style>
