<script setup>
import { ref } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import csvHandler from '../js/csvHandler';

const props = defineProps({
  rows: {
    type: Array,
    required: true
  },
  columns: {
    type: Array,
    required: true
  },
  actions: {
    type: Array,
    default: () => []
  },
  dataKey: {
    type: String,
    default: 'id'
  },
  editable: {
    type: Boolean,
    default: false
  },
  tableStyle: {
    type: String,
    default: 'min-width: 40rem'
  },
  loading: {
    type: Boolean,
    default: false
  },
  addButton: {
    type: Object,
    default: null
  },
  editorStyle: {
    type: String,
    default: 'width: 8%'
  },
  actionsStyle: {
    type: String,
    default: 'width: 15%'
  },
  actionsBodyStyle: {
    type: String,
    default: ''
  },
  exportable: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['action', 'add', 'save', 'cancel']);
const editingRows = defineModel('editingRows', {
  type: Array,
  default: () => []
});

function handleAction(action, item, index) {
  emit('action', { action, item, index });
}

function handleAdd() {
  emit('add', props.addButton);
}

function getOptionLabel(column, value) {
  const optionValue = column.optionValue || 'value';
  const optionLabel = column.optionLabel || 'label';
  const option = column.options?.find(
    item => item[optionValue] === value
  );

  return option ? option[optionLabel] : value;
}

function getCellValue(column, item) {
  const value = item[column.field];

  if (column.format) {
    return column.format(value, item);
  }

  if (column.options) {
    return getOptionLabel(column, value);
  }

  return value;
}

// Editors get a type-based min width on mobile so typed values are not trimmed;
// a column can override it with `editorMinWidth` (e.g. '12rem')
function editorClass(column) {
  return ['fullWidth', 'cellEditor', `cellEditor-${column.editor}`];
}

function editorMinWidthStyle(column) {
  return column.editorMinWidth ? { '--editor-min-width': column.editorMinWidth } : null;
}

// Textareas expanded on mobile, keyed by row + field
const expandedEditors = ref(new Set());

function editorKey(data, field) {
  return `${data[props.dataKey]}-${field}`;
}

function isEditorExpanded(data, field) {
  return expandedEditors.value.has(editorKey(data, field));
}

function toggleEditorExpanded(data, field) {
  const key = editorKey(data, field);
  if (expandedEditors.value.has(key)) {
    expandedEditors.value.delete(key);
  } else {
    expandedEditors.value.add(key);
  }
}

const csv = new csvHandler();

function exportCsv() {
  const headers = props.columns.map(column => column.header ?? column.field);
  const values = props.rows.map(item =>
    props.columns.map(column => getCellValue(column, item))
  );

  csv.export(headers, values);
}

function onRowEditSave(event) {
  emit('save', event);
}

function onRowEditCancel(event) {
  emit('cancel', event);
}
</script>

<template>
  <div class="fullWidth familyDataTable">
    <div v-if="exportable && rows.length" class="tableToolbar">
      <Button
        icon="pi pi-file-export"
        label="Exportar CSV"
        severity="secondary"
        size="small"
        :disabled="loading"
        @click="exportCsv"
      />
    </div>
    <DataTable
      :value="rows"
      :loading="loading"
      editMode="row"
      v-model:editingRows="editingRows"
      @row-edit-save="onRowEditSave"
      @row-edit-cancel="onRowEditCancel"
      :dataKey="dataKey"
      :tableStyle="tableStyle"
      scrollable
    >
      <Column
        v-if="editable"
        :rowEditor="true"
        :style="editorStyle"
        bodyClass="rowEditorCell"
        bodyStyle="text-align:center"
        headerStyle="text-align:center"
      >
        <template v-if="addButton" #header>
          <div class="addButton">
            <Button
              :icon="`pi pi-${addButton.icon}`"
              :severity="addButton.severity"
              text
              rounded
              @click="handleAdd"
              :title="addButton.title"
            />
          </div>
        </template>
      </Column>

      <Column
        v-if="actions.length"
        header="Ações"
        :style="actionsStyle"
        :bodyStyle="actionsBodyStyle"
      >
        <template #body="slotProps">
          <div class="flex gapActions">
            <template
              v-for="action in actions"
              :key="action.event"
            >
              <Button
                v-if="!action.visible || action.visible(slotProps.data)"
                :icon="`pi pi-${action.icon}`"
                :severity="action.severity"
                text
                rounded
                @click="handleAction(action, slotProps.data, slotProps.index)"
                :title="action.title"
              />
            </template>
          </div>
        </template>
      </Column>

      <Column
        v-for="column in columns"
        :key="column.field"
        :field="column.field"
        :header="column.header"
        :sortable="column.sortable"
        :style="column.style"
      >
        <template #body="slotProps">
          {{ getCellValue(column, slotProps.data) }}
        </template>

        <template v-if="column.editor" #editor="{ data, field }">
          <template v-if="column.editorCondition && !column.editorCondition(data)">
            <span v-if="column.editorFallback === 'text'">
              {{ getCellValue(column, data) }}
            </span>
          </template>
          <template v-else>
            <Select
              v-if="column.editor === 'select'"
              v-model="data[field]"
              :options="column.options"
              :optionLabel="column.optionLabel || 'label'"
              :optionValue="column.optionValue || 'value'"
              :placeholder="column.placeholder"
              :filter="column.filter"
              :class="editorClass(column)"
              :style="editorMinWidthStyle(column)"
            />
            <div
              v-else-if="column.editor === 'textarea'"
              class="textareaEditor"
            >
              <Textarea
                v-model="data[field]"
                :rows="column.rows || 3"
                :class="[...editorClass(column), { textareaExpanded: isEditorExpanded(data, field) }]"
                :style="editorMinWidthStyle(column)"
              />
              <!-- Only shown on mobile, where the native resize handle is too small to drag -->
              <Button
                :icon="isEditorExpanded(data, field) ? 'pi pi-window-minimize' : 'pi pi-window-maximize'"
                :title="isEditorExpanded(data, field) ? 'Reduzir' : 'Expandir'"
                class="textareaToggle"
                severity="secondary"
                text
                rounded
                @click="toggleEditorExpanded(data, field)"
              />
            </div>
            <InputMask
              v-else-if="column.editor === 'input-mask'"
              v-model="data[field]"
              :mask="column.mask"
              :placeholder="column.placeholder"
              :class="editorClass(column)"
              :style="editorMinWidthStyle(column)"
            />
            <InputText
              v-else-if="column.editor === 'input'"
              v-model="data[field]"
              :placeholder="column.placeholder"
              :class="editorClass(column)"
              :style="editorMinWidthStyle(column)"
            />
          </template>
        </template>
      </Column>

      <template #empty>
        <slot name="empty" />
      </template>
    </DataTable>
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}

.familyDataTable {
  max-width: 100%;
  overflow-x: auto;
}

.flex {
  display: flex;
}

.gapActions {
  gap: 0.5rem;
}

.textareaEditor {
  display: flex;
  align-items: flex-start;
  gap: 0.25rem;
}

.textareaToggle {
  display: none;
}

@media (max-width: 768px) {
  .cellEditor {
    min-width: var(--editor-min-width, 8rem);
  }

  .cellEditor-input,
  .cellEditor-textarea {
    min-width: var(--editor-min-width, 12rem);
  }

  .textareaToggle {
    display: inline-flex;
    flex-shrink: 0;
  }

  .textareaExpanded {
    height: 14rem;
  }

  .cellEditor-select {
    min-width: var(--editor-min-width, 10rem);
  }

  /* Masked values like dates (DD/MM/AAAA) and times (HH:MM) */
  .cellEditor-input-mask {
    min-width: var(--editor-min-width, 8.5rem);
  }

  /* Keep the save/cancel buttons side by side while editing */
  .familyDataTable :deep(.rowEditorCell) {
    white-space: nowrap;
    min-width: 6rem;
  }
}

.tableToolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 0.5rem;
}

.addButton {
  width: 100%;
  display: flex;
  justify-content: center;
}
</style>
