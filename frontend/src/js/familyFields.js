import entityPersonStatusOptions from './entityPersonStatusOptions';

// Field definitions shared by FamilyInputs (forms) and FamilyDataTable (columns).
// Keys follow the FamilyDataTable column shape: field, header, editor, mask, placeholder, options...
// `editor` can be: input, input-mask, number, select, textarea

export const periodOptions = [
  { label: '1 (Janeiro a Junho)', value: 1 },
  { label: '2 (Julho a Dezembro)', value: 2 },
  { label: 'Todos', value: '' }
];

export const statusFilterOptions = [
  ...entityPersonStatusOptions,
  { value: '', label: 'Todos' }
];

// Select options must match by type; the API may return the period as a string
export function normalizePeriod(period) {
  if (period === '' || period === null || period === undefined) {
    return '';
  }

  const numericPeriod = Number(period);
  return numericPeriod === 1 || numericPeriod === 2 ? numericPeriod : period;
}

const familyFields = {
  year: {
    field: 'year',
    header: 'Ano',
    editor: 'number'
  },
  period: {
    field: 'period',
    header: 'Período',
    editor: 'select',
    options: periodOptions,
    placeholder: 'Selecione o período'
  },
  status: {
    field: 'status',
    header: 'Status',
    editor: 'select',
    options: statusFilterOptions,
    placeholder: 'Selecione o status'
  },
  addr_cep: {
    field: 'addr_cep',
    header: 'CEP',
    editor: 'input-mask',
    mask: '99999-999'
  },
  addr_number: {
    field: 'addr_number',
    header: 'Número da casa',
    editor: 'number'
  },
  addr_compl: {
    field: 'addr_compl',
    header: 'Complemento do endereço',
    editor: 'input'
  },
  notes: {
    field: 'notes',
    header: 'Observações',
    editor: 'textarea',
    rows: 3
  },
  name: {
    field: 'name',
    header: 'Nome',
    editor: 'input',
    placeholder: 'Nome completo'
  },
  cpf: {
    field: 'cpf',
    header: 'CPF',
    editor: 'input-mask',
    mask: '999.999.999-99',
    placeholder: '000.000.000-00'
  },
  phone: {
    field: 'phone',
    header: 'Telefone',
    editor: 'input-mask',
    mask: '(99) 99999-9999',
    placeholder: '(00) 00000-0000'
  },
  birth_date: {
    field: 'birth_date',
    header: 'Data de Nascimento',
    editor: 'input-mask',
    mask: '99/99/9999',
    placeholder: 'Ex: 01/12/1999'
  }
};

export default familyFields;
