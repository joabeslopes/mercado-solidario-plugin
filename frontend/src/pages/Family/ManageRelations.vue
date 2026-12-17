<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import familiesObj from '../../js/familyManager';
import entityManager from '../../js/entityManager';
import { entityPersonStatusOptions, RELATION_TITULAR, getRelationLabel } from '../../js/familyFields';
import showPopup, { showResultPopup } from '../../js/myPopup';
import Button from 'primevue/button';
import FamilyDataTable from '../../components/FamilyDataTable.vue';

const route = useRoute();
const router = useRouter();

const relationFamily = ref(null);
const familyMembers = ref([]);
const loadingRelationMembers = ref(false);
const relationEditingRows = ref([]);
const isRelationSaving = ref(false);
const entities = ref([]);

const statusOptions = entityPersonStatusOptions;
const relationActions = [
  {
    icon: 'trash',
    event: 'remove',
    title: 'Remover Associação',
    severity: 'danger'
  }
];
const addButton = {
  icon: 'plus',
  title: 'Adicionar Associação',
  severity: 'success'
};

function resolveFamily() {
  const routeFamily = router.options.history.state?.family;
  const familyId = Number(route.params.id);

  relationFamily.value = routeFamily || familiesObj.families.value.find(
    family => Number(family.id) === familyId
  ) || null;

  if (!relationFamily.value) {
    showPopup('Erro', 'Família não encontrada.');
    router.replace('/search');
  }
}

async function loadRelationMembers() {
  if (!relationFamily.value) return;

  loadingRelationMembers.value = true;
  const members = [];
  const errors = [];
  const membersResponse = await familiesObj.getMembers(relationFamily.value.id);
  if (!membersResponse.ok) errors.push(membersResponse.message);
  const allMembers = membersResponse.ok ? membersResponse.data : [];

  if (allMembers && allMembers.length > 0) {
    allMembers.forEach(member => {
      members.push({
        id: member.person_id,
        name: member.name,
        type: member.relation,
        entities: [],
        originalEntities: [],
        loading: true
      });
    });
  } else {
    members.push({
      id: relationFamily.value.person_id || relationFamily.value.id,
      name: relationFamily.value.name,
      type: RELATION_TITULAR,
      entities: [],
      originalEntities: [],
      loading: true
    });
  }

  familyMembers.value = members;

  for (const member of familyMembers.value) {
    const response = await entityManager.getPersonEntities(member.id);
    if (!response.ok) errors.push(`${member.name}: ${response.message}`);
    const data = response.data;
    member.originalEntities = JSON.parse(JSON.stringify(data));
    member.entities = data.map(item => ({
      ...item,
      _uid: `existing-${member.id}-${item.entity_id}`
    }));
    member.loading = false;
  }

  loadingRelationMembers.value = false;
  return errors;
}

function addNewRelationRow(member) {
  const newRow = {
    _uid: `new-${member.id}-${Date.now()}`,
    person_id: member.id,
    entity_id: null,
    status: 'planejado',
    notes: '',
    isNew: true
  };

  member.entities.push(newRow);
  relationEditingRows.value = [...relationEditingRows.value, newRow];
}

function onRelationRowEditSave(event, member) {
  const { newData, index } = event;

  if (newData.isNew && !newData.entity_id) {
    member.entities.splice(index, 1);
    return;
  }

  member.entities[index] = newData;
}

function onRelationRowEditCancel(event, member) {
  const { data, index } = event;
  if (data.isNew) {
    member.entities.splice(index, 1);
  }
}

function removeRelation(member, entityId) {
  member.entities = member.entities.filter(
    entity => entity.entity_id !== entityId
  );
}

