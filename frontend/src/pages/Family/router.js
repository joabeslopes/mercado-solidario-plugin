import { createMemoryHistory, createRouter } from 'vue-router';
import Cadastro from './Cadastro.vue';
import Search from './Search.vue';
import Relation from './Relation.vue';
import Entity from './Entity.vue';

const routes = [
  { path: '/', redirect: { path: '/crud' } },
  { path: '/crud', component: Cadastro },
  { path: '/search', component: Search },
  { path: '/relation', component: Relation },
  { path: '/entity', component: Entity }
];

export const router = createRouter({
  history: createMemoryHistory(),
  routes,
});
