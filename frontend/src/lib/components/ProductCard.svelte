<script>
  let { product, onAdd, canAdd = false } = $props();
</script>

<article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
  <a href={`#/produto/${product.id}`}><img src={product.image_url} alt={product.name} class="h-48 w-full object-cover" /></a>
  <div class="grid gap-2 p-4">
    <h2 class="font-bold">{product.name}</h2>
    <p class="text-sm text-stone-600">Estoque: {product.stock}</p>
    <div class="flex items-center justify-between"><strong>R$ {Number(product.price).toFixed(2)}</strong>{#if canAdd}<button onclick={() => onAdd?.(product)} class="rounded-lg bg-amber-700 px-3 py-2 text-sm font-bold text-white">Adicionar</button>{/if}</div>
  </div>
</article>
