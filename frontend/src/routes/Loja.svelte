<script>
  import Navbar from '../lib/components/Navbar.svelte';
  import FilterBar from '../lib/components/FilterBar.svelte';
  import ProductCard from '../lib/components/ProductCard.svelte';
  import { api } from '../lib/services/api.js';
  import { products } from '../lib/stores/lists.js';
  import { cart, setCart, toggleCart } from '../lib/stores/cart.js';
  import { auth } from '../lib/stores/auth.js';

  let productList = $state([]);
  let cartState = $state({ items: [] });
  products.subscribe((value) => productList = value);
  cart.subscribe((value) => cartState = value);

  let search = $state('');
  let category = $state('');
  let loading = $state(true);
  let error = $state('');

  async function load() {
    loading = true;
    try {
      const params = new URLSearchParams();
      if (search) params.set('search', search);
      if (category) params.set('category', category);
      const data = await api(`/products?${params}`);
      products.set(Array.isArray(data) ? data : data.data || []);

      if ($auth.user?.role?.name === 'CADASTRADO') {
        const cartData = await api('/cart');
        setCart(cartData.cart);
      }
    } catch (e) {
      error = e.message;
    } finally {
      loading = false;
    }
  }

  function availableStock(product) {
    const inCart = cartState.items?.find((item) => item.product_id === product.id)?.quantity || 0;
    return Math.max(0, Number(product.stock) - inCart);
  }

  async function add(product, quantity) {
    try {
      const data = await api(`/cart/products/${product.id}`, {
        method: 'POST',
        body: JSON.stringify({ quantity }),
      });
      setCart(data.cart);
      toggleCart(true);
    } catch (e) {
      error = e.message;
    }
  }

  load();
</script>

<Navbar />
<main class="mx-auto max-w-6xl px-4 py-8">
  <h1 class="mb-5 text-3xl font-black text-amber-900">Loja Pet</h1>
  <FilterBar bind:search bind:category onsubmit={load} />
  {#if loading}
    <p class="mt-5">Carregando...</p>
  {:else if error}
    <p class="mt-5 text-red-600">{error}</p>
  {:else if !productList.length}
    <p class="mt-5">Nenhum produto encontrado.</p>
  {:else}
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      {#each productList as product}
        <ProductCard
          {product}
          onAdd={add}
          canAdd={$auth.user?.role?.name === 'CADASTRADO'}
          availableStock={availableStock(product)}
        />
      {/each}
    </div>
  {/if}
</main>
