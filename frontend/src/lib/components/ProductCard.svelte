<script>
  let { product, onAdd, canAdd = false, availableStock = product.stock } = $props();
  let quantity = $state(1);

  function updateQuantity(event) {
    const requested = Number(event.currentTarget.value);
    quantity = Number.isFinite(requested)
      ? Math.min(Math.max(1, Math.floor(requested)), availableStock)
      : 1;
  }

  function add() {
    if (availableStock < 1) return;
    onAdd?.(product, Math.min(quantity, availableStock));
  }
</script>

<article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
  <a href={`#/produto/${product.id}`}><img src={product.image_url} alt={product.name} class="h-48 w-full object-cover" /></a>
  <div class="grid gap-2 p-4">
    <h2 class="font-bold">{product.name}</h2>
    <p class="text-sm text-stone-600">
      Estoque: {product.stock} · No carrinho: {product.stock - availableStock}
    </p>
    <p class="text-xs text-stone-500">Ainda pode adicionar: {availableStock}</p>
    <div class="flex items-center justify-between"><strong>R$ {Number(product.price).toFixed(2)}</strong></div>
    {#if canAdd}
      <div class="flex items-center gap-2">
        <label for={`quantity-${product.id}`} class="text-sm">Quantidade</label>
        <input
          id={`quantity-${product.id}`}
          type="number"
          min="1"
          max={availableStock}
          value={quantity}
          oninput={updateQuantity}
          disabled={availableStock < 1}
          class="w-20 rounded-lg border px-2 py-2"
        />
        <button
          onclick={add}
          disabled={availableStock < 1}
          class="rounded-lg bg-amber-700 px-3 py-2 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50"
        >
          Adicionar
        </button>
      </div>
    {/if}
  </div>
</article>
