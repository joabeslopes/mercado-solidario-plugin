import { createMemoryHistory, createRouter } from 'vue-router';
import Cadastro from './Cadastro.vue';
import Search from './Search.vue';

const routes = [
  { path: '/', redirect: { path: '/crud' } },
  { path: '/crud', component: Cadastro },
  { path: '/search', component: Search }
];

export const router = createRouter({
  history: createMemoryHistory(),
  routes,
});