async function saveRelations() {
  relationEditingRows.value.forEach(editedRow => {
    for (const member of familyMembers.value) {
      const index = member.entities.findIndex(
        entity => entity._uid === editedRow._uid
      );

      if (index !== -1) {
        member.entities[index] = { ...editedRow };
      }
    }
  });

  relationEditingRows.value = [];
  isRelationSaving.value = true;
  const errors = [];

  for (const member of familyMembers.value) {
    const original = member.originalEntities;
    const current = member.entities;
    const currentIds = current
      .filter(entity => !entity.isNew)
      .map(entity => Number(entity.entity_id));

    const removed = original.filter(
      entity => !currentIds.includes(Number(entity.entity_id))
    );

    for (const relation of removed) {
      const response = await entityManager.removePersonEntity(
        member.id,
        relation.entity_id
      );
      if (!response.ok) errors.push(`${member.name}: ${response.message}`);
    }

    for (const relation of current) {
      if (relation.isNew) {
        if (relation.entity_id) {
          const response = await entityManager.addPersonEntity(
            member.id,
            relation.entity_id,
            relation.status,
            relation.notes
          );
          if (!response.ok) errors.push(`${member.name}: ${response.message}`);
        }
      } else {
        const originalRelation = original.find(
          entity => Number(entity.entity_id) === Number(relation.entity_id)
        );

        if (
          originalRelation &&
          (
            originalRelation.status !== relation.status ||
            originalRelation.notes !== relation.notes
          )
        ) {
          const response = await entityManager.updatePersonEntity(
            member.id,
            relation.entity_id,
            relation
          );
          if (!response.ok) errors.push(`${member.name}: ${response.message}`);
        }
      }
    }
  }

  if (!errors.length) {
    errors.push(...await loadRelationMembers());
  }

  showResultPopup(errors, 'Todas as alterações foram salvas.');

  isRelationSaving.value = false;
}

function getEntityName(entityId) {
  if (!entityId) return '---';

  const entity = entities.value.find(
    item => Number(item.id) === Number(entityId)
  );

  return entity ? entity.name : `Desconhecida (ID: ${entityId})`;
}

function getStatusLabel(status) {
  const option = statusOptions.find(item => item.value === status);
  return option ? option.label : status;
}

function getRelationColumns() {
  return [
    {
      field: 'entity_id',
      header: 'Entidade',
      format: getEntityName,
      editor: 'select',
      options: entities.value,
      optionLabel: 'name',
      optionValue: 'id',
      placeholder: 'Selecione',
      filter: true,
      editorCondition: data => data.isNew,
      editorFallback: 'text'
    },
    {
      field: 'status',
      header: 'Status',
      format: getStatusLabel,
      editor: 'select',
      options: statusOptions,
      optionLabel: 'label',
      optionValue: 'value'
    },
    {
      field: 'notes',
      header: 'Observações',
      editor: 'textarea',
      rows: 1
    }
  ];
}

function handleAction({ action, item }) {
  if (action.event === 'remove') {
    const member = familyMembers.value.find(
      itemMember => itemMember.entities.includes(item)
    );
    if (member) {
      removeRelation(member, item.entity_id);
    }
  }
}

onMounted(async () => {
  resolveFamily();
  if (!relationFamily.value) return;

  const entitiesResponse = await entityManager.getEntities();
  entities.value = entitiesResponse.data;

  const errors = await loadRelationMembers();
  if (!entitiesResponse.ok) errors.unshift(entitiesResponse.message);
  if (errors.length) showPopup('Erro', errors.join('\n'));
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <Button
        label="Voltar para Busca"
        icon="pi pi-arrow-left"
        @click="router.back()"
        style="margin-bottom: 20px;"
      />

      <template v-if="relationFamily">
        <h1>Gerenciar Associações: {{ relationFamily.name }}</h1>

        <div v-if="loadingRelationMembers" class="fullWidth">
          <Loading />
        </div>

        <div v-else class="fullWidth membersList">
          <div v-for="member in familyMembers" :key="member.id" class="person-card">
            <div class="person-header">
              <h3>{{ member.name }} <small>({{ getRelationLabel(member.type) }})</small></h3>
            </div>

            <div class="person-content">
              <FamilyDataTable
                :rows="member.entities"
                :columns="getRelationColumns()"
                :actions="relationActions"
                :add-button="addButton"
                v-model:editingRows="relationEditingRows"
                data-key="_uid"
                table-style="min-width: 50rem"
                editor-style="width: 10%; min-width: 8rem"
                actions-style="width: 10%"
                actions-body-style="text-align:center"
                editable
                @add="addNewRelationRow(member)"
                @action="handleAction"
                @save="(event) => onRelationRowEditSave(event, member)"
                @cancel="(event) => onRelationRowEditCancel(event, member)"
              >
                <template #empty>
                  <div style="text-align: center; padding: 20px; color: #999;">
                    Nenhuma associação encontrada. Clique no + para adicionar.
                  </div>
                </template>
              </FamilyDataTable>
            </div>
          </div>

          <div style="margin-top: 20px; display: flex; justify-content: center; width: 100%;">
            <Button
              label="Salvar Todas as Alterações"
              @click="saveRelations"
              :loading="isRelationSaving"
              severity="success"
              class="submitButton borderRound masterActionButton"
            />
          </div>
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
