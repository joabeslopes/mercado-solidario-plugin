<script setup>
import { ref } from 'vue';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import familyPersonManager from '../../js/familyPersonManager';
import FamilyCRUD from '../../components/FamilyCRUD.vue';
import FamilyResult from '../../components/FamilyResult.vue';
import Button from 'primevue/button';
import showPopup from '../../js/myPopup';

const family = familiesObj.getEmptyFamily();
const loading = ref(false);

const selectedFamily = ref(null);
const members = ref([]);
const originalMembers = ref([]);
const loadingMembers = ref(false);
const isSaving = ref(false);
const familyCrudRef = ref(null);

async function search(family) {
  loading.value = true;
  await familiesObj.searchFamilies(family);
  loading.value = false;
  selectedFamily.value = null;
}

async function selectFamily(fam) {
  selectedFamily.value = fam;
  await loadMembers();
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

function formatDateForApi(dateStr) {
  if (!dateStr) return null;
  const d = String(dateStr).replace(/\D/g, '');
  if (d.length < 8) return null;
  const day = d.substring(0, 2);
  const month = d.substring(2, 4);
  const year = d.substring(4, 8);
  return `${year}-${month}-${day}`;
}

function formatDateForDisplay(dateStr) {
  if (!dateStr) return null;
  if (dateStr.includes('/')) return dateStr;
  const parts = dateStr.split('-');
  if (parts.length !== 3) return dateStr;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

async function saveAll() {
  const currentMembers = familyCrudRef.value
    ? familyCrudRef.value.getSyncedMembers()
    : members.value;

  const invalid = currentMembers.some(m => !m.name || m.name.trim() === '' || !m.relation || m.relation.trim() === '');
  if (invalid) {
    showPopup('Erro', 'Todos os membros devem ter Nome e Relação preenchidos.');
    return;
  }

  isSaving.value = true;
  const familyId = selectedFamily.value.id;
  let hasError = false;

  // 1. Identify removed members (ignoring Principal)
  const currentPersonIds = currentMembers.filter(m => m.person_id).map(m => m.person_id);
  const removed = originalMembers.value.filter(o => o.person_id && o.relation !== 'Principal' && !currentPersonIds.includes(o.person_id));

  for (const m of removed) {
    const ok = await familyPersonManager.removeMember(familyId, m.person_id);
    if (!ok) hasError = true;
  }

  // 2. Identify new members to add
  for (const m of currentMembers) {
    if (m.isNew || !m.person_id) {
      const formattedDate = formatDateForApi(m.birth_date);
      const res = await familyPersonManager.addMember(familyId, {
        name: m.name,
        relation: m.relation,
        birth_date: formattedDate,
        cpf: m.cpf,
        phone: m.phone
      });
      if (!res) hasError = true;
    }
  }

  // 3. Identify and update modified existing members (INCLUDING PRINCIPAL)
  for (const m of currentMembers) {
    if (m.person_id && !m.isNew) {
      const orig = originalMembers.value.find(o => o.person_id === m.person_id);
      if (orig) {
        const isChanged = orig.name !== m.name ||
          orig.relation !== m.relation ||
          orig.birth_date !== m.birth_date ||
          orig.cpf !== m.cpf ||
          orig.phone !== m.phone;

        if (isChanged) {
          const formattedDate = formatDateForApi(m.birth_date);
          const res = await familyPersonManager.updateMember(familyId, {
            person_id: m.person_id,
            name: m.name,
            relation: m.relation,
            birth_date: formattedDate,
            cpf: m.cpf,
            phone: m.phone
          });
          if (!res) {
            hasError = true;
          } else if (m.relation === 'Principal') {
            selectedFamily.value.name = m.name;
          }
        }
      }
    }
  }

  if (!hasError) {
    showPopup('Sucesso', 'Todas as alterações foram salvas.');
    await loadMembers();
  }
  isSaving.value = false;
}

function clearSelection() {
  selectedFamily.value = null;
  members.value = [];
}

async function updateFamilyDetails(updatedFamily) {
  const success = await familiesObj.updateFamily(updatedFamily);

  if (success) {
    Object.assign(selectedFamily.value, updatedFamily);
    await saveAll();
  }
}
</script>

<template>
  <div class="divPage">

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound subpageSearch">
      <h2>Buscar famílias</h2>
      <FamilyCRUD :family="family" @send="search" action_name="Buscar" />
    </div>

    <div v-if="!selectedFamily" class="divSubpage blackPage borderRound">
      <div v-if="loading">
        <Loading />
      </div>
      <div v-else class="miniSubPage fullWidth">
        <h2>Resultados</h2>
        <FamilyResult 
          :families="familiesObj.families.value" 
          showButton="pencil"
          @edited="selectFamily"
        />
      </div>
    </div>

    <div v-else class="divSubpage blackPage borderRound">
      <Button label="Voltar para Busca" icon="pi pi-arrow-left" @click="clearSelection" style="margin-bottom: 20px;" />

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
    </div>

  </div>
</template>

<style scoped>
  .membersList {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .person-card {
    background: #1e1e1e;
    border: 1px solid #333;
    border-radius: 8px;
    padding: 15px;
    width: 100%;
  }
  .person-header h3 {
    margin-top: 0;
    border-bottom: 1px solid #444;
    padding-bottom: 10px;
  }
  .person-header small {
    font-weight: normal;
    color: #aaa;
  }
  .person-content {
    display: flex;
    flex-direction: column;
    gap: 15px;
  }
  .fullWidth {
    width: 100%;
  }
  .masterActionButton {
    width: 20%;
  }
</style>
