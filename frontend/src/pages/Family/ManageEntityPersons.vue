<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import entityPersonStatusOptions from '../../js/entityPersonStatusOptions';
import familiesObj from '../../js/familyManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Select from 'primevue/select';

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const persons = ref([]);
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

const periods = [
  { label: '1 (Janeiro a Junho)', value: 1 },
  { label: '2 (Julho a Dezembro)', value: 2 },
  { label: 'Todos', value: '' }
];
const statusFilterOptions = [
  ...entityPersonStatusOptions,
  { value: '', label: 'Todos' }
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
    const entities = await entityManager.getEntities();
    entity.value = entities.find(item => Number(item.id) === entityId) || null;
  }

  if (!entity.value) {
    showPopup('Erro', 'Entidade não encontrada.');
    router.replace('/entity');
  }
}

async function loadPersons() {
  if (!entity.value) return;

  loading.value = true;
  const personRows = await entityManager.getEntityPersons(entity.value.id, filter.value);

  persons.value = personRows.map(person => ({
    ...person,
    _rowKey: `${person.family_id}-${person.person_id}`,
    birth_date: familiesObj.formatDateToUser(person.birth_date)
  }));

  loading.value = false;
}

async function savePerson(event) {
  const person = event.newData;
  const ok = await entityManager.updatePersonEntity(
    person.person_id,
    entity.value.id,
    person
  );

  if (ok) {
    await loadPersons();
  }
}

async function handleAction({ action, item: person }) {
  if (action.event === 'family') {
    const families = await familiesObj.searchFamilies({ id: person.family_id });
    const family = families?.find(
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

  const ok = await entityManager.removePersonEntity(
    person.person_id,
    entity.value.id
  );

  if (ok) {
    await loadPersons();
  }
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

        <div class="divSubpage borderRound fullWidth">
          <div class="field fullWidth">
            <p>Ano</p>
            <InputNumber v-model="filter.year" :useGrouping="false" class="fullWidth" />
          </div>
          <div class="field fullWidth">
            <p>Período</p>
            <Select v-model="filter.period" :options="periods" optionLabel="label" optionValue="value" placeholder="Selecione o período" class="fullWidth" />
          </div>
          <div class="field fullWidth">
            <p>Status</p>
            <Select v-model="filter.status" :options="statusFilterOptions" optionLabel="label" optionValue="value" placeholder="Selecione o status" class="fullWidth" />
          </div>
          <div class="field fullWidth">
            <p>Nome</p>
            <InputText v-model="filter.name" placeholder="Nome completo" class="fullWidth" @keyup.enter="loadPersons" />
          </div>
          <div class="field fullWidth">
            <p>CPF</p>
            <InputMask v-model="filter.cpf" mask="999.999.999-99" placeholder="000.000.000-00" class="fullWidth" @keyup.enter="loadPersons" />
          </div>
          <div class="field fullWidth">
            <p>Telefone</p>
            <InputMask v-model="filter.phone" mask="(99) 99999-9999" placeholder="(00) 00000-0000" class="fullWidth" @keyup.enter="loadPersons" />
          </div>
          <Button label="Buscar" @click="loadPersons" class="submitButton borderRound searchButton" />
        </div>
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
          editable
          @action="handleAction"
          @save="savePerson"
        />
      </div>
    </div>
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}

.field {
  margin-bottom: 1rem;
}

.searchButton {
  width: 15%;
}
</style>
