<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import familiesObj from '../../js/familyManager';
import familyPersonManager from '../../js/familyPersonManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';

const route = useRoute();
const router = useRouter();

const selectedFamily = ref(null);
const members = ref([]);
const originalMembers = ref([]);
const loadingMembers = ref(false);
const familyCrudRef = ref(null);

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

  if (!selectedFamily.value) {
    showPopup('Erro', 'Família não encontrada.');
    router.replace('/search');
  }
}

async function loadMembers() {
  if (!selectedFamily.value) return;

  loadingMembers.value = true;
  const membersList = await familyPersonManager.getMembers(selectedFamily.value.id);

  if (membersList) {
    const mapped = membersList.map(person => ({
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
}

async function saveAll() {
  const currentMembers = familyCrudRef.value
    ? familyCrudRef.value.getSyncedMembers()
    : members.value;

  const invalid = currentMembers.some(
    member => !member.name || member.name.trim() === '' ||
      !member.relation || member.relation.trim() === ''
  );

  if (invalid) {
    showPopup('Erro', 'Todos os membros devem ter Nome e Relação preenchidos.');
    return;
  }

  const familyId = selectedFamily.value.id;
  let hasError = false;

  const currentPersonIds = currentMembers
    .filter(member => member.person_id)
    .map(member => member.person_id);

  const removed = originalMembers.value.filter(
    original => original.person_id && original.relation !== 'Titular' &&
      !currentPersonIds.includes(original.person_id)
  );

  for (const member of removed) {
    const ok = await familyPersonManager.removeMember(familyId, member.person_id);
    if (!ok) hasError = true;
  }

  for (const member of currentMembers) {
    if (member.isNew || !member.person_id) {
      const result = await familyPersonManager.addMember(familyId, {
        name: member.name,
        relation: member.relation,
        birth_date: formatDateForApi(member.birth_date),
        cpf: member.cpf,
        phone: member.phone
      });
      if (!result) hasError = true;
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

    const result = await familyPersonManager.updateMember(familyId, {
      person_id: member.person_id,
      name: member.name,
      relation: member.relation,
      birth_date: formatDateForApi(member.birth_date),
      cpf: member.cpf,
      phone: member.phone
    });

    if (!result) {
      hasError = true;
    } else if (member.relation === 'Titular') {
      selectedFamily.value.name = member.name;
    }
  }

  if (!hasError) {
    showPopup('Sucesso', 'Todas as alterações foram salvas.');
    await loadMembers();
  }
}

async function updateFamilyDetails(updatedFamily) {
  const success = await familiesObj.updateFamily(updatedFamily);

  if (success) {
    Object.assign(selectedFamily.value, updatedFamily);
    await saveAll();
  }
}

onMounted(async () => {
  resolveFamily();
  await loadMembers();
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <Button
        label="Voltar para Busca"
        icon="pi pi-arrow-left"
        @click="router.push('/search')"
        style="margin-bottom: 20px;"
      />

      <template v-if="selectedFamily">
        <h1>Gerenciar Família: {{ selectedFamily.name }}</h1>

        <div v-if="loadingMembers" class="fullWidth">
          <Loading />
        </div>

        <div v-else class="fullWidth membersList">
          <h2>Dados da Família</h2>
          <FamilyCRUD
            ref="familyCrudRef"
            :family="selectedFamily"
            v-model:members="members"
            @send="updateFamilyDetails"
            action_name="Salvar"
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
</style>
