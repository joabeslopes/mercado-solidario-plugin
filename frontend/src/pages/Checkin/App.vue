<script setup>
import '../../css/global.css';
import { post } from '../../js/myApiClient';
import { ref, computed } from 'vue';
import showPopup from '../../js/myPopup';
import supplierManager from '../../js/supplierManager';
import stockManager from '../../js/stockManager';
import CartList from '../../components/CartList.vue';
import StockList from '../../components/StockList.vue';
import SupplierSelect from '../../components/SupplierSelect.vue';
import Loading from '../../components/Loading.vue';

const stockObj = new stockManager('checkin');
stockObj.stockLoaded.then(response => {
  if (!response.ok) showPopup("Erro", "Não foi possível buscar os produtos");
});
const supplierObj = new supplierManager({ restoreSelected: true });

// Bound to the supplier restored from localStorage, and saves the new choice there
const selectedSupplierId = computed({
  get: () => supplierObj.supplier.value.id ?? '',
  set: (id) => {
    if (id === '') {
      supplierObj.delSupplier(supplierObj.supplier.value.id);
    } else {
      supplierObj.addSupplier(id);
    };
  }
});

const now = new Date();
const tzOffset = now.getTimezoneOffset() * 60000;
const localTime = new Date(now - tzOffset);
const localISOTime = localTime.toISOString().slice(0, 16);

const created_at = ref(localISOTime);
const obs = ref("");

const loading = ref(false);

async function sendCart(){

  loading.value = true;

  const userCart = stockObj.getCart();
  if (userCart == null){
    showPopup("Erro", "Carrinho vazio");
    loading.value = false;
    return null;
  };

  const supplier = supplierObj.getSupplier();
  if (supplier == null){
    showPopup("Erro", "Sem fornecedor");
    loading.value = false;
    return null;
  };

  const request = {
    'cart': userCart,
    'supplier_id': supplier.id,
    'created_at': created_at.value,
    'obs': obs.value
  };

  const response = await post( '/checkin', request );

  if (response.ok) {
    showPopup("Sucesso", "Estoque abastecido");
    stockObj.clearCart();
  } else {
    showPopup("Erro", response.message);
  };

  loading.value = false;

};

</script>


<template>

  <div v-if="loading" class="blackPage borderRound divSubpage">
    <Loading />
  </div>

  <div v-else class="divPage">
    <StockList class="stock" :stockObj="stockObj" />

    <div class="wrapper">
      <div class="search miniSubPage blackPage borderRound">
        <SupplierSelect class="supplier" v-model="selectedSupplierId" :supplierObj="supplierObj" />
      </div>

      <div class="dados miniSubPage blackPage borderRound">
        <p>Data de criação</p>
        <input v-model="created_at" type="datetime-local" />
        <p>Observações</p>
        <textarea v-model="obs" />
      </div>

      <CartList class="cart" :stockObj="stockObj" @send="sendCart" />
    </div>
  </div>

</template>

<style scoped>

.supplier {
  width: 70%;
}

@media (max-width: 768px) {
  .supplier {
    width: 100%;
  }
  .search {
    order: 1;
  }
  .dados {
    order: 2;
  }
  .cart {
    order: 3;
  }
  .stock {
    order: 4;
  }
}

.dados > textarea{
  width: 70%;
  height: 60px;
}

.wrapper{
  display: flex;
  flex-direction: column;
  flex: 1;
  gap: 10px;
}

</style>