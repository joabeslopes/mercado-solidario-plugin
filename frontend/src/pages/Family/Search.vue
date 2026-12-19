<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import FamilyInputs from '../../components/FamilyInputs.vue';
import familyFields from '../../js/familyFields';
import showPopup from '../../js/myPopup';
const canEditFamily = mercadoSolidarioSettings.capabilities.family;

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

const filterFields = [
  { title: 'Família' },
  familyFields.year,
  familyFields.period,
  familyFields.addr_cep,
  familyFields.addr_number,
  familyFields.addr_compl,
  { title: 'Qualquer membro da família' },
  familyFields.name,
  familyFields.cpf,
  familyFields.phone
];

const familyActions = [
  { icon: 'users', event: 'edited', title: 'Gerenciar Família', severity: 'success' },
  { icon: 'building', event: 'select', title: 'Gerenciar Associações', severity: 'success' },
  ...(canEditFamily ? [{ icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }] : [])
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
  const response = await familiesObj.searchFamilies(filter.value);
  loading.value = false;

  if (!response.ok) {
    showPopup('Erro', response.message);
  }
}

async function deleteFamily(familyToDelete) {
  if (!confirm(`Tem certeza que deseja deletar "${familyToDelete.name}"?`)) {
    return;
  }

  const response = await familiesObj.deleteFamily(familyToDelete.id);

  if (response.ok) {
    showPopup('Sucesso', 'Família deletada.');
  } else {
    showPopup('Erro', response.message);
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
      <FamilyInputs
        v-model="filter"
        :fields="filterFields"
        action-name="Buscar"
        submit-on-enter
        @submit="search"
      />
    </div>

    <div class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyDataTable
          exportable
          :rows="familiesObj.families.value"
          :columns="familyColumns"
          :actions="familyActions"
          @action="handleFamilyAction"
        />
      </div>
    </div>
  </div>
</template>
