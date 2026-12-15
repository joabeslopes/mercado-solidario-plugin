import { ref } from 'vue';
import { get, post, put, del } from './myApiClient';
import showPopup from './myPopup';

class familyManager {

  families = ref([]);

  // Family CRUD (/family)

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
      'birth_date': '',
      'addr_cep': '',
      'addr_number': '',
      'addr_compl': '',
      'notes': ''
    };
  };

  // convert DD/MM/YYYY (user) to YYYY-MM-DD (API)
  formatDateToApi(dateStr) {
    if (dateStr && typeof dateStr === 'string' && dateStr.includes('/')) {
      const parts = dateStr.split('/');
      if (parts.length === 3) {
        return `${parts[2]}-${parts[1]}-${parts[0]}`;
      }
    }
    return dateStr;
  }

  // convert YYYY-MM-DD (API) to DD/MM/YYYY (user)
  formatDateToUser(dateStr) {
    if (dateStr && typeof dateStr === 'string' && dateStr.includes('-')) {
      const parts = dateStr.split('-');
      if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
      }
    }
    return dateStr;
  }

  async sendFamily(family, additionalMembers = []){
    const newFamily = structuredClone(family);
    delete newFamily.id;

    const formattedBirthDate = this.formatDateToApi(newFamily.birth_date);

    // Build persons array with Titular as the first item
    const persons = [
      {
        name: newFamily.name,
        cpf: newFamily.cpf,
        phone: newFamily.phone,
        birth_date: formattedBirthDate,
        relation: 'Titular'
      }
    ];

    if (Array.isArray(additionalMembers)) {
      for (const m of additionalMembers) {
        persons.push({
          name: m.name,
          cpf: m.cpf || null,
          phone: m.phone || null,
          birth_date: this.formatDateToApi(m.birth_date),
          relation: m.relation || 'Outros'
        });
      }
    }

    newFamily.persons = persons;

    const request = {
      'newFamily': newFamily
    };

    const response = await post('/family', request);

    if (response.ok){
      const addedFamily = {...response.data};
      addedFamily.birth_date = this.formatDateToUser(addedFamily.birth_date);
      
      this.families.value.push(addedFamily);
  
      showPopup('Sucesso', 'Enviou nova família');
      return addedFamily;
    } else {
      showPopup('Erro', response.message);
      return null;
    };
  };

  async deleteFamily(id){
    const request = {
      'id': id
    };
  
    const response = await del('/family', request);
  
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
    const response = await get(`/family?${queryString}`);

    if (response.ok){
      response.data.forEach(family => {
        family.birth_date = this.formatDateToUser(family.birth_date);
      });
      this.families.value = response.data;
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    };
  };

  async updateFamily(family){
    const familyToUpdate = structuredClone(family);
    familyToUpdate.birth_date = this.formatDateToApi(familyToUpdate.birth_date);

    const request = {
      'id': familyToUpdate.id,
      'updatedFamily': familyToUpdate
    };

    const response = await put('/family', request);

    if (response.ok){
      showPopup('Sucesso', 'Cadastro atualizado');
    } else {
      showPopup('Erro', response.message);
    };

    return response.ok;
  };

  // Family members (/family/:familyId/person)
  async getMembers(familyId) {
    const response = await get(`/family/${familyId}/person`);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return [];
    }
  }

  async addMember(familyId, member) {
    const response = await post(`/family/${familyId}/person`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async updateMember(familyId, member) {
    const personId = member.person_id || member.id;
    const response = await put(`/family/${familyId}/person/${personId}`, member);
    if (response.ok) {
      return response.data;
    } else {
      showPopup('Erro', response.message);
      return null;
    }
  }

  async removeMember(familyId, personId) {
    const response = await del(`/family/${familyId}/person/${personId}`);
    if (response.ok) {
      showPopup('Sucesso', 'Membro removido');
      return true;
    } else {
      showPopup('Erro', response.message);
      return false;
    }
  }
};

export default new familyManager();
