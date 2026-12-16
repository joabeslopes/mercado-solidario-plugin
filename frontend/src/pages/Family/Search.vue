<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import InputMask from 'primevue/inputmask';
import Select from 'primevue/select';
import Button from 'primevue/button';

const router = useRouter();
const loading = ref(false);

// Only filled fields are sent; the query string is built dynamically by searchFamilies
const { year, period } = familiesObj.getEmptyFamily();
const filter = ref({
  year,
  period,
  addr_cep: '',
  addr_number: null,
  addr_compl: '',
  name: '',
  cpf: '',
  phone: ''
});

const periods = [
  { label: '1 (Janeiro a Junho)', value: 1 },
  { label: '2 (Julho a Dezembro)', value: 2 },
  { label: 'Todos', value: '' }
];

const familyActions = [
  { icon: 'pencil', event: 'edited', title: 'Gerenciar Família', severity: 'secondary' },
  { icon: 'building', event: 'select', title: 'Gerenciar Associações', severity: 'success' },
  { icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }
];
const familyColumns = [
  { field: 'name', header: 'Nome responsável', sortable: true },
  { field: 'year', header: 'Ano', sortable: true },
  { field: 'period', header: 'Período', sortable: true },
  { field: 'cpf', header: 'CPF' },
  { field: 'phone', header: 'Telefone' },
  { field: 'birth_date', header: 'Data de nascimento' },
  { field: 'addr_cep', header: 'CEP' },
  { field: 'addr_number', header: 'Nº' },
  { field: 'addr_compl', header: 'Compl.' },
  { field: 'notes', header: 'Obs.', style: 'min-width: 20rem' }
];

async function search() {
  loading.value = true;
  await familiesObj.searchFamilies(filter.value);
  loading.value = false;
}

async function deleteFamily(familyToDelete) {
  if (confirm(`Tem certeza que deseja deletar "${familyToDelete.name}"?`)) {
    await familiesObj.deleteFamily(familyToDelete.id);
  }
}

function selectFamily(familyToManage) {
  router.push({
    name: 'manage-family',
    params: { id: familyToManage.id },
    state: { family: familyToManage }
  });
}

function selectRelationFamily(familyToManage) {
  router.push({
    name: 'manage-relations',
    params: { id: familyToManage.id },
    state: { family: familyToManage }
  });
}

function handleFamilyAction({ action, item: familyToManage }) {
  const handlers = {
    edited: selectFamily,
    select: selectRelationFamily,
    delete: deleteFamily
  };

  handlers[action.event]?.(familyToManage);
}
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar famílias</h2>
      <div class="divSubpage borderRound fullWidth">
        <h3>Família</h3>
        <div class="field fullWidth">
          <p>Ano</p>
          <InputNumber v-model="filter.year" :useGrouping="false" class="fullWidth" />
        </div>
        <div class="field fullWidth">
          <p>Período</p>
          <Select v-model="filter.period" :options="periods" optionLabel="label" optionValue="value" placeholder="Selecione o período" class="fullWidth" />
        </div>
        <div class="field fullWidth">
          <p>CEP</p>
          <InputMask v-model="filter.addr_cep" mask="99999-999" class="fullWidth" />
        </div>
        <div class="field fullWidth">
          <p>Número da casa</p>
          <InputNumber v-model="filter.addr_number" :useGrouping="false" class="fullWidth" />
        </div>
        <div class="field fullWidth">
          <p>Complemento do endereço</p>
          <InputText v-model="filter.addr_compl" class="fullWidth" />
        </div>

        <h3>Qualquer membro da família</h3>
        <div class="field fullWidth">
          <p>Nome</p>
          <InputText v-model="filter.name" placeholder="Nome completo" class="fullWidth" @keyup.enter="search" />
        </div>
        <div class="field fullWidth">
          <p>CPF</p>
          <InputMask v-model="filter.cpf" mask="999.999.999-99" placeholder="000.000.000-00" class="fullWidth" @keyup.enter="search" />
        </div>
        <div class="field fullWidth">
          <p>Telefone</p>
          <InputMask v-model="filter.phone" mask="(99) 99999-9999" placeholder="(00) 00000-0000" class="fullWidth" @keyup.enter="search" />
        </div>

        <Button label="Buscar" @click="search" class="submitButton borderRound searchButton" />
      </div>
    </div>

    <div class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyDataTable
          :rows="familiesObj.families.value"
          :columns="familyColumns"
          :actions="familyActions"
          @action="handleFamilyAction"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.field {
  margin-bottom: 1rem;
}

.searchButton {
  width: 15%;
}
</style>
