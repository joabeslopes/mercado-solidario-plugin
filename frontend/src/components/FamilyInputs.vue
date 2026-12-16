<script setup>
import { ref } from 'vue';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';

// Dynamic form: each item of `fields` renders one input (see js/familyFields.js).
// An item with `title` and no `field` renders a section heading instead.
const props = defineProps({
  fields: {
    type: Array,
    required: true
  },
  actionName: {
    type: String,
    default: ''
  },
  // Emit `submit` when Enter is pressed on text/masked inputs
  submitOnEnter: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['submit']);
const model = defineModel({
  type: Object,
  required: true
});

function onEnter() {
  if (props.submitOnEnter) {
    emit('submit', model.value);
  }
}

// Textareas expanded on mobile, keyed by field
const expandedFields = ref(new Set());

function toggleExpanded(field) {
  if (expandedFields.value.has(field)) {
    expandedFields.value.delete(field);
  } else {
    expandedFields.value.add(field);
  }
}

function submit() {
  emit('submit', model.value);
}
</script>

<template>
  <div class="divSubpage borderRound fullWidth">
    <template v-for="(item, index) in fields" :key="item.field || `title-${index}`">
      <h3 v-if="!item.field">{{ item.title }}</h3>

      <div v-else class="field fullWidth">
        <p>{{ item.header }}</p>

        <Select
          v-if="item.editor === 'select'"
          v-model="model[item.field]"
          :options="item.options"
          :optionLabel="item.optionLabel || 'label'"
          :optionValue="item.optionValue || 'value'"
          :placeholder="item.placeholder"
          :filter="item.filter"
          class="fullWidth"
        />
        <div
          v-else-if="item.editor === 'textarea'"
          class="textareaEditor"
        >
          <Textarea
            v-model="model[item.field]"
            :rows="item.rows || 3"
            :placeholder="item.placeholder"
            :class="['fullWidth', { textareaExpanded: expandedFields.has(item.field) }]"
          />
          <!-- Only shown on mobile, where the native resize handle is too small to drag -->
          <Button
            :icon="expandedFields.has(item.field) ? 'pi pi-window-minimize' : 'pi pi-window-maximize'"
            :title="expandedFields.has(item.field) ? 'Reduzir' : 'Expandir'"
            class="textareaToggle"
            severity="secondary"
            text
            rounded
            @click="toggleExpanded(item.field)"
          />
        </div>
        <InputNumber
          v-else-if="item.editor === 'number'"
          v-model="model[item.field]"
          :useGrouping="false"
          :placeholder="item.placeholder"
          class="fullWidth"
        />
        <InputMask
          v-else-if="item.editor === 'input-mask'"
          v-model="model[item.field]"
          :mask="item.mask"
          :placeholder="item.placeholder"
          class="fullWidth"
          @keyup.enter="onEnter"
        />
        <InputText
          v-else
          v-model="model[item.field]"
          :placeholder="item.placeholder"
          class="fullWidth"
          @keyup.enter="onEnter"
        />
      </div>
    </template>

    <Button
      v-if="actionName"
      :label="actionName"
      @click="submit"
      class="submitButton borderRound inputsActionButton"
    />
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}

.field {
  margin-bottom: 1rem;
}

.inputsActionButton {
  width: 15%;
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
  .textareaToggle {
    display: inline-flex;
    flex-shrink: 0;
  }

  .textareaExpanded {
    height: 14rem;
  }
}
</style>
