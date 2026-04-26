import { ref } from 'vue';
import { get, post, del, put } from './myApiClient';
import showPopup from './myPopup';

class familyManager {

  families = ref([]);

  getEmptyFamily(){
    const date = new Date();
    const period = date.getMonth() < 6 ? 1 : 2;

    return {
      'id': '',
      'year': date.getFullYear(),
      'period': period,
      'name': '',
      'cpf': '',
      'phone': '',
      'addr_cep': '',
      'addr_number': '',
      'addr_compl': '',
      'notes': ''
    };
  };

  async sendFamily(family){
    const newFamily = structuredClone(family);
    delete newFamily.id;
    const request = {
      'newFamily': newFamily
    };
  
    const response = await post('/families', request);
  
    if (response.ok){
  
      this.families.value.push({...response.data});
  
      showPopup('Sucesso', 'Enviou nova família');
    } else {
      showPopup('Erro', response.message);
    };
  
  };

  async deleteFamily(id){
    const request = {
      'id': id
    };
  
    const response = await del('/families', request);
  
    if (response.ok){
  
      for (const index in this.families.value) {
        const family = this.families.value[index];
        
        if (family.id == id){
          this.families.value.splice(index, 1);
        };
      };
  
      showPopup('Sucesso', 'Família deletada');
  
    } else {
      showPopup('Erro', response.message);
    };
  
  };

  async searchFamilies(filter){

    const params = new URLSearchParams();

    if (filter === null || filter === undefined || typeof filter !== 'object' || Object.keys(filter).length === 0){
      params.append('year', new Date().getFullYear());
    } else {
      Object.entries(filter).forEach(([key, value]) => {
        const isEmpty = typeof value === 'string' && value.trim() === '';
        const isNull = value === null || value === undefined;

        if (!isEmpty && !isNull){
          if (typeof value === 'string'){
            value = value.replace(/[.,-\/]/g, '');
          };
          params.append(key, value);
        };
      });
    };

    const queryString = params.toString();
    const response = await get(`/families?${queryString}`);

    if (response.ok){
      this.families.value = response.data;
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    };
  };

  async updateFamily(family){
    const request = {
      'updatedFamily': family
    };

    const response = await put('/families', request);

    if (response.ok){
      showPopup('Sucesso', 'Cadastro atualizado');
    } else {
      showPopup('Erro', response.message);
    };

    return response.ok;
  };

};

export default new familyManager();