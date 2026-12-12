import { createMemoryHistory, createRouter } from 'vue-router';
import Cadastro from './Cadastro.vue';
import Search from './Search.vue';
import ManageFamily from './ManageFamily.vue';
import ManageRelations from './ManageRelations.vue';
import Entity from './Entity.vue';

const routes = [
  { path: '/', redirect: { path: '/crud' } },
  { path: '/crud', component: Cadastro },
  { path: '/search', component: Search },
  { path: '/search/manage-family/:id', name: 'manage-family', component: ManageFamily },
  { path: '/search/manage-relations/:id', name: 'manage-relations', component: ManageRelations },
  { path: '/entity', component: Entity }
];

export const router = createRouter({
  history: createMemoryHistory(),
  routes,
});
