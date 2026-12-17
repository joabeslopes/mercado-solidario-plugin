import { ref } from 'vue';
import { get, post, put, del, buildQueryString } from './myApiClient';
import { RELATION_DEFAULT } from './familyFields';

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

  // members must include the titular; person data is sent only inside persons
  async sendFamily(family, members = []){
    const { year, period, addr_cep, addr_number, addr_compl, notes } = family;

    const persons = (Array.isArray(members) ? members : []).map(m => ({
      name: m.name,
      cpf: m.cpf || null,
      phone: m.phone || null,
      birth_date: this.formatDateToApi(m.birth_date),
      relation: m.relation || RELATION_DEFAULT
    }));

    const request = {
      'newFamily': {
        year,
        period,
        addr_cep,
        addr_number,
        addr_compl,
        notes,
        persons
      }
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

  // sends only the family fields; person data is updated through the member endpoints
  async updateFamily(family){
    const { id, year, period, addr_cep, addr_number, addr_compl, notes } = family;

    const request = {
      'id': id,
      'updatedFamily': {
        id,
        year,
        period,
        addr_cep,
        addr_number,
        addr_compl,
        notes
      }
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
