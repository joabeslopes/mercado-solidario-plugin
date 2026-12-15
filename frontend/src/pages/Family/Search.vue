<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';

const router = useRouter();
const family = familiesObj.getEmptyFamily();
const loading = ref(false);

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

async function search(familyToSearch) {
  loading.value = true;
  await familiesObj.searchFamilies(familyToSearch);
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
      <FamilyCRUD :family="family" @send="search" action_name="Buscar" />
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
