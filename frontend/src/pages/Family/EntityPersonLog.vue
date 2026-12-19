<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import { entityPersonLogRegistryOptions } from '../../js/familyFields';
import familiesObj from '../../js/familyManager';
import showPopup, { showResultPopup } from '../../js/myPopup';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
const canEditFamily = mercadoSolidarioSettings.capabilities.family;

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const person = ref(null);
const logs = ref([]);
const originalLogs = ref([]);
// Existing logs removed locally, deleted in the API by "Salvar"
const removedLogs = ref([]);
const editingRows = ref([]);
const loading = ref(false);
const isSaving = ref(false);

// Empty values are skipped by buildQueryString, so all records are listed by default
const filter = ref({ start_date: null, end_date: null, registry: '' });

const registryFilterOptions = [
  ...entityPersonLogRegistryOptions,
  { value: '', label: 'Todos' }
];
const actions = canEditFamily ? [
  { icon: 'trash', event: 'delete', title: 'Excluir registro', severity: 'danger' }
] : [];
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
  loading.value = true;

  const response = await entityManager.getEntityPersonLogs(entity.value.id, {
    person_id: person.value.person_id,
    start_date: dateObjectToApi(filter.value.start_date),
    end_date: dateObjectToApi(filter.value.end_date),
    registry: filter.value.registry
  });

  logs.value = response.data.map(buildLogRow);
  originalLogs.value = JSON.parse(JSON.stringify(logs.value));
  removedLogs.value = [];
  editingRows.value = [];

  loading.value = false;
  return response;
}

function isLogChanged(log) {
  const original = originalLogs.value.find(item => item.id === log.id);
  return original && (
    original.date !== log.date ||
    original.time !== log.time ||
    original.registry !== log.registry
  );
}

function hasPendingChanges() {
  return editingRows.value.length > 0 ||
    removedLogs.value.length > 0 ||
    logs.value.some(log => log.isNew || isLogChanged(log));
}

// The search reloads the list, so unsaved edits would be lost
async function search() {
  if (hasPendingChanges() && !confirm('Existem alterações não salvas. Deseja descartá-las?')) {
    return;
  }

  const response = await loadLogs();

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
  editingRows.value = [...editingRows.value, log];
}

// Row edits only change the local list; they are sent to the API by "Salvar"
function saveLog(event) {
  const { date, time, registry } = event.newData;
  const original = event.data;

  if (!date || !time || !registry) {
    showPopup('Erro', 'Informe data, hora e registro.');
    // Keep the row in edit mode so the user can fix it
    editingRows.value = [...editingRows.value, original];
    return;
  }

  const index = logs.value.findIndex(item => item.id === original.id);
  if (index !== -1) {
    logs.value[index] = { ...event.newData };
  }
}

function cancelLog(event) {
  if (!event.data.isNew) return;

  logs.value = logs.value.filter(item => item.id !== event.data.id);
}

// Removal is local; existing logs are deleted in the API by "Salvar"
function handleAction({ action, item: log }) {
  if (action.event !== 'delete') return;

  if (!log.isNew) removedLogs.value.push(log);

  logs.value = logs.value.filter(item => item.id !== log.id);
  editingRows.value = editingRows.value.filter(item => item.id !== log.id);
}

function logToApi(log) {
  return {
    date: familiesObj.formatDateToApi(log.date),
    time: log.time,
    registry: log.registry
  };
}

async function saveAll() {
  if (editingRows.value.length) {
    showPopup('Erro', 'Confirme ou cancele as linhas em edição antes de salvar.');
    return;
  }

  if (!hasPendingChanges()) {
    showPopup('Aviso', 'Nenhuma alteração para salvar.');
    return;
  }

  isSaving.value = true;
  const errors = [];
  const label = log => `${log.date} ${log.time}`;

  for (const log of removedLogs.value) {
    const response = await entityManager.removeEntityPersonLog(entity.value.id, log.id);
    if (!response.ok) errors.push(`${label(log)}: ${response.message}`);
  }

  for (const log of logs.value) {
    let response = null;

    if (log.isNew) {
      response = await entityManager.addEntityPersonLog(entity.value.id, {
        ...logToApi(log),
        person_id: person.value.person_id
      });
    } else if (isLogChanged(log)) {
      response = await entityManager.updateEntityPersonLog(entity.value.id, log.id, logToApi(log));
    }

    if (response && !response.ok) errors.push(`${label(log)}: ${response.message}`);
  }

  const reload = await loadLogs();
  if (!reload.ok) errors.push(reload.message);

  isSaving.value = false;
  showResultPopup(errors, 'Todas as alterações foram salvas.');
}

onMounted(async () => {
  await resolveEntityAndPerson();
  if (!entity.value || !person.value) return;

  const response = await loadLogs();
  if (!response.ok) {
    showPopup('Erro ao buscar registros', response.message);
  }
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
          <Button label="Buscar" @click="search" class="submitButton borderRound searchButton" />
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
          :editable="canEditFamily"
          @add="addLog"
          @action="handleAction"
          @save="saveLog"
          @cancel="cancelLog"
        />

        <Button
          v-if="canEditFamily"
          label="Salvar"
          @click="saveAll"
          :loading="isSaving"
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

.field {
  margin-bottom: 1rem;
}

.searchButton {
  width: 15%;
}

.masterActionButton {
  width: 20%;
  margin-top: 20px;
}
</style>
