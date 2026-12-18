<script setup>
import { ref, computed, watch } from 'vue';
import Dialog from 'primevue/dialog';
import FileUpload from 'primevue/fileupload';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Checkbox from 'primevue/checkbox';
import Button from 'primevue/button';
import csvHandler from '../js/csvHandler';
import showPopup from '../js/myPopup';

// Popup that maps each CSV column to one of `fieldOptions` (or ignores it).
// Columns whose name matches an option's label, header, field, value or
// aliases start with that option selected.
// It only reads the column names; on "Importar" it emits
// { file, separator, columns: [{ index, name, field }] }, field null when ignored,
// and the parent parses the whole file.
const props = defineProps({
  fieldOptions: {
    type: Array,
    required: true
  },
  title: {
    type: String,
    default: 'Importar CSV'
  },
  // Set by the parent while it processes the import
  loading: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['import']);
const visible = defineModel('visible', { type: Boolean, default: false });

const file = ref(null);
const separator = ref(';');
const fileText = ref('');
// One entry per CSV column: { index, name, field, ignore }
const columns = ref([]);

async function onFileSelect(event) {
  file.value = event.files?.[0] ?? null;
  fileText.value = '';
  columns.value = [];

  if (!file.value) {
    return;
  }

  try {
    fileText.value = await new csvHandler(separator.value).readFile(file.value);
  } catch (error) {
    showPopup('Erro', `Não foi possível ler o arquivo: ${error.message}`);
    return;
  }

  loadColumns();
}

function loadColumns() {
  if (!fileText.value || !separator.value) {
    columns.value = [];
    return;
  }

  const headers = new csvHandler(separator.value).parseHeaders(fileText.value);
  const used = new Set();

  columns.value = headers.map((name, index) => {
    const field = guessField(name, used);
    if (field) {
      used.add(field);
    }

    return { index, name, field, ignore: false };
  });
}

// Option matching the column name (label, header, field name or alias),
// skipping options already taken by a previous column; null leaves it to the user
function guessField(name, used) {
  const available = props.fieldOptions.filter(option => !used.has(option.value));
  const option = csvHandler.findOption(name, available, ['label', 'header', 'field', 'value', 'aliases']);

  return option ? option.value : null;
}

// Typing another separator splits the column names again
watch(separator, loadColumns);

// An option already chosen in another column cannot be chosen again
function optionsFor(column) {
  const used = new Set(
    columns.value
      .filter(item => item !== column && !item.ignore && item.field)
      .map(item => item.field)
  );

  return props.fieldOptions.map(option => ({
    ...option,
    disabled: used.has(option.value)
  }));
}

function onIgnoreChange(column) {
  if (column.ignore) {
    column.field = null;
  }
}

const canImport = computed(() =>
  columns.value.length > 0 &&
  columns.value.every(column => column.ignore || column.field) &&
  columns.value.some(column => !column.ignore)
);

function handleImport() {
  emit('import', {
    file: file.value,
    separator: separator.value,
    columns: columns.value.map(({ index, name, field, ignore }) => ({
      index,
      name,
      field: ignore ? null : field
    }))
  });
}

function reset() {
  file.value = null;
  fileText.value = '';
  separator.value = ';';
  columns.value = [];
}
</script>

<template>
  <Dialog
    v-model:visible="visible"
    :header="title"
    modal
    :draggable="false"
    :style="{ width: '50rem' }"
    :breakpoints="{ '768px': '95vw' }"
    @after-hide="reset"
  >
    <div class="csvImport">
      <div class="fixedFields">
        <div class="field">
          <label>Arquivo</label>
          <FileUpload
            mode="basic"
            accept=".csv,text/csv"
            chooseLabel="Selecionar arquivo"
            customUpload
            @select="onFileSelect"
          />
        </div>

        <div class="field">
          <label for="csvSeparator">Separador</label>
          <InputText
            id="csvSeparator"
            v-model="separator"
            class="separatorInput"
            :invalid="!separator"
          />
        </div>
      </div>

      <div v-if="columns.length" class="mapping">
        <div class="mappingRow mappingHeader">
          <span>Coluna do CSV</span>
          <span>Campo</span>
          <span>Ignorar</span>
        </div>

        <div
          v-for="column in columns"
          :key="column.index"
          class="mappingRow"
        >
          <InputText :modelValue="column.name" readonly disabled class="fullWidth" />
          <Select
            v-model="column.field"
            :options="optionsFor(column)"
            optionLabel="label"
            optionValue="value"
            optionDisabled="disabled"
            placeholder="Selecione o campo"
            :disabled="column.ignore"
            showClear
            class="fullWidth"
          />
          <div class="ignoreCell">
            <Checkbox
              v-model="column.ignore"
              binary
              @change="onIgnoreChange(column)"
            />
          </div>
        </div>
      </div>

      <p v-else-if="file" class="emptyMessage">
        Nenhuma coluna encontrada no arquivo.
      </p>
    </div>

    <template #footer>
      <Button
        label="Importar"
        icon="pi pi-file-import"
        :disabled="!canImport || loading"
        :loading="loading"
        @click="handleImport"
      />
    </template>
  </Dialog>
</template>

<style scoped>
.csvImport {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.fixedFields {
  display: flex;
  flex-wrap: wrap;
  gap: 1.5rem;
  align-items: flex-end;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.separatorInput {
  width: 5rem;
}

.mapping {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.mappingRow {
  display: grid;
  grid-template-columns: 1fr 1fr 4.5rem;
  gap: 0.75rem;
  align-items: center;
}

.mappingHeader {
  font-weight: bold;
}

.ignoreCell {
  display: flex;
  justify-content: center;
}

.fullWidth {
  width: 100%;
  min-width: 0;
}

.emptyMessage {
  margin: 0;
}
</style>
