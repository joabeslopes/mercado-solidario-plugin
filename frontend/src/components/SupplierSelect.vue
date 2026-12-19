<script setup>
import { computed } from 'vue';
import supplierManager from '../js/supplierManager';

const props = defineProps({
  supplierObj: supplierManager,
  placeholder: {
    type: String,
    default: 'Selecionar fornecedor'
  }
});

// Selected supplier id ('' when none); each page decides where it is kept
const selectedId = defineModel({ default: '' });

const supplierOptions = computed(() =>
  Object.values(props.supplierObj.allSuppliers.value)
    .sort((a, b) => a.name.localeCompare(b.name))
);

</script>

<template>
  <div class="supplier-select">
    <label for="supplierSelect">Fornecedor</label>
    <select id="supplierSelect" v-model="selectedId">
      <option value="">{{ placeholder }}</option>
      <option v-for="supplier in supplierOptions" :key="supplier.id" :value="supplier.id">
        {{ supplier.name }}
      </option>
    </select>
  </div>
</template>

<style scoped>
.supplier-select {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 5px;
  text-align: center;
}

.supplier-select label {
  font-weight: bold;
  font-size: 14px;
}

/* Prefixed with .supplier-select to outweigh the WordPress admin
   '.wp-core-ui select' rules, which darken the select on hover and focus */
.supplier-select select,
.supplier-select select:hover,
.supplier-select select:focus {
  border-radius: 6px;
  border: 1px solid #ffffff;
  background-color: transparent;
  color: #ffffff;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  height: 38px;
  text-align: center;
  box-shadow: none;
}

.supplier-select select:focus {
  border-color: #007bff;
  outline: none;
}

.supplier-select select option {
  background-color: #111111;
  color: #ffffff;
}
</style>
