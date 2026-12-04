<script>
  import Navbar from '../lib/components/Navbar.svelte';
  import { api } from '../lib/services/api.js';
  import { setCart, toggleCart } from '../lib/stores/cart.js';
  import { auth } from '../lib/stores/auth.js';

  let product = $state(null);
  let cartQuantity = $state(0);
  let quantity = $state(1);
  let error = $state('');
  let loading = $state(true);
  let { id = '' } = $props();

  let availableStock = $derived(
    Math.max(0, Number(product?.stock || 0) - cartQuantity),
  );

  export async function load() {
    try {
      const data = await api(`/products/${id}`);
      product = data.product;

      if ($auth.user?.role?.name === 'CADASTRADO') {
        const cartData = await api('/cart');
        setCart(cartData.cart);
        cartQuantity = cartData.cart.items
          .find((item) => item.product_id === product.id)?.quantity || 0;
      }
    } catch (e) {
      error = e.message;
    } finally {
      loading = false;
    }
  }

  function updateQuantity(event) {
    const requested = Number(event.currentTarget.value);
    quantity = Number.isFinite(requested)
      ? Math.min(Math.max(1, Math.floor(requested)), availableStock)
      : 1;
  }

  async function add() {
    if (availableStock < 1) return;
    const requested = Math.min(quantity, availableStock);
    try {
      const data = await api(`/cart/products/${id}`, {
        method: 'POST',
        body: JSON.stringify({ quantity: requested }),
      });
      setCart(data.cart);
      cartQuantity = data.cart.items
        .find((item) => item.product_id === product.id)?.quantity || 0;
      toggleCart(true);
    } catch (e) {
      error = e.message;
    }
  }

  load();
</script>

<Navbar />
<main class="mx-auto max-w-5xl px-4 py-10">
  {#if loading}
    <p>Carregando...</p>
  {:else if error}
    <p class="text-red-600">{error}</p>
  {:else if product}
    <article class="grid gap-8 rounded-3xl border bg-white p-6 md:grid-cols-2">
      <img src={product.image_url} alt={product.name} class="h-96 w-full rounded-2xl object-cover" />
      <div class="grid content-center gap-4">
        <h1 class="text-3xl font-black text-amber-900">{product.name}</h1>
        <p class="text-stone-600">{product.description}</p>
        <strong class="text-2xl">R$ {Number(product.price).toFixed(2)}</strong>
        <p>Estoque: {product.stock} · No carrinho: {cartQuantity}</p>
        <p class="text-sm text-stone-600">Ainda pode adicionar: {availableStock}</p>
        {#if $auth.user?.role?.name === 'CADASTRADO'}
          <label for="product-quantity">Quantidade</label>
          <input
            id="product-quantity"
            type="number"
            min="1"
            max={availableStock}
            value={quantity}
            oninput={updateQuantity}
            disabled={availableStock < 1}
            class="w-24 rounded-lg border px-3 py-2"
          />
          <button
            onclick={add}
            disabled={availableStock < 1}
            class="rounded-xl bg-amber-700 py-3 font-bold text-white disabled:cursor-not-allowed disabled:opacity-50"
          >
            Adicionar ao carrinho
          </button>
        {/if}
      </div>
    </article>
  {/if}
</main>
