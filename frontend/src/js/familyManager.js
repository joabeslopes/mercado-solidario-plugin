import { ref } from 'vue';
import { get, post, put, del, buildQueryString } from './myApiClient';
import { RELATION_TITULAR, RELATION_DEFAULT } from './familyFields';

// API helper: never shows popups. Every request method returns the myApiClient
// response { ok, status, message, data }; the component decides what to show.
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
        relation: RELATION_TITULAR
      }
    ];

    if (Array.isArray(additionalMembers)) {
      for (const m of additionalMembers) {
        persons.push({
          name: m.name,
          cpf: m.cpf || null,
          phone: m.phone || null,
          birth_date: this.formatDateToApi(m.birth_date),
          relation: m.relation || RELATION_DEFAULT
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
      response.data = addedFamily;
    };

    return response;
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
    };

    return response;
  };

  async searchFamilies(filter){
    const isEmptyFilter = filter === null || filter === undefined || typeof filter !== 'object' || Object.keys(filter).length === 0;
    const queryString = buildQueryString(isEmptyFilter ? { year: new Date().getFullYear() } : filter);
    const response = await get(`/family?${queryString}`);

    if (response.ok){
      response.data.forEach(family => {
        family.birth_date = this.formatDateToUser(family.birth_date);
      });
      this.families.value = response.data;
    };

    return response;
  };

  async updateFamily(family){
    const familyToUpdate = structuredClone(family);
    familyToUpdate.birth_date = this.formatDateToApi(familyToUpdate.birth_date);

    const request = {
      'id': familyToUpdate.id,
      'updatedFamily': familyToUpdate
    };

    return put('/family', request);
  };

  // Family members (/family/:familyId/person)
  getMembers(familyId) {
    return get(`/family/${familyId}/person`);
  }

  addMember(familyId, member) {
    return post(`/family/${familyId}/person`, member);
  }

  updateMember(familyId, member) {
    const personId = member.person_id || member.id;
    return put(`/family/${familyId}/person/${personId}`, member);
  }

  removeMember(familyId, personId) {
    return del(`/family/${familyId}/person/${personId}`);
  }
};

export default new familyManager();
