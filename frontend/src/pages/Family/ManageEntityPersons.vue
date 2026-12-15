<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import FamilyDataTable from '../../components/FamilyDataTable.vue';
import entityManager from '../../js/entityManager';
import entityPersonManager from '../../js/entityPersonManager';
import entityPersonStatusOptions from '../../js/entityPersonStatusOptions';
import familiesObj from '../../js/familyManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const persons = ref([]);
const loading = ref(false);
const actions = [
  { icon: 'users', event: 'family', title: 'Gerenciar Família', severity: 'success' },
  { icon: 'trash', event: 'delete', title: 'Deletar', severity: 'danger' }
];
const columns = [
  { field: 'family_year', header: 'Ano', sortable: true },
  { field: 'family_period', header: 'Período', sortable: true },
  { field: 'name', header: 'Nome', sortable: true },
  { field: 'cpf', header: 'CPF' },
  { field: 'phone', header: 'Telefone' },
  { field: 'birth_date', header: 'Data de nascimento' },
  {
    field: 'status',
    header: 'Status',
    editor: 'select',
    options: entityPersonStatusOptions,
    optionLabel: 'label',
    optionValue: 'value'
  },
  {
    field: 'notes',
    header: 'Observações',
    style: 'min-width: 20rem',
    editor: 'textarea'
  }
];

async function resolveEntity() {
  const routeEntity = router.options.history.state?.entity;
  const entityId = Number(route.params.id);

  entity.value = routeEntity || null;

  if (!entity.value) {
    const entities = await entityManager.getEntities();
    entity.value = entities.find(item => Number(item.id) === entityId) || null;
  }

  if (!entity.value) {
    showPopup('Erro', 'Entidade não encontrada.');
    router.replace('/entity');
  }
}

async function loadPersons() {
  if (!entity.value) return;

  loading.value = true;
  const personRows = await entityPersonManager.getEntityPersons(entity.value.id);

  persons.value = personRows.map(person => ({
    ...person,
    _rowKey: `${person.family_id}-${person.person_id}`,
    birth_date: familiesObj.formatDateToUser(person.birth_date)
  }));

  loading.value = false;
}

async function savePerson(event) {
  const person = event.newData;
  const ok = await entityPersonManager.updatePersonEntity(
    person.person_id,
    entity.value.id,
    person
  );

  if (ok) {
    await loadPersons();
  }
}

async function handleAction({ action, item: person }) {
  if (action.event === 'family') {
    const families = await familiesObj.searchFamilies({ id: person.family_id });
    const family = families?.find(
      item => Number(item.id) === Number(person.family_id)
    );

    if (family) {
      router.push({
        name: 'manage-family',
        params: { id: family.id },
        state: { family }
      });
    }
    return;
  }

  if (action.event !== 'delete') return;

  if (!confirm(`Tem certeza que deseja excluir a associação com "${person.name}"?`)) {
    return;
  }

  const ok = await entityPersonManager.removePersonEntity(
    person.person_id,
    entity.value.id
  );

  if (ok) {
    await loadPersons();
  }
}

onMounted(async () => {
  await resolveEntity();
  await loadPersons();
});
</script>

<template>
  <div class="divPage">
    <div class="divSubpage blackPage borderRound">
      <Button
        label="Voltar para Entidades"
        icon="pi pi-arrow-left"
        @click="router.push('/entity')"
        style="margin-bottom: 20px;"
      />

      <template v-if="entity">
        <h1>Cadastros relacionados: {{ entity.name }}</h1>

        <div v-if="loading" class="fullWidth">
          <Loading />
        </div>

        <div v-else class="fullWidth">
          <FamilyDataTable
            :rows="persons"
            :columns="columns"
            :actions="actions"
            data-key="_rowKey"
            table-style="min-width: 55rem"
            editable
            @action="handleAction"
            @save="savePerson"
          />
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.fullWidth {
  width: 100%;
}
</style>
