<script>
  import Navbar from '../lib/components/Navbar.svelte';
  import { api } from '../lib/services/api.js';
  import { cart, setCart } from '../lib/stores/cart.js';

  let state = $state({ items: [], subtotal: 0 });
  let removeAmounts = $state({});
  cart.subscribe((value) => state = value);

  let coupons = $state([]);
  let couponId = $state('');
  let error = $state('');
  let loading = $state(true);

  async function load() {
    try {
      const data = await api('/cart');
      setCart(data.cart);
      state = data.cart;
      const couponsData = await api('/coupons');
      coupons = couponsData.owned?.filter((coupon) => !coupon.used_at) || [];
    } catch (e) {
      error = e.message;
    } finally {
      loading = false;
    }
  }

  function amountToRemove(item) {
    return Math.min(item.quantity, Math.max(1, Number(removeAmounts[item.id]) || 1));
  }

  function updateRemoveAmount(item, event) {
    const requested = Number(event.currentTarget.value);
    removeAmounts[item.id] = Number.isFinite(requested)
      ? Math.min(Math.max(1, Math.floor(requested)), item.quantity)
      : 1;
  }

  async function removeFromCart(item) {
    const quantity = amountToRemove(item);
    try {
      const data = quantity === item.quantity
        ? await api(`/cart/items/${item.id}`, { method: 'DELETE' })
        : await api(`/cart/items/${item.id}`, {
            method: 'PUT',
            body: JSON.stringify({ quantity: item.quantity - quantity }),
          });
      setCart(data.cart);
      state = data.cart;
      delete removeAmounts[item.id];
      error = '';
    } catch (e) {
      error = e.message;
    }
  }

  async function checkout() {
    try {
      await api('/checkout', {
        method: 'POST',
        body: JSON.stringify({ user_coupon_id: couponId ? Number(couponId) : null }),
      });
      await load();
      window.location.hash = '/pedidos';
    } catch (e) {
      error = e.message;
    }
  }

  load();
</script>

<Navbar />
<main class="mx-auto max-w-4xl px-4 py-10">
  <h1 class="mb-5 text-3xl font-black text-amber-900">Carrinho</h1>
  <p class="mb-5 text-sm text-stone-600">O estoque só é descontado ao finalizar a compra.</p>
  {#if loading}
    <p>Carregando...</p>
  {:else}
    {#if error}<p class="mb-4 text-red-600">{error}</p>{/if}
    {#if !state.items?.length}
      <p>Seu carrinho está vazio.</p>
    {:else}
      <div class="grid gap-3">
        {#each state.items as item}
          <article class="grid gap-4 rounded-2xl border bg-white p-4 sm:grid-cols-[1fr_auto] sm:items-center">
            <div>
              <strong>{item.name}</strong>
              <p class="text-sm">No carrinho: {item.quantity}</p>
              <p class="text-sm text-stone-600">R$ {(item.unit_price * item.quantity).toFixed(2)}</p>
            </div>
            <div class="flex items-center gap-2">
              <label for={`remove-${item.id}`} class="text-sm">Retirar</label>
              <input
                id={`remove-${item.id}`}
                type="number"
                min="1"
                max={item.quantity}
                value={amountToRemove(item)}
                oninput={(event) => updateRemoveAmount(item, event)}
                class="w-20 rounded-lg border px-2 py-2"
              />
              <button
                onclick={() => removeFromCart(item)}
                class="rounded-lg border border-red-300 px-3 py-2 text-sm font-bold text-red-700 hover:bg-red-50"
              >
                Retirar quantidade
              </button>
            </div>
          </article>
        {/each}
      </div>
      <div class="mt-5 grid gap-3 rounded-2xl border bg-white p-5">
        <strong>Subtotal: R$ {Number(state.subtotal).toFixed(2)}</strong>
        <select bind:value={couponId} class="rounded-xl border px-3 py-2">
          <option value="">Sem cupom</option>
          {#each coupons as unit}
            <option value={unit.id}>{unit.coupon.code} - {unit.coupon.discount_percent}%</option>
          {/each}
        </select>
        <button onclick={checkout} class="rounded-xl bg-amber-700 py-3 font-bold text-white">
          Finalizar compra
        </button>
      </div>
    {/if}
  {/if}
</main>
