<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import entityPersonLogRegistryOptions from '../../js/entityPersonLogRegistryOptions';
import familiesObj from '../../js/familyManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const person = ref(null);
const logs = ref([]);
const editingRows = ref([]);
const loading = ref(false);

// Empty values are skipped by buildQueryString, so all records are listed by default
const filter = ref({ start_date: null, end_date: null, registry: '' });

const registryFilterOptions = [
  ...entityPersonLogRegistryOptions,
  { value: '', label: 'Todos' }
];
const actions = [
  { icon: 'trash', event: 'delete', title: 'Excluir registro', severity: 'danger', visible: row => !row.isNew }
];
const columns = [
  {
    field: 'date',
    header: 'Data',
    sortable: true,
    editor: 'input-mask',
    mask: '99/99/9999',
    placeholder: 'DD/MM/AAAA'
  },
  {
    field: 'time',
    header: 'Hora',
    editor: 'input-mask',
    mask: '99:99',
    placeholder: 'HH:MM'
  },
  {
    field: 'registry',
    header: 'Registro',
    editor: 'select',
    options: entityPersonLogRegistryOptions,
    optionLabel: 'label',
    optionValue: 'value',
    placeholder: 'Selecione'
  }
];
const addButton = {
  icon: 'plus',
  title: 'Adicionar Registro',
  severity: 'success'
};

const pad = value => String(value).padStart(2, '0');

// Date object -> YYYY-MM-DD using local time (toISOString would shift to UTC)
function dateObjectToApi(date) {
  if (!(date instanceof Date)) return '';
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

function currentTime() {
  const now = new Date();
  return `${pad(now.getHours())}:${pad(now.getMinutes())}`;
}

function buildLogRow(log) {
  return {
    ...log,
    date: familiesObj.formatDateToUser(log.date),
    // HH:MM:SS (API) -> HH:MM (user)
    time: typeof log.time === 'string' ? log.time.slice(0, 5) : ''
  };
}

async function resolveEntityAndPerson() {
  const state = router.options.history.state;
  const entityId = Number(route.params.id);
  const personId = Number(route.params.personId);

  entity.value = state?.entity || null;
  person.value = state?.person || null;

  if (!entity.value) {
    const response = await entityManager.getEntities();
    entity.value = response.data.find(item => Number(item.id) === entityId) || null;
  }

  if (entity.value && !person.value) {
    const response = await entityManager.getEntityPersons(entity.value.id);
    person.value = response.data.find(item => Number(item.person_id) === personId) || null;
  }

  if (!entity.value || !person.value) {
    showPopup('Erro', 'Entidade ou pessoa não encontrada.');
    router.replace('/entity');
  }
}

async function loadLogs() {
  if (!entity.value || !person.value) return;

  loading.value = true;
  editingRows.value = [];

  const response = await entityManager.getEntityPersonLogs(entity.value.id, {
    person_id: person.value.person_id,
    start_date: dateObjectToApi(filter.value.start_date),
    end_date: dateObjectToApi(filter.value.end_date),
    registry: filter.value.registry
  });

  logs.value = response.data.map(buildLogRow);
  loading.value = false;

  if (!response.ok) {
    showPopup('Erro ao buscar registros', response.message);
  }
}

function addLog() {
  const log = {
    id: `new-${Date.now()}`,
    date: familiesObj.formatDateToUser(dateObjectToApi(new Date())),
    time: currentTime(),
    registry: '',
    isNew: true
  };

  logs.value.unshift(log);
  editingRows.value = [log];
}

async function saveLog(event) {
  const { date, time, registry } = event.newData;
  const original = event.data;

  if (!date || !time || !registry) {
    showPopup('Erro', 'Informe data, hora e registro.');
    // Keep the new row in edit mode so the user can fix it
    if (original.isNew) editingRows.value = [original];
    return;
  }

  const data = {
    date: familiesObj.formatDateToApi(date),
    time,
    registry
  };

  const response = original.isNew
    ? await entityManager.addEntityPersonLog(entity.value.id, {
        ...data,
        person_id: person.value.person_id
      })
    : await entityManager.updateEntityPersonLog(entity.value.id, original.id, data);

  if (!response.ok) {
    showPopup('Erro ao salvar registro', response.message);
    if (original.isNew) editingRows.value = [original];
    return;
  }

  const index = logs.value.findIndex(item => item.id === original.id);
  if (index !== -1) {
    logs.value[index] = buildLogRow(response.data);
  }
  showPopup('Sucesso', 'Registro salvo');
}

function cancelLog(event) {
  if (!event.data.isNew) return;

  logs.value.splice(event.index, 1);
}

async function handleAction({ action, item: log }) {
  if (action.event !== 'delete') return;

  if (!confirm(`Tem certeza que deseja excluir o registro de ${log.date} ${log.time}?`)) {
    return;
  }

  const response = await entityManager.removeEntityPersonLog(entity.value.id, log.id);

  if (!response.ok) {
    showPopup('Erro ao remover registro', response.message);
    return;
  }

  logs.value = logs.value.filter(item => item.id !== log.id);
  showPopup('Sucesso', 'Registro removido.');
}

onMounted(async () => {
  await resolveEntityAndPerson();
  await loadLogs();
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound subpageSearch">
      <Button
        label="Voltar para Cadastros"
        icon="pi pi-arrow-left"
        @click="router.back()"
        style="margin-bottom: 20px;"
      />

      <template v-if="entity && person">
        <h2>Registros: {{ person.name }}</h2>
        <p>Entidade: {{ entity.name }}</p>

        <div class="divSubpage borderRound fullWidth">
          <div class="field fullWidth">
            <p>Data inicial</p>
            <DatePicker v-model="filter.start_date" dateFormat="dd/mm/yy" showIcon showButtonBar class="fullWidth" />
          </div>
          <div class="field fullWidth">
            <p>Data final</p>
            <DatePicker v-model="filter.end_date" dateFormat="dd/mm/yy" showIcon showButtonBar class="fullWidth" />
          </div>
          <div class="field fullWidth">
            <p>Registro</p>
            <Select v-model="filter.registry" :options="registryFilterOptions" optionLabel="label" optionValue="value" placeholder="Selecione o registro" class="fullWidth" />
          </div>
          <Button label="Buscar" @click="loadLogs" class="submitButton borderRound searchButton" />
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
          :rows="logs"
          :columns="columns"
          :actions="actions"
          :add-button="addButton"
          v-model:editingRows="editingRows"
          table-style="min-width: 30rem"
          editable
          @add="addLog"
          @action="handleAction"
          @save="saveLog"
          @cancel="cancelLog"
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
