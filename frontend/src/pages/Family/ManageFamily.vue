<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyInputs from '../../components/FamilyInputs.vue';
import familyFields, { normalizePeriod, RELATION_TITULAR } from '../../js/familyFields';
import FamilyPersonCRUD from '../../components/FamilyPersonCRUD.vue';
import familiesObj from '../../js/familyManager';
import showPopup, { showResultPopup } from '../../js/myPopup';
import Button from 'primevue/button';

const route = useRoute();
const router = useRouter();

const selectedFamily = ref(null);
const familyForm = ref(null);
const members = ref([]);
const originalMembers = ref([]);
const loadingMembers = ref(false);
const personCrudRef = ref(null);

const familyFormFields = [
  familyFields.year,
  familyFields.period,
  familyFields.addr_cep,
  familyFields.addr_number,
  familyFields.addr_compl,
  familyFields.notes
];

function formatDateForApi(dateStr) {
  if (!dateStr) return null;
  const digits = String(dateStr).replace(/\D/g, '');
  if (digits.length < 8) return null;

  const day = digits.substring(0, 2);
  const month = digits.substring(2, 4);
  const year = digits.substring(4, 8);
  return `${year}-${month}-${day}`;
}

function formatDateForDisplay(dateStr) {
  if (!dateStr) return null;
  if (dateStr.includes('/')) return dateStr;

  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function resolveFamily() {
  const routeFamily = router.options.history.state?.family;
  const familyId = Number(route.params.id);

  selectedFamily.value = routeFamily || familiesObj.families.value.find(
    family => Number(family.id) === familyId
  ) || null;

  if (selectedFamily.value) {
    familyForm.value = {
      ...selectedFamily.value,
      period: normalizePeriod(selectedFamily.value.period)
    };
  } else {
    showPopup('Erro', 'Família não encontrada.');
    router.replace('/search');
  }
}

async function loadMembers() {
  if (!selectedFamily.value) return;

  loadingMembers.value = true;
  const response = await familiesObj.getMembers(selectedFamily.value.id);

  if (response.ok) {
    const mapped = response.data.map(person => ({
      ...person,
      _tempId: `existing-${person.person_id}`,
      birth_date: formatDateForDisplay(person.birth_date)
    }));

    members.value = mapped;
    originalMembers.value = JSON.parse(JSON.stringify(mapped));
  } else {
    members.value = [];
    originalMembers.value = [];
  }

  loadingMembers.value = false;
  return response;
}

function getCurrentMembers() {
  return personCrudRef.value
    ? personCrudRef.value.getSyncedMembers()
    : members.value;
}

// Sends the member changes; returns the error messages of the failed requests
async function saveMembers(currentMembers) {
  const familyId = selectedFamily.value.id;
  const errors = [];

  const currentPersonIds = currentMembers
    .filter(member => member.person_id)
    .map(member => member.person_id);

  const removed = originalMembers.value.filter(
    original => original.person_id && original.relation !== RELATION_TITULAR &&
      !currentPersonIds.includes(original.person_id)
  );

  for (const member of removed) {
    const response = await familiesObj.removeMember(familyId, member.person_id);
    if (!response.ok) errors.push(`${member.name}: ${response.message}`);
  }

  for (const member of currentMembers) {
    if (member.isNew || !member.person_id) {
      const response = await familiesObj.addMember(familyId, {
        name: member.name,
        relation: member.relation,
        birth_date: formatDateForApi(member.birth_date),
        cpf: member.cpf,
        phone: member.phone
      });
      if (!response.ok) errors.push(`${member.name}: ${response.message}`);
    }
  }

  for (const member of currentMembers) {
    if (!member.person_id || member.isNew) continue;

    const original = originalMembers.value.find(
      item => item.person_id === member.person_id
    );

    if (!original) continue;

    const isChanged = original.name !== member.name ||
      original.relation !== member.relation ||
      original.birth_date !== member.birth_date ||
      original.cpf !== member.cpf ||
      original.phone !== member.phone;

    if (!isChanged) continue;

    const response = await familiesObj.updateMember(familyId, {
      person_id: member.person_id,
      name: member.name,
      relation: member.relation,
      birth_date: formatDateForApi(member.birth_date),
      cpf: member.cpf,
      phone: member.phone
    });

    if (!response.ok) {
      errors.push(`${member.name}: ${response.message}`);
    } else if (member.relation === RELATION_TITULAR) {
      selectedFamily.value.name = member.name;
    }
  }

  return errors;
}

async function updateFamilyDetails() {
  const currentMembers = getCurrentMembers();

  const invalid = currentMembers.some(
    member => !member.name || member.name.trim() === '' ||
      !member.relation || member.relation.trim() === ''
  );

  if (invalid) {
    showPopup('Erro', 'Todos os membros devem ter Nome e Relação preenchidos.');
    return;
  }

  const titular = currentMembers.find(member => member.relation === RELATION_TITULAR);
  const updatedFamily = { ...familyForm.value };

  if (titular) {
    updatedFamily.name = titular.name;
    updatedFamily.cpf = titular.cpf;
    updatedFamily.phone = titular.phone;
    updatedFamily.birth_date = titular.birth_date;
  }

  const response = await familiesObj.updateFamily(updatedFamily);

  if (!response.ok) {
    showPopup('Erro', response.message);
    return;
  }

  Object.assign(selectedFamily.value, updatedFamily);

  const errors = await saveMembers(currentMembers);

  if (!errors.length) {
    const reload = await loadMembers();
    if (!reload.ok) errors.push(reload.message);
  }

  showResultPopup(errors, 'Todas as alterações foram salvas.');
}

onMounted(async () => {
  resolveFamily();
  if (!selectedFamily.value) return;

  const response = await loadMembers();
  if (!response.ok) showPopup('Erro', response.message);
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <Button
        label="Voltar"
        icon="pi pi-arrow-left"
        @click="router.back()"
        style="margin-bottom: 20px;"
      />

      <template v-if="selectedFamily">
        <h1>Gerenciar Família: {{ selectedFamily.name }}</h1>

        <div v-if="loadingMembers" class="fullWidth">
          <Loading />
        </div>

        <div v-else class="fullWidth membersList">
          <h2>Dados da Família</h2>
          <FamilyInputs
            v-model="familyForm"
            :fields="familyFormFields"
          />

          <FamilyPersonCRUD
            ref="personCrudRef"
            v-model:members="members"
          />

          <Button
            label="Salvar"
            @click="updateFamilyDetails"
            class="submitButton borderRound masterActionButton"
          />
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.membersList {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.fullWidth {
  width: 100%;
}

.masterActionButton {
  width: 20%;
  margin-top: 10px;
  align-self: center;
}
</style>
