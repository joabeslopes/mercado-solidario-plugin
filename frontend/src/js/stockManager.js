import { ref } from 'vue';
import { get } from './myApiClient';

export default class stockManager {

  stock = ref({});
  cart = ref({});
  namesSearch = ref({});

  emptyCart = {
    'productSku': {},
    'skuList': [],
    'total': 0,
  };

  constructor(page){
    this.cartSessionStorage = 'mercado-solidario-cart-'+page;
    this.stockSessionStorage = 'mercado-solidario-stock';
    // Pages await this promise and show a popup if the stock could not be loaded
    this.stockLoaded = this.loadStockRef();
    this.loadCartRef();
  };

  async loadStockRef(){

    const savedStock = sessionStorage.getItem(this.stockSessionStorage);

    if (savedStock != null) {
      this.stock.value = JSON.parse(savedStock);
      return { ok: true, status: 200, message: '', data: this.stock.value };
    };

    const response = await get('/stock');

    if (response.ok){
      this.stock.value = response.data;
      sessionStorage.setItem(this.stockSessionStorage, JSON.stringify(response.data));
    };

    return response;
  };

  loadCartRef(){

    const savedCart = localStorage.getItem(this.cartSessionStorage);
    this.cart.value = savedCart == null ? structuredClone(this.emptyCart) : JSON.parse(savedCart);
  };

  clearCart(){

    this.cart.value = structuredClone(this.emptyCart);
    localStorage.removeItem(this.cartSessionStorage);
  };

  saveCartLocalStorage(){

    localStorage.setItem(this.cartSessionStorage, JSON.stringify(this.cart.value));
  };

  addSkuList(sku){
    const prodSearch = this.stock.value[sku];
    if (!prodSearch){
      return null;
    };

    this.delSkuList(sku);
    this.cart.value.skuList.unshift(sku);
  };

  delSkuList(sku){

    this.cart.value.skuList = this.cart.value.skuList.filter(
      item => item != sku
    );

  };

  addProd(sku){

    const prodSearch = this.stock.value[sku];
    if (!prodSearch){
      return null;
    };

    const newProduct = {
      'id': prodSearch.id,
      'name': prodSearch.name,
      'price': prodSearch.price,
      'quantity': 1
    };

    const prod = this.cart.value.productSku[sku];

    if (!prod) {
      this.cart.value.productSku[sku] = newProduct;
    } else {
      prod.quantity = this.getQuantity(sku) + 1;
    };

    this.addSkuList(sku);

    this.updateCartTotal();
  };

  subProd(sku){

    const prod = this.cart.value.productSku[sku];
    if (!prod){
      return null;
    };

    if (this.getQuantity(sku) > 1){
      prod.quantity = this.getQuantity(sku) - 1;
    } else {
      this.delProd(sku);
      return null;
    };

    this.updateCartTotal();
  };

  delProd(sku){

    const prod = this.cart.value.productSku[sku];
    if (!prod){
      return null;
    };

    delete this.cart.value.productSku[sku];

    this.delSkuList(sku);

    this.updateCartTotal();
  };

  getQuantity(sku){

    const prod = this.cart.value.productSku[sku];
    if (!prod){
      return null;
    };

    return Number(prod.quantity);
  };

  setQuantity(sku, value){

    const prod = this.cart.value.productSku[sku];
    if (!prod){
      return null;
    };

    switch (typeof value){
      case "string":
        const newQuantity = value.replace(/[^0-9]/g,'');
        prod.quantity = newQuantity == '' ? '' : Number(newQuantity);
        break;
      case "number":
        prod.quantity = value;
        break;
      default:
        return null;
    };

    this.updateCartTotal();
  };

  updateCartTotal(){
    let soma = 0;

    for (let sku in this.cart.value.productSku){
      const prod = this.cart.value.productSku[sku];

      soma += this.getQuantity(sku) * prod.price;
    };

    this.cart.value.total = soma;
    this.saveCartLocalStorage();
  };

  getCart(){

    if (this.cart.value.total == 0){
      return null;
    };

    const userCart = [];

    for (let sku in this.cart.value.productSku){
      const prod = this.cart.value.productSku[sku];

      if (this.getQuantity(sku) > 0){
        userCart.push(
          {
            'sku': sku, 
            ...prod
          }
        );
      };
    };

    return userCart;
  };

  searchName(name){
    this.clearNamesSearch();

    const regex = new RegExp(name, "i");

    Object.keys(this.stock.value)
    .forEach(sku => {
        const prod = this.stock.value[sku];

        if ( prod.name.match(regex) ){
          this.namesSearch.value[sku] = prod;
        };
    });
  };

  clearNamesSearch(){
    this.namesSearch.value = {};
  };

};