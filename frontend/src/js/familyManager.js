import { ref } from 'vue';
import { get, post, del } from './myApiClient';
import showPopup from './myPopup';

class familyManager {

  families = ref([]);

  familiesSearch = ref({});

  getEmptyFamily(){
    return {
      'id': '',
      'year': new Date().getFullYear(),
      'period': 1,
      'name': '',
      'cpf': '',
      'phone': '',
      'monthly_balance': 0,
      'addr_cep': '',
      'addr_number': 0,
      'addr_compl': '',
      'notes': ''
    };
  };

  constructor(){
    this.familiesStorage = 'mercado-solidario-families';
  };

  async getAllFamilies(){

    const savedFamilies = sessionStorage.getItem(this.familiesStorage);
    let result = false;

    if (savedFamilies != null) {
      this.families.value = JSON.parse(savedFamilies);
      result = true;
    }
    else {
      const response = await get(`/families?year=${new Date().getFullYear()}`);

      if (response.status == 200){
        this.families.value = response.data;
        sessionStorage.setItem(this.familiesStorage, JSON.stringify(response.data));
        result = true;
      } else {
        showPopup('Erro', response.message);
      };

    };
    return result;
  };

  async sendFamily(newFamily){
    const request = {
      'newFamily': newFamily
    };
  
    const response = await post('/families', request);
  
    if (response.status == 200){
  
      this.families.value.push({...response.data});
  
      sessionStorage.setItem(this.familiesStorage, JSON.stringify(this.families.value));
  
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
  
    if (response.status == 200){
  
      for (const index in this.families.value) {
        const family = this.families.value[index];
        
        if (family.id == id){
          this.families.value.splice(index, 1);
        };
      };
  
      sessionStorage.setItem(this.familiesStorage, JSON.stringify(this.families.value));
  
      showPopup('Sucesso', 'Família deletada');
  
    } else {
      showPopup('Erro', response.message);
    };
  
  };

  clearNamesSearch(){
    this.familiesSearch.value = {};
  };

  async getByName(name){
    this.clearNamesSearch();

    let namesSearch = {};

    const regex = new RegExp(name, "i");

    this.families.value
    .forEach(family => {
      if ( family.name.match(regex) ){
        namesSearch[family.id] = family;
      };
    });

    return Object.keys(namesSearch).length > 0 ? namesSearch : null;

  };

  async getByCPF(cpf){
    const search = await get(`/families?cpf=${cpf}`);

    if (search.status == 200){
      return search.data;
    } else {
      return null;
    };
  };

};

export default new familyManager();