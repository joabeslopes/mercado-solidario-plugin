<script setup>
import { ref, defineEmits, defineProps, watch } from 'vue';
import InputText from 'primevue/inputtext';
import InputMask from 'primevue/inputmask';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import FamilyPersonCRUD from './FamilyPersonCRUD.vue';

const props = defineProps(['family', 'members', 'action_name']);
const emit = defineEmits(['send', 'update:family', 'update:members']);

const newFamily = ref({...props.family});
const localMembers = ref([]);
const personCrudRef = ref(null);

function normalizePeriod(period) {
  if (period === '' || period === null || period === undefined) {
    return '';
  }

  const numericPeriod = Number(period);
  return numericPeriod === 1 || numericPeriod === 2 ? numericPeriod : period;
}

// Watch for prop changes to update the internal ref
watch(() => props.family, (newValue) => {
  const currentStr = JSON.stringify(newFamily.value);
  const normalizedFamily = {
    ...newValue,
    period: normalizePeriod(newValue.period)
  };
  const newStr = JSON.stringify(normalizedFamily);
  if (currentStr !== newStr) {
    newFamily.value = normalizedFamily;
  }
}, { deep: true, immediate: true });

// Emit internal changes to parent
watch(newFamily, (newValue) => {
  emit('update:family', newValue);
}, { deep: true });

watch(() => props.members, (newValue) => {
  if (JSON.stringify(newValue) !== JSON.stringify(localMembers.value)) {
    localMembers.value = newValue ? [...newValue] : [];
  }
}, { deep: false, immediate: true });

watch(localMembers, (newValue) => {
  emit('update:members', newValue);
}, { deep: true });

const periods = ref([
    { label: '1 (Janeiro a Junho)', value: 1 },
    { label: '2 (Julho a Dezembro)', value: 2 },
    { label: 'Todos', value: '' }
]);

function getSyncedMembers() {
  return personCrudRef.value ? personCrudRef.value.getSyncedMembers() : localMembers.value;
}

function resetPrincipal() {
  if (personCrudRef.value) {
    personCrudRef.value.resetPrincipal();
  } else {
    localMembers.value = [];
  }
}

function sendFamily() {
  const members = getSyncedMembers();
  const principal = members.find(member => member.relation === 'Principal');

  if (principal) {
    newFamily.value.name = principal.name;
    newFamily.value.cpf = principal.cpf;
    newFamily.value.phone = principal.phone;
    newFamily.value.birth_date = principal.birth_date;
  }

  emit('send', newFamily.value);
}

defineExpose({
  getSyncedMembers,
  resetPrincipal
});

</script>

<template>

  <div class="divSubpage borderRound fullWidth">

    <div class="field fullWidth">
        <p>Ano</p>
        <InputNumber v-model="newFamily.year" :useGrouping="false" class="fullWidth" />
    </div>

    <div class="field fullWidth">
        <p>Período</p>
        <Select v-model="newFamily.period" :options="periods" optionLabel="label" optionValue="value" placeholder="Selecione o período" class="fullWidth" />
    </div>

    <div class="field fullWidth">
        <p>CEP</p>
        <InputMask v-model="newFamily.addr_cep" mask="99999-999" class="fullWidth" />
    </div>

    <div class="field fullWidth">
        <p>Número da casa</p>
        <InputNumber v-model="newFamily.addr_number" :useGrouping="false" class="fullWidth" />
    </div>

    <div class="field fullWidth">
        <p>Complemento do endereço</p>
        <InputText v-model="newFamily.addr_compl" class="fullWidth" />
    </div>

    <div class="field fullWidth">
        <p>Observações</p>
        <Textarea v-model="newFamily.notes" rows="3" class="fullWidth" />
    </div>

    <FamilyPersonCRUD
      ref="personCrudRef"
      v-model:members="localMembers"
    />

    <p></p>
    <Button v-if="props.action_name" :label="props.action_name" @click="sendFamily" class="submitButton borderRound familyActionButton" />

  </div>

</template>

<style scoped>
  .field {
    margin-bottom: 1rem;
  }

  .familyActionButton{
    width: 15%;
  }
</style>