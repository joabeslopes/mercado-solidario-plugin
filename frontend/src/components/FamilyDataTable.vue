<script setup>
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Dropdown from 'primevue/dropdown';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';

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

function onRowEditSave(event) {
  emit('save', event);
}

function onRowEditCancel(event) {
  emit('cancel', event);
}
</script>

<template>
  <div class="fullWidth familyDataTable">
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
        :header="addButton ? '' : 'Editar'"
        :style="editorStyle"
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
              class="fullWidth"
            />
            <Dropdown
              v-else-if="column.editor === 'dropdown'"
              v-model="data[field]"
              :options="column.options"
              :optionLabel="column.optionLabel"
              :optionValue="column.optionValue"
              :placeholder="column.placeholder"
              class="fullWidth"
            />
            <Textarea
              v-else-if="column.editor === 'textarea'"
              v-model="data[field]"
              :rows="column.rows || 1"
              class="fullWidth"
            />
            <InputMask
              v-else-if="column.editor === 'input-mask'"
              v-model="data[field]"
              :mask="column.mask"
              :placeholder="column.placeholder"
              class="fullWidth"
            />
            <InputText
              v-else-if="column.editor === 'input'"
              v-model="data[field]"
              :placeholder="column.placeholder"
              class="fullWidth"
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

.addButton {
  width: 100%;
  display: flex;
  justify-content: center;
}
</style>
