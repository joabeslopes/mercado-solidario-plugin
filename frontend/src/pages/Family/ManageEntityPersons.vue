<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Loading from '../../components/Loading.vue';
import EntityPersonResult from '../../components/EntityPersonResult.vue';
import entityManager from '../../js/entityManager';
import entityPersonManager from '../../js/entityPersonManager';
import familiesObj from '../../js/familyManager';
import showPopup from '../../js/myPopup';
import Button from 'primevue/button';

const route = useRoute();
const router = useRouter();

const entity = ref(null);
const persons = ref([]);
const loading = ref(false);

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
          <EntityPersonResult :persons="persons" :actions="[]" />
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
