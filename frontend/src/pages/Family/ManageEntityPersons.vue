<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import entityPersonStatusOptions from '../../js/entityPersonStatusOptions';
import familyFields from '../../js/familyFields';
import familiesObj from '../../js/familyManager';
import showPopup, { showResultPopup } from '../../js/myPopup';
import FamilyInputs from '../../components/FamilyInputs.vue';
import Button from 'primevue/button';

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const persons = ref([]);
const originalPersons = ref([]);
const editingRows = ref([]);
const loading = ref(false);

// Only filled fields are sent; the query string is built dynamically by getEntityPersons
const { year, period } = familiesObj.getEmptyFamily();
const filter = ref({
  year,
  period,
  status: '',
  name: '',
  cpf: '',
  phone: ''
});

const filterFields = [
  familyFields.year,
  familyFields.period,
  familyFields.status,
  familyFields.name,
  familyFields.cpf,
  familyFields.phone
];
const actions = [
  { icon: 'users', event: 'family', title: 'Gerenciar Família', severity: 'success' },
  { icon: 'calendar', event: 'log', title: 'Registro', severity: 'info' },
  { icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }
];
const columns = [
  { field: 'family_year', header: 'Ano', sortable: true },
  { field: 'family_period', header: 'Período', sortable: true },
  { field: 'name', header: 'Nome', sortable: true },
  { field: 'cpf', header: 'CPF' },
  { field: 'phone', header: 'Telefone' },
  { field: 'birth_date', header: 'Data de nascimento' },
  {
    field: 'status',
    header: 'Status',
    editor: 'select',
    options: entityPersonStatusOptions,
    optionLabel: 'label',
    optionValue: 'value'
  },
  {
    field: 'notes',
    header: 'Observações',
    style: 'min-width: 20rem',
    editor: 'textarea'
  }
];

async function resolveEntity() {
  const routeEntity = router.options.history.state?.entity;
  const entityId = Number(route.params.id);

  entity.value = routeEntity || null;

  if (!entity.value) {
    const response = await entityManager.getEntities();
    entity.value = response.data.find(item => Number(item.id) === entityId) || null;
  }

  if (!entity.value) {
    showPopup('Erro', 'Entidade não encontrada.');
    router.replace('/entity');
  }
}

async function loadPersons() {
  if (!entity.value) return;

  loading.value = true;
  const response = await entityManager.getEntityPersons(entity.value.id, filter.value);

  persons.value = response.data.map(person => ({
    ...person,
    _rowKey: `${person.family_id}-${person.person_id}`,
    birth_date: familiesObj.formatDateToUser(person.birth_date)
  }));
  originalPersons.value = JSON.parse(JSON.stringify(persons.value));
  editingRows.value = [];

  loading.value = false;
  return response;
}

function getUpdatedPersons() {
  return persons.value.filter(person => {
    const original = originalPersons.value.find(item => item._rowKey === person._rowKey);
    return original && (original.status !== person.status || original.notes !== person.notes);
  });
}

function hasPendingChanges() {
  return getUpdatedPersons().length > 0 || editingRows.value.length > 0;
}

// The search reloads the list, so unsaved edits would be lost
async function search() {
  if (hasPendingChanges() && !confirm('Existem alterações não salvas. Deseja descartá-las?')) {
    return;
  }

  const response = await loadPersons();

  if (!response.ok) {
    showPopup('Erro', response.message);
  } else if (!response.data.length) {
    showPopup('Aviso', 'Nenhum cadastro encontrado.');
  }
}

// Row edits only change the local list; they are sent to the API by "Salvar"
function savePerson(event) {
  const person = event.newData;
  const index = persons.value.findIndex(item => item._rowKey === person._rowKey);

  if (index !== -1) {
    persons.value[index] = person;
  }
}

async function saveAll() {
  if (editingRows.value.length) {
    showPopup('Erro', 'Confirme ou cancele as linhas em edição antes de salvar.');
    return;
  }

  const updated = getUpdatedPersons();

  if (!updated.length) {
    showPopup('Aviso', 'Nenhuma alteração para salvar.');
    return;
  }

  const errors = [];

  for (const person of updated) {
    const response = await entityManager.updatePersonEntity(
      person.person_id,
      entity.value.id,
      person
    );
    if (!response.ok) errors.push(`${person.name}: ${response.message}`);
  }

  const reload = await loadPersons();
  if (!reload.ok) errors.push(reload.message);

  showResultPopup(errors, 'Todas as alterações foram salvas.');
}

async function handleAction({ action, item: person }) {
  const leavesPage = action.event === 'family' || action.event === 'log';
  if (leavesPage && hasPendingChanges() && !confirm('Existem alterações não salvas. Deseja descartá-las?')) {
    return;
  }

  if (action.event === 'family') {
    const response = await familiesObj.searchFamilies({ id: person.family_id });

    if (!response.ok) {
      showPopup('Erro', response.message);
      return;
    }

    const family = response.data.find(
      item => Number(item.id) === Number(person.family_id)
    );

    if (family) {
      router.push({
        name: 'manage-family',
        params: { id: family.id },
        state: { family }
      });
    }
    return;
  }

  if (action.event === 'log') {
    router.push({
      name: 'entity-person-log',
      params: { id: entity.value.id, personId: person.person_id },
      state: {
        entity: { ...entity.value },
        person: { person_id: person.person_id, name: person.name }
      }
    });
    return;
  }

  if (action.event !== 'delete') return;

  if (!confirm(`Tem certeza que deseja excluir a associação com "${person.name}"?`)) {
    return;
  }

  const response = await entityManager.removePersonEntity(
    person.person_id,
    entity.value.id
  );

  if (!response.ok) {
    showPopup('Erro', response.message);
    return;
  }

  persons.value = persons.value.filter(item => item._rowKey !== person._rowKey);
  originalPersons.value = originalPersons.value.filter(item => item._rowKey !== person._rowKey);
  editingRows.value = editingRows.value.filter(item => item._rowKey !== person._rowKey);
  showPopup('Sucesso', 'Associação removida.');
}

// Persons are only loaded when the user clicks "Buscar"
onMounted(resolveEntity);
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound subpageSearch">
      <Button
        label="Voltar para Entidades"
        icon="pi pi-arrow-left"
        @click="router.back()"
        style="margin-bottom: 20px;"
      />

      <template v-if="entity">
        <h2>Cadastros relacionados: {{ entity.name }}</h2>

        <FamilyInputs
          v-model="filter"
          :fields="filterFields"
          action-name="Buscar"
          submit-on-enter
          @submit="search"
        />
      </template>
    </div>

    <div class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyDataTable
          :rows="persons"
          :columns="columns"
          :actions="actions"
          data-key="_rowKey"
          table-style="min-width: 55rem"
          v-model:editingRows="editingRows"
          editable
          @action="handleAction"
          @save="savePerson"
        />

        <Button
          label="Salvar"
          @click="saveAll"
          class="submitButton borderRound masterActionButton"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}

.masterActionButton {
  width: 20%;
  margin-top: 20px;
}
</style>
