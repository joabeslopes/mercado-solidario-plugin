<script setup>
import { defineProps } from 'vue';
import familiesObj from '../js/familyManager';

const props = defineProps(['family']);

</script>

<template>
    <div class="divSubpage">
        <p>
            Nome responsável: {{ family.name }}
        </p>
        <p>
            Ano: {{ family.year }}
        </p>
        <p>
            Período: {{ family.period }}
        </p>
        <p>
            CPF: {{ family.cpf }}
        </p>
        <p>
            Telefone: {{ family.phone }}
        </p>
        <p>
            Saldo por mes: {{ family.monthly_balance }}
        </p>
        <p>
            CEP: {{ family.addr_cep }}
        </p>
        <p>
            Observações: {{ family.notes }}
        </p>
    </div>
</template>